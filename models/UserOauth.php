<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\OAuthHelper;
use app\helpers\RbacHelper;

/**
 * UserOauth model
 *
 * @property int $id
 * @property int $user_id
 * @property string $provider
 * @property string $provider_user_id
 * @property string|null $email
 * @property string|null $username
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property int|null $token_expires_at
 * @property string|null $profile_data
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User $user
 */
class UserOauth extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user_oauth}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'value' => time(),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'provider', 'provider_user_id'], 'required'],
            [['user_id', 'token_expires_at'], 'integer'],
            [['access_token', 'refresh_token', 'profile_data'], 'string'],
            [['provider'], 'string', 'max' => 50],
            [['provider_user_id', 'email', 'username'], 'string', 'max' => 255],
            [['provider', 'provider_user_id'], 'unique', 'targetAttribute' => ['provider', 'provider_user_id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'provider' => 'Provider',
            'provider_user_id' => 'Provider User ID',
            'email' => 'Email',
            'username' => 'Username',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Handle OAuth login - main OAuth flow entry point
     *
     * @param string $provider Provider name (google, github, etc.)
     * @param array $attributes User attributes from OAuth provider
     * @return User|null User model on success, null on failure
     */
    public static function handleOAuthLogin($provider, $attributes)
    {
        // Check if feature is enabled
        if (!OAuthHelper::isEnabled() || !OAuthHelper::isProviderEnabled($provider)) {
            Yii::error("OAuth provider '{$provider}' is not enabled", __METHOD__);
            return null;
        }

        // 1. Check if OAuth account already exists
        $oauthAccount = static::findOne([
            'provider' => $provider,
            'provider_user_id' => $attributes['id'] ?? null,
        ]);

        if ($oauthAccount) {
            // Existing OAuth account - update tokens and return user
            $oauthAccount->updateTokens($attributes);
            return $oauthAccount->user;
        }

        // 2. Check if user wants to link to existing account (session flag)
        if (Yii::$app->session->has('oauth_link_user_id')) {
            $userId = Yii::$app->session->get('oauth_link_user_id');
            Yii::$app->session->remove('oauth_link_user_id');

            return static::linkAccount($userId, $provider, $attributes);
        }

        // 3. Check if email exists (potential account linking)
        if (!empty($attributes['email'])) {
            $existingUser = User::findByEmail($attributes['email']);
            if ($existingUser && OAuthHelper::isAccountLinkingEnabled()) {
                // Email exists - prompt for account linking
                Yii::$app->session->setFlash('oauth_link_prompt', [
                    'provider' => $provider,
                    'email' => $attributes['email'],
                    'attributes' => $attributes,
                ]);
                return null; // Redirect to linking page
            }
        }

        // 4. Auto-register new user
        if (OAuthHelper::isAutoRegisterEnabled()) {
            return static::createUserFromOAuth($provider, $attributes);
        }

        Yii::$app->session->setFlash('error', 'OAuth registration is disabled. Please contact the administrator.');
        return null;
    }

    /**
     * Create new user from OAuth data
     *
     * @param string $provider Provider name
     * @param array $attributes OAuth user attributes
     * @return User|null User model on success, null on failure
     */
    protected static function createUserFromOAuth($provider, $attributes)
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Create user
            $user = new User();
            $user->username = OAuthHelper::generateUsername(
                $provider,
                $attributes['id'] ?? '',
                $attributes['email'] ?? null
            );
            $user->email = $attributes['email'] ?? '';
            $user->status = User::STATUS_ACTIVE; // OAuth emails are pre-verified
            $user->generateAuthKey();

            // No password needed for OAuth-only accounts (set empty hash)
            $user->password_hash = '';

            if (!$user->save()) {
                throw new \Exception('Failed to create user: ' . json_encode($user->errors));
            }

            // Create OAuth link
            $oauthAccount = new static();
            $oauthAccount->user_id = $user->id;
            $oauthAccount->provider = $provider;
            $oauthAccount->provider_user_id = $attributes['id'] ?? '';
            $oauthAccount->email = $attributes['email'] ?? null;
            $oauthAccount->username = $attributes['login'] ?? $attributes['name'] ?? null;
            $oauthAccount->profile_data = json_encode($attributes);
            $oauthAccount->updateTokens($attributes);

            if (!$oauthAccount->save()) {
                throw new \Exception('Failed to create OAuth account: ' . json_encode($oauthAccount->errors));
            }

            // Assign default role
            $defaultRole = Yii::$app->params['rbac']['defaultRole'] ?? 'user';
            RbacHelper::assignRole($defaultRole, $user->id);

            $transaction->commit();

            Yii::info("New user created via {$provider} OAuth: {$user->username}", __METHOD__);
            return $user;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('OAuth user creation failed: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    /**
     * Link OAuth account to existing user
     *
     * @param int $userId User ID
     * @param string $provider Provider name
     * @param array $attributes OAuth user attributes
     * @return User|null User model on success, null on failure
     */
    public static function linkAccount($userId, $provider, $attributes)
    {
        $user = User::findOne($userId);
        if (!$user) {
            Yii::error("User {$userId} not found for OAuth linking", __METHOD__);
            return null;
        }

        // Check if this OAuth account is already linked to another user
        $existingLink = static::findOne([
            'provider' => $provider,
            'provider_user_id' => $attributes['id'] ?? null,
        ]);

        if ($existingLink) {
            if ($existingLink->user_id != $userId) {
                Yii::$app->session->setFlash('error', 'This OAuth account is already linked to another user.');
                return null;
            }
            // Already linked to this user
            return $user;
        }

        // Create new OAuth link
        $oauthAccount = new static();
        $oauthAccount->user_id = $userId;
        $oauthAccount->provider = $provider;
        $oauthAccount->provider_user_id = $attributes['id'] ?? '';
        $oauthAccount->email = $attributes['email'] ?? null;
        $oauthAccount->username = $attributes['login'] ?? $attributes['name'] ?? null;
        $oauthAccount->profile_data = json_encode($attributes);
        $oauthAccount->updateTokens($attributes);

        if ($oauthAccount->save()) {
            Yii::info("OAuth account {$provider} linked to user {$userId}", __METHOD__);
            return $user;
        }

        Yii::error('Failed to link OAuth account: ' . json_encode($oauthAccount->errors), __METHOD__);
        return null;
    }

    /**
     * Unlink OAuth account from user
     *
     * @return bool True on success, false on failure
     */
    public function unlinkAccount()
    {
        try {
            return $this->delete() !== false;
        } catch (\Exception $e) {
            Yii::error('Failed to unlink OAuth account: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Update OAuth tokens from provider response
     *
     * @param array $attributes OAuth response attributes
     */
    public function updateTokens($attributes)
    {
        // Encrypt tokens before storing
        $encryptionKey = Yii::$app->request->cookieValidationKey;

        if (isset($attributes['accessToken'])) {
            $this->access_token = Yii::$app->security->encryptByPassword(
                $attributes['accessToken'],
                $encryptionKey
            );
        }

        if (isset($attributes['refreshToken'])) {
            $this->refresh_token = Yii::$app->security->encryptByPassword(
                $attributes['refreshToken'],
                $encryptionKey
            );
        }

        if (isset($attributes['tokenExpires'])) {
            $this->token_expires_at = $attributes['tokenExpires'];
        }

        $this->save(false);
    }

    /**
     * Get decrypted access token
     *
     * @return string|null Decrypted access token
     */
    public function getDecryptedAccessToken()
    {
        if (empty($this->access_token)) {
            return null;
        }

        try {
            $encryptionKey = Yii::$app->request->cookieValidationKey;
            return Yii::$app->security->decryptByPassword($this->access_token, $encryptionKey);
        } catch (\Exception $e) {
            Yii::error('Failed to decrypt access token: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    /**
     * Check if token is expired
     *
     * @return bool True if expired, false otherwise
     */
    public function isTokenExpired()
    {
        if (empty($this->token_expires_at)) {
            return false;
        }

        return $this->token_expires_at < time();
    }

    /**
     * Get provider display label
     *
     * @return string Provider label
     */
    public function getProviderLabel()
    {
        return OAuthHelper::getProviderLabel($this->provider);
    }

    /**
     * Get profile data as array
     *
     * @return array Profile data
     */
    public function getProfileDataArray()
    {
        if (empty($this->profile_data)) {
            return [];
        }

        return json_decode($this->profile_data, true) ?? [];
    }
}
