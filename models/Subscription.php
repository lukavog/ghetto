<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * Subscription model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int $user_id
 * @property int|null $product_id
 * @property string $plan_name
 * @property string|null $external_id
 * @property string|null $external_customer_id
 * @property float $amount
 * @property string $currency
 * @property string $interval
 * @property int $interval_count
 * @property int|null $trial_ends_at
 * @property string $status
 * @property int $cancel_at_period_end
 * @property int|null $canceled_at
 * @property string|null $cancel_reason
 * @property int|null $current_period_start
 * @property int|null $current_period_end
 * @property int|null $billing_cycle_anchor
 * @property string|null $metadata
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $user
 * @property Product $product
 * @property Invoice[] $invoices
 */
class Subscription extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_TRIALING = 'trialing';
    const STATUS_ACTIVE = 'active';
    const STATUS_PAST_DUE = 'past_due';
    const STATUS_CANCELED = 'canceled';
    const STATUS_UNPAID = 'unpaid';
    const STATUS_PAUSED = 'paused';

    /**
     * Interval constants
     */
    const INTERVAL_DAY = 'day';
    const INTERVAL_WEEK = 'week';
    const INTERVAL_MONTH = 'month';
    const INTERVAL_YEAR = 'year';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%subscription}}';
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
            [['user_id', 'plan_name', 'amount'], 'required'],
            [['organization_id', 'user_id', 'product_id', 'interval_count', 'cancel_at_period_end'], 'integer'],
            [['trial_ends_at', 'canceled_at', 'current_period_start', 'current_period_end', 'billing_cycle_anchor'], 'integer'],
            [['created_at', 'updated_at'], 'integer'],
            [['amount'], 'number', 'min' => 0],
            [['plan_name', 'external_id', 'external_customer_id'], 'string', 'max' => 255],
            [['currency'], 'string', 'max' => 3],
            [['cancel_reason'], 'string', 'max' => 500],
            [['metadata'], 'safe'],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['interval'], 'in', 'range' => array_keys(self::getIntervalOptions())],
            [['external_id'], 'unique'],
            [['status'], 'default', 'value' => self::STATUS_TRIALING],
            [['interval'], 'default', 'value' => self::INTERVAL_MONTH],
            [['interval_count'], 'default', 'value' => 1],
            [['currency'], 'default', 'value' => 'EUR'],
            [['cancel_at_period_end'], 'default', 'value' => 0],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => Product::class, 'targetAttribute' => ['product_id' => 'id']],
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
            'user_id' => T::t('User'),
            'product_id' => T::t('Product'),
            'plan_name' => T::t('Plan'),
            'external_id' => T::t('External ID'),
            'external_customer_id' => T::t('Customer ID'),
            'amount' => T::t('Amount'),
            'currency' => T::t('Currency'),
            'interval' => T::t('Interval'),
            'interval_count' => T::t('Interval Count'),
            'trial_ends_at' => T::t('Trial Ends'),
            'status' => T::t('Status'),
            'cancel_at_period_end' => T::t('Cancel at Period End'),
            'canceled_at' => T::t('Canceled At'),
            'cancel_reason' => T::t('Cancel Reason'),
            'current_period_start' => T::t('Period Start'),
            'current_period_end' => T::t('Period End'),
            'billing_cycle_anchor' => T::t('Billing Anchor'),
            'metadata' => T::t('Metadata'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getInvoices()
    {
        return $this->hasMany(Invoice::class, ['subscription_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active subscriptions
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => [self::STATUS_ACTIVE, self::STATUS_TRIALING]]);
    }

    /**
     * Find by external ID
     *
     * @param string $externalId
     * @return static|null
     */
    public static function findByExternalId($externalId)
    {
        return self::find()->where(['external_id' => $externalId])->one();
    }

    /**
     * Find user subscriptions
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findByUser($userId)
    {
        return self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find expiring subscriptions
     *
     * @param int $withinDays
     * @return \yii\db\ActiveQuery
     */
    public static function findExpiring($withinDays = 7)
    {
        $threshold = time() + ($withinDays * 86400);
        return self::findActive()
            ->andWhere(['<=', 'current_period_end', $threshold]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if active
     *
     * @return bool
     */
    public function isActive()
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_TRIALING]);
    }

    /**
     * Check if trialing
     *
     * @return bool
     */
    public function isTrialing()
    {
        return $this->status === self::STATUS_TRIALING;
    }

    /**
     * Check if canceled
     *
     * @return bool
     */
    public function isCanceled()
    {
        return $this->status === self::STATUS_CANCELED;
    }

    /**
     * Check if past due
     *
     * @return bool
     */
    public function isPastDue()
    {
        return $this->status === self::STATUS_PAST_DUE;
    }

    /**
     * Check if trial has ended
     *
     * @return bool
     */
    public function hasTrialEnded()
    {
        return $this->trial_ends_at && time() > $this->trial_ends_at;
    }

    /**
     * Get remaining trial days
     *
     * @return int
     */
    public function getRemainingTrialDays()
    {
        if (!$this->trial_ends_at || !$this->isTrialing()) {
            return 0;
        }

        $remaining = $this->trial_ends_at - time();
        return max(0, (int) ceil($remaining / 86400));
    }

    /**
     * Get days until renewal
     *
     * @return int|null
     */
    public function getDaysUntilRenewal()
    {
        if (!$this->current_period_end || !$this->isActive()) {
            return null;
        }

        $remaining = $this->current_period_end - time();
        return max(0, (int) ceil($remaining / 86400));
    }

    /**
     * Get formatted amount
     *
     * @return string
     */
    public function getFormattedAmount()
    {
        return Yii::$app->formatter->asCurrency($this->amount, $this->currency);
    }

    /**
     * Get billing description
     *
     * @return string
     */
    public function getBillingDescription()
    {
        $amount = $this->getFormattedAmount();
        $interval = $this->getIntervalLabel();

        if ($this->interval_count > 1) {
            return strtr(T::t('{amount} every {count} {interval}'), [
                '{amount}' => $amount,
                '{count}' => $this->interval_count,
                '{interval}' => $interval,
            ]);
        }

        return strtr(T::t('{amount} per {interval}'), [
            '{amount}' => $amount,
            '{interval}' => $interval,
        ]);
    }

    /**
     * Get metadata array
     *
     * @return array
     */
    public function getMetadataArray()
    {
        if (empty($this->metadata)) {
            return [];
        }

        if (is_string($this->metadata)) {
            $decoded = Json::decode($this->metadata);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->metadata) ? $this->metadata : [];
    }

    /**
     * Set metadata array
     *
     * @param array $metadata
     */
    public function setMetadataArray($metadata)
    {
        $this->metadata = is_array($metadata) ? Json::encode($metadata) : null;
    }

    /**
     * Cancel subscription
     *
     * @param bool $atPeriodEnd
     * @param string|null $reason
     * @return bool
     */
    public function cancel($atPeriodEnd = true, $reason = null)
    {
        if ($atPeriodEnd) {
            $this->cancel_at_period_end = 1;
            $this->cancel_reason = $reason;
            return $this->save(false, ['cancel_at_period_end', 'cancel_reason', 'updated_at']);
        }

        $this->status = self::STATUS_CANCELED;
        $this->canceled_at = time();
        $this->cancel_reason = $reason;
        return $this->save(false, ['status', 'canceled_at', 'cancel_reason', 'updated_at']);
    }

    /**
     * Resume subscription
     *
     * @return bool
     */
    public function resume()
    {
        if ($this->status !== self::STATUS_CANCELED || !$this->cancel_at_period_end) {
            return false;
        }

        $this->cancel_at_period_end = 0;
        $this->cancel_reason = null;
        return $this->save(false, ['cancel_at_period_end', 'cancel_reason', 'updated_at']);
    }

    /**
     * Pause subscription
     *
     * @return bool
     */
    public function pause()
    {
        if (!$this->isActive()) {
            return false;
        }

        $this->status = self::STATUS_PAUSED;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Unpause subscription
     *
     * @return bool
     */
    public function unpause()
    {
        if ($this->status !== self::STATUS_PAUSED) {
            return false;
        }

        $this->status = self::STATUS_ACTIVE;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Update from webhook
     *
     * @param array $data
     * @return bool
     */
    public function updateFromWebhook($data)
    {
        if (isset($data['status'])) {
            $this->status = $data['status'];
        }
        if (isset($data['current_period_start'])) {
            $this->current_period_start = $data['current_period_start'];
        }
        if (isset($data['current_period_end'])) {
            $this->current_period_end = $data['current_period_end'];
        }
        if (isset($data['cancel_at_period_end'])) {
            $this->cancel_at_period_end = $data['cancel_at_period_end'] ? 1 : 0;
        }
        if (isset($data['canceled_at'])) {
            $this->canceled_at = $data['canceled_at'];
        }

        return $this->save(false);
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get interval label
     *
     * @return string
     */
    public function getIntervalLabel()
    {
        $intervals = self::getIntervalOptions();
        return $intervals[$this->interval] ?? $this->interval;
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_TRIALING => 'bg-info',
            self::STATUS_ACTIVE => 'bg-success',
            self::STATUS_PAST_DUE => 'bg-warning',
            self::STATUS_CANCELED => 'bg-secondary',
            self::STATUS_UNPAID => 'bg-danger',
            self::STATUS_PAUSED => 'bg-secondary',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_TRIALING => T::t('Trialing'),
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_PAST_DUE => T::t('Past Due'),
            self::STATUS_CANCELED => T::t('Canceled'),
            self::STATUS_UNPAID => T::t('Unpaid'),
            self::STATUS_PAUSED => T::t('Paused'),
        ];
    }

    /**
     * Get interval options
     *
     * @return array
     */
    public static function getIntervalOptions()
    {
        return [
            self::INTERVAL_DAY => T::t('Day'),
            self::INTERVAL_WEEK => T::t('Week'),
            self::INTERVAL_MONTH => T::t('Month'),
            self::INTERVAL_YEAR => T::t('Year'),
        ];
    }
}
