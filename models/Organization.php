<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use yii\web\UploadedFile;
use app\helpers\T;
use app\helpers\FileHelper;
use app\helpers\AttachmentHelper;

/**
 * Organization model for multi-tenant SaaS foundation
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int|null $logo_file_id
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $website
 * @property string|null $description
 * @property string|null $address
 * @property string $timezone
 * @property string $currency
 * @property string $locale
 * @property string|null $settings
 * @property string|null $features
 * @property int|null $subscription_plan_id
 * @property string $subscription_status
 * @property int|null $subscription_ends_at
 * @property string|null $stripe_customer_id
 * @property string|null $stripe_subscription_id
 * @property int|null $trial_ends_at
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 * @property int|null $deleted_at
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $meta_keywords
 *
 * @property File $logo
 * @property PricingPlan $subscriptionPlan
 * @property User $createdBy
 * @property OrganizationMember[] $members
 * @property User[] $users
 * @property OrganizationMember $ownerMember
 * @property User $owner
 */
class Organization extends ActiveRecord
{
    /**
     * @var UploadedFile|null Logo upload file
     */
    public $logoFile;

    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_SUSPENDED = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Subscription status constants
     */
    const SUBSCRIPTION_TRIALING = 'trialing';
    const SUBSCRIPTION_ACTIVE = 'active';
    const SUBSCRIPTION_PAST_DUE = 'past_due';
    const SUBSCRIPTION_CANCELED = 'canceled';
    const SUBSCRIPTION_UNPAID = 'unpaid';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%organization}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'slug'], 'required'],
            [['description', 'address', 'settings', 'features', 'meta_description'], 'string'],
            [['meta_title', 'meta_keywords'], 'string', 'max' => 255],
            [['logo_file_id', 'subscription_plan_id', 'subscription_ends_at', 'trial_ends_at', 'status', 'created_at', 'updated_at', 'created_by', 'deleted_at'], 'integer'],
            [['name', 'website', 'stripe_customer_id', 'stripe_subscription_id'], 'string', 'max' => 255],
            [['slug'], 'string', 'max' => 100],
            [['slug'], 'unique'],
            [['slug'], 'match', 'pattern' => '/^[a-z0-9-]+$/', 'message' => T::t('Slug can only contain lowercase letters, numbers, and hyphens.')],
            [['email'], 'string', 'max' => 255],
            [['email'], 'email'],
            [['phone', 'timezone'], 'string', 'max' => 50],
            [['currency'], 'string', 'max' => 3],
            [['locale'], 'string', 'max' => 10],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['subscription_status', 'default', 'value' => self::SUBSCRIPTION_TRIALING],
            ['timezone', 'default', 'value' => 'UTC'],
            ['currency', 'default', 'value' => 'EUR'],
            ['locale', 'default', 'value' => 'en'],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_SUSPENDED, self::STATUS_ACTIVE]],
            ['subscription_status', 'in', 'range' => [
                self::SUBSCRIPTION_TRIALING,
                self::SUBSCRIPTION_ACTIVE,
                self::SUBSCRIPTION_PAST_DUE,
                self::SUBSCRIPTION_CANCELED,
                self::SUBSCRIPTION_UNPAID,
            ]],
            [['logo_file_id'], 'exist', 'skipOnError' => true, 'targetClass' => File::class, 'targetAttribute' => ['logo_file_id' => 'id']],
            [['subscription_plan_id'], 'exist', 'skipOnError' => true, 'targetClass' => PricingPlan::class, 'targetAttribute' => ['subscription_plan_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
            [['logoFile'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg, gif, webp', 'maxSize' => 5 * 1024 * 1024],
        ];
    }

    /**
     * Upload organization logo
     *
     * @return bool
     */
    public function uploadLogo(): bool
    {
        if ($this->logoFile === null) {
            return true;
        }

        $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        $file = FileHelper::upload($this->logoFile, 'image', $userId, [
            'entityType' => 'Organization',
            'entityId' => $this->id,
            'isPublic' => true,
        ]);

        if (!$file) {
            $this->addError('logoFile', T::t('Failed to upload logo.'));
            return false;
        }

        // Remove old logo
        if ($this->logo_file_id) {
            FileHelper::delete($this->logo_file_id);
        }

        $this->logo_file_id = $file->id;
        return true;
    }

    /**
     * Remove organization logo
     *
     * @return bool
     */
    public function removeLogo(): bool
    {
        if (!$this->logo_file_id) {
            return true;
        }

        FileHelper::delete($this->logo_file_id);
        $this->logo_file_id = null;
        return true;
    }

    /**
     * Check if organization has a logo
     *
     * @return bool
     */
    public function hasLogo(): bool
    {
        return !empty($this->logo_file_id);
    }

    /**
     * Get logo thumbnail URL
     *
     * @param string $default Default URL if no logo
     * @return string|null
     */
    public function getLogoThumbUrl(string $default = ''): string
    {
        if ($this->logo) {
            return FileHelper::getThumbnailUrl($this->logo, 200, 200) ?: $this->logo->getUrl();
        }
        return $default;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => T::t('Organization Name'),
            'slug' => T::t('Slug'),
            'logo_file_id' => T::t('Logo'),
            'email' => T::t('Email'),
            'phone' => T::t('Phone'),
            'website' => T::t('Website'),
            'description' => T::t('Description'),
            'address' => T::t('Address'),
            'timezone' => T::t('Timezone'),
            'currency' => T::t('Currency'),
            'locale' => T::t('Language'),
            'settings' => T::t('Settings'),
            'features' => T::t('Features'),
            'subscription_plan_id' => T::t('Subscription Plan'),
            'subscription_status' => T::t('Subscription Status'),
            'subscription_ends_at' => T::t('Subscription Ends'),
            'stripe_customer_id' => T::t('Stripe Customer ID'),
            'stripe_subscription_id' => T::t('Stripe Subscription ID'),
            'trial_ends_at' => T::t('Trial Ends'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
            'deleted_at' => T::t('Deleted At'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'meta_keywords' => T::t('Meta Keywords'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterDelete()
    {
        parent::afterDelete();

        // Delete logo file and thumbnails
        $this->removeLogo();

        // Delete all attachments
        AttachmentHelper::detachAll('Organization', $this->id, true);
    }

    /**
     * Gets query for [[Logo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLogo()
    {
        return $this->hasOne(File::class, ['id' => 'logo_file_id']);
    }

    /**
     * Gets query for [[SubscriptionPlan]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSubscriptionPlan()
    {
        return $this->hasOne(PricingPlan::class, ['id' => 'subscription_plan_id']);
    }

    /**
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Gets query for [[Members]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMembers()
    {
        return $this->hasMany(OrganizationMember::class, ['organization_id' => 'id']);
    }

    /**
     * Gets query for active members.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getActiveMembers()
    {
        return $this->hasMany(OrganizationMember::class, ['organization_id' => 'id'])
            ->andWhere(['status' => OrganizationMember::STATUS_ACTIVE]);
    }

    /**
     * Gets query for [[Users]] via members.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])
            ->via('activeMembers');
    }

    /**
     * Gets the owner member record.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOwnerMember()
    {
        return $this->hasOne(OrganizationMember::class, ['organization_id' => 'id'])
            ->andWhere(['role' => OrganizationMember::ROLE_OWNER]);
    }

    /**
     * Gets the owner user.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'user_id'])
            ->via('ownerMember');
    }

    /**
     * Find active organizations
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()
            ->where(['status' => self::STATUS_ACTIVE])
            ->andWhere(['deleted_at' => null]);
    }

    /**
     * Find organization by slug
     *
     * @param string $slug
     * @return static|null
     */
    public static function findBySlug($slug)
    {
        return static::findActive()->andWhere(['slug' => $slug])->one();
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     *
     * @return array
     */
    public static function getStatusLabels()
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_SUSPENDED => T::t('Suspended'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get subscription status label
     *
     * @return string
     */
    public function getSubscriptionStatusLabel()
    {
        return self::getSubscriptionStatusLabels()[$this->subscription_status] ?? T::t('Unknown');
    }

    /**
     * Get all subscription status labels
     *
     * @return array
     */
    public static function getSubscriptionStatusLabels()
    {
        return [
            self::SUBSCRIPTION_TRIALING => T::t('Trialing'),
            self::SUBSCRIPTION_ACTIVE => T::t('Active'),
            self::SUBSCRIPTION_PAST_DUE => T::t('Past Due'),
            self::SUBSCRIPTION_CANCELED => T::t('Canceled'),
            self::SUBSCRIPTION_UNPAID => T::t('Unpaid'),
        ];
    }

    /**
     * Check if organization is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->deleted_at === null
            && in_array($this->subscription_status, [
                self::SUBSCRIPTION_TRIALING,
                self::SUBSCRIPTION_ACTIVE,
            ]);
    }

    /**
     * Check if organization is trialing
     *
     * @return bool
     */
    public function isTrialing()
    {
        return $this->subscription_status === self::SUBSCRIPTION_TRIALING;
    }

    /**
     * Get remaining trial days
     *
     * @return int
     */
    public function getRemainingTrialDays()
    {
        if (!$this->isTrialing() || $this->trial_ends_at === null) {
            return 0;
        }

        $remaining = $this->trial_ends_at - time();
        return max(0, (int) ceil($remaining / 86400));
    }

    /**
     * Get settings as array
     *
     * @return array
     */
    public function getSettingsArray()
    {
        if (empty($this->settings)) {
            return [];
        }

        $decoded = Json::decode($this->settings);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set settings from array
     *
     * @param array $settings
     */
    public function setSettingsArray($settings)
    {
        $this->settings = Json::encode($settings);
    }

    /**
     * Get setting value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting($key, $default = null)
    {
        $settings = $this->getSettingsArray();
        return $settings[$key] ?? $default;
    }

    /**
     * Set setting value
     *
     * @param string $key
     * @param mixed $value
     */
    public function setSetting($key, $value)
    {
        $settings = $this->getSettingsArray();
        $settings[$key] = $value;
        $this->setSettingsArray($settings);
    }

    /**
     * Get features as array
     *
     * @return array
     */
    public function getFeaturesArray()
    {
        if (empty($this->features)) {
            return [];
        }

        $decoded = Json::decode($this->features);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set features from array
     *
     * @param array $features
     */
    public function setFeaturesArray($features)
    {
        $this->features = Json::encode($features);
    }

    /**
     * Check if organization has a feature enabled
     *
     * @param string $feature
     * @return bool
     */
    public function hasFeature($feature)
    {
        $features = $this->getFeaturesArray();
        return isset($features[$feature]) && $features[$feature] === true;
    }

    /**
     * Get feature limit
     *
     * @param string $feature
     * @param int|null $default
     * @return int|null
     */
    public function getFeatureLimit($feature, $default = null)
    {
        $features = $this->getFeaturesArray();
        return isset($features[$feature]) ? (int) $features[$feature] : $default;
    }

    /**
     * Get address as array
     *
     * @return array
     */
    public function getAddressArray()
    {
        if (empty($this->address)) {
            return [];
        }

        $decoded = Json::decode($this->address);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set address from array
     *
     * @param array $address
     */
    public function setAddressArray($address)
    {
        $this->address = Json::encode($address);
    }

    /**
     * Get formatted address
     *
     * @return string
     */
    public function getFormattedAddress()
    {
        $address = $this->getAddressArray();
        if (empty($address)) {
            return '';
        }

        $parts = array_filter([
            $address['street'] ?? '',
            $address['city'] ?? '',
            $address['state'] ?? '',
            $address['postal'] ?? '',
            $address['country'] ?? '',
        ]);

        return implode(', ', $parts);
    }

    /**
     * Get logo URL
     *
     * @return string|null
     */
    public function getLogoUrl()
    {
        if ($this->logo) {
            return $this->logo->getUrl();
        }
        return null;
    }

    /**
     * Get member count
     *
     * @return int
     */
    public function getMemberCount()
    {
        return (int) $this->getActiveMembers()->count();
    }

    /**
     * Soft delete organization
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = time();
        $this->status = self::STATUS_DELETED;
        return $this->save(false, ['deleted_at', 'status', 'updated_at']);
    }

    /**
     * Restore soft-deleted organization
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        $this->status = self::STATUS_ACTIVE;
        return $this->save(false, ['deleted_at', 'status', 'updated_at']);
    }

    /**
     * Suspend organization
     *
     * @return bool
     */
    public function suspend()
    {
        $this->status = self::STATUS_SUSPENDED;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Activate organization
     *
     * @return bool
     */
    public function activate()
    {
        $this->status = self::STATUS_ACTIVE;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Check if user is a member of this organization
     *
     * @param int $userId
     * @return bool
     */
    public function isMember($userId)
    {
        return OrganizationMember::find()
            ->where([
                'organization_id' => $this->id,
                'user_id' => $userId,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ])
            ->exists();
    }

    /**
     * Check if user is owner of this organization
     *
     * @param int $userId
     * @return bool
     */
    public function isOwner($userId)
    {
        return OrganizationMember::find()
            ->where([
                'organization_id' => $this->id,
                'user_id' => $userId,
                'role' => OrganizationMember::ROLE_OWNER,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ])
            ->exists();
    }

    /**
     * Check if user is admin (owner or admin) of this organization
     *
     * @param int $userId
     * @return bool
     */
    public function isAdmin($userId)
    {
        return OrganizationMember::find()
            ->where([
                'organization_id' => $this->id,
                'user_id' => $userId,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ])
            ->andWhere(['in', 'role', [OrganizationMember::ROLE_OWNER, OrganizationMember::ROLE_ADMIN]])
            ->exists();
    }

    /**
     * Get user's role in this organization
     *
     * @param int $userId
     * @return string|null
     */
    public function getUserRole($userId)
    {
        $member = OrganizationMember::find()
            ->where([
                'organization_id' => $this->id,
                'user_id' => $userId,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ])
            ->one();

        return $member ? $member->role : null;
    }

    /**
     * Add user as member
     *
     * @param int $userId
     * @param string $role
     * @param int|null $invitedBy
     * @return OrganizationMember|null
     */
    public function addMember($userId, $role = OrganizationMember::ROLE_MEMBER, $invitedBy = null)
    {
        // Check if already a member
        $existing = OrganizationMember::find()
            ->where([
                'organization_id' => $this->id,
                'user_id' => $userId,
            ])
            ->one();

        if ($existing) {
            if ($existing->status === OrganizationMember::STATUS_REMOVED) {
                $existing->status = OrganizationMember::STATUS_ACTIVE;
                $existing->role = $role;
                $existing->joined_at = time();
                $existing->save(false);
                return $existing;
            }
            return null; // Already a member
        }

        $member = new OrganizationMember();
        $member->organization_id = $this->id;
        $member->user_id = $userId;
        $member->role = $role;
        $member->invited_by = $invitedBy;
        $member->invited_at = time();
        $member->joined_at = time();
        $member->status = OrganizationMember::STATUS_ACTIVE;

        return $member->save() ? $member : null;
    }

    /**
     * Remove member
     *
     * @param int $userId
     * @return bool
     */
    public function removeMember($userId)
    {
        $member = OrganizationMember::find()
            ->where([
                'organization_id' => $this->id,
                'user_id' => $userId,
            ])
            ->one();

        if ($member) {
            // Cannot remove owner
            if ($member->role === OrganizationMember::ROLE_OWNER) {
                return false;
            }
            $member->status = OrganizationMember::STATUS_REMOVED;
            return $member->save(false);
        }

        return false;
    }

    // =========================================================================
    // SMTP Settings for Email Campaigns
    // =========================================================================

    /**
     * Get SMTP settings for email campaigns
     *
     * @return array SMTP configuration with decrypted password
     */
    public function getSmtpSettings(): array
    {
        $settings = $this->getSetting('smtp', []);

        // Decrypt password if present
        if (isset($settings['password']) && !empty($settings['password'])) {
            $settings['password'] = $this->decryptSmtpPassword($settings['password']);
        }

        return $settings;
    }

    /**
     * Set SMTP settings for email campaigns
     *
     * @param array $smtp SMTP configuration
     */
    public function setSmtpSettings(array $smtp): void
    {
        // Encrypt password if present
        if (isset($smtp['password']) && !empty($smtp['password'])) {
            $smtp['password'] = $this->encryptSmtpPassword($smtp['password']);
        }

        $this->setSetting('smtp', $smtp);
    }

    /**
     * Check if organization has SMTP configured
     *
     * @return bool
     */
    public function hasSmtpSettings(): bool
    {
        $settings = $this->getSetting('smtp', []);
        return !empty($settings['enabled']) && !empty($settings['host']);
    }

    /**
     * Encrypt SMTP password
     *
     * @param string $password
     * @return string
     */
    protected function encryptSmtpPassword(string $password): string
    {
        $key = Yii::$app->params['encryptionKey'] ?? null;
        if (!$key) {
            return $password;
        }

        try {
            $encrypted = Yii::$app->security->encryptByKey($password, $key);
            return base64_encode($encrypted);
        } catch (\Exception $e) {
            Yii::warning('Failed to encrypt SMTP password: ' . $e->getMessage(), __METHOD__);
            return $password;
        }
    }

    /**
     * Decrypt SMTP password
     *
     * @param string $encrypted
     * @return string
     */
    protected function decryptSmtpPassword(string $encrypted): string
    {
        $key = Yii::$app->params['encryptionKey'] ?? null;
        if (!$key) {
            return $encrypted;
        }

        try {
            $decoded = base64_decode($encrypted);
            if ($decoded === false) {
                return $encrypted; // Not base64 encoded, return as-is
            }
            return Yii::$app->security->decryptByKey($decoded, $key);
        } catch (\Exception $e) {
            Yii::warning('Failed to decrypt SMTP password: ' . $e->getMessage(), __METHOD__);
            return '';
        }
    }

    /**
     * Get effective from email for campaigns
     *
     * @return string|null
     */
    public function getCampaignFromEmail(): ?string
    {
        $smtp = $this->getSmtpSettings();
        return $smtp['from_email'] ?? $this->email;
    }

    /**
     * Get effective from name for campaigns
     *
     * @return string
     */
    public function getCampaignFromName(): string
    {
        $smtp = $this->getSmtpSettings();
        return $smtp['from_name'] ?? $this->name;
    }

    /**
     * Validate SMTP configuration by sending a test email
     *
     * @param string $testEmail Email address to send test to
     * @return array ['success' => bool, 'message' => string]
     */
    public function validateSmtpConfig(string $testEmail): array
    {
        if (!$this->hasSmtpSettings()) {
            return [
                'success' => false,
                'message' => T::t('SMTP is not configured for this organization.'),
            ];
        }

        $smtp = $this->getSmtpSettings();

        try {
            // Create temporary mailer with org SMTP settings
            $transport = new \Swift_SmtpTransport(
                $smtp['host'],
                $smtp['port'] ?? 587,
                $smtp['encryption'] ?? 'tls'
            );

            if (!empty($smtp['username'])) {
                $transport->setUsername($smtp['username']);
            }
            if (!empty($smtp['password'])) {
                $transport->setPassword($smtp['password']);
            }

            $mailer = new \Swift_Mailer($transport);

            // Create test message
            $message = (new \Swift_Message())
                ->setSubject(T::t('SMTP Configuration Test'))
                ->setFrom([$smtp['from_email'] ?? $this->email => $smtp['from_name'] ?? $this->name])
                ->setTo($testEmail)
                ->setBody(T::t('This is a test email from {organization} to verify SMTP settings.', [
                    'organization' => $this->name,
                ]));

            // Send test email
            $result = $mailer->send($message);

            if ($result > 0) {
                return [
                    'success' => true,
                    'message' => T::t('SMTP configuration is valid. Test email sent successfully.'),
                ];
            }

            return [
                'success' => false,
                'message' => T::t('Failed to send test email. Please check your SMTP settings.'),
            ];

        } catch (\Swift_TransportException $e) {
            return [
                'success' => false,
                'message' => T::t('SMTP connection failed: {error}', ['error' => $e->getMessage()]),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => T::t('Error: {error}', ['error' => $e->getMessage()]),
            ];
        }
    }
}
