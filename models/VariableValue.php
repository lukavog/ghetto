<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use app\helpers\T;

/**
 * VariableValue model - Entity-specific variable values
 *
 * @property int $id
 * @property int $variable_id
 * @property string $entity_type
 * @property int $entity_id
 * @property string|null $value
 * @property int $created_at
 * @property int|null $created_by
 * @property int $updated_at
 * @property int|null $updated_by
 *
 * @property Variable $variable
 * @property User $createdByUser
 */
class VariableValue extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%variable_value}}';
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
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['variable_id', 'entity_type', 'entity_id'], 'required'],
            [['variable_id', 'entity_id', 'created_by', 'updated_by'], 'integer'],
            [['entity_type'], 'string', 'max' => 50],
            [['value'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['variable_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Variable::class, 'targetAttribute' => ['variable_id' => 'id']],
            // Unique constraint
            [['variable_id', 'entity_type', 'entity_id'], 'unique',
                'targetAttribute' => ['variable_id', 'entity_type', 'entity_id'],
                'message' => T::t('Value already exists for this variable and entity.')],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'variable_id' => T::t('Variable'),
            'entity_type' => T::t('Entity Type'),
            'entity_id' => T::t('Entity ID'),
            'value' => T::t('Value'),
            'created_at' => T::t('Created At'),
            'created_by' => T::t('Created By'),
            'updated_at' => T::t('Updated At'),
            'updated_by' => T::t('Updated By'),
        ];
    }

    // =========================================================================
    // Relationships
    // =========================================================================

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getVariable()
    {
        return $this->hasOne(Variable::class, ['id' => 'variable_id']);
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
    // Value Access
    // =========================================================================

    /**
     * Get value with proper type based on variable definition
     *
     * @return mixed
     */
    public function getTypedValue()
    {
        if (!$this->variable) {
            return $this->value;
        }

        $rawValue = $this->value;

        // Decrypt if needed
        if ($this->variable->is_encrypted && !empty($rawValue)) {
            $rawValue = $this->decrypt($rawValue);
        }

        return $this->variable->castValue($rawValue);
    }

    /**
     * Set value with proper encoding
     *
     * @param mixed $value
     */
    public function setTypedValue($value)
    {
        if (!$this->variable) {
            $this->value = $value;
            return;
        }

        $encodedValue = $this->variable->encodeValue($value);

        // Encrypt if needed
        if ($this->variable->is_encrypted && !empty($encodedValue)) {
            $encodedValue = $this->encrypt($encodedValue);
        }

        $this->value = $encodedValue;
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
            $encrypted = Yii::$app->security->encryptByKey($value, $this->getEncryptionKey());
            return base64_encode($encrypted);
        } catch (\Exception $e) {
            Yii::error("Encryption failed: " . $e->getMessage());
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

            $decrypted = Yii::$app->security->decryptByKey($decoded, $this->getEncryptionKey());
            return $decrypted !== false ? $decrypted : $value;
        } catch (\Exception $e) {
            Yii::warning("Decryption failed, returning raw value");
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
    // Static Helpers
    // =========================================================================

    /**
     * Get value record by variable, entity type, and entity ID
     *
     * @param int $variableId
     * @param string $entityType
     * @param int $entityId
     * @return static|null
     */
    public static function getValue($variableId, $entityType, $entityId)
    {
        return self::findOne([
            'variable_id' => $variableId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
    }

    /**
     * Get all values for an entity
     *
     * @param string $entityType
     * @param int $entityId
     * @return static[] Indexed by variable_id
     */
    public static function getForEntity($entityType, $entityId)
    {
        return self::find()
            ->with('variable')
            ->where(['entity_type' => $entityType, 'entity_id' => $entityId])
            ->indexBy('variable_id')
            ->all();
    }

    /**
     * Delete all values for an entity
     *
     * @param string $entityType
     * @param int $entityId
     * @return int Number of deleted records
     */
    public static function deleteForEntity($entityType, $entityId)
    {
        return self::deleteAll([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
    }

    /**
     * Delete all values for a variable
     *
     * @param int $variableId
     * @return int Number of deleted records
     */
    public static function deleteForVariable($variableId)
    {
        return self::deleteAll(['variable_id' => $variableId]);
    }
}
