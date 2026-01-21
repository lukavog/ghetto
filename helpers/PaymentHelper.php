<?php

namespace app\helpers;

use Yii;
use app\models\PaymentProvider;
use app\models\PaymentTransaction;
use app\models\PaymentWebhookLog;
use app\helpers\ActivityLogHelper;

/**
 * PaymentHelper
 *
 * Helper class for payment processing with Stripe and PayPal.
 *
 * Usage:
 *   // Check if feature is enabled
 *   if (PaymentHelper::isEnabled()) { ... }
 *
 *   // Get default provider
 *   $provider = PaymentHelper::getDefaultProvider();
 *
 *   // Create payment
 *   $result = PaymentHelper::createPaymentIntent(100.00, 'EUR', ['order_id' => 123]);
 *
 *   // Process refund
 *   PaymentHelper::refund($transactionId, 50.00, 'Customer request');
 *
 * Configuration (params.php):
 *   'payments' => [
 *       'enabled' => true,
 *       'defaultCurrency' => 'EUR',
 *       'defaultProvider' => 'stripe',
 *       'stripe' => ['enabled' => true, 'testMode' => true],
 *       'paypal' => ['enabled' => true, 'testMode' => true],
 *   ]
 */
class PaymentHelper
{
    /**
     * Gateway instances cache
     * @var array
     */
    protected static $gateways = [];

    /**
     * Check if payments feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['payments'] ?? false;
        $configEnabled = Yii::$app->params['payments']['enabled'] ?? true;

        return $featureEnabled && $configEnabled;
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
        $config = Yii::$app->params['payments'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'payments_' . self::camelToSnake($key);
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

    // -------------------------------------------------------------------------
    // Provider Management
    // -------------------------------------------------------------------------

    /**
     * Get default payment provider
     *
     * @param int|null $organizationId
     * @return PaymentProvider|null
     */
    public static function getDefaultProvider($organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return PaymentProvider::getDefault($organizationId);
    }

    /**
     * Get available payment providers
     *
     * @param int|null $organizationId
     * @return PaymentProvider[]
     */
    public static function getAvailableProviders($organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return PaymentProvider::getAvailable($organizationId);
    }

    /**
     * Get payment provider by ID
     *
     * @param int $providerId
     * @return PaymentProvider|null
     */
    public static function getProvider($providerId)
    {
        return PaymentProvider::findOne($providerId);
    }

    /**
     * Check if Stripe is available
     *
     * @return bool
     */
    public static function isStripeEnabled()
    {
        return self::getConfig('stripe.enabled', false);
    }

    /**
     * Check if PayPal is available
     *
     * @return bool
     */
    public static function isPayPalEnabled()
    {
        return self::getConfig('paypal.enabled', false);
    }

    // -------------------------------------------------------------------------
    // Payment Operations
    // -------------------------------------------------------------------------

    /**
     * Create a payment intent (Stripe) or order (PayPal)
     *
     * @param float $amount
     * @param string $currency
     * @param array $metadata
     * @param int|null $providerId
     * @return array ['success' => bool, 'data' => array, 'error' => string|null]
     */
    public static function createPaymentIntent($amount, $currency = null, $metadata = [], $providerId = null)
    {
        if (!self::isEnabled()) {
            return ['success' => false, 'data' => [], 'error' => 'Payments not enabled'];
        }

        $currency = $currency ?? self::getConfig('defaultCurrency', 'EUR');

        // Get provider
        $provider = $providerId ? self::getProvider($providerId) : self::getDefaultProvider();
        if (!$provider) {
            return ['success' => false, 'data' => [], 'error' => 'No payment provider configured'];
        }

        // Create transaction record
        $transaction = PaymentTransaction::createPayment([
            'organization_id' => OrganizationHelper::getCurrentId(),
            'provider_id' => $provider->id,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'metadata' => json_encode($metadata),
            'entity_type' => $metadata['entity_type'] ?? null,
            'entity_id' => $metadata['entity_id'] ?? null,
            'customer_email' => $metadata['customer_email'] ?? null,
            'customer_name' => $metadata['customer_name'] ?? null,
        ]);

        if (!$transaction) {
            return ['success' => false, 'data' => [], 'error' => 'Failed to create transaction record'];
        }

        try {
            // Call provider-specific method
            switch ($provider->provider) {
                case PaymentProvider::PROVIDER_STRIPE:
                    $result = self::createStripePaymentIntent($provider, $transaction, $metadata);
                    break;
                case PaymentProvider::PROVIDER_PAYPAL:
                    $result = self::createPayPalOrder($provider, $transaction, $metadata);
                    break;
                default:
                    $result = ['success' => false, 'error' => 'Unknown provider'];
            }

            if ($result['success']) {
                $transaction->external_id = $result['data']['id'] ?? null;
                $transaction->markProcessing();
            } else {
                $transaction->markFailed('create_failed', $result['error'] ?? 'Unknown error');
            }

            $result['transaction_id'] = $transaction->id;
            return $result;

        } catch (\Exception $e) {
            $transaction->markFailed('exception', $e->getMessage());
            Yii::error('Payment creation failed: ' . $e->getMessage(), __METHOD__);
            return ['success' => false, 'data' => [], 'error' => $e->getMessage()];
        }
    }

    /**
     * Create Stripe payment intent
     *
     * @param PaymentProvider $provider
     * @param PaymentTransaction $transaction
     * @param array $metadata
     * @return array
     */
    protected static function createStripePaymentIntent($provider, $transaction, $metadata)
    {
        // This is a placeholder - actual Stripe SDK integration goes here
        // You need to install stripe/stripe-php via composer

        $secretKey = $provider->getApiKey('secret_key');
        if (!$secretKey) {
            return ['success' => false, 'error' => 'Stripe secret key not configured'];
        }

        try {
            // \Stripe\Stripe::setApiKey($secretKey);
            //
            // $paymentIntent = \Stripe\PaymentIntent::create([
            //     'amount' => (int) ($transaction->amount * 100), // Convert to cents
            //     'currency' => strtolower($transaction->currency),
            //     'metadata' => $metadata,
            //     'automatic_payment_methods' => ['enabled' => true],
            // ]);
            //
            // return [
            //     'success' => true,
            //     'data' => [
            //         'id' => $paymentIntent->id,
            //         'client_secret' => $paymentIntent->client_secret,
            //         'status' => $paymentIntent->status,
            //     ],
            // ];

            // Placeholder response
            return [
                'success' => false,
                'error' => 'Stripe SDK not installed. Run: composer require stripe/stripe-php',
            ];

        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Create PayPal order
     *
     * @param PaymentProvider $provider
     * @param PaymentTransaction $transaction
     * @param array $metadata
     * @return array
     */
    protected static function createPayPalOrder($provider, $transaction, $metadata)
    {
        // Placeholder - actual PayPal SDK integration goes here
        return [
            'success' => false,
            'error' => 'PayPal SDK not installed. Run: composer require paypal/paypal-checkout-sdk',
        ];
    }

    /**
     * Confirm payment (called after client-side confirmation)
     *
     * @param string $externalId
     * @param int $providerId
     * @return array
     */
    public static function confirmPayment($externalId, $providerId)
    {
        $transaction = PaymentTransaction::findByExternalId($providerId, $externalId);
        if (!$transaction) {
            return ['success' => false, 'error' => 'Transaction not found'];
        }

        // Implementation depends on provider
        // For Stripe, you would retrieve the PaymentIntent and check its status

        return ['success' => true, 'transaction' => $transaction];
    }

    // -------------------------------------------------------------------------
    // Refunds
    // -------------------------------------------------------------------------

    /**
     * Refund a transaction
     *
     * @param int $transactionId
     * @param float|null $amount Null for full refund
     * @param string|null $reason
     * @return array
     */
    public static function refund($transactionId, $amount = null, $reason = null)
    {
        if (!self::isEnabled()) {
            return ['success' => false, 'error' => 'Payments not enabled'];
        }

        $transaction = PaymentTransaction::findOne($transactionId);
        if (!$transaction) {
            return ['success' => false, 'error' => 'Transaction not found'];
        }

        if (!$transaction->isRefundable()) {
            return ['success' => false, 'error' => 'Transaction is not refundable'];
        }

        $amount = $amount ?? $transaction->getRemainingRefundableAmount();

        if ($amount <= 0 || $amount > $transaction->getRemainingRefundableAmount()) {
            return ['success' => false, 'error' => 'Invalid refund amount'];
        }

        // Check refund settings
        $maxDays = self::getConfig('refunds.maxDays', 180);
        $daysSince = (time() - $transaction->completed_at) / 86400;
        if ($daysSince > $maxDays) {
            return ['success' => false, 'error' => 'Refund period has expired'];
        }

        try {
            // Provider-specific refund logic would go here
            // For now, just record the refund
            $transaction->recordRefund($amount, $reason);

            // Create refund transaction record
            $refundTransaction = PaymentTransaction::createPayment([
                'organization_id' => $transaction->organization_id,
                'provider_id' => $transaction->provider_id,
                'type' => PaymentTransaction::TYPE_REFUND,
                'status' => PaymentTransaction::STATUS_SUCCEEDED,
                'amount' => -$amount,
                'currency' => $transaction->currency,
                'entity_type' => $transaction->entity_type,
                'entity_id' => $transaction->entity_id,
                'metadata' => json_encode([
                    'original_transaction_id' => $transaction->id,
                    'reason' => $reason,
                ]),
            ]);

            // Log refund activity
            ActivityLogHelper::log(
                'payment_refunded',
                'payment_transaction',
                $transaction->id,
                [
                    'refund_amount' => $amount,
                    'currency' => $transaction->currency,
                    'original_amount' => $transaction->amount,
                    'reason' => $reason,
                    'refund_transaction_id' => $refundTransaction->id,
                ]
            );

            return ['success' => true, 'refunded_amount' => $amount];

        } catch (\Exception $e) {
            Yii::error('Refund failed: ' . $e->getMessage(), __METHOD__);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Partial refund
     *
     * @param int $transactionId
     * @param float $amount
     * @param string|null $reason
     * @return array
     */
    public static function partialRefund($transactionId, $amount, $reason = null)
    {
        if (!self::getConfig('refunds.allowPartial', true)) {
            return ['success' => false, 'error' => 'Partial refunds not allowed'];
        }

        return self::refund($transactionId, $amount, $reason);
    }

    // -------------------------------------------------------------------------
    // Webhooks
    // -------------------------------------------------------------------------

    /**
     * Process incoming webhook
     *
     * @param string $provider
     * @param string $payload
     * @param string|null $signature
     * @return bool
     */
    public static function processWebhook($provider, $payload, $signature = null)
    {
        // Log the webhook
        $payloadArray = json_decode($payload, true) ?: [];
        $eventType = $payloadArray['type'] ?? $payloadArray['event_type'] ?? 'unknown';
        $eventId = $payloadArray['id'] ?? null;

        $log = PaymentWebhookLog::log($provider, $eventType, $payload, $eventId);

        // Check for duplicate
        if ($eventId && PaymentWebhookLog::isProcessed($provider, $eventId)) {
            $log->markProcessed('Duplicate - already processed');
            return true;
        }

        try {
            switch ($provider) {
                case 'stripe':
                    $result = self::processStripeWebhook($payloadArray, $signature);
                    break;
                case 'paypal':
                    $result = self::processPayPalWebhook($payloadArray, $signature);
                    break;
                default:
                    $result = false;
            }

            if ($result) {
                $log->markProcessed('Success');
            } else {
                $log->markFailed('Processing failed');
            }

            return $result;

        } catch (\Exception $e) {
            $log->markFailed($e->getMessage());
            Yii::error('Webhook processing failed: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Process Stripe webhook
     *
     * @param array $payload
     * @param string|null $signature
     * @return bool
     */
    protected static function processStripeWebhook($payload, $signature)
    {
        $eventType = $payload['type'] ?? '';

        switch ($eventType) {
            case 'payment_intent.succeeded':
                return self::handlePaymentSucceeded($payload['data']['object'] ?? []);

            case 'payment_intent.payment_failed':
                return self::handlePaymentFailed($payload['data']['object'] ?? []);

            case 'charge.refunded':
                return self::handleChargeRefunded($payload['data']['object'] ?? []);

            default:
                Yii::info("Unhandled Stripe webhook: {$eventType}", __METHOD__);
                return true; // Return true to acknowledge receipt
        }
    }

    /**
     * Process PayPal webhook
     *
     * @param array $payload
     * @param string|null $signature
     * @return bool
     */
    protected static function processPayPalWebhook($payload, $signature)
    {
        $eventType = $payload['event_type'] ?? '';

        switch ($eventType) {
            case 'PAYMENT.CAPTURE.COMPLETED':
                return self::handlePaymentSucceeded($payload['resource'] ?? []);

            case 'PAYMENT.CAPTURE.DENIED':
                return self::handlePaymentFailed($payload['resource'] ?? []);

            default:
                Yii::info("Unhandled PayPal webhook: {$eventType}", __METHOD__);
                return true;
        }
    }

    /**
     * Handle successful payment
     *
     * @param array $data
     * @return bool
     */
    protected static function handlePaymentSucceeded($data)
    {
        $externalId = $data['id'] ?? null;
        if (!$externalId) {
            return false;
        }

        // Find transaction
        $transaction = PaymentTransaction::find()
            ->where(['external_id' => $externalId])
            ->one();

        if ($transaction) {
            $fee = isset($data['charges']['data'][0]['balance_transaction'])
                ? ($data['charges']['data'][0]['fee'] ?? 0) / 100
                : null;

            $transaction->markSucceeded($fee);
        }

        return true;
    }

    /**
     * Handle failed payment
     *
     * @param array $data
     * @return bool
     */
    protected static function handlePaymentFailed($data)
    {
        $externalId = $data['id'] ?? null;
        if (!$externalId) {
            return false;
        }

        $transaction = PaymentTransaction::find()
            ->where(['external_id' => $externalId])
            ->one();

        if ($transaction) {
            $error = $data['last_payment_error'] ?? [];
            $transaction->markFailed(
                $error['code'] ?? 'unknown',
                $error['message'] ?? 'Payment failed'
            );
        }

        return true;
    }

    /**
     * Handle refund
     *
     * @param array $data
     * @return bool
     */
    protected static function handleChargeRefunded($data)
    {
        // Handle refund webhook
        return true;
    }

    // -------------------------------------------------------------------------
    // Utilities
    // -------------------------------------------------------------------------

    /**
     * Format amount with currency symbol
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public static function formatAmount($amount, $currency = null)
    {
        $currency = $currency ?? self::getConfig('defaultCurrency', 'EUR');

        $symbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'CHF' => 'CHF ',
        ];

        $symbol = $symbols[strtoupper($currency)] ?? $currency . ' ';
        return $symbol . number_format($amount, 2);
    }

    /**
     * Get transaction history for entity
     *
     * @param string $entityType
     * @param int $entityId
     * @return PaymentTransaction[]
     */
    public static function getTransactionHistory($entityType, $entityId)
    {
        return PaymentTransaction::findByEntity($entityType, $entityId);
    }

    /**
     * Get supported currencies
     *
     * @return array
     */
    public static function getSupportedCurrencies()
    {
        return [
            'EUR' => 'Euro (€)',
            'USD' => 'US Dollar ($)',
            'GBP' => 'British Pound (£)',
            'CHF' => 'Swiss Franc (CHF)',
            'PLN' => 'Polish Złoty (zł)',
            'CZK' => 'Czech Koruna (Kč)',
        ];
    }

    /**
     * Get payment statistics
     *
     * @param int|null $organizationId
     * @param string $period 'day', 'week', 'month', 'year'
     * @return array
     */
    public static function getStats($organizationId = null, $period = 'month')
    {
        $periods = [
            'day' => 86400,
            'week' => 604800,
            'month' => 2592000,
            'year' => 31536000,
        ];

        $since = time() - ($periods[$period] ?? $periods['month']);

        $query = PaymentTransaction::find()
            ->where(['type' => PaymentTransaction::TYPE_PAYMENT])
            ->andWhere(['status' => PaymentTransaction::STATUS_SUCCEEDED])
            ->andWhere(['>=', 'completed_at', $since]);

        if ($organizationId) {
            $query->andWhere(['organization_id' => $organizationId]);
        }

        $transactions = $query->all();

        $totalAmount = 0;
        $totalFees = 0;
        $count = count($transactions);

        foreach ($transactions as $t) {
            $totalAmount += $t->amount;
            $totalFees += $t->fee ?? 0;
        }

        return [
            'total_amount' => $totalAmount,
            'total_fees' => $totalFees,
            'net_amount' => $totalAmount - $totalFees,
            'transaction_count' => $count,
            'average_transaction' => $count > 0 ? $totalAmount / $count : 0,
            'period' => $period,
        ];
    }
}
