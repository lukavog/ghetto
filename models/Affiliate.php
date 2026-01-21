<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * Affiliate model
 *
 * Affiliate/referral accounts for tracking referrals and commissions.
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int $user_id
 * @property string $code
 * @property string $status
 * @property float $commission_rate
 * @property string $commission_type
 * @property float|null $fixed_amount
 * @property int $cookie_days
 * @property string|null $payment_method
 * @property array|null $payment_details
 * @property float $minimum_payout
 * @property int $total_clicks
 * @property int $total_conversions
 * @property float $total_earned
 * @property float $total_paid
 * @property float $pending_balance
 * @property int|null $approved_at
 * @property int|null $approved_by
 * @property string|null $notes
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $user
 * @property User $approvedBy
 * @property AffiliateClick[] $clicks
 * @property AffiliateCommission[] $commissions
 * @property AffiliatePayout[] $payouts
 */
class Affiliate extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_ACTIVE = 'active';
    const STATUS_SUSPENDED = 'suspended';
    const STATUS_TERMINATED = 'terminated';

    /**
     * Commission type constants
     */
    const TYPE_PERCENTAGE = 'percentage';
    const TYPE_FIXED = 'fixed';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%affiliate}}';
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
            [['user_id', 'code'], 'required'],
            [['organization_id', 'user_id', 'cookie_days', 'total_clicks', 'total_conversions', 'approved_by'], 'integer'],
            [['approved_at', 'created_at', 'updated_at'], 'integer'],
            [['commission_rate', 'fixed_amount', 'minimum_payout', 'total_earned', 'total_paid', 'pending_balance'], 'number'],
            [['commission_rate'], 'default', 'value' => 10.00],
            [['minimum_payout'], 'default', 'value' => 50.00],
            [['cookie_days'], 'default', 'value' => 30],
            [['total_clicks', 'total_conversions'], 'default', 'value' => 0],
            [['total_earned', 'total_paid', 'pending_balance'], 'default', 'value' => 0.00],
            [['notes'], 'string'],
            [['payment_details'], 'safe'],
            [['code'], 'string', 'max' => 50],
            [['code'], 'unique'],
            [['code'], 'match', 'pattern' => '/^[a-zA-Z0-9_-]+$/'],
            [['payment_method'], 'string', 'max' => 50],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_PENDING],
            [['commission_type'], 'in', 'range' => array_keys(self::getCommissionTypeOptions())],
            [['commission_type'], 'default', 'value' => self::TYPE_PERCENTAGE],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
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
            'organization_id' => T::t('Organization'),
            'user_id' => T::t('User'),
            'code' => T::t('Referral Code'),
            'status' => T::t('Status'),
            'commission_rate' => T::t('Commission Rate'),
            'commission_type' => T::t('Commission Type'),
            'fixed_amount' => T::t('Fixed Amount'),
            'cookie_days' => T::t('Cookie Duration'),
            'payment_method' => T::t('Payment Method'),
            'payment_details' => T::t('Payment Details'),
            'minimum_payout' => T::t('Minimum Payout'),
            'total_clicks' => T::t('Total Clicks'),
            'total_conversions' => T::t('Total Conversions'),
            'total_earned' => T::t('Total Earned'),
            'total_paid' => T::t('Total Paid'),
            'pending_balance' => T::t('Pending Balance'),
            'approved_at' => T::t('Approved At'),
            'approved_by' => T::t('Approved By'),
            'notes' => T::t('Notes'),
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
    public function getApprovedBy()
    {
        return $this->hasOne(User::class, ['id' => 'approved_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getClicks()
    {
        return $this->hasMany(AffiliateClick::class, ['affiliate_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCommissions()
    {
        return $this->hasMany(AffiliateCommission::class, ['affiliate_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPayouts()
    {
        return $this->hasMany(AffiliatePayout::class, ['affiliate_id' => 'id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active affiliates
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find pending affiliates
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPending()
    {
        return self::find()->where(['status' => self::STATUS_PENDING]);
    }

    /**
     * Find by code
     *
     * @param string $code
     * @return static|null
     */
    public static function findByCode($code)
    {
        return self::findActive()->andWhere(['code' => $code])->one();
    }

    /**
     * Find by user
     *
     * @param int $userId
     * @return static|null
     */
    public static function findByUser($userId)
    {
        return self::find()->where(['user_id' => $userId])->one();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if affiliate is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if affiliate is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if affiliate is suspended
     *
     * @return bool
     */
    public function isSuspended()
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    /**
     * Check if affiliate is terminated
     *
     * @return bool
     */
    public function isTerminated()
    {
        return $this->status === self::STATUS_TERMINATED;
    }

    /**
     * Get referral URL
     *
     * @param string|null $landingPage
     * @return string
     */
    public function getReferralUrl($landingPage = null)
    {
        $baseUrl = $landingPage ?: Yii::$app->request->hostInfo;
        $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
        return $baseUrl . $separator . 'ref=' . $this->code;
    }

    /**
     * Calculate commission for amount
     *
     * @param float $amount
     * @return float
     */
    public function calculateCommission($amount)
    {
        if ($this->commission_type === self::TYPE_FIXED) {
            return $this->fixed_amount ?: 0;
        }
        return $amount * ($this->commission_rate / 100);
    }

    /**
     * Get available balance for payout
     *
     * @return float
     */
    public function getAvailableBalance()
    {
        return $this->getCommissions()
            ->andWhere(['status' => AffiliateCommission::STATUS_APPROVED])
            ->andWhere(['payout_id' => null])
            ->sum('commission_amount') ?: 0;
    }

    /**
     * Check if payout is possible
     *
     * @return bool
     */
    public function canRequestPayout()
    {
        if (!$this->isActive()) {
            return false;
        }

        return $this->getAvailableBalance() >= $this->minimum_payout;
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? $this->status;
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_PENDING => 'bg-warning',
            self::STATUS_ACTIVE => 'bg-success',
            self::STATUS_SUSPENDED => 'bg-danger',
            self::STATUS_TERMINATED => 'bg-dark',
        ];
        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get commission type label
     *
     * @return string
     */
    public function getCommissionTypeLabel()
    {
        $types = self::getCommissionTypeOptions();
        return $types[$this->commission_type] ?? $this->commission_type;
    }

    /**
     * Get formatted commission rate
     *
     * @return string
     */
    public function getFormattedCommissionRate()
    {
        if ($this->commission_type === self::TYPE_FIXED) {
            return Yii::$app->formatter->asCurrency($this->fixed_amount, 'EUR');
        }
        return $this->commission_rate . '%';
    }

    /**
     * Get conversion rate
     *
     * @return float
     */
    public function getConversionRate()
    {
        if ($this->total_clicks === 0) {
            return 0;
        }
        return round(($this->total_conversions / $this->total_clicks) * 100, 2);
    }

    /**
     * Approve affiliate
     *
     * @param int|null $approvedBy
     * @return bool
     */
    public function approve($approvedBy = null)
    {
        $this->status = self::STATUS_ACTIVE;
        $this->approved_at = time();
        $this->approved_by = $approvedBy ?? Yii::$app->user->id;
        return $this->save(false);
    }

    /**
     * Suspend affiliate
     *
     * @return bool
     */
    public function suspend()
    {
        $this->status = self::STATUS_SUSPENDED;
        return $this->save(false);
    }

    /**
     * Reactivate affiliate
     *
     * @return bool
     */
    public function reactivate()
    {
        $this->status = self::STATUS_ACTIVE;
        return $this->save(false);
    }

    /**
     * Terminate affiliate
     *
     * @return bool
     */
    public function terminate()
    {
        $this->status = self::STATUS_TERMINATED;
        return $this->save(false);
    }

    /**
     * Record click
     *
     * @param array $data
     * @return AffiliateClick|null
     */
    public function recordClick($data = [])
    {
        $click = new AffiliateClick();
        $click->affiliate_id = $this->id;
        $click->landing_page = $data['landing_page'] ?? Yii::$app->request->absoluteUrl;
        $click->referrer = $data['referrer'] ?? Yii::$app->request->referrer;
        $click->ip_address = $data['ip_address'] ?? Yii::$app->request->userIP;
        $click->user_agent = $data['user_agent'] ?? Yii::$app->request->userAgent;
        $click->country = $data['country'] ?? null;

        if ($click->save()) {
            $this->updateCounters(['total_clicks' => 1]);
            return $click;
        }

        return null;
    }

    /**
     * Record conversion
     *
     * @param string $type order, subscription, signup
     * @param int $conversionId
     * @param float $amount
     * @param int|null $clickId
     * @return AffiliateCommission|null
     */
    public function recordConversion($type, $conversionId, $amount, $clickId = null)
    {
        $commission = new AffiliateCommission();
        $commission->affiliate_id = $this->id;
        $commission->click_id = $clickId;
        $commission->order_amount = $amount;
        $commission->commission_rate = $this->commission_rate;
        $commission->commission_amount = $this->calculateCommission($amount);
        $commission->description = ucfirst($type) . ' #' . $conversionId;

        if ($type === 'order') {
            $commission->order_id = $conversionId;
        } elseif ($type === 'subscription') {
            $commission->subscription_id = $conversionId;
        }

        if ($commission->save()) {
            // Update click as converted
            if ($clickId) {
                AffiliateClick::updateAll([
                    'converted' => 1,
                    'conversion_type' => $type,
                    'conversion_id' => $conversionId,
                    'converted_at' => time(),
                ], ['id' => $clickId]);
            }

            // Update affiliate stats
            $this->updateCounters([
                'total_conversions' => 1,
                'pending_balance' => $commission->commission_amount,
            ]);

            return $commission;
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_SUSPENDED => T::t('Suspended'),
            self::STATUS_TERMINATED => T::t('Terminated'),
        ];
    }

    /**
     * Get commission type options
     *
     * @return array
     */
    public static function getCommissionTypeOptions()
    {
        return [
            self::TYPE_PERCENTAGE => T::t('Percentage'),
            self::TYPE_FIXED => T::t('Fixed Amount'),
        ];
    }

    /**
     * Get payment method options
     *
     * @return array
     */
    public static function getPaymentMethodOptions()
    {
        return [
            'paypal' => T::t('PayPal'),
            'bank_transfer' => T::t('Bank Transfer'),
            'stripe' => T::t('Stripe'),
        ];
    }

    /**
     * Generate unique code
     *
     * @param int $length
     * @return string
     */
    public static function generateCode($length = 8)
    {
        do {
            $code = strtoupper(Yii::$app->security->generateRandomString($length));
            $code = preg_replace('/[^A-Z0-9]/', '', $code);
        } while (self::find()->where(['code' => $code])->exists());

        return $code;
    }

    /**
     * Create affiliate for user
     *
     * @param int $userId
     * @param array $options
     * @return static|null
     */
    public static function createForUser($userId, $options = [])
    {
        // Check if user already has affiliate account
        if (self::findByUser($userId)) {
            return null;
        }

        $affiliate = new self();
        $affiliate->user_id = $userId;
        $affiliate->code = $options['code'] ?? self::generateCode();
        $affiliate->commission_rate = $options['commission_rate'] ?? 10.00;
        $affiliate->commission_type = $options['commission_type'] ?? self::TYPE_PERCENTAGE;

        if (isset($options['organization_id'])) {
            $affiliate->organization_id = $options['organization_id'];
        }
        if (isset($options['auto_approve']) && $options['auto_approve']) {
            $affiliate->status = self::STATUS_ACTIVE;
            $affiliate->approved_at = time();
        }

        return $affiliate->save() ? $affiliate : null;
    }
}
