<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * InvoiceItem model
 *
 * @property int $id
 * @property int $invoice_id
 * @property int|null $product_id
 * @property string $description
 * @property float $quantity
 * @property string|null $unit
 * @property float $unit_price
 * @property float $discount
 * @property float|null $tax_rate
 * @property float $tax_amount
 * @property float $subtotal
 * @property float $total
 * @property int $sort_order
 * @property int $created_at
 *
 * @property Invoice $invoice
 * @property Product $product
 */
class InvoiceItem extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%invoice_item}}';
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
            [['invoice_id', 'description', 'quantity', 'unit_price', 'subtotal', 'total'], 'required'],
            [['invoice_id', 'product_id', 'sort_order', 'created_at'], 'integer'],
            [['quantity', 'unit_price', 'discount', 'tax_rate', 'tax_amount', 'subtotal', 'total'], 'number'],
            [['description'], 'string', 'max' => 500],
            [['unit'], 'string', 'max' => 20],
            [['discount', 'tax_amount', 'sort_order'], 'default', 'value' => 0],
            [['quantity'], 'default', 'value' => 1],
            [['invoice_id'], 'exist', 'skipOnError' => true, 'targetClass' => Invoice::class, 'targetAttribute' => ['invoice_id' => 'id']],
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
            'invoice_id' => T::t('Invoice'),
            'product_id' => T::t('Product'),
            'description' => T::t('Description'),
            'quantity' => T::t('Quantity'),
            'unit' => T::t('Unit'),
            'unit_price' => T::t('Unit Price'),
            'discount' => T::t('Discount'),
            'tax_rate' => T::t('Tax Rate'),
            'tax_amount' => T::t('Tax'),
            'subtotal' => T::t('Subtotal'),
            'total' => T::t('Total'),
            'sort_order' => T::t('Sort Order'),
            'created_at' => T::t('Created At'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // Recalculate invoice totals
        if ($this->invoice) {
            $this->invoice->recalculateTotals();
        }
    }

    /**
     * {@inheritdoc}
     */
    public function afterDelete()
    {
        parent::afterDelete();

        // Recalculate invoice totals
        if ($this->invoice) {
            $this->invoice->recalculateTotals();
        }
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
    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Calculate totals before save
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            $this->calculateTotals();
            return true;
        }
        return false;
    }

    /**
     * Calculate totals
     */
    public function calculateTotals()
    {
        $this->subtotal = ($this->quantity * $this->unit_price) - $this->discount;

        if ($this->tax_rate !== null && $this->tax_rate > 0) {
            $this->tax_amount = $this->subtotal * ($this->tax_rate / 100);
        } else {
            $this->tax_amount = 0;
        }

        $this->total = $this->subtotal + $this->tax_amount;
    }

    /**
     * Get formatted unit price
     *
     * @return string
     */
    public function getFormattedUnitPrice()
    {
        $currency = $this->invoice ? $this->invoice->currency : 'EUR';
        return Yii::$app->formatter->asCurrency($this->unit_price, $currency);
    }

    /**
     * Get formatted total
     *
     * @return string
     */
    public function getFormattedTotal()
    {
        $currency = $this->invoice ? $this->invoice->currency : 'EUR';
        return Yii::$app->formatter->asCurrency($this->total, $currency);
    }

    /**
     * Get common unit options
     *
     * @return array
     */
    public static function getUnitOptions()
    {
        return [
            'pcs' => T::t('Pieces'),
            'hours' => T::t('Hours'),
            'days' => T::t('Days'),
            'months' => T::t('Months'),
            'units' => T::t('Units'),
            'kg' => T::t('Kilograms'),
            'l' => T::t('Liters'),
            'm' => T::t('Meters'),
            'm2' => T::t('Square Meters'),
        ];
    }
}
