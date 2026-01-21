<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;
use yii\behaviors\TimestampBehavior;
use app\components\ActivityLogBehavior;
use app\helpers\ConfigHelper;
use app\helpers\FileHelper;
use app\helpers\T;

/**
 * User model
 *
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $auth_key
 * @property string $password_hash
 * @property string|null $password_reset_token
 * @property string|null $email_verification_token
 * @property int|null $avatar_file_id
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $last_login_at
 * @property string|null $last_login_ip
 *
 * @property string $password write-only password (virtual attribute)
 * @property File $avatarFile
 */
class User extends ActiveRecord implements IdentityInterface
{
    // Status constants
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 9;
    const STATUS_ACTIVE = 10;

    // Scenarios
    const SCENARIO_REGISTER = 'register';
    const SCENARIO_UPDATE = 'update';
    const SCENARIO_CHANGE_PASSWORD = 'changePassword';

    // Virtual attributes for password management
    public $password;
    public $password_repeat;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(), // Unix timestamp
            ],
            [
                'class' => ActivityLogBehavior::class,
                'actions' => ['update'], // Only log updates (not inserts, handled separately)
                'ignoreAttributes' => ['password', 'password_hash', 'password_reset_token', 'email_verification_token', 'auth_key', 'updated_at', 'last_login_at', 'last_login_ip'],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();

        // Register scenario - requires password
        $scenarios[self::SCENARIO_REGISTER] = ['username', 'email', 'password', 'password_repeat', 'status'];

        // Update scenario - no password required
        $scenarios[self::SCENARIO_UPDATE] = ['username', 'email', 'status'];

        // Change password scenario
        $scenarios[self::SCENARIO_CHANGE_PASSWORD] = ['password', 'password_repeat'];

        return $scenarios;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $minLength = ConfigHelper::getPasswordMinLength();

        return [
            // Required fields
            [['username', 'email'], 'required'],
            [['password'], 'required', 'on' => [self::SCENARIO_REGISTER, self::SCENARIO_CHANGE_PASSWORD]],

            // String lengths
            ['username', 'string', 'min' => 3, 'max' => 255],
            ['email', 'string', 'max' => 255],
            ['password', 'string', 'min' => $minLength, 'max' => 255],

            // Unique validation
            ['username', 'unique', 'targetClass' => '\app\models\User', 'message' => T::t('This username has already been taken.')],
            ['email', 'unique', 'targetClass' => '\app\models\User', 'message' => T::t('This email address has already been taken.')],

            // Email validation
            ['email', 'email'],

            // Password repeat validation
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'on' => [self::SCENARIO_REGISTER, self::SCENARIO_CHANGE_PASSWORD]],

            // Status validation
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],

            // Safe attributes
            [['last_login_at', 'last_login_ip'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => T::t('ID'),
            'username' => T::t('Username'),
            'email' => T::t('Email'),
            'password' => T::t('Password'),
            'password_repeat' => T::t('Repeat Password'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'last_login_at' => T::t('Last Login'),
            'last_login_ip' => T::t('Last Login IP'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        // For future API access implementation
        return null;
    }

    /**
     * Finds user by username
     *
     * @param string $username
     * @return static|null
     */
    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Finds user by email
     *
     * @param string $email
     * @return static|null
     */
    public static function findByEmail($email)
    {
        return static::findOne(['email' => $email, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Finds user by username or email
     *
     * @param string $usernameOrEmail
     * @return static|null
     */
    public static function findByUsernameOrEmail($usernameOrEmail)
    {
        return static::find()
            ->where(['status' => self::STATUS_ACTIVE])
            ->andWhere(['or', ['username' => $usernameOrEmail], ['email' => $usernameOrEmail]])
            ->one();
    }

    /**
     * Finds user by password reset token
     *
     * @param string $token password reset token
     * @return static|null
     */
    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }

        return static::findOne([
            'password_reset_token' => $token,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    /**
     * Finds user by email verification token
     *
     * @param string $token email verification token
     * @return static|null
     */
    public static function findByEmailVerificationToken($token)
    {
        return static::findOne([
            'email_verification_token' => $token,
            'status' => [self::STATUS_INACTIVE, self::STATUS_ACTIVE],
        ]);
    }

    /**
     * Finds out if password reset token is valid
     *
     * @param string $token password reset token
     * @return bool
     */
    public static function isPasswordResetTokenValid($token)
    {
        if (empty($token)) {
            return false;
        }

        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        $expire = ConfigHelper::getPasswordResetExpiry();

        return $timestamp + $expire >= time();
    }

    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey)
    {
        return $this->auth_key === $authKey;
    }

    /**
     * Validates password
     *
     * @param string $password password to validate
     * @return bool if password provided is valid for current user
     */
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Generates password hash from password and sets it to the model
     *
     * @param string $password
     * @throws \yii\base\Exception
     */
    public function setPassword($password)
    {
        $cost = ConfigHelper::getPasswordHashCost();
        $this->password_hash = Yii::$app->security->generatePasswordHash($password, $cost);
    }

    /**
     * Generates "remember me" authentication key
     *
     * @throws \yii\base\Exception
     */
    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }

    /**
     * Generates new password reset token
     *
     * @throws \yii\base\Exception
     */
    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Generates new email verification token
     *
     * @throws \yii\base\Exception
     */
    public function generateEmailVerificationToken()
    {
        $this->email_verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Removes password reset token
     */
    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    /**
     * Removes email verification token
     */
    public function removeEmailVerificationToken()
    {
        $this->email_verification_token = null;
    }

    /**
     * Updates last login timestamp and IP
     *
     * @throws \yii\db\Exception
     */
    public function updateLastLogin()
    {
        if (ConfigHelper::isIpTrackingEnabled()) {
            $this->last_login_ip = Yii::$app->request->userIP;
        }
        $this->last_login_at = time();
        $this->save(false);
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        // Generate auth key on insert
        if ($insert && empty($this->auth_key)) {
            $this->generateAuthKey();
        }

        // Hash password if it's set
        if (!empty($this->password)) {
            $this->setPassword($this->password);
        }

        return true;
    }

    /**
     * Get user status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_INACTIVE => T::t('Inactive'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];

        return $statuses[$this->status] ?? T::t('Unknown');
    }

    /**
     * Query scope for active users
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Relations
     */

    /**
     * Get user's OAuth accounts
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOauthAccounts()
    {
        return $this->hasMany(UserOauth::class, ['user_id' => 'id']);
    }

    /**
     * Get user's avatar file
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAvatarFile()
    {
        return $this->hasOne(File::class, ['id' => 'avatar_file_id']);
    }

    /**
     * Get avatar URL with optional size
     *
     * @param int|null $size Optional size for square avatar
     * @return string Avatar URL or default avatar
     */
    public function getAvatarUrl($size = null)
    {
        if ($this->avatar_file_id && $this->avatarFile) {
            return $this->avatarFile->getUrl();
        }

        // Return default avatar or generate initials-based avatar
        return $this->getDefaultAvatarUrl();
    }

    /**
     * Get default avatar URL
     *
     * @return string
     */
    public function getDefaultAvatarUrl()
    {
        // UI Avatars service for initials-based avatars
        $name = urlencode($this->username);
        return "https://ui-avatars.com/api/?name={$name}&size=128&background=random";
    }

    /**
     * Set avatar from uploaded file
     *
     * @param \yii\web\UploadedFile $uploadedFile
     * @return bool
     */
    public function setAvatar($uploadedFile)
    {
        // Delete old avatar file if exists
        if ($this->avatar_file_id && $this->avatarFile) {
            $this->avatarFile->deleteWithFile();
        }

        // Upload new avatar
        $file = FileHelper::uploadAvatar($uploadedFile, $this->id);

        if ($file) {
            $this->avatar_file_id = $file->id;
            return $this->save(false);
        }

        return false;
    }

    /**
     * Remove avatar
     *
     * @return bool
     */
    public function removeAvatar()
    {
        if ($this->avatar_file_id && $this->avatarFile) {
            $this->avatarFile->deleteWithFile();
            $this->avatar_file_id = null;
            return $this->save(false);
        }

        return true;
    }

    /**
     * Check if user has a custom avatar
     *
     * @return bool
     */
    public function hasAvatar()
    {
        return $this->avatar_file_id !== null;
    }
}
