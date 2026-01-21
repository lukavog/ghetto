<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * InvoicePayment model
 *
 * @property int $id
 * @property int $invoice_id
 * @property int|null $transaction_id
 * @property float $amount
 * @property string $currency
 * @property string $method
 * @property string|null $reference
 * @property string|null $notes
 * @property int $paid_at
 * @property int|null $recorded_by
 * @property int $created_at
 *
 * @property Invoice $invoice
 * @property PaymentTransaction $transaction
 * @property User $recordedBy
 */
class InvoicePayment extends ActiveRecord
{
    /**
     * Common payment methods
     */
    const METHOD_CARD = 'card';
    const METHOD_BANK_TRANSFER = 'bank_transfer';
    const METHOD_CASH = 'cash';
    const METHOD_CHECK = 'check';
    const METHOD_PAYPAL = 'paypal';
    const METHOD_OTHER = 'other';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%invoice_payment}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'updatedAtAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['invoice_id', 'amount', 'method', 'paid_at'], 'required'],
            [['invoice_id', 'transaction_id', 'paid_at', 'recorded_by', 'created_at'], 'integer'],
            [['amount'], 'number', 'min' => 0.01],
            [['currency'], 'string', 'max' => 3],
            [['method'], 'string', 'max' => 50],
            [['reference'], 'string', 'max' => 255],
            [['notes'], 'string'],
            [['currency'], 'default', 'value' => 'EUR'],
            [['invoice_id'], 'exist', 'skipOnError' => true, 'targetClass' => Invoice::class, 'targetAttribute' => ['invoice_id' => 'id']],
            [['transaction_id'], 'exist', 'skipOnError' => true, 'targetClass' => PaymentTransaction::class, 'targetAttribute' => ['transaction_id' => 'id']],
            [['recorded_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['recorded_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'invoice_id' => T::t('Invoice'),
            'transaction_id' => T::t('Transaction'),
            'amount' => T::t('Amount'),
            'currency' => T::t('Currency'),
            'method' => T::t('Method'),
            'reference' => T::t('Reference'),
            'notes' => T::t('Notes'),
            'paid_at' => T::t('Paid At'),
            'recorded_by' => T::t('Recorded By'),
            'created_at' => T::t('Created At'),
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getInvoice()
    {
        return $this->hasOne(Invoice::class, ['id' => 'invoice_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getTransaction()
    {
        return $this->hasOne(PaymentTransaction::class, ['id' => 'transaction_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getRecordedBy()
    {
        return $this->hasOne(User::class, ['id' => 'recorded_by']);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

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
     * Get method label
     *
     * @return string
     */
    public function getMethodLabel()
    {
        $methods = self::getMethodOptions();
        return $methods[$this->method] ?? $this->method;
    }

    /**
     * Get method options
     *
     * @return array
     */
    public static function getMethodOptions()
    {
        return [
            self::METHOD_CARD => T::t('Credit/Debit Card'),
            self::METHOD_BANK_TRANSFER => T::t('Bank Transfer'),
            self::METHOD_CASH => T::t('Cash'),
            self::METHOD_CHECK => T::t('Check'),
            self::METHOD_PAYPAL => T::t('PayPal'),
            self::METHOD_OTHER => T::t('Other'),
        ];
    }
}
