<?php

namespace app\jobs;

use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\queue\Queue;
use app\models\EmailCampaign;
use app\models\EmailCampaignRecipient;

/**
 * Check Campaign Completion Job
 *
 * Checks if all recipients have been processed and marks the campaign as complete.
 * Handles the case where some emails may still be in the queue.
 *
 * Usage:
 *   Yii::$app->queue->delay(60)->push(new CheckCampaignCompletionJob([
 *       'campaignId' => 123,
 *   ]));
 */
class CheckCampaignCompletionJob extends BaseObject implements JobInterface
{
    /**
     * @var int Campaign ID to check
     */
    public $campaignId;

    /**
     * @var int Maximum number of checks before forcing completion
     */
    public $maxChecks = 10;

    /**
     * @var int Current check number (incremented on retry)
     */
    public $checkNumber = 1;

    /**
     * Execute the job
     *
     * @param Queue $queue
     */
    public function execute($queue)
    {
        $campaign = EmailCampaign::findOne($this->campaignId);

        if (!$campaign) {
            Yii::warning("Campaign {$this->campaignId} not found", __METHOD__);
            return;
        }

        // Already completed
        if ($campaign->isSent()) {
            Yii::info("Campaign {$this->campaignId} already marked as sent", __METHOD__);
            return;
        }

        // Cancelled or paused - don't complete
        if ($campaign->isCancelled() || $campaign->isPaused()) {
            Yii::info("Campaign {$this->campaignId} is cancelled or paused, not completing", __METHOD__);
            return;
        }

        // Count pending and queued recipients
        $pendingCount = EmailCampaignRecipient::findPending($this->campaignId)->count();
        $queuedCount = EmailCampaignRecipient::findQueued($this->campaignId)->count();

        $totalPending = $pendingCount + $queuedCount;

        if ($totalPending === 0) {
            // All recipients processed, mark complete
            $campaign->markComplete();
            Yii::info("Campaign {$this->campaignId} marked as complete", __METHOD__);

            // Update final stats
            $this->updateFinalStats($campaign);
            return;
        }

        // Still have pending recipients
        Yii::info("Campaign {$this->campaignId} has {$totalPending} pending recipients (check {$this->checkNumber}/{$this->maxChecks})", __METHOD__);

        // If we've checked too many times, force completion
        if ($this->checkNumber >= $this->maxChecks) {
            Yii::warning("Campaign {$this->campaignId} forced completion after {$this->maxChecks} checks", __METHOD__);

            // Mark remaining queued recipients as failed
            EmailCampaignRecipient::updateAll(
                ['status' => EmailCampaignRecipient::STATUS_FAILED, 'error_message' => 'Timed out'],
                ['campaign_id' => $this->campaignId, 'status' => EmailCampaignRecipient::STATUS_QUEUED]
            );

            $campaign->markComplete();
            $this->updateFinalStats($campaign);
            return;
        }

        // Schedule another check
        $queue->delay(30)->push(new CheckCampaignCompletionJob([
            'campaignId' => $this->campaignId,
            'checkNumber' => $this->checkNumber + 1,
            'maxChecks' => $this->maxChecks,
        ]));
    }

    /**
     * Update final campaign statistics from recipient records
     *
     * @param EmailCampaign $campaign
     */
    protected function updateFinalStats(EmailCampaign $campaign)
    {
        // Recount from recipients table for accuracy
        $stats = EmailCampaignRecipient::find()
            ->select([
                'COUNT(*) as total',
                'SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent',
                'SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed',
                'SUM(CASE WHEN status = "bounced" THEN 1 ELSE 0 END) as bounced',
                'SUM(CASE WHEN status = "unsubscribed" THEN 1 ELSE 0 END) as unsubscribed',
                'SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened',
                'SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked',
            ])
            ->where(['campaign_id' => $campaign->id])
            ->asArray()
            ->one();

        if ($stats) {
            $campaign->total_recipients = (int) $stats['total'];
            $campaign->sent_count = (int) $stats['sent'];
            $campaign->failed_count = (int) $stats['failed'];
            $campaign->bounced_count = (int) $stats['bounced'];
            $campaign->unsubscribed_count = (int) $stats['unsubscribed'];
            $campaign->opened_count = (int) $stats['opened'];
            $campaign->clicked_count = (int) $stats['clicked'];
            $campaign->save(false);
        }
    }
}
