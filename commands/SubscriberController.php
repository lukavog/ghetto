<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use app\helpers\SubscriberHelper;
use app\models\Subscriber;

/**
 * Subscriber management commands
 *
 * Usage:
 * php yii subscriber/cleanup                # Cleanup old unverified subscribers (default: 7 days)
 * php yii subscriber/cleanup 14             # Cleanup subscribers older than 14 days
 * php yii subscriber/stats                  # Show subscriber statistics
 */
class SubscriberController extends Controller
{
    /**
     * Cleanup old unverified subscribers
     *
     * @param int $days Number of days after which to delete unverified subscribers
     * @return int Exit code
     */
    public function actionCleanup($days = null)
    {
        if (!SubscriberHelper::isEnabled()) {
            $this->stdout("Newsletter feature is disabled.\n");
            return ExitCode::OK;
        }

        if ($days === null) {
            $days = SubscriberHelper::getConfig('cleanup.unverifiedDays', 7);
        }

        $this->stdout("Cleaning up unverified subscribers older than {$days} days...\n");

        $deletedCount = SubscriberHelper::cleanupUnverified((int)$days);

        $this->stdout("Successfully deleted {$deletedCount} old unverified subscriber(s).\n");

        return ExitCode::OK;
    }

    /**
     * Show subscriber statistics
     *
     * @return int Exit code
     */
    public function actionStats()
    {
        if (!SubscriberHelper::isEnabled()) {
            $this->stdout("Newsletter feature is disabled.\n");
            return ExitCode::OK;
        }

        $activeCount = SubscriberHelper::getSubscriberCount();
        $pendingCount = SubscriberHelper::getPendingCount();

        // Get unsubscribed count
        $unsubscribedCount = Subscriber::find()
            ->where(['status' => Subscriber::STATUS_UNSUBSCRIBED])
            ->andWhere(['deleted_at' => null])
            ->count();

        // Get total count (excluding soft-deleted)
        $totalCount = Subscriber::find()
            ->where(['deleted_at' => null])
            ->count();

        $this->stdout("\n=== Newsletter Subscriber Statistics ===\n");
        $this->stdout("Active subscribers:       {$activeCount}\n");
        $this->stdout("Pending verification:     {$pendingCount}\n");
        $this->stdout("Unsubscribed:             {$unsubscribedCount}\n");
        $this->stdout("Total (non-deleted):      {$totalCount}\n");
        $this->stdout("========================================\n\n");

        return ExitCode::OK;
    }

    /**
     * Resend verification email to a pending subscriber
     *
     * @param string $email Subscriber email address
     * @return int Exit code
     */
    public function actionResendVerification($email)
    {
        if (!SubscriberHelper::isEnabled()) {
            $this->stdout("Newsletter feature is disabled.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $subscriber = Subscriber::findByEmail($email);

        if (!$subscriber) {
            $this->stdout("Subscriber not found: {$email}\n");
            return ExitCode::DATAERR;
        }

        if ($subscriber->isActive()) {
            $this->stdout("Subscriber is already active: {$email}\n");
            return ExitCode::OK;
        }

        if (!$subscriber->isPending()) {
            $this->stdout("Subscriber is not in pending status: {$email}\n");
            return ExitCode::DATAERR;
        }

        // Generate new token
        $subscriber->generateVerificationToken();
        if ($subscriber->save()) {
            if (SubscriberHelper::sendVerificationEmail($subscriber)) {
                $this->stdout("Verification email sent to: {$email}\n");
                return ExitCode::OK;
            } else {
                $this->stdout("Failed to send verification email to: {$email}\n");
                return ExitCode::UNSPECIFIED_ERROR;
            }
        } else {
            $this->stdout("Failed to update subscriber: {$email}\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * List all subscribers with optional filtering
     *
     * @param string $status Filter by status: active, pending, unsubscribed, all (default: active)
     * @param int $limit Maximum number of results to show (default: 100)
     * @return int Exit code
     */
    public function actionList($status = 'active', $limit = 100)
    {
        if (!SubscriberHelper::isEnabled()) {
            $this->stdout("Newsletter feature is disabled.\n");
            return ExitCode::OK;
        }

        // Build query
        $query = Subscriber::find()->where(['deleted_at' => null]);

        switch (strtolower($status)) {
            case 'active':
                $query->andWhere(['status' => Subscriber::STATUS_ACTIVE]);
                break;
            case 'pending':
                $query->andWhere(['status' => Subscriber::STATUS_PENDING]);
                break;
            case 'unsubscribed':
                $query->andWhere(['status' => Subscriber::STATUS_UNSUBSCRIBED]);
                break;
            case 'all':
                // No additional filter
                break;
            default:
                $this->stdout("Invalid status. Use: active, pending, unsubscribed, or all\n");
                return ExitCode::USAGE;
        }

        $subscribers = $query->limit($limit)->orderBy(['created_at' => SORT_DESC])->all();

        $this->stdout("\n=== Subscribers ({$status}) ===\n");
        $this->stdout(sprintf("%-40s %-15s %-20s\n", "Email", "Status", "Created"));
        $this->stdout(str_repeat("-", 75) . "\n");

        foreach ($subscribers as $subscriber) {
            $createdDate = date('Y-m-d H:i:s', $subscriber->created_at);
            $this->stdout(sprintf("%-40s %-15s %-20s\n",
                $subscriber->email,
                $subscriber->getStatusName(),
                $createdDate
            ));
        }

        $this->stdout("\nTotal: " . count($subscribers) . " subscriber(s)\n\n");

        return ExitCode::OK;
    }
}
