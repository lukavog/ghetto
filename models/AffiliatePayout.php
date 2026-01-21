<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * AffiliatePayout model
 *
 * Affiliate payout records.
 *
 * @property int $id
 * @property int $affiliate_id
 * @property float $amount
 * @property string $currency
 * @property string $payment_method
 * @property array|null $payment_details
 * @property string|null $transaction_id
 * @property string $status
 * @property int|null $processed_at
 * @property int|null $processed_by
 * @property string|null $notes
 * @property string|null $failure_reason
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Affiliate $affiliate
 * @property User $processedBy
 * @property AffiliateCommission[] $commissions
 */
class AffiliatePayout extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%affiliate_payout}}';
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
            [['affiliate_id', 'amount', 'payment_method'], 'required'],
            [['affiliate_id', 'processed_by'], 'integer'],
            [['processed_at', 'created_at', 'updated_at'], 'integer'],
            [['amount'], 'number', 'min' => 0.01],
            [['notes'], 'string'],
            [['payment_details'], 'safe'],
            [['currency'], 'string', 'max' => 3],
            [['currency'], 'default', 'value' => 'EUR'],
            [['payment_method'], 'string', 'max' => 50],
            [['transaction_id', 'failure_reason'], 'string', 'max' => 255],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_PENDING],
            [['affiliate_id'], 'exist', 'skipOnError' => true, 'targetClass' => Affiliate::class, 'targetAttribute' => ['affiliate_id' => 'id']],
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
            'amount' => T::t('Amount'),
            'currency' => T::t('Currency'),
            'payment_method' => T::t('Payment Method'),
            'payment_details' => T::t('Payment Details'),
            'transaction_id' => T::t('Transaction ID'),
            'status' => T::t('Status'),
            'processed_at' => T::t('Processed At'),
            'processed_by' => T::t('Processed By'),
            'notes' => T::t('Notes'),
            'failure_reason' => T::t('Failure Reason'),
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
    public function getProcessedBy()
    {
        return $this->hasOne(User::class, ['id' => 'processed_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCommissions()
    {
        return $this->hasMany(AffiliateCommission::class, ['payout_id' => 'id']);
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
     * Find pending payouts
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPending()
    {
        return self::find()->where(['status' => self::STATUS_PENDING]);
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
     * Check if payout is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if payout is processing
     *
     * @return bool
     */
    public function isProcessing()
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    /**
     * Check if payout is completed
     *
     * @return bool
     */
    public function isCompleted()
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if payout failed
     *
     * @return bool
     */
    public function isFailed()
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Start processing payout
     *
     * @param int|null $processedBy
     * @return bool
     */
    public function startProcessing($processedBy = null)
    {
        $this->status = self::STATUS_PROCESSING;
        $this->processed_by = $processedBy ?? Yii::$app->user->id;
        return $this->save(false);
    }

    /**
     * Complete payout
     *
     * @param string|null $transactionId
     * @return bool
     */
    public function complete($transactionId = null)
    {
        $this->status = self::STATUS_COMPLETED;
        $this->processed_at = time();
        $this->transaction_id = $transactionId;

        if ($this->save(false)) {
            // Mark all commissions as paid
            foreach ($this->commissions as $commission) {
                $commission->markPaid($this->id);
            }
            return true;
        }

        return false;
    }

    /**
     * Mark payout as failed
     *
     * @param string|null $reason
     * @return bool
     */
    public function fail($reason = null)
    {
        $this->status = self::STATUS_FAILED;
        $this->failure_reason = $reason;
        $this->processed_at = time();

        // Unlink commissions so they can be included in future payout
        AffiliateCommission::updateAll(
            ['payout_id' => null],
            ['payout_id' => $this->id]
        );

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
            self::STATUS_PROCESSING => 'bg-info',
            self::STATUS_COMPLETED => 'bg-success',
            self::STATUS_FAILED => 'bg-danger',
        ];
        return $classes[$this->status] ?? 'bg-secondary';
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
     * Get payment method label
     *
     * @return string
     */
    public function getPaymentMethodLabel()
    {
        $methods = Affiliate::getPaymentMethodOptions();
        return $methods[$this->payment_method] ?? $this->payment_method;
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
            self::STATUS_PROCESSING => T::t('Processing'),
            self::STATUS_COMPLETED => T::t('Completed'),
            self::STATUS_FAILED => T::t('Failed'),
        ];
    }

    /**
     * Create payout for affiliate
     *
     * @param int $affiliateId
     * @param string $paymentMethod
     * @param array $options
     * @return static|null
     */
    public static function createForAffiliate($affiliateId, $paymentMethod, $options = [])
    {
        $affiliate = Affiliate::findOne($affiliateId);
        if (!$affiliate || !$affiliate->canRequestPayout()) {
            return null;
        }

        // Get approved, unpaid commissions
        $commissions = AffiliateCommission::findByAffiliate($affiliateId)
            ->andWhere(['status' => AffiliateCommission::STATUS_APPROVED])
            ->andWhere(['payout_id' => null])
            ->all();

        if (empty($commissions)) {
            return null;
        }

        $totalAmount = array_sum(array_map(fn($c) => $c->commission_amount, $commissions));

        $payout = new self();
        $payout->affiliate_id = $affiliateId;
        $payout->amount = $totalAmount;
        $payout->payment_method = $paymentMethod;
        $payout->payment_details = $affiliate->payment_details;

        if (isset($options['notes'])) {
            $payout->notes = $options['notes'];
        }

        if ($payout->save()) {
            // Link commissions to payout
            AffiliateCommission::updateAll(
                ['payout_id' => $payout->id],
                ['id' => array_map(fn($c) => $c->id, $commissions)]
            );

            return $payout;
        }

        return null;
    }
}
