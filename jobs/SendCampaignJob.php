<?php

namespace app\jobs;

use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\queue\Queue;
use app\models\EmailCampaign;
use app\models\EmailCampaignRecipient;
use app\helpers\CampaignHelper;

/**
 * Send Campaign Job
 *
 * Coordinates the sending of a campaign by batching recipients
 * and queuing individual send jobs for each recipient.
 *
 * Usage:
 *   Yii::$app->queue->push(new SendCampaignJob(['campaignId' => 123]));
 */
class SendCampaignJob extends BaseObject implements JobInterface
{
    /**
     * @var int Campaign ID to send
     */
    public $campaignId;

    /**
     * @var int Batch size for processing recipients
     */
    public $batchSize = 100;

    /**
     * @var int Delay between batches in seconds
     */
    public $batchDelay = 5;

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

        // Check if campaign can be sent
        if (!$campaign->canSend() && !$campaign->isSending()) {
            Yii::warning("Campaign {$this->campaignId} cannot be sent (status: {$campaign->status})", __METHOD__);
            return;
        }

        // Mark campaign as sending if not already
        if (!$campaign->isSending()) {
            $campaign->startSending();
        }

        // Get batch size from config
        $batchSize = CampaignHelper::getConfig('sending.batchSize', $this->batchSize);
        $batchDelay = CampaignHelper::getConfig('sending.delayBetweenBatches', $this->batchDelay);

        // Get pending recipients
        $recipients = EmailCampaignRecipient::findPending($this->campaignId)
            ->limit($batchSize)
            ->all();

        if (empty($recipients)) {
            // No more pending recipients, check if complete
            $this->checkCompletion($campaign, $queue);
            return;
        }

        // Queue individual email jobs for each recipient
        foreach ($recipients as $recipient) {
            $recipient->markQueued();

            $queue->push(new SendCampaignEmailJob([
                'campaignId' => $this->campaignId,
                'recipientId' => $recipient->id,
            ]));
        }

        // Check for more pending recipients
        $remaining = EmailCampaignRecipient::findPending($this->campaignId)->count();

        if ($remaining > 0) {
            // Queue next batch with delay
            $queue->delay($batchDelay)->push(new SendCampaignJob([
                'campaignId' => $this->campaignId,
            ]));
        } else {
            // All batched, schedule completion check
            $queue->delay(60)->push(new CheckCampaignCompletionJob([
                'campaignId' => $this->campaignId,
            ]));
        }
    }

    /**
     * Check if campaign is complete
     *
     * @param EmailCampaign $campaign
     * @param Queue $queue
     */
    protected function checkCompletion(EmailCampaign $campaign, Queue $queue)
    {
        // Check for any queued recipients still pending
        $queuedCount = EmailCampaignRecipient::findQueued($this->campaignId)->count();

        if ($queuedCount > 0) {
            // Still have queued recipients, check again later
            $queue->delay(30)->push(new CheckCampaignCompletionJob([
                'campaignId' => $this->campaignId,
            ]));
        } else {
            // All done, mark complete
            $campaign->markComplete();
            Yii::info("Campaign {$this->campaignId} completed", __METHOD__);
        }
    }
}
