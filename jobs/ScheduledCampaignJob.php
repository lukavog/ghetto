<?php

namespace app\jobs;

use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\queue\Queue;
use app\models\EmailCampaign;

/**
 * Scheduled Campaign Job
 *
 * Checks for campaigns that are due to be sent and queues them.
 * This job should be run periodically via cron (e.g., every minute).
 *
 * Cron setup:
 *   * * * * * /path/to/yii queue/run --isolate=1
 *
 * Or schedule this job to run periodically:
 *   Yii::$app->queue->delay(60)->push(new ScheduledCampaignJob());
 *
 * Console command:
 *   ./yii campaign/process-scheduled
 */
class ScheduledCampaignJob extends BaseObject implements JobInterface
{
    /**
     * Execute the job
     *
     * @param Queue $queue
     */
    public function execute($queue)
    {
        // Find campaigns that are scheduled and due
        $campaigns = EmailCampaign::findDueForSending()->all();

        if (empty($campaigns)) {
            Yii::info('No scheduled campaigns due for sending', __METHOD__);
            return;
        }

        foreach ($campaigns as $campaign) {
            Yii::info("Processing scheduled campaign {$campaign->id}: {$campaign->name}", __METHOD__);

            // Queue the campaign for sending
            $queue->push(new SendCampaignJob([
                'campaignId' => $campaign->id,
            ]));
        }

        Yii::info('Queued ' . count($campaigns) . ' scheduled campaigns', __METHOD__);
    }
}
