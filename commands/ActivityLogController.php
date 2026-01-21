<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use app\models\ActivityLog;
use app\helpers\ConfigHelper;

/**
 * Activity Log management commands
 *
 * Usage:
 *   ./yii activity-log/cleanup        - Cleanup old logs using system setting
 *   ./yii activity-log/cleanup 30     - Cleanup logs older than 30 days
 *   ./yii activity-log/count          - Count total activity logs
 *   ./yii activity-log/stats          - Display statistics about activity logs
 */
class ActivityLogController extends Controller
{
    /**
     * Cleanup old activity logs
     *
     * @param int|null $days Number of days to keep (default: from system setting or 90)
     * @return int Exit code
     */
    public function actionCleanup($days = null)
    {
        if ($days === null) {
            $days = ConfigHelper::getInt('activity_log_retention_days', 90);
        }

        $this->stdout("Cleaning up activity logs older than {$days} days...\n");

        $deletedCount = ActivityLog::deleteOldLogs($days);

        if ($deletedCount > 0) {
            $this->stdout("Successfully deleted {$deletedCount} old activity log(s).\n", \yii\helpers\Console::FG_GREEN);
        } else {
            $this->stdout("No old logs to delete.\n", \yii\helpers\Console::FG_YELLOW);
        }

        return ExitCode::OK;
    }

    /**
     * Count total activity logs
     *
     * @return int Exit code
     */
    public function actionCount()
    {
        $total = ActivityLog::find()->count();
        $authenticated = ActivityLog::find()->where(['IS NOT', 'user_id', null])->count();
        $anonymous = ActivityLog::find()->where(['IS', 'user_id', null])->count();

        $this->stdout("Activity Log Statistics:\n", \yii\helpers\Console::BOLD);
        $this->stdout("  Total logs: {$total}\n");
        $this->stdout("  Authenticated: {$authenticated}\n");
        $this->stdout("  Anonymous: {$anonymous}\n");

        return ExitCode::OK;
    }

    /**
     * Display statistics about activity logs
     *
     * @return int Exit code
     */
    public function actionStats()
    {
        $this->stdout("Activity Log Statistics\n", \yii\helpers\Console::BOLD . \yii\helpers\Console::FG_CYAN);
        $this->stdout(str_repeat('=', 50) . "\n\n");

        // Total logs
        $total = ActivityLog::find()->count();
        $this->stdout("Total Logs: {$total}\n", \yii\helpers\Console::FG_GREEN);

        // Logs by action type
        $this->stdout("\nTop 10 Actions:\n", \yii\helpers\Console::BOLD);
        $actions = ActivityLog::find()
            ->select(['action', 'COUNT(*) as count'])
            ->groupBy('action')
            ->orderBy(['count' => SORT_DESC])
            ->limit(10)
            ->asArray()
            ->all();

        foreach ($actions as $action) {
            $this->stdout("  {$action['action']}: {$action['count']}\n");
        }

        // Logs by user (top 10)
        $this->stdout("\nTop 10 Users:\n", \yii\helpers\Console::BOLD);
        $users = ActivityLog::find()
            ->select(['user_id', 'COUNT(*) as count'])
            ->where(['IS NOT', 'user_id', null])
            ->groupBy('user_id')
            ->orderBy(['count' => SORT_DESC])
            ->limit(10)
            ->asArray()
            ->all();

        foreach ($users as $user) {
            $username = \app\models\User::findOne($user['user_id'])->username ?? 'Unknown';
            $this->stdout("  {$username} (ID: {$user['user_id']}): {$user['count']}\n");
        }

        // Recent logs (last 24 hours)
        $recent = ActivityLog::find()
            ->where(['>=', 'created_at', time() - 86400])
            ->count();
        $this->stdout("\nLogs (Last 24 hours): {$recent}\n", \yii\helpers\Console::FG_YELLOW);

        // Oldest log
        $oldest = ActivityLog::find()->orderBy(['created_at' => SORT_ASC])->one();
        if ($oldest) {
            $date = date('Y-m-d H:i:s', $oldest->created_at);
            $this->stdout("Oldest Log: {$date}\n");
        }

        // Newest log
        $newest = ActivityLog::find()->orderBy(['created_at' => SORT_DESC])->one();
        if ($newest) {
            $date = date('Y-m-d H:i:s', $newest->created_at);
            $this->stdout("Newest Log: {$date}\n");
        }

        $this->stdout("\n");

        return ExitCode::OK;
    }

    /**
     * Clear ALL activity logs (with confirmation)
     *
     * WARNING: This will delete ALL activity logs!
     *
     * @return int Exit code
     */
    public function actionClear()
    {
        $total = ActivityLog::find()->count();

        $this->stdout("WARNING: This will delete ALL {$total} activity log(s)!\n", \yii\helpers\Console::FG_RED . \yii\helpers\Console::BOLD);
        $confirm = $this->prompt("Are you sure you want to continue? (yes/no):");

        if ($confirm !== 'yes') {
            $this->stdout("Aborted.\n", \yii\helpers\Console::FG_YELLOW);
            return ExitCode::OK;
        }

        $deletedCount = ActivityLog::deleteAll();
        $this->stdout("Deleted {$deletedCount} activity log(s).\n", \yii\helpers\Console::FG_GREEN);

        return ExitCode::OK;
    }
}
