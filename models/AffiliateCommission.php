<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * AffiliateCommission model
 *
 * Earned commissions from referral conversions.
 *
 * @property int $id
 * @property int $affiliate_id
 * @property int|null $click_id
 * @property int|null $order_id
 * @property int|null $subscription_id
 * @property string|null $description
 * @property float $order_amount
 * @property float $commission_rate
 * @property float $commission_amount
 * @property string $currency
 * @property string $status
 * @property int|null $approved_at
 * @property int|null $approved_by
 * @property string|null $rejection_reason
 * @property int|null $payout_id
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Affiliate $affiliate
 * @property AffiliateClick $click
 * @property ShopOrder $order
 * @property Subscription $subscription
 * @property User $approvedBy
 * @property AffiliatePayout $payout
 */
class AffiliateCommission extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_PAID = 'paid';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%affiliate_commission}}';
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
            [['affiliate_id', 'order_amount', 'commission_rate', 'commission_amount'], 'required'],
            [['affiliate_id', 'click_id', 'order_id', 'subscription_id', 'approved_by', 'payout_id'], 'integer'],
            [['approved_at', 'created_at', 'updated_at'], 'integer'],
            [['order_amount', 'commission_rate', 'commission_amount'], 'number'],
            [['description', 'rejection_reason'], 'string', 'max' => 255],
            [['currency'], 'string', 'max' => 3],
            [['currency'], 'default', 'value' => 'EUR'],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_PENDING],
            [['affiliate_id'], 'exist', 'skipOnError' => true, 'targetClass' => Affiliate::class, 'targetAttribute' => ['affiliate_id' => 'id']],
            [['click_id'], 'exist', 'skipOnError' => true, 'targetClass' => AffiliateClick::class, 'targetAttribute' => ['click_id' => 'id']],
            [['order_id'], 'exist', 'skipOnError' => true, 'targetClass' => ShopOrder::class, 'targetAttribute' => ['order_id' => 'id']],
            [['subscription_id'], 'exist', 'skipOnError' => true, 'targetClass' => Subscription::class, 'targetAttribute' => ['subscription_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'affiliate_id' => T::t('Affiliate'),
            'click_id' => T::t('Click'),
            'order_id' => T::t('Order'),
            'subscription_id' => T::t('Subscription'),
            'description' => T::t('Description'),
            'order_amount' => T::t('Order Amount'),
            'commission_rate' => T::t('Commission Rate'),
            'commission_amount' => T::t('Commission Amount'),
            'currency' => T::t('Currency'),
            'status' => T::t('Status'),
            'approved_at' => T::t('Approved At'),
            'approved_by' => T::t('Approved By'),
            'rejection_reason' => T::t('Rejection Reason'),
            'payout_id' => T::t('Payout'),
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
    public function getAffiliate()
    {
        return $this->hasOne(Affiliate::class, ['id' => 'affiliate_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getClick()
    {
        return $this->hasOne(AffiliateClick::class, ['id' => 'click_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getOrder()
    {
        return $this->hasOne(ShopOrder::class, ['id' => 'order_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSubscription()
    {
        return $this->hasOne(Subscription::class, ['id' => 'subscription_id']);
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
    public function getPayout()
    {
        return $this->hasOne(AffiliatePayout::class, ['id' => 'payout_id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find by affiliate
     *
     * @param int $affiliateId
     * @return \yii\db\ActiveQuery
     */
    public static function findByAffiliate($affiliateId)
    {
        return self::find()
            ->where(['affiliate_id' => $affiliateId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find pending commissions
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPending()
    {
        return self::find()->where(['status' => self::STATUS_PENDING]);
    }

    /**
     * Find approved commissions
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findApproved()
    {
        return self::find()->where(['status' => self::STATUS_APPROVED]);
    }

    /**
     * Find unpaid commissions (approved but not in payout)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findUnpaid()
    {
        return self::findApproved()->andWhere(['payout_id' => null]);
    }

    /**
     * Find by status
     *
     * @param string $status
     * @return \yii\db\ActiveQuery
     */
    public static function findByStatus($status)
    {
        return self::find()->where(['status' => $status]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if commission is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if commission is approved
     *
     * @return bool
     */
    public function isApproved()
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Check if commission is rejected
     *
     * @return bool
     */
    public function isRejected()
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Check if commission is paid
     *
     * @return bool
     */
    public function isPaid()
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Approve commission
     *
     * @param int|null $approvedBy
     * @return bool
     */
    public function approve($approvedBy = null)
    {
        $this->status = self::STATUS_APPROVED;
        $this->approved_at = time();
        $this->approved_by = $approvedBy ?? Yii::$app->user->id;

        if ($this->save(false)) {
            $affiliate = $this->affiliate;
            $affiliate->updateCounters([
                'total_earned' => $this->commission_amount,
                'pending_balance' => -$this->commission_amount,
            ]);
            return true;
        }

        return false;
    }

    /**
     * Reject commission
     *
     * @param string|null $reason
     * @param int|null $rejectedBy
     * @return bool
     */
    public function reject($reason = null, $rejectedBy = null)
    {
        $wasPending = $this->isPending();

        $this->status = self::STATUS_REJECTED;
        $this->rejection_reason = $reason;
        $this->approved_at = time();
        $this->approved_by = $rejectedBy ?? Yii::$app->user->id;

        if ($this->save(false)) {
            if ($wasPending) {
                $this->affiliate->updateCounters([
                    'pending_balance' => -$this->commission_amount,
                ]);
            }
            return true;
        }

        return false;
    }

    /**
     * Mark as paid
     *
     * @param int $payoutId
     * @return bool
     */
    public function markPaid($payoutId)
    {
        $this->status = self::STATUS_PAID;
        $this->payout_id = $payoutId;

        if ($this->save(false)) {
            $this->affiliate->updateCounters([
                'total_paid' => $this->commission_amount,
            ]);
            return true;
        }

        return false;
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
            self::STATUS_APPROVED => 'bg-success',
            self::STATUS_REJECTED => 'bg-danger',
            self::STATUS_PAID => 'bg-primary',
        ];
        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get formatted commission amount
     *
     * @return string
     */
    public function getFormattedAmount()
    {
        return Yii::$app->formatter->asCurrency($this->commission_amount, $this->currency);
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
            self::STATUS_APPROVED => T::t('Approved'),
            self::STATUS_REJECTED => T::t('Rejected'),
            self::STATUS_PAID => T::t('Paid'),
        ];
    }
}
