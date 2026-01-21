<?php

namespace app\helpers;

use Yii;
use app\models\Affiliate;
use app\models\AffiliateClick;
use app\models\AffiliateCommission;
use app\models\AffiliatePayout;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * Affiliate Helper
 *
 * Provides helper methods for affiliate/referral operations including tracking, commissions, and payouts.
 */
class AffiliateHelper
{
    /**
     * Cookie name for affiliate tracking
     */
    const COOKIE_NAME = 'affiliate_ref';

    /**
     * Check if Affiliate feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['affiliates'] ?? false;
    }

    /**
     * Get Affiliate configuration
     *
     * @param string|null $key Dot notation key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['affiliates'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'affiliates_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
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

    // =========================================================================
    // Tracking Methods
    // =========================================================================

    /**
     * Track referral visit
     *
     * Should be called early in request lifecycle (e.g., in Application bootstrap)
     *
     * @return AffiliateClick|null
     */
    public static function trackVisit()
    {
        if (!self::isEnabled()) {
            return null;
        }

        $refCode = Yii::$app->request->get('ref');
        if (!$refCode) {
            return null;
        }

        $affiliate = Affiliate::findByCode($refCode);
        if (!$affiliate) {
            return null;
        }

        // Set tracking cookie
        $cookieDays = $affiliate->cookie_days;
        Yii::$app->response->cookies->add(new \yii\web\Cookie([
            'name' => self::COOKIE_NAME,
            'value' => $affiliate->code,
            'expire' => time() + ($cookieDays * 86400),
        ]));

        // Record click
        return $affiliate->recordClick();
    }

    /**
     * Get current affiliate from cookie
     *
     * @return Affiliate|null
     */
    public static function getCurrentAffiliate()
    {
        $cookie = Yii::$app->request->cookies->get(self::COOKIE_NAME);
        if (!$cookie) {
            return null;
        }

        return Affiliate::findByCode($cookie->value);
    }

    /**
     * Get referral code from cookie
     *
     * @return string|null
     */
    public static function getReferralCode()
    {
        $cookie = Yii::$app->request->cookies->get(self::COOKIE_NAME);
        return $cookie ? $cookie->value : null;
    }

    /**
     * Clear referral cookie
     *
     * @return void
     */
    public static function clearReferral()
    {
        Yii::$app->response->cookies->remove(self::COOKIE_NAME);
    }

    /**
     * Record conversion (called when order/subscription is created)
     *
     * @param string $type order, subscription, signup
     * @param int $conversionId
     * @param float $amount
     * @return AffiliateCommission|null
     */
    public static function recordConversion($type, $conversionId, $amount)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $affiliate = self::getCurrentAffiliate();
        if (!$affiliate) {
            return null;
        }

        // Find most recent unconverted click (within attribution window)
        $click = AffiliateClick::findRecent($affiliate->id, $affiliate->cookie_days)
            ->andWhere(['converted' => 0])
            ->orderBy(['created_at' => SORT_DESC])
            ->one();

        $commission = $affiliate->recordConversion($type, $conversionId, $amount, $click ? $click->id : null);

        if ($commission) {
            // Clear cookie after conversion (optional, configurable)
            if (self::getConfig('clearCookieOnConversion', false)) {
                self::clearReferral();
            }
        }

        return $commission;
    }

    // =========================================================================
    // Affiliate Account Methods
    // =========================================================================

    /**
     * Get affiliate by user
     *
     * @param int $userId
     * @return Affiliate|null
     */
    public static function getByUser($userId)
    {
        return Affiliate::findByUser($userId);
    }

    /**
     * Get affiliate by code
     *
     * @param string $code
     * @return Affiliate|null
     */
    public static function getByCode($code)
    {
        return Affiliate::findByCode($code);
    }

    /**
     * Create affiliate account for user
     *
     * @param int $userId
     * @param array $options
     * @return Affiliate|null
     */
    public static function createForUser($userId, $options = [])
    {
        // Check if already has affiliate account
        if (self::getByUser($userId)) {
            return null;
        }

        // Set default commission rate from config
        if (!isset($options['commission_rate'])) {
            $options['commission_rate'] = self::getConfig('defaultCommissionRate', 10.00);
        }

        // Auto-approve if configured
        if (!isset($options['auto_approve'])) {
            $options['auto_approve'] = self::getConfig('autoApprove', false);
        }

        $affiliate = Affiliate::createForUser($userId, $options);

        if ($affiliate) {
            // Log affiliate account creation
            ActivityLogHelper::log(
                'affiliate_account_created',
                'affiliate',
                $affiliate->id,
                [
                    'user_id' => $userId,
                    'referral_code' => $affiliate->referral_code,
                    'commission_rate' => $affiliate->commission_rate,
                ]
            );

            FlashHelper::success(T::t('Affiliate account created successfully.'));
        }

        return $affiliate;
    }

    /**
     * Get user's referral URL
     *
     * @param int $userId
     * @param string|null $landingPage
     * @return string|null
     */
    public static function getReferralUrl($userId, $landingPage = null)
    {
        $affiliate = self::getByUser($userId);
        return $affiliate ? $affiliate->getReferralUrl($landingPage) : null;
    }

    /**
     * Get all affiliates
     *
     * @param string|null $status Filter by status
     * @param int $limit
     * @return Affiliate[]
     */
    public static function getAffiliates($status = null, $limit = 50)
    {
        $query = Affiliate::find()->limit($limit)->orderBy(['created_at' => SORT_DESC]);

        if ($status) {
            $query->andWhere(['status' => $status]);
        }

        return $query->all();
    }

    /**
     * Get pending affiliates for approval
     *
     * @return Affiliate[]
     */
    public static function getPendingAffiliates()
    {
        return Affiliate::findPending()->all();
    }

    /**
     * Approve affiliate
     *
     * @param int $affiliateId
     * @param int|null $approvedBy
     * @return bool
     */
    public static function approve($affiliateId, $approvedBy = null)
    {
        $affiliate = Affiliate::findOne($affiliateId);
        if (!$affiliate || !$affiliate->isPending()) {
            return false;
        }

        $result = $affiliate->approve($approvedBy);

        if ($result) {
            // Log affiliate approval
            ActivityLogHelper::log(
                'affiliate_approved',
                'affiliate',
                $affiliate->id,
                [
                    'referral_code' => $affiliate->referral_code,
                    'approved_by' => $approvedBy,
                ]
            );

            FlashHelper::success(T::t('Affiliate approved successfully.'));
        }

        return $result;
    }

    /**
     * Suspend affiliate
     *
     * @param int $affiliateId
     * @return bool
     */
    public static function suspend($affiliateId)
    {
        $affiliate = Affiliate::findOne($affiliateId);
        if (!$affiliate) {
            return false;
        }

        $result = $affiliate->suspend();

        if ($result) {
            // Log affiliate suspension
            ActivityLogHelper::log(
                'affiliate_suspended',
                'affiliate',
                $affiliate->id,
                ['referral_code' => $affiliate->referral_code]
            );

            FlashHelper::warning(T::t('Affiliate suspended.'));
        }

        return $result;
    }

    // =========================================================================
    // Commission Methods
    // =========================================================================

    /**
     * Get commissions for affiliate
     *
     * @param int $affiliateId
     * @param string|null $status
     * @param int $limit
     * @return AffiliateCommission[]
     */
    public static function getCommissions($affiliateId, $status = null, $limit = 50)
    {
        $query = AffiliateCommission::findByAffiliate($affiliateId)->limit($limit);

        if ($status) {
            $query->andWhere(['status' => $status]);
        }

        return $query->all();
    }

    /**
     * Get pending commissions (for approval)
     *
     * @param int $limit
     * @return AffiliateCommission[]
     */
    public static function getPendingCommissions($limit = 50)
    {
        return AffiliateCommission::findPending()
            ->limit($limit)
            ->orderBy(['created_at' => SORT_ASC])
            ->all();
    }

    /**
     * Approve commission
     *
     * @param int $commissionId
     * @param int|null $approvedBy
     * @return bool
     */
    public static function approveCommission($commissionId, $approvedBy = null)
    {
        $commission = AffiliateCommission::findOne($commissionId);
        if (!$commission || !$commission->isPending()) {
            return false;
        }

        $result = $commission->approve($approvedBy);

        if ($result) {
            // Log commission approval
            ActivityLogHelper::log(
                'affiliate_commission_approved',
                'affiliate_commission',
                $commission->id,
                [
                    'affiliate_id' => $commission->affiliate_id,
                    'amount' => $commission->amount,
                    'approved_by' => $approvedBy,
                ]
            );

            FlashHelper::success(T::t('Commission approved successfully.'));
        }

        return $result;
    }

    /**
     * Reject commission
     *
     * @param int $commissionId
     * @param string|null $reason
     * @return bool
     */
    public static function rejectCommission($commissionId, $reason = null)
    {
        $commission = AffiliateCommission::findOne($commissionId);
        if (!$commission || !$commission->isPending()) {
            return false;
        }

        $result = $commission->reject($reason);

        if ($result) {
            // Log commission rejection
            ActivityLogHelper::log(
                'affiliate_commission_rejected',
                'affiliate_commission',
                $commission->id,
                [
                    'affiliate_id' => $commission->affiliate_id,
                    'amount' => $commission->amount,
                    'reason' => $reason,
                ]
            );

            FlashHelper::warning(T::t('Commission rejected.'));
        }

        return $result;
    }

    /**
     * Bulk approve commissions
     *
     * @param array $commissionIds
     * @param int|null $approvedBy
     * @return int Number approved
     */
    public static function bulkApproveCommissions($commissionIds, $approvedBy = null)
    {
        $approved = 0;
        foreach ($commissionIds as $id) {
            if (self::approveCommission($id, $approvedBy)) {
                $approved++;
            }
        }
        return $approved;
    }

    // =========================================================================
    // Payout Methods
    // =========================================================================

    /**
     * Get payouts for affiliate
     *
     * @param int $affiliateId
     * @param int $limit
     * @return AffiliatePayout[]
     */
    public static function getPayouts($affiliateId, $limit = 50)
    {
        return AffiliatePayout::findByAffiliate($affiliateId)->limit($limit)->all();
    }

    /**
     * Get pending payouts
     *
     * @return AffiliatePayout[]
     */
    public static function getPendingPayouts()
    {
        return AffiliatePayout::findPending()->all();
    }

    /**
     * Request payout for affiliate
     *
     * @param int $affiliateId
     * @param string $paymentMethod
     * @return AffiliatePayout|null
     */
    public static function requestPayout($affiliateId, $paymentMethod)
    {
        return AffiliatePayout::createForAffiliate($affiliateId, $paymentMethod);
    }

    /**
     * Process payout
     *
     * @param int $payoutId
     * @param string|null $transactionId
     * @return bool
     */
    public static function processPayout($payoutId, $transactionId = null)
    {
        $payout = AffiliatePayout::findOne($payoutId);
        if (!$payout) {
            return false;
        }

        $payout->startProcessing();
        $result = $payout->complete($transactionId);

        if ($result) {
            // Log payout processing
            ActivityLogHelper::log(
                'affiliate_payout_processed',
                'affiliate_payout',
                $payout->id,
                [
                    'affiliate_id' => $payout->affiliate_id,
                    'amount' => $payout->amount,
                    'transaction_id' => $transactionId,
                    'payment_method' => $payout->payment_method,
                ]
            );

            FlashHelper::success(T::t('Payout processed successfully.'));
        }

        return $result;
    }

    /**
     * Mark payout as failed
     *
     * @param int $payoutId
     * @param string|null $reason
     * @return bool
     */
    public static function failPayout($payoutId, $reason = null)
    {
        $payout = AffiliatePayout::findOne($payoutId);
        if (!$payout) {
            return false;
        }

        $result = $payout->fail($reason);

        if ($result) {
            // Log payout failure
            ActivityLogHelper::log(
                'affiliate_payout_failed',
                'affiliate_payout',
                $payout->id,
                [
                    'affiliate_id' => $payout->affiliate_id,
                    'amount' => $payout->amount,
                    'reason' => $reason,
                ]
            );

            FlashHelper::error(T::t('Payout marked as failed.'));
        }

        return $result;
    }

    // =========================================================================
    // Statistics Methods
    // =========================================================================

    /**
     * Get affiliate statistics
     *
     * @param int $affiliateId
     * @param string $period 'week', 'month', 'year', 'all'
     * @return array
     */
    public static function getAffiliateStats($affiliateId, $period = 'month')
    {
        $affiliate = Affiliate::findOne($affiliateId);
        if (!$affiliate) {
            return [];
        }

        $startDate = match ($period) {
            'week' => time() - (7 * 86400),
            'month' => time() - (30 * 86400),
            'year' => time() - (365 * 86400),
            default => 0,
        };

        $clicksQuery = AffiliateClick::findByAffiliate($affiliateId);
        $commissionsQuery = AffiliateCommission::findByAffiliate($affiliateId);

        if ($startDate > 0) {
            $clicksQuery->andWhere(['>=', 'created_at', $startDate]);
            $commissionsQuery->andWhere(['>=', 'created_at', $startDate]);
        }

        $clicks = $clicksQuery->count();
        $conversions = (clone $clicksQuery)->andWhere(['converted' => 1])->count();
        $totalEarned = (clone $commissionsQuery)->sum('commission_amount') ?: 0;
        $pendingAmount = (clone $commissionsQuery)
            ->andWhere(['status' => AffiliateCommission::STATUS_PENDING])
            ->sum('commission_amount') ?: 0;

        return [
            'clicks' => $clicks,
            'conversions' => $conversions,
            'conversion_rate' => $clicks > 0 ? round(($conversions / $clicks) * 100, 2) : 0,
            'total_earned' => $totalEarned,
            'pending_amount' => $pendingAmount,
            'available_balance' => $affiliate->getAvailableBalance(),
            'total_paid' => $affiliate->total_paid,
        ];
    }

    /**
     * Get program statistics (admin)
     *
     * @param string $period
     * @return array
     */
    public static function getProgramStats($period = 'month')
    {
        $startDate = match ($period) {
            'week' => time() - (7 * 86400),
            'month' => time() - (30 * 86400),
            'year' => time() - (365 * 86400),
            default => 0,
        };

        $affiliatesQuery = Affiliate::find();
        $clicksQuery = AffiliateClick::find();
        $commissionsQuery = AffiliateCommission::find();
        $payoutsQuery = AffiliatePayout::find();

        if ($startDate > 0) {
            $clicksQuery->andWhere(['>=', 'created_at', $startDate]);
            $commissionsQuery->andWhere(['>=', 'created_at', $startDate]);
            $payoutsQuery->andWhere(['>=', 'created_at', $startDate]);
        }

        return [
            'total_affiliates' => $affiliatesQuery->count(),
            'active_affiliates' => Affiliate::findActive()->count(),
            'pending_affiliates' => Affiliate::findPending()->count(),
            'total_clicks' => $clicksQuery->count(),
            'total_conversions' => (clone $clicksQuery)->andWhere(['converted' => 1])->count(),
            'total_commissions' => $commissionsQuery->sum('commission_amount') ?: 0,
            'pending_commissions' => AffiliateCommission::findPending()->sum('commission_amount') ?: 0,
            'total_payouts' => AffiliatePayout::findByStatus(AffiliatePayout::STATUS_COMPLETED)->sum('amount') ?: 0,
            'pending_payouts' => AffiliatePayout::findPending()->sum('amount') ?: 0,
        ];
    }

    /**
     * Get top affiliates
     *
     * @param int $limit
     * @param string $orderBy 'conversions', 'earned', 'clicks'
     * @return Affiliate[]
     */
    public static function getTopAffiliates($limit = 10, $orderBy = 'earned')
    {
        $query = Affiliate::findActive()->limit($limit);

        switch ($orderBy) {
            case 'conversions':
                $query->orderBy(['total_conversions' => SORT_DESC]);
                break;
            case 'clicks':
                $query->orderBy(['total_clicks' => SORT_DESC]);
                break;
            default:
                $query->orderBy(['total_earned' => SORT_DESC]);
        }

        return $query->all();
    }

    // =========================================================================
    // Dashboard Methods
    // =========================================================================

    /**
     * Get affiliate dashboard data
     *
     * @param int $userId
     * @return array|null
     */
    public static function getDashboard($userId)
    {
        $affiliate = self::getByUser($userId);
        if (!$affiliate) {
            return null;
        }

        return [
            'affiliate' => $affiliate,
            'stats' => self::getAffiliateStats($affiliate->id),
            'recent_clicks' => AffiliateClick::findByAffiliate($affiliate->id)->limit(10)->all(),
            'recent_commissions' => AffiliateCommission::findByAffiliate($affiliate->id)->limit(10)->all(),
            'recent_payouts' => AffiliatePayout::findByAffiliate($affiliate->id)->limit(5)->all(),
            'referral_url' => $affiliate->getReferralUrl(),
        ];
    }
}
