<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use app\components\ActivityLogBehavior;
use app\helpers\T;

/**
 * SystemSetting model - Key-value configuration store
 *
 * @property int $id
 * @property string $setting_key
 * @property string $setting_value
 * @property string $setting_type
 * @property string $setting_group
 * @property string $description
 * @property string $options
 * @property bool $is_public
 * @property bool $is_system
 * @property int $sort_order
 * @property int $created_at
 * @property int $created_by
 * @property int $updated_at
 * @property int $updated_by
 * @property int $deleted_at
 *
 * @property User $createdBy
 * @property User $updatedBy
 */
class SystemSetting extends ActiveRecord
{
    // Setting type constants
    const TYPE_STRING = 'string';
    const TYPE_NUMBER = 'number';
    const TYPE_BOOLEAN = 'boolean';
    const TYPE_JSON = 'json';
    const TYPE_ENCRYPTED = 'encrypted';

    // Setting group constants - Core
    const GROUP_GENERAL = 'general';
    const GROUP_APPEARANCE = 'appearance';
    const GROUP_SEO = 'seo';

    // Setting group constants - Security
    const GROUP_AUTH = 'auth';
    const GROUP_LIMITS = 'limits';
    const GROUP_API = 'api';

    // Setting group constants - Communication
    const GROUP_EMAIL = 'email';
    const GROUP_NOTIFICATIONS = 'notifications';

    // Setting group constants - Content
    const GROUP_CONTENT = 'content';
    const GROUP_EVENTS = 'events';

    // Setting group constants - Commerce
    const GROUP_SHOP = 'shop';
    const GROUP_PAYMENTS = 'payments';
    const GROUP_INVOICING = 'invoicing';

    // Setting group constants - Business
    const GROUP_BOOKING = 'booking';
    const GROUP_CRM = 'crm';

    // Setting group constants - SaaS
    const GROUP_ORGANIZATIONS = 'organizations';
    const GROUP_COMMUNITY = 'community';
    const GROUP_AFFILIATES = 'affiliates';

    // Setting group constants - AI
    const GROUP_CHATBOT = 'chatbot';

    // Legacy (keep for backward compatibility)
    const GROUP_FEATURES = 'features';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%system_setting}}';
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
                'value' => time(),
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
            [
                'class' => ActivityLogBehavior::class,
                'actions' => ['update'], // Log setting changes
                'ignoreAttributes' => ['updated_at', 'updated_by'], // Don't log these
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['setting_key'], 'required'],
            [['setting_key'], 'string', 'max' => 100],
            [['setting_key'], 'unique', 'filter' => ['deleted_at' => null]],
            [['setting_key'], 'match', 'pattern' => '/^[a-z][a-z0-9_]*$/', 'message' => 'Key must be lowercase with underscores'],

            [['setting_value', 'description'], 'string'],
            [['options'], 'safe'],

            [['setting_type'], 'string'],
            [['setting_type'], 'default', 'value' => self::TYPE_STRING],
            [['setting_type'], 'in', 'range' => [
                self::TYPE_STRING,
                self::TYPE_NUMBER,
                self::TYPE_BOOLEAN,
                self::TYPE_JSON,
                self::TYPE_ENCRYPTED,
            ]],

            [['setting_group'], 'string', 'max' => 50],
            [['setting_group'], 'default', 'value' => self::GROUP_GENERAL],

            [['is_public', 'is_system'], 'boolean'],
            [['is_public'], 'default', 'value' => false],
            [['is_system'], 'default', 'value' => false],

            [['sort_order'], 'integer'],
            [['sort_order'], 'default', 'value' => 0],

            [['created_by', 'updated_by'], 'integer'],
            [['created_at', 'updated_at', 'deleted_at'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => T::t('ID'),
            'setting_key' => T::t('Key'),
            'setting_value' => T::t('Value'),
            'setting_type' => T::t('Type'),
            'setting_group' => T::t('Group'),
            'description' => T::t('Description'),
            'options' => T::t('Options'),
            'is_public' => T::t('Public'),
            'is_system' => T::t('System'),
            'sort_order' => T::t('Sort Order'),
            'created_at' => T::t('Created At'),
            'created_by' => T::t('Created By'),
            'updated_at' => T::t('Updated At'),
            'updated_by' => T::t('Updated By'),
            'deleted_at' => T::t('Deleted At'),
        ];
    }

    // =========================================================================
    // Relationships
    // =========================================================================

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    // =========================================================================
    // Static Helpers - Main API
    // =========================================================================

    /**
     * Get setting value by key with optional default
     *
     * @param string $key Setting key
     * @param mixed $default Default value if setting not found
     * @return mixed Typed setting value or default
     */
    public static function get($key, $default = null)
    {
        $setting = self::findByKey($key);

        if (!$setting) {
            return $default;
        }

        return $setting->getTypedValue();
    }

    /**
     * Set or update a setting value
     *
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @param string|null $type Setting type (auto-detected if null)
     * @param array $options Additional options (description, group, is_public, is_system)
     * @return bool Whether the operation was successful
     */
    public static function set($key, $value, $type = null, $options = [])
    {
        $setting = self::findByKey($key);

        if (!$setting) {
            $setting = new self();
            $setting->setting_key = $key;
        }

        // Auto-detect type if not specified
        if ($type === null) {
            $type = $setting->setting_type ?? self::detectType($value);
        }

        $setting->setting_type = $type;

        // Apply additional options
        if (isset($options['description'])) {
            $setting->description = $options['description'];
        }
        if (isset($options['group'])) {
            $setting->setting_group = $options['group'];
        }
        if (isset($options['is_public'])) {
            $setting->is_public = $options['is_public'];
        }
        if (isset($options['is_system'])) {
            $setting->is_system = $options['is_system'];
        }
        if (isset($options['sort_order'])) {
            $setting->sort_order = $options['sort_order'];
        }
        if (isset($options['options'])) {
            $setting->options = is_string($options['options'])
                ? $options['options']
                : Json::encode($options['options']);
        }

        // Encode value based on type
        $setting->setting_value = $setting->encodeValue($value, $type);

        return $setting->save();
    }

    /**
     * Delete a setting by key (soft delete)
     *
     * @param string $key
     * @return bool
     */
    public static function remove($key)
    {
        $setting = self::findByKey($key);
        if ($setting) {
            if ($setting->is_system) {
                Yii::warning("Attempted to delete system setting: {$key}");
                return false;
            }
            return $setting->softDelete();
        }
        return false;
    }

    /**
     * Check if setting exists
     *
     * @param string $key
     * @return bool
     */
    public static function has($key)
    {
        return self::find()->where(['setting_key' => $key])->exists();
    }

    // =========================================================================
    // Bulk Operations
    // =========================================================================

    /**
     * Get all public settings as key-value array
     *
     * @return array
     */
    public static function getPublicSettings()
    {
        $settings = self::find()
            ->where(['is_public' => true])
            ->orderBy(['setting_group' => SORT_ASC, 'sort_order' => SORT_ASC])
            ->all();

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->setting_key] = $setting->getTypedValue();
        }

        return $result;
    }

    /**
     * Get all settings as key-value array
     *
     * @return array
     */
    public static function getAllSettings()
    {
        $settings = self::find()
            ->orderBy(['setting_group' => SORT_ASC, 'sort_order' => SORT_ASC])
            ->all();

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->setting_key] = $setting->getTypedValue();
        }

        return $result;
    }

    /**
     * Get settings by group
     *
     * @param string $group Group name
     * @return array Key-value pairs
     */
    public static function getByGroup($group)
    {
        $settings = self::find()
            ->where(['setting_group' => $group])
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->setting_key] = $setting->getTypedValue();
        }

        return $result;
    }

    /**
     * Get multiple settings at once
     *
     * @param array $keys Array of keys or key => default pairs
     * @return array
     */
    public static function getMultiple(array $keys)
    {
        $result = [];
        foreach ($keys as $key => $default) {
            if (is_int($key)) {
                $result[$default] = self::get($default);
            } else {
                $result[$key] = self::get($key, $default);
            }
        }
        return $result;
    }

    /**
     * Get all available groups
     *
     * @return array
     */
    public static function getGroups()
    {
        return self::find()
            ->select('setting_group')
            ->distinct()
            ->column();
    }

    // =========================================================================
    // Value Encoding/Decoding
    // =========================================================================

    /**
     * Encode value for storage based on type
     *
     * @param mixed $value
     * @param string $type
     * @return string
     */
    protected function encodeValue($value, $type)
    {
        switch ($type) {
            case self::TYPE_JSON:
                return is_string($value) ? $value : Json::encode($value);

            case self::TYPE_BOOLEAN:
                return $value ? '1' : '0';

            case self::TYPE_NUMBER:
                return (string) $value;

            case self::TYPE_ENCRYPTED:
                return $this->encrypt((string) $value);

            default:
                return (string) $value;
        }
    }

    /**
     * Get typed value based on setting_type
     *
     * @return mixed Properly typed value
     */
    public function getTypedValue()
    {
        $value = $this->setting_value;

        switch ($this->setting_type) {
            case self::TYPE_NUMBER:
                if ($value === null || $value === '') {
                    return null;
                }
                return strpos($value, '.') !== false ? (float) $value : (int) $value;

            case self::TYPE_BOOLEAN:
                return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);

            case self::TYPE_JSON:
                if (empty($value)) {
                    return [];
                }
                try {
                    return Json::decode($value);
                } catch (\Exception $e) {
                    Yii::warning("Failed to decode JSON for setting {$this->setting_key}: " . $e->getMessage());
                    return [];
                }

            case self::TYPE_ENCRYPTED:
                return $this->decrypt($value);

            default:
                return $value;
        }
    }

    /**
     * Auto-detect value type
     *
     * @param mixed $value
     * @return string
     */
    protected static function detectType($value)
    {
        if (is_bool($value)) {
            return self::TYPE_BOOLEAN;
        }
        if (is_int($value) || is_float($value)) {
            return self::TYPE_NUMBER;
        }
        if (is_array($value)) {
            return self::TYPE_JSON;
        }
        return self::TYPE_STRING;
    }

    // =========================================================================
    // Encryption
    // =========================================================================

    /**
     * Encrypt a value
     *
     * @param string $value
     * @return string Base64 encoded encrypted value
     */
    protected function encrypt($value)
    {
        if (empty($value)) {
            return '';
        }

        try {
            $encrypted = Yii::$app->security->encryptByKey(
                $value,
                $this->getEncryptionKey()
            );
            return base64_encode($encrypted);
        } catch (\Exception $e) {
            Yii::error("Encryption failed for setting {$this->setting_key}: " . $e->getMessage());
            return $value;
        }
    }

    /**
     * Decrypt a value
     *
     * @param string $value Base64 encoded encrypted value
     * @return string Decrypted value
     */
    protected function decrypt($value)
    {
        if (empty($value)) {
            return '';
        }

        try {
            $decoded = base64_decode($value);
            if ($decoded === false) {
                return $value;
            }

            $decrypted = Yii::$app->security->decryptByKey(
                $decoded,
                $this->getEncryptionKey()
            );

            return $decrypted !== false ? $decrypted : $value;
        } catch (\Exception $e) {
            Yii::warning("Decryption failed for setting {$this->setting_key}, returning raw value");
            return $value;
        }
    }

    /**
     * Get encryption key from config
     *
     * @return string
     */
    protected function getEncryptionKey()
    {
        $key = Yii::$app->params['encryptionKey'] ?? null;

        if (empty($key)) {
            $key = Yii::$app->request->cookieValidationKey ?? 'default-encryption-key-change-me';
            Yii::warning('Using fallback encryption key. Set params["encryptionKey"] for production!');
        }

        return $key;
    }

    // =========================================================================
    // Soft Delete & Query Scope
    // =========================================================================

    /**
     * Soft delete the setting
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = time();
        return $this->save(false);
    }

    /**
     * Restore soft-deleted setting
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        return $this->save(false);
    }

    /**
     * Override find() to exclude soft-deleted records
     *
     * @return \yii\db\ActiveQuery
     */
    public static function find()
    {
        return parent::find()->andWhere(['deleted_at' => null]);
    }

    /**
     * Find including deleted records
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findWithDeleted()
    {
        return parent::find();
    }

    /**
     * Find by key
     *
     * @param string $key
     * @return static|null
     */
    public static function findByKey($key)
    {
        return self::findOne(['setting_key' => $key]);
    }

    // =========================================================================
    // Options Helper (for dropdowns in admin UI)
    // =========================================================================

    /**
     * Get parsed options for select inputs
     *
     * @return array Array of ['value' => 'label'] pairs
     */
    public function getOptionsArray()
    {
        if (empty($this->options)) {
            return [];
        }

        try {
            $options = is_string($this->options) ? Json::decode($this->options) : $this->options;

            $result = [];
            foreach ($options as $option) {
                if (isset($option['value'])) {
                    $result[$option['value']] = $option['label'] ?? $option['value'];
                }
            }

            return $result;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Check if setting has predefined options
     *
     * @return bool
     */
    public function hasOptions()
    {
        return !empty($this->options);
    }

    // =========================================================================
    // Type Labels
    // =========================================================================

    /**
     * Get available types with labels
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_STRING => 'String',
            self::TYPE_NUMBER => 'Number',
            self::TYPE_BOOLEAN => 'Boolean',
            self::TYPE_JSON => 'JSON',
            self::TYPE_ENCRYPTED => 'Encrypted',
        ];
    }

    /**
     * Get available groups with labels
     *
     * @return array
     */
    public static function getGroupOptions()
    {
        return [
            // Core
            self::GROUP_GENERAL => 'General',
            self::GROUP_APPEARANCE => 'Appearance',
            self::GROUP_SEO => 'SEO',
            // Security
            self::GROUP_AUTH => 'Authentication',
            self::GROUP_LIMITS => 'Limits',
            self::GROUP_API => 'API',
            // Communication
            self::GROUP_EMAIL => 'Email',
            self::GROUP_NOTIFICATIONS => 'Notifications',
            // Content
            self::GROUP_CONTENT => 'Content',
            self::GROUP_EVENTS => 'Events',
            // Commerce
            self::GROUP_SHOP => 'Shop',
            self::GROUP_PAYMENTS => 'Payments',
            self::GROUP_INVOICING => 'Invoicing',
            // Business
            self::GROUP_BOOKING => 'Booking',
            self::GROUP_CRM => 'CRM',
            // SaaS
            self::GROUP_ORGANIZATIONS => 'Organizations',
            self::GROUP_COMMUNITY => 'Community',
            self::GROUP_AFFILIATES => 'Affiliates',
            // AI
            self::GROUP_CHATBOT => 'ChatBot',
            // Legacy
            self::GROUP_FEATURES => 'Features',
        ];
    }
}
