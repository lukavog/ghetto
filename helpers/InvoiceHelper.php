<?php

namespace app\helpers;

use Yii;
use app\models\Invoice;
use app\models\InvoiceItem;
use app\models\Subscription;
use app\models\ShopOrder;
use yii\helpers\Json;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * InvoiceHelper
 *
 * Helper class for invoicing and subscription functionality.
 *
 * Usage:
 *   // Check if invoicing is enabled
 *   if (InvoiceHelper::isEnabled()) { ... }
 *
 *   // Create invoice
 *   $invoice = InvoiceHelper::create($data);
 *   $invoice = InvoiceHelper::createFromOrder($order);
 *
 *   // Send invoice
 *   InvoiceHelper::send($invoiceId);
 *
 *   // Record payment
 *   InvoiceHelper::recordPayment($invoiceId, 100.00, 'card');
 *
 *   // Subscriptions
 *   $subscription = InvoiceHelper::createSubscription($userId, $planData);
 *
 * Configuration (params.php):
 *   'invoicing' => [
 *       'enabled' => true,
 *       'numberPrefix' => 'INV',
 *       'dueDays' => 30,
 *       'currency' => 'EUR',
 *   ]
 */
class InvoiceHelper
{
    /**
     * Check if invoicing feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['invoicing'] ?? false;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['invoicing'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'invoicing_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private static function camelToSnake($input)
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    /**
     * Get default currency
     *
     * @return string
     */
    public static function getDefaultCurrency()
    {
        return self::getConfig('currency', 'EUR');
    }

    /**
     * Get default due days
     *
     * @return int
     */
    public static function getDefaultDueDays()
    {
        return self::getConfig('dueDays', 30);
    }

    // -------------------------------------------------------------------------
    // Invoice Creation
    // -------------------------------------------------------------------------

    /**
     * Create invoice
     *
     * @param array $data Invoice data
     * @param array $items Invoice items
     * @param int|null $organizationId
     * @return Invoice|null
     */
    public static function create($data, $items = [], $organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $invoice = new Invoice();
            $invoice->organization_id = $organizationId;
            $invoice->invoice_number = Invoice::generateInvoiceNumber($organizationId);
            $invoice->issue_date = $data['issue_date'] ?? time();
            $invoice->due_date = $data['due_date'] ?? (time() + (self::getDefaultDueDays() * 86400));
            $invoice->currency = $data['currency'] ?? self::getDefaultCurrency();
            $invoice->customer_email = $data['customer_email'];
            $invoice->customer_name = $data['customer_name'] ?? null;
            $invoice->customer_company = $data['customer_company'] ?? null;
            $invoice->customer_tax_id = $data['customer_tax_id'] ?? null;
            $invoice->billing_address = is_array($data['billing_address'] ?? null)
                ? Json::encode($data['billing_address'])
                : ($data['billing_address'] ?? '{}');
            $invoice->user_id = $data['user_id'] ?? null;
            $invoice->notes = $data['notes'] ?? null;
            $invoice->terms = $data['terms'] ?? self::getConfig('defaultTerms');
            $invoice->footer = $data['footer'] ?? self::getConfig('defaultFooter');

            // Initialize totals
            $invoice->subtotal = 0;
            $invoice->discount_amount = $data['discount_amount'] ?? 0;
            $invoice->tax_amount = 0;
            $invoice->total = 0;
            $invoice->due_amount = 0;

            if (!$invoice->save()) {
                throw new \Exception('Failed to save invoice');
            }

            // Add items
            foreach ($items as $itemData) {
                $item = new InvoiceItem();
                $item->invoice_id = $invoice->id;
                $item->description = $itemData['description'];
                $item->quantity = $itemData['quantity'] ?? 1;
                $item->unit = $itemData['unit'] ?? null;
                $item->unit_price = $itemData['unit_price'];
                $item->discount = $itemData['discount'] ?? 0;
                $item->tax_rate = $itemData['tax_rate'] ?? null;
                $item->product_id = $itemData['product_id'] ?? null;
                $item->sort_order = $itemData['sort_order'] ?? 0;

                // calculateTotals is called in beforeValidate
                if (!$item->save()) {
                    throw new \Exception('Failed to save invoice item');
                }
            }

            // Recalculate totals (already triggered by item saves, but ensure consistency)
            $invoice->refresh();

            $transaction->commit();
            return $invoice;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Failed to create invoice: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    /**
     * Create invoice from order
     *
     * @param ShopOrder $order
     * @return Invoice|null
     */
    public static function createFromOrder($order)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return Invoice::createFromOrder($order);
    }

    // -------------------------------------------------------------------------
    // Invoice Operations
    // -------------------------------------------------------------------------

    /**
     * Get invoice by ID
     *
     * @param int $invoiceId
     * @return Invoice|null
     */
    public static function get($invoiceId)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return Invoice::findOne($invoiceId);
    }

    /**
     * Get invoice by number
     *
     * @param string $invoiceNumber
     * @param int|null $organizationId
     * @return Invoice|null
     */
    public static function getByNumber($invoiceNumber, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return Invoice::findByNumber($invoiceNumber, $organizationId);
    }

    /**
     * Send invoice
     *
     * @param int $invoiceId
     * @return bool
     */
    public static function send($invoiceId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $invoice = Invoice::findOne($invoiceId);
        if (!$invoice || !$invoice->canSend()) {
            return false;
        }

        // TODO: Implement email sending via EmailHelper
        // For now, just mark as sent
        $result = $invoice->markSent();

        if ($result) {
            // Log invoice sending
            ActivityLogHelper::log(
                'invoice_sent',
                'invoice',
                $invoice->id,
                [
                    'invoice_number' => $invoice->invoice_number,
                    'customer_email' => $invoice->customer_email,
                    'total' => $invoice->total,
                ]
            );

            FlashHelper::success(T::t('Invoice sent successfully.'));
        }

        return $result;
    }

    /**
     * Record payment
     *
     * @param int $invoiceId
     * @param float $amount
     * @param string $method
     * @param array $data Additional data (reference, notes, transaction_id)
     * @return \app\models\InvoicePayment|null
     */
    public static function recordPayment($invoiceId, $amount, $method, $data = [])
    {
        if (!self::isEnabled()) {
            return null;
        }

        $invoice = Invoice::findOne($invoiceId);
        if (!$invoice) {
            return null;
        }

        $payment = $invoice->recordPayment($amount, $method, $data);

        if ($payment) {
            // Log payment recording
            ActivityLogHelper::log(
                'invoice_payment_recorded',
                'invoice',
                $invoice->id,
                [
                    'invoice_number' => $invoice->invoice_number,
                    'amount' => $amount,
                    'method' => $method,
                    'payment_id' => $payment->id,
                ]
            );

            FlashHelper::success(T::t('Payment recorded successfully.'));
        }

        return $payment;
    }

    /**
     * Cancel invoice
     *
     * @param int $invoiceId
     * @return bool
     */
    public static function cancel($invoiceId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $invoice = Invoice::findOne($invoiceId);
        if (!$invoice) {
            return false;
        }

        $result = $invoice->cancel();

        if ($result) {
            // Log invoice cancellation
            ActivityLogHelper::log(
                'invoice_cancelled',
                'invoice',
                $invoice->id,
                ['invoice_number' => $invoice->invoice_number]
            );

            FlashHelper::success(T::t('Invoice cancelled successfully.'));
        }

        return $result;
    }

    /**
     * Void invoice
     *
     * @param int $invoiceId
     * @return bool
     */
    public static function void($invoiceId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $invoice = Invoice::findOne($invoiceId);
        if (!$invoice) {
            return false;
        }

        $result = $invoice->void();

        if ($result) {
            // Log invoice void
            ActivityLogHelper::log(
                'invoice_voided',
                'invoice',
                $invoice->id,
                ['invoice_number' => $invoice->invoice_number]
            );

            FlashHelper::success(T::t('Invoice voided successfully.'));
        }

        return $result;
    }

    // -------------------------------------------------------------------------
    // Invoice Queries
    // -------------------------------------------------------------------------

    /**
     * Get user invoices
     *
     * @param int|null $userId
     * @param int $limit
     * @return Invoice[]
     */
    public static function getUserInvoices($userId = null, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $userId = $userId ?? (Yii::$app->user->id ?? null);
        if (!$userId) {
            return [];
        }

        return Invoice::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get unpaid invoices
     *
     * @param int|null $organizationId
     * @param int $limit
     * @return Invoice[]
     */
    public static function getUnpaid($organizationId = null, $limit = 20)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return Invoice::findUnpaid()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['due_date' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get overdue invoices
     *
     * @param int|null $organizationId
     * @param int $limit
     * @return Invoice[]
     */
    public static function getOverdue($organizationId = null, $limit = 20)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return Invoice::findOverdue()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['due_date' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Update overdue status for all invoices
     *
     * @param int|null $organizationId
     * @return int Number updated
     */
    public static function updateOverdueStatuses($organizationId = null)
    {
        if (!self::isEnabled()) {
            return 0;
        }

        $invoices = Invoice::find()
            ->where(['status' => [Invoice::STATUS_SENT, Invoice::STATUS_VIEWED, Invoice::STATUS_PARTIALLY_PAID]])
            ->andWhere(['<', 'due_date', time()])
            ->andWhere(['>', 'due_amount', 0])
            ->andFilterWhere(['organization_id' => $organizationId])
            ->all();

        $count = 0;
        foreach ($invoices as $invoice) {
            if ($invoice->updateOverdueStatus()) {
                $count++;
            }
        }

        return $count;
    }

    // -------------------------------------------------------------------------
    // Subscriptions
    // -------------------------------------------------------------------------

    /**
     * Create subscription
     *
     * @param int $userId
     * @param array $planData
     * @param int|null $organizationId
     * @return Subscription|null
     */
    public static function createSubscription($userId, $planData, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $subscription = new Subscription();
        $subscription->organization_id = $organizationId;
        $subscription->user_id = $userId;
        $subscription->plan_name = $planData['plan_name'];
        $subscription->amount = $planData['amount'];
        $subscription->currency = $planData['currency'] ?? self::getDefaultCurrency();
        $subscription->interval = $planData['interval'] ?? Subscription::INTERVAL_MONTH;
        $subscription->interval_count = $planData['interval_count'] ?? 1;
        $subscription->product_id = $planData['product_id'] ?? null;
        $subscription->external_id = $planData['external_id'] ?? null;
        $subscription->external_customer_id = $planData['external_customer_id'] ?? null;

        // Set trial if configured
        $trialDays = $planData['trial_days'] ?? self::getConfig('subscriptions.trialDays', 0);
        if ($trialDays > 0) {
            $subscription->status = Subscription::STATUS_TRIALING;
            $subscription->trial_ends_at = time() + ($trialDays * 86400);
        } else {
            $subscription->status = Subscription::STATUS_ACTIVE;
        }

        // Set billing period
        $subscription->current_period_start = time();
        $subscription->current_period_end = self::calculateNextBillingDate(
            time(),
            $subscription->interval,
            $subscription->interval_count
        );

        if ($subscription->save()) {
            return $subscription;
        }

        return null;
    }

    /**
     * Get user subscriptions
     *
     * @param int|null $userId
     * @param bool $activeOnly
     * @return Subscription[]
     */
    public static function getUserSubscriptions($userId = null, $activeOnly = true)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $userId = $userId ?? (Yii::$app->user->id ?? null);
        if (!$userId) {
            return [];
        }

        $query = Subscription::findByUser($userId);

        if ($activeOnly) {
            $query->andWhere(['status' => [Subscription::STATUS_ACTIVE, Subscription::STATUS_TRIALING]]);
        }

        return $query->all();
    }

    /**
     * Cancel subscription
     *
     * @param int $subscriptionId
     * @param bool $atPeriodEnd
     * @param string|null $reason
     * @return bool
     */
    public static function cancelSubscription($subscriptionId, $atPeriodEnd = true, $reason = null)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $subscription = Subscription::findOne($subscriptionId);
        if (!$subscription) {
            return false;
        }

        $result = $subscription->cancel($atPeriodEnd, $reason);

        if ($result) {
            // Log subscription cancellation
            ActivityLogHelper::log(
                'subscription_cancelled',
                'subscription',
                $subscription->id,
                [
                    'at_period_end' => $atPeriodEnd,
                    'reason' => $reason,
                    'plan' => $subscription->plan,
                ]
            );

            FlashHelper::success(T::t('Subscription cancelled successfully.'));
        }

        return $result;
    }

    /**
     * Resume subscription
     *
     * @param int $subscriptionId
     * @return bool
     */
    public static function resumeSubscription($subscriptionId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $subscription = Subscription::findOne($subscriptionId);
        if (!$subscription) {
            return false;
        }

        $result = $subscription->resume();

        if ($result) {
            // Log subscription resumption
            ActivityLogHelper::log(
                'subscription_resumed',
                'subscription',
                $subscription->id,
                ['plan' => $subscription->plan]
            );

            FlashHelper::success(T::t('Subscription resumed successfully.'));
        }

        return $result;
    }

    /**
     * Calculate next billing date
     *
     * @param int $fromDate
     * @param string $interval
     * @param int $intervalCount
     * @return int
     */
    public static function calculateNextBillingDate($fromDate, $interval, $intervalCount = 1)
    {
        $date = new \DateTime('@' . $fromDate);

        switch ($interval) {
            case Subscription::INTERVAL_DAY:
                $date->modify('+' . $intervalCount . ' days');
                break;
            case Subscription::INTERVAL_WEEK:
                $date->modify('+' . $intervalCount . ' weeks');
                break;
            case Subscription::INTERVAL_YEAR:
                $date->modify('+' . $intervalCount . ' years');
                break;
            case Subscription::INTERVAL_MONTH:
            default:
                $date->modify('+' . $intervalCount . ' months');
                break;
        }

        return $date->getTimestamp();
    }

    // -------------------------------------------------------------------------
    // Statistics
    // -------------------------------------------------------------------------

    /**
     * Get invoicing statistics
     *
     * @param int|null $organizationId
     * @param string $period day|week|month|year
     * @return array
     */
    public static function getStats($organizationId = null, $period = 'month')
    {
        if (!self::isEnabled()) {
            return [];
        }

        // Calculate period start
        switch ($period) {
            case 'day':
                $start = strtotime('today');
                break;
            case 'week':
                $start = strtotime('monday this week');
                break;
            case 'year':
                $start = strtotime('first day of January');
                break;
            case 'month':
            default:
                $start = strtotime('first day of this month');
                break;
        }

        $invoiceQuery = Invoice::find()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['>=', 'created_at', $start]);

        $totalInvoiced = (float) (clone $invoiceQuery)->sum('total') ?? 0;
        $totalPaid = (float) (clone $invoiceQuery)
            ->andWhere(['status' => Invoice::STATUS_PAID])
            ->sum('total') ?? 0;
        $totalOverdue = (float) Invoice::findOverdue()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->sum('due_amount') ?? 0;

        $activeSubscriptions = Subscription::findActive()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->count();

        $mrr = (float) Subscription::findActive()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['interval' => Subscription::INTERVAL_MONTH, 'interval_count' => 1])
            ->sum('amount') ?? 0;

        return [
            'totalInvoiced' => $totalInvoiced,
            'totalPaid' => $totalPaid,
            'totalOverdue' => $totalOverdue,
            'invoiceCount' => (int) (clone $invoiceQuery)->count(),
            'paidCount' => (int) (clone $invoiceQuery)->andWhere(['status' => Invoice::STATUS_PAID])->count(),
            'overdueCount' => (int) Invoice::findOverdue()->andFilterWhere(['organization_id' => $organizationId])->count(),
            'activeSubscriptions' => (int) $activeSubscriptions,
            'mrr' => $mrr,
        ];
    }

    // -------------------------------------------------------------------------
    // Formatting
    // -------------------------------------------------------------------------

    /**
     * Format amount
     *
     * @param float $amount
     * @param string|null $currency
     * @return string
     */
    public static function formatAmount($amount, $currency = null)
    {
        $currency = $currency ?? self::getDefaultCurrency();
        return Yii::$app->formatter->asCurrency($amount, $currency);
    }
}
