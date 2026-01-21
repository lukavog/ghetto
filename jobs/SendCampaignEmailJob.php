<?php

namespace app\jobs;

use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\queue\Queue;
use yii\queue\RetryableJobInterface;
use app\models\EmailCampaign;
use app\models\EmailCampaignRecipient;
use app\helpers\CampaignHelper;

/**
 * Send Campaign Email Job
 *
 * Sends a single campaign email to one recipient.
 * Implements RetryableJobInterface for automatic retries on failure.
 *
 * Usage:
 *   Yii::$app->queue->push(new SendCampaignEmailJob([
 *       'campaignId' => 123,
 *       'recipientId' => 456,
 *   ]));
 */
class SendCampaignEmailJob extends BaseObject implements JobInterface, RetryableJobInterface
{
    /**
     * @var int Campaign ID
     */
    public $campaignId;

    /**
     * @var int Recipient ID
     */
    public $recipientId;

    /**
     * Execute the job
     *
     * @param Queue $queue
     */
    public function execute($queue)
    {
        $campaign = EmailCampaign::findOne($this->campaignId);
        $recipient = EmailCampaignRecipient::findOne($this->recipientId);

        if (!$campaign || !$recipient) {
            Yii::warning("Campaign or recipient not found: campaign={$this->campaignId}, recipient={$this->recipientId}", __METHOD__);
            return;
        }

        // Check if recipient is still queued (hasn't been processed)
        if ($recipient->status !== EmailCampaignRecipient::STATUS_QUEUED) {
            Yii::info("Recipient {$this->recipientId} already processed (status: {$recipient->status})", __METHOD__);
            return;
        }

        // Check if campaign is paused or cancelled
        if ($campaign->isPaused()) {
            Yii::info("Campaign {$this->campaignId} is paused, skipping recipient {$this->recipientId}", __METHOD__);
            return;
        }

        if ($campaign->isCancelled()) {
            Yii::info("Campaign {$this->campaignId} is cancelled, skipping recipient {$this->recipientId}", __METHOD__);
            $recipient->markFailed('Campaign cancelled');
            return;
        }

        // Send the email
        $success = CampaignHelper::sendToRecipient($campaign, $recipient);

        // Update campaign counters
        if ($success) {
            EmailCampaign::updateAllCounters(['sent_count' => 1], ['id' => $this->campaignId]);
            Yii::info("Email sent to {$recipient->email} for campaign {$this->campaignId}", __METHOD__);
        } else {
            EmailCampaign::updateAllCounters(['failed_count' => 1], ['id' => $this->campaignId]);
            Yii::warning("Failed to send email to {$recipient->email} for campaign {$this->campaignId}", __METHOD__);
        }
    }

    /**
     * @return int Time to reserve in seconds
     */
    public function getTtr()
    {
        return 5 * 60; // 5 minutes
    }

    /**
     * @param int $attempt
     * @param \Exception|\Throwable $error
     * @return bool Whether to retry
     */
    public function canRetry($attempt, $error)
    {
        $maxRetries = CampaignHelper::getConfig('sending.retryAttempts', 3);
        return $attempt < $maxRetries;
    }
}
