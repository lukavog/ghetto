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
 * Variable model - Entity-scoped custom field definitions
 *
 * @property int $id
 * @property string $variable_key
 * @property string $entity_type
 * @property string $data_type
 * @property string $name
 * @property string|null $description
 * @property string|null $placeholder
 * @property string|null $default_value
 * @property string|null $options
 * @property string|null $validation_rules
 * @property string|null $ui_config
 * @property string $variable_group
 * @property string|null $view_roles
 * @property string|null $edit_roles
 * @property int $show_in_settings
 * @property int $show_in_admin
 * @property int $is_required
 * @property int $is_system
 * @property int $is_encrypted
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int|null $created_by
 * @property int $updated_at
 * @property int|null $updated_by
 * @property int|null $deleted_at
 *
 * @property VariableValue[] $values
 * @property User $createdByUser
 * @property User $updatedByUser
 */
class Variable extends ActiveRecord
{
    // Data type constants
    const TYPE_STRING = 'string';
    const TYPE_INTEGER = 'integer';
    const TYPE_FLOAT = 'float';
    const TYPE_BOOLEAN = 'boolean';
    const TYPE_TEXT = 'text';
    const TYPE_JSON = 'json';
    const TYPE_DATE = 'date';
    const TYPE_DATETIME = 'datetime';
    const TYPE_FILE = 'file';
    const TYPE_COLOR = 'color';
    const TYPE_URL = 'url';
    const TYPE_EMAIL = 'email';
    const TYPE_SELECT = 'select';
    const TYPE_MULTISELECT = 'multiselect';

    // Entity type constants - Core entities
    const ENTITY_USER = 'user';
    const ENTITY_ORGANIZATION = 'organization';
    const ENTITY_COMMUNITY = 'community';

    // Entity type constants - Extended entities
    const ENTITY_PRODUCT = 'product';
    const ENTITY_CONTACT = 'contact';
    const ENTITY_CONTENT = 'content';
    const ENTITY_EVENT = 'event';
    const ENTITY_BOOKING = 'booking';
    const ENTITY_ORDER = 'order';
    const ENTITY_DEAL = 'deal';

    // Status constants
    const STATUS_DISABLED = 0;
    const STATUS_ACTIVE = 1;

    // Group constants - Core groups
    const GROUP_GENERAL = 'general';
    const GROUP_PROFILE = 'profile';
    const GROUP_PREFERENCES = 'preferences';
    const GROUP_CONTACT = 'contact';
    const GROUP_BILLING = 'billing';
    const GROUP_SECURITY = 'security';

    // Group constants - Extended groups
    const GROUP_SPECIFICATIONS = 'specifications';
    const GROUP_METADATA = 'metadata';
    const GROUP_SHIPPING = 'shipping';
    const GROUP_SALES = 'sales';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%variable}}';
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
                'actions' => ['insert', 'update', 'delete'],
                'ignoreAttributes' => ['updated_at', 'updated_by'],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['variable_key', 'entity_type', 'name'], 'required'],
            [['variable_key'], 'string', 'max' => 100],
            [['variable_key'], 'match', 'pattern' => '/^[a-z][a-z0-9_]*$/',
                'message' => T::t('Key must be lowercase with underscores')],
            [['variable_key'], 'unique', 'targetAttribute' => ['variable_key', 'entity_type'],
                'filter' => ['deleted_at' => null],
                'message' => T::t('This key already exists for this entity type.')],

            [['entity_type'], 'string', 'max' => 50],
            [['entity_type'], 'in', 'range' => array_keys(self::getEntityTypeOptions())],

            [['data_type'], 'string', 'max' => 20],
            [['data_type'], 'default', 'value' => self::TYPE_STRING],
            [['data_type'], 'in', 'range' => array_keys(self::getDataTypeOptions())],

            [['name'], 'string', 'max' => 255],
            [['description', 'default_value'], 'string'],
            [['placeholder'], 'string', 'max' => 255],

            [['options', 'validation_rules', 'ui_config', 'view_roles', 'edit_roles'], 'safe'],

            [['variable_group'], 'string', 'max' => 50],
            [['variable_group'], 'default', 'value' => self::GROUP_GENERAL],

            [['show_in_settings', 'show_in_admin', 'is_required', 'is_system', 'is_encrypted', 'status'], 'boolean'],
            [['show_in_settings', 'show_in_admin', 'status'], 'default', 'value' => 1],
            [['is_required', 'is_system', 'is_encrypted'], 'default', 'value' => 0],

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
            'id' => 'ID',
            'variable_key' => T::t('Variable Key'),
            'entity_type' => T::t('Entity Type'),
            'data_type' => T::t('Data Type'),
            'name' => T::t('Name'),
            'description' => T::t('Description'),
            'placeholder' => T::t('Placeholder'),
            'default_value' => T::t('Default Value'),
            'options' => T::t('Options'),
            'validation_rules' => T::t('Validation Rules'),
            'ui_config' => T::t('UI Configuration'),
            'variable_group' => T::t('Group'),
            'view_roles' => T::t('View Roles'),
            'edit_roles' => T::t('Edit Roles'),
            'show_in_settings' => T::t('Show in Settings'),
            'show_in_admin' => T::t('Show in Admin'),
            'is_required' => T::t('Required'),
            'is_system' => T::t('System'),
            'is_encrypted' => T::t('Encrypted'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'created_by' => T::t('Created By'),
            'updated_at' => T::t('Updated At'),
            'updated_by' => T::t('Updated By'),
            'deleted_at' => T::t('Deleted At'),
        ];
    }

    // =========================================================================
    // JSON Field Normalization
    // =========================================================================

    /**
     * Ensure JSON fields are strings after loading from database
     */
    public function afterFind()
    {
        parent::afterFind();
        $this->normalizeJsonFields();
    }

    /**
     * Normalize JSON fields to strings (in case they were stored as arrays)
     */
    protected function normalizeJsonFields()
    {
        $jsonFields = ['options', 'validation_rules', 'ui_config', 'view_roles', 'edit_roles'];
        foreach ($jsonFields as $field) {
            if (is_array($this->$field)) {
                $this->$field = Json::encode($this->$field);
            }
        }
    }

    // =========================================================================
    // Relationships
    // =========================================================================

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getValues()
    {
        return $this->hasMany(VariableValue::class, ['variable_id' => 'id']);
    }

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
    // Query Scopes
    // =========================================================================

    /**
     * Override find() to exclude soft-deleted records
     *
     * @return \yii\db\ActiveQuery
     */
    public static function find()
    {
        return parent::find()->andWhere(['{{%variable}}.deleted_at' => null]);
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
     * Find active variables only
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->andWhere(['{{%variable}}.status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find variables for a specific entity type
     *
     * @param string $entityType
     * @return \yii\db\ActiveQuery
     */
    public static function findForEntity($entityType)
    {
        return self::findActive()->andWhere(['{{%variable}}.entity_type' => $entityType]);
    }

    /**
     * Find variables that should appear in settings
     *
     * @param string $entityType
     * @return \yii\db\ActiveQuery
     */
    public static function findForSettings($entityType)
    {
        return self::findForEntity($entityType)
            ->andWhere(['{{%variable}}.show_in_settings' => 1])
            ->orderBy(['{{%variable}}.variable_group' => SORT_ASC, '{{%variable}}.sort_order' => SORT_ASC]);
    }

    /**
     * Find variable by key and entity type
     *
     * @param string $key
     * @param string $entityType
     * @return static|null
     */
    public static function findByKey($key, $entityType)
    {
        return self::findActive()
            ->andWhere(['{{%variable}}.variable_key' => $key, '{{%variable}}.entity_type' => $entityType])
            ->one();
    }

    // =========================================================================
    // Soft Delete
    // =========================================================================

    /**
     * Soft delete the variable
     *
     * @return bool
     */
    public function softDelete()
    {
        if ($this->is_system) {
            Yii::warning("Attempted to delete system variable: {$this->variable_key}");
            return false;
        }
        $this->deleted_at = time();
        return $this->save(false);
    }

    /**
     * Restore soft-deleted variable
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        return $this->save(false);
    }

    // =========================================================================
    // Options & Type Helpers
    // =========================================================================

    /**
     * Get available data types with labels
     *
     * @return array
     */
    public static function getDataTypeOptions()
    {
        return [
            self::TYPE_STRING => T::t('String'),
            self::TYPE_INTEGER => T::t('Integer'),
            self::TYPE_FLOAT => T::t('Float'),
            self::TYPE_BOOLEAN => T::t('Boolean'),
            self::TYPE_TEXT => T::t('Text (Multiline)'),
            self::TYPE_JSON => T::t('JSON'),
            self::TYPE_DATE => T::t('Date'),
            self::TYPE_DATETIME => T::t('Date & Time'),
            self::TYPE_FILE => T::t('File Reference'),
            self::TYPE_COLOR => T::t('Color'),
            self::TYPE_URL => T::t('URL'),
            self::TYPE_EMAIL => T::t('Email'),
            self::TYPE_SELECT => T::t('Dropdown Select'),
            self::TYPE_MULTISELECT => T::t('Multiple Select'),
        ];
    }

    /**
     * Get available entity types with labels
     *
     * @return array
     */
    public static function getEntityTypeOptions()
    {
        $types = [
            // Core entities
            self::ENTITY_USER => T::t('User'),
            self::ENTITY_ORGANIZATION => T::t('Organization'),
            self::ENTITY_COMMUNITY => T::t('Community'),
            // Extended entities
            self::ENTITY_PRODUCT => T::t('Product'),
            self::ENTITY_CONTACT => T::t('Contact'),
            self::ENTITY_CONTENT => T::t('Content'),
            self::ENTITY_EVENT => T::t('Event'),
            self::ENTITY_BOOKING => T::t('Booking'),
            self::ENTITY_ORDER => T::t('Order'),
            self::ENTITY_DEAL => T::t('Deal'),
        ];

        // Allow extending via params
        $extraTypes = Yii::$app->params['variables']['entityTypes'] ?? [];
        return array_merge($types, $extraTypes);
    }

    /**
     * Get available groups with labels
     *
     * @return array
     */
    public static function getGroupOptions()
    {
        $groups = [
            // Core groups
            self::GROUP_GENERAL => T::t('General'),
            self::GROUP_PROFILE => T::t('Profile'),
            self::GROUP_PREFERENCES => T::t('Preferences'),
            self::GROUP_CONTACT => T::t('Contact'),
            self::GROUP_BILLING => T::t('Billing'),
            self::GROUP_SECURITY => T::t('Security'),
            // Extended groups
            self::GROUP_SPECIFICATIONS => T::t('Specifications'),
            self::GROUP_METADATA => T::t('Metadata'),
            self::GROUP_SHIPPING => T::t('Shipping'),
            self::GROUP_SALES => T::t('Sales'),
        ];

        // Allow extending via params
        $extraGroups = Yii::$app->params['variables']['groups'] ?? [];
        if (!empty($extraGroups)) {
            $groups = array_merge($groups, $extraGroups);
        }

        return $groups;
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_DISABLED => T::t('Disabled'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $options = self::getStatusOptions();
        return $options[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get entity type label
     *
     * @return string
     */
    public function getEntityTypeLabel()
    {
        $options = self::getEntityTypeOptions();
        return $options[$this->entity_type] ?? $this->entity_type;
    }

    /**
     * Get data type label
     *
     * @return string
     */
    public function getDataTypeLabel()
    {
        $options = self::getDataTypeOptions();
        return $options[$this->data_type] ?? $this->data_type;
    }

    /**
     * Get group label
     *
     * @return string
     */
    public function getGroupLabel()
    {
        $options = self::getGroupOptions();
        return $options[$this->variable_group] ?? $this->variable_group;
    }

    /**
     * Get parsed options for select inputs
     *
     * @return array ['value' => 'label', ...]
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
            Yii::warning("Failed to decode options for variable {$this->variable_key}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if variable has predefined options
     *
     * @return bool
     */
    public function hasOptions()
    {
        return !empty($this->options);
    }

    /**
     * Get view roles as array
     *
     * @return array
     */
    public function getViewRolesArray()
    {
        return $this->decodeJsonArray($this->view_roles);
    }

    /**
     * Get edit roles as array
     *
     * @return array
     */
    public function getEditRolesArray()
    {
        return $this->decodeJsonArray($this->edit_roles);
    }

    /**
     * Get validation rules as array
     *
     * @return array
     */
    public function getValidationRulesArray()
    {
        return $this->decodeJsonArray($this->validation_rules);
    }

    /**
     * Get UI config as array
     *
     * @return array
     */
    public function getUiConfigArray()
    {
        if (empty($this->ui_config)) {
            return [];
        }
        try {
            return is_string($this->ui_config) ? Json::decode($this->ui_config) : $this->ui_config;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Decode JSON array field
     *
     * @param mixed $value
     * @return array
     */
    protected function decodeJsonArray($value)
    {
        if (empty($value)) {
            return [];
        }
        try {
            return is_string($value) ? Json::decode($value) : $value;
        } catch (\Exception $e) {
            return [];
        }
    }

    // =========================================================================
    // Permission Checks
    // =========================================================================

    /**
     * Check if user/role can view this variable
     *
     * @param string|null $role User role (null = check current user)
     * @return bool
     */
    public function canView($role = null)
    {
        $viewRoles = $this->getViewRolesArray();

        // Empty means everyone can view
        if (empty($viewRoles)) {
            return true;
        }

        if ($role === null) {
            $role = $this->getCurrentUserRole();
        }

        return $role !== null && in_array($role, $viewRoles);
    }

    /**
     * Check if user/role can edit this variable
     *
     * @param string|null $role User role (null = check current user)
     * @param bool $isOwner Whether user owns the entity
     * @return bool
     */
    public function canEdit($role = null, $isOwner = false)
    {
        $editRoles = $this->getEditRolesArray();

        // Empty means owner can edit (self)
        if (empty($editRoles)) {
            return $isOwner;
        }

        if ($role === null) {
            $role = $this->getCurrentUserRole();
        }

        return $role !== null && in_array($role, $editRoles);
    }

    /**
     * Get current user's primary role
     *
     * @return string|null
     */
    protected function getCurrentUserRole()
    {
        if (Yii::$app->user->isGuest) {
            return null;
        }

        $auth = Yii::$app->authManager;
        if ($auth === null) {
            return 'user';
        }

        $roles = $auth->getRolesByUser(Yii::$app->user->id);
        return empty($roles) ? 'user' : array_key_first($roles);
    }

    // =========================================================================
    // Value Casting
    // =========================================================================

    /**
     * Cast raw value to proper type based on data_type
     *
     * @param mixed $rawValue
     * @return mixed
     */
    public function castValue($rawValue)
    {
        if ($rawValue === null || $rawValue === '') {
            return $this->getTypedDefault();
        }

        switch ($this->data_type) {
            case self::TYPE_INTEGER:
                return (int) $rawValue;

            case self::TYPE_FLOAT:
                return (float) $rawValue;

            case self::TYPE_BOOLEAN:
                if (is_bool($rawValue)) {
                    return $rawValue;
                }
                return in_array(strtolower((string) $rawValue), ['1', 'true', 'yes', 'on'], true);

            case self::TYPE_JSON:
            case self::TYPE_MULTISELECT:
                if (is_array($rawValue)) {
                    return $rawValue;
                }
                if (is_string($rawValue)) {
                    try {
                        return Json::decode($rawValue);
                    } catch (\Exception $e) {
                        return [];
                    }
                }
                return [];

            case self::TYPE_DATE:
            case self::TYPE_DATETIME:
                // Return as-is (string format)
                return $rawValue;

            default:
                return (string) $rawValue;
        }
    }

    /**
     * Get default value with proper type
     *
     * @return mixed
     */
    public function getTypedDefault()
    {
        if ($this->default_value === null || $this->default_value === '') {
            // Return type-appropriate empty value
            switch ($this->data_type) {
                case self::TYPE_INTEGER:
                case self::TYPE_FLOAT:
                    return null;
                case self::TYPE_BOOLEAN:
                    return false;
                case self::TYPE_JSON:
                case self::TYPE_MULTISELECT:
                    return [];
                default:
                    return null;
            }
        }

        return $this->castValue($this->default_value);
    }

    /**
     * Encode value for storage
     *
     * @param mixed $value
     * @return string|null
     */
    public function encodeValue($value)
    {
        if ($value === null) {
            return null;
        }

        switch ($this->data_type) {
            case self::TYPE_BOOLEAN:
                return $value ? '1' : '0';

            case self::TYPE_JSON:
            case self::TYPE_MULTISELECT:
                return is_string($value) ? $value : Json::encode($value);

            case self::TYPE_INTEGER:
            case self::TYPE_FLOAT:
                return (string) $value;

            default:
                return (string) $value;
        }
    }
}
