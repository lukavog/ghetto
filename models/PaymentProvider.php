<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * PaymentProvider model for payment gateway configurations
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $provider
 * @property string $name
 * @property int $is_default
 * @property int $is_test_mode
 * @property string|null $config
 * @property string|null $supported_currencies
 * @property string|null $supported_methods
 * @property string|null $webhook_secret
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property PaymentTransaction[] $transactions
 */
class PaymentProvider extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_DISABLED = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Provider constants
     */
    const PROVIDER_STRIPE = 'stripe';
    const PROVIDER_PAYPAL = 'paypal';
    const PROVIDER_MANUAL = 'manual';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%payment_provider}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['provider', 'name'], 'required'],
            [['organization_id', 'is_default', 'is_test_mode', 'status', 'created_at', 'updated_at'], 'integer'],
            [['config', 'supported_currencies', 'supported_methods'], 'string'],
            [['name'], 'string', 'max' => 100],
            [['webhook_secret'], 'string', 'max' => 255],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['is_default', 'default', 'value' => 0],
            ['is_test_mode', 'default', 'value' => 1],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_DISABLED, self::STATUS_ACTIVE]],
            ['provider', 'in', 'range' => [self::PROVIDER_STRIPE, self::PROVIDER_PAYPAL, self::PROVIDER_MANUAL]],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'provider' => T::t('Provider'),
            'name' => T::t('Name'),
            'is_default' => T::t('Default'),
            'is_test_mode' => T::t('Test Mode'),
            'config' => T::t('Configuration'),
            'supported_currencies' => T::t('Supported Currencies'),
            'supported_methods' => T::t('Supported Methods'),
            'webhook_secret' => T::t('Webhook Secret'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * Gets query for [[Organization]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * Gets query for [[Transactions]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransactions()
    {
        return $this->hasMany(PaymentTransaction::class, ['provider_id' => 'id']);
    }

    /**
     * Find active providers
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Get default provider for organization (or platform)
     *
     * @param int|null $organizationId
     * @return static|null
     */
    public static function getDefault($organizationId = null)
    {
        // First try organization-specific default
        if ($organizationId) {
            $provider = static::findActive()
                ->andWhere(['organization_id' => $organizationId, 'is_default' => 1])
                ->one();
            if ($provider) {
                return $provider;
            }
        }

        // Fallback to platform-level default
        return static::findActive()
            ->andWhere(['organization_id' => null, 'is_default' => 1])
            ->one();
    }

    /**
     * Get available providers for organization (or platform)
     *
     * @param int|null $organizationId
     * @return static[]
     */
    public static function getAvailable($organizationId = null)
    {
        $query = static::findActive();

        if ($organizationId) {
            // Get org-specific + platform-level providers
            $query->andWhere([
                'or',
                ['organization_id' => $organizationId],
                ['organization_id' => null],
            ]);
        } else {
            // Only platform-level providers
            $query->andWhere(['organization_id' => null]);
        }

        return $query->orderBy(['is_default' => SORT_DESC, 'name' => SORT_ASC])->all();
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
            self::STATUS_DISABLED => T::t('Disabled'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get provider label
     *
     * @return string
     */
    public function getProviderLabel()
    {
        return self::getProviderLabels()[$this->provider] ?? T::t('Unknown');
    }

    /**
     * Get all provider labels
     *
     * @return array
     */
    public static function getProviderLabels()
    {
        return [
            self::PROVIDER_STRIPE => 'Stripe',
            self::PROVIDER_PAYPAL => 'PayPal',
            self::PROVIDER_MANUAL => T::t('Manual'),
        ];
    }

    /**
     * Get config as array
     *
     * @return array
     */
    public function getConfigArray()
    {
        if (empty($this->config)) {
            return [];
        }

        $decoded = Json::decode($this->config);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set config from array
     *
     * @param array $config
     */
    public function setConfigArray($config)
    {
        $this->config = Json::encode($config);
    }

    /**
     * Get config value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getConfigValue($key, $default = null)
    {
        $config = $this->getConfigArray();
        return $config[$key] ?? $default;
    }

    /**
     * Set config value
     *
     * @param string $key
     * @param mixed $value
     */
    public function setConfigValue($key, $value)
    {
        $config = $this->getConfigArray();
        $config[$key] = $value;
        $this->setConfigArray($config);
    }

    /**
     * Get encryption key from params
     *
     * @return string
     * @throws \RuntimeException If encryption key is not configured
     */
    protected static function getEncryptionKey()
    {
        $key = Yii::$app->params['encryptionKey'] ?? null;

        if (empty($key)) {
            throw new \RuntimeException(
                'ENCRYPTION_KEY is not configured. ' .
                'Add ENCRYPTION_KEY to your .env file. ' .
                'Generate with: php -r "echo bin2hex(random_bytes(32));"'
            );
        }

        return $key;
    }

    /**
     * Get API key (decrypted if needed)
     *
     * @param string $keyName
     * @return string|null
     */
    public function getApiKey($keyName)
    {
        $config = $this->getConfigArray();
        $key = $config[$keyName] ?? null;

        if ($key && strpos($key, 'encrypted:') === 0) {
            // Decrypt if encrypted
            try {
                return Yii::$app->security->decryptByKey(
                    base64_decode(substr($key, 10)),
                    self::getEncryptionKey()
                );
            } catch (\Exception $e) {
                Yii::error('Failed to decrypt API key: ' . $e->getMessage(), __METHOD__);
                return null;
            }
        }

        return $key;
    }

    /**
     * Set API key (encrypted)
     *
     * @param string $keyName
     * @param string $value
     */
    public function setApiKey($keyName, $value)
    {
        $encrypted = 'encrypted:' . base64_encode(
            Yii::$app->security->encryptByKey(
                $value,
                self::getEncryptionKey()
            )
        );

        $this->setConfigValue($keyName, $encrypted);
    }

    /**
     * Get supported currencies as array
     *
     * @return array
     */
    public function getSupportedCurrenciesArray()
    {
        if (empty($this->supported_currencies)) {
            return ['EUR', 'USD', 'GBP'];
        }

        $decoded = Json::decode($this->supported_currencies);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set supported currencies from array
     *
     * @param array $currencies
     */
    public function setSupportedCurrenciesArray($currencies)
    {
        $this->supported_currencies = Json::encode(array_values(array_filter($currencies)));
    }

    /**
     * Check if currency is supported
     *
     * @param string $currency
     * @return bool
     */
    public function supportsCurrency($currency)
    {
        return in_array(strtoupper($currency), $this->getSupportedCurrenciesArray());
    }

    /**
     * Get supported methods as array
     *
     * @return array
     */
    public function getSupportedMethodsArray()
    {
        if (empty($this->supported_methods)) {
            return ['card'];
        }

        $decoded = Json::decode($this->supported_methods);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set supported methods from array
     *
     * @param array $methods
     */
    public function setSupportedMethodsArray($methods)
    {
        $this->supported_methods = Json::encode(array_values(array_filter($methods)));
    }

    /**
     * Check if method is supported
     *
     * @param string $method
     * @return bool
     */
    public function supportsMethod($method)
    {
        return in_array(strtolower($method), $this->getSupportedMethodsArray());
    }

    /**
     * Check if this is the platform-level provider
     *
     * @return bool
     */
    public function isPlatformLevel()
    {
        return $this->organization_id === null;
    }

    /**
     * Set as default provider
     *
     * @return bool
     */
    public function setAsDefault()
    {
        // Remove default from other providers at same level
        static::updateAll(
            ['is_default' => 0],
            [
                'and',
                ['organization_id' => $this->organization_id],
                ['!=', 'id', $this->id],
            ]
        );

        $this->is_default = 1;
        return $this->save(false, ['is_default', 'updated_at']);
    }

    /**
     * Get mode label
     *
     * @return string
     */
    public function getModeLabel()
    {
        return $this->is_test_mode ? T::t('Test') : T::t('Live');
    }

    /**
     * Toggle test/live mode
     *
     * @return bool
     */
    public function toggleMode()
    {
        $this->is_test_mode = $this->is_test_mode ? 0 : 1;
        return $this->save(false, ['is_test_mode', 'updated_at']);
    }
}
