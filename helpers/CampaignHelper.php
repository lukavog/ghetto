<?php

namespace app\helpers;

use Yii;
use yii\mail\MailerInterface;
use app\models\EmailCampaign;
use app\models\EmailCampaignList;
use app\models\EmailCampaignRecipient;
use app\models\Organization;
use app\models\Subscriber;
use app\models\CrmContact;
use app\models\User;
use app\models\Content;
use app\models\ContentEvent;
use app\models\Product;
use app\models\EmailLog;

/**
 * Campaign Helper
 *
 * Provides utility methods for managing email campaigns including:
 * - Campaign creation and duplication
 * - Audience building from multiple sources
 * - Email sending via organization or system SMTP
 * - Content compilation from Editor.js blocks
 * - Entity auto-population for events, products, content
 *
 * Usage:
 *   CampaignHelper::create(['name' => 'Test', 'subject' => 'Hello']);
 *   CampaignHelper::buildAudience($campaignId);
 *   CampaignHelper::queueCampaign($campaignId);
 */
class CampaignHelper
{
    /**
     * Check if campaigns feature is enabled
     *
     * @return bool
     */
    public static function isEnabled(): bool
    {
        return Yii::$app->params['features']['campaigns'] ?? false;
    }

    /**
     * Get campaign configuration
     *
     * @param string|null $key Config key (null for all)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig(?string $key = null, $default = null)
    {
        $config = Yii::$app->params['campaigns'] ?? [];

        if ($key === null) {
            return $config;
        }

        // Support nested keys like 'sending.batchSize'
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

    // =========================================================================
    // Campaign Creation
    // =========================================================================

    /**
     * Create a new campaign
     *
     * @param array $data Campaign data
     * @param int|null $organizationId Organization ID (null for site-wide)
     * @return EmailCampaign|null
     */
    public static function create(array $data, ?int $organizationId = null): ?EmailCampaign
    {
        $campaign = new EmailCampaign();
        $campaign->organization_id = $organizationId;
        $campaign->attributes = $data;

        if ($campaign->save()) {
            return $campaign;
        }

        Yii::warning('Failed to create campaign: ' . json_encode($campaign->errors), __METHOD__);
        return null;
    }

    /**
     * Duplicate an existing campaign
     *
     * @param int $campaignId
     * @return EmailCampaign|null
     */
    public static function duplicate(int $campaignId): ?EmailCampaign
    {
        $campaign = EmailCampaign::findOne($campaignId);
        if (!$campaign) {
            return null;
        }

        return $campaign->duplicate();
    }

    // =========================================================================
    // Audience Building
    // =========================================================================

    /**
     * Build audience for a campaign from its linked lists
     *
     * @param int $campaignId
     * @return int Number of recipients added
     */
    public static function buildAudience(int $campaignId): int
    {
        $campaign = EmailCampaign::findOne($campaignId);
        if (!$campaign) {
            return 0;
        }

        $totalAdded = 0;

        // Get recipients from all linked lists
        foreach ($campaign->lists as $list) {
            $recipients = $list->getRecipients();
            $added = EmailCampaignRecipient::createFromList($campaignId, $recipients);
            $totalAdded += $added;
        }

        // Update campaign total
        $campaign->updateRecipientCount();

        return $totalAdded;
    }

    /**
     * Build audience from specified sources and filters
     *
     * @param array $sources Array of source types: ['subscribers', 'contacts', 'users']
     * @param array $filters Filter criteria
     * @param int|null $organizationId Organization ID for context
     * @return array Array of recipient data
     */
    public static function buildAudienceFromSources(array $sources, array $filters = [], ?int $organizationId = null): array
    {
        $recipients = [];
        $seenEmails = [];

        // Get subscribers
        if (in_array('subscribers', $sources)) {
            $query = Subscriber::find()
                ->select(['id', 'email', 'user_id'])
                ->where(['status' => Subscriber::STATUS_ACTIVE])
                ->andWhere(['deleted_at' => null]);

            foreach ($query->each() as $subscriber) {
                $email = strtolower($subscriber->email);
                if (!isset($seenEmails[$email])) {
                    $recipients[] = [
                        'email' => $subscriber->email,
                        'name' => null,
                        'subscriber_id' => $subscriber->id,
                        'contact_id' => null,
                        'user_id' => $subscriber->user_id,
                    ];
                    $seenEmails[$email] = true;
                }
            }
        }

        // Get CRM contacts
        if (in_array('contacts', $sources)) {
            $query = CrmContact::find()
                ->select(['id', 'email', 'first_name', 'last_name', 'user_id'])
                ->where(['not', ['email' => null]])
                ->andWhere(['not', ['email' => '']]);

            if ($organizationId) {
                $query->andWhere(['organization_id' => $organizationId]);
            }

            if (!empty($filters['requireMarketingConsent'])) {
                $query->andWhere(['marketing_consent' => 1]);
            }

            foreach ($query->each() as $contact) {
                $email = strtolower($contact->email);
                if (!isset($seenEmails[$email])) {
                    $name = trim($contact->first_name . ' ' . $contact->last_name);
                    $recipients[] = [
                        'email' => $contact->email,
                        'name' => $name ?: null,
                        'subscriber_id' => null,
                        'contact_id' => $contact->id,
                        'user_id' => $contact->user_id,
                    ];
                    $seenEmails[$email] = true;
                }
            }
        }

        // Get users
        if (in_array('users', $sources)) {
            $query = User::find()
                ->select(['id', 'email', 'username'])
                ->where(['status' => User::STATUS_ACTIVE]);

            foreach ($query->each() as $user) {
                $email = strtolower($user->email);
                if (!isset($seenEmails[$email])) {
                    $recipients[] = [
                        'email' => $user->email,
                        'name' => $user->username,
                        'subscriber_id' => null,
                        'contact_id' => null,
                        'user_id' => $user->id,
                    ];
                    $seenEmails[$email] = true;
                }
            }
        }

        return $recipients;
    }

    /**
     * Get recipient count preview without creating recipients
     *
     * @param array $sources
     * @param array $filters
     * @param int|null $organizationId
     * @return int
     */
    public static function previewRecipientCount(array $sources, array $filters = [], ?int $organizationId = null): int
    {
        $recipients = self::buildAudienceFromSources($sources, $filters, $organizationId);
        return count($recipients);
    }

    // =========================================================================
    // Email Sending
    // =========================================================================

    /**
     * Queue a campaign for sending
     *
     * @param int $campaignId
     * @return bool
     */
    public static function queueCampaign(int $campaignId): bool
    {
        $campaign = EmailCampaign::findOne($campaignId);
        if (!$campaign || !$campaign->canSend()) {
            return false;
        }

        // Check if queue component exists
        if (!Yii::$app->has('queue')) {
            Yii::warning('Queue component not configured, sending synchronously', __METHOD__);
            return self::sendCampaignSync($campaignId);
        }

        // Queue the send job
        $jobId = Yii::$app->queue->push(new \app\jobs\SendCampaignJob([
            'campaignId' => $campaignId,
        ]));

        return $jobId !== null;
    }

    /**
     * Send campaign synchronously (fallback when queue is not available)
     *
     * @param int $campaignId
     * @return bool
     */
    public static function sendCampaignSync(int $campaignId): bool
    {
        $campaign = EmailCampaign::findOne($campaignId);
        if (!$campaign || !$campaign->canSend()) {
            return false;
        }

        $campaign->startSending();

        $recipients = $campaign->getRecipients()
            ->where(['status' => EmailCampaignRecipient::STATUS_PENDING])
            ->all();

        foreach ($recipients as $recipient) {
            $recipient->markQueued();
            self::sendToRecipient($campaign, $recipient);
        }

        $campaign->markComplete();

        return true;
    }

    /**
     * Send email to a single recipient
     *
     * @param EmailCampaign $campaign
     * @param EmailCampaignRecipient $recipient
     * @return bool
     */
    public static function sendToRecipient(EmailCampaign $campaign, EmailCampaignRecipient $recipient): bool
    {
        try {
            // Get mailer for organization
            $mailer = self::getMailerForOrganization($campaign->organization_id);

            // Render content with merge data
            $html = self::renderContent($campaign, $recipient);
            $text = self::renderPlainText($campaign, $recipient);

            // Create email log for tracking
            $log = EmailTrackingHelper::createLog(
                'campaign_' . $campaign->id,
                $recipient->email,
                $campaign->subject,
                $recipient->user_id,
                ['campaign_id' => $campaign->id, 'recipient_id' => $recipient->id]
            );

            // Add tracking pixel if enabled
            if ($log && EmailTrackingHelper::isOpenTrackingEnabled()) {
                $html .= EmailTrackingHelper::generateTrackingPixel($log->tracking_id);
            }

            // Get from address
            $fromEmail = $campaign->from_email;
            $fromName = $campaign->from_name;

            if (!$fromEmail && $campaign->organization) {
                $fromEmail = $campaign->organization->getCampaignFromEmail();
                $fromName = $campaign->organization->getCampaignFromName();
            }

            if (!$fromEmail) {
                $fromEmail = ConfigHelper::getEmailFromAddress();
                $fromName = $fromName ?: ConfigHelper::getEmailFromName();
            }

            // Compose and send message
            $message = $mailer->compose()
                ->setFrom([$fromEmail => $fromName])
                ->setTo($recipient->email)
                ->setSubject(self::replaceMergeTags($campaign->subject, $recipient->getMergeDataArray()));

            if ($recipient->name) {
                $message->setTo([$recipient->email => $recipient->name]);
            }

            if ($campaign->reply_to) {
                $message->setReplyTo($campaign->reply_to);
            }

            $message->setHtmlBody($html);
            $message->setTextBody($text);

            $result = $message->send();

            if ($result) {
                $recipient->markSent($log ? $log->id : null);
                if ($log) {
                    EmailTrackingHelper::markSent($log);
                }
                return true;
            }

            $recipient->markFailed('Send returned false');
            if ($log) {
                EmailTrackingHelper::markFailed($log, 'Send returned false');
            }
            return false;

        } catch (\Exception $e) {
            Yii::error('Campaign email send failed: ' . $e->getMessage(), __METHOD__);
            $recipient->markFailed($e->getMessage());
            return false;
        }
    }

    /**
     * Get mailer for organization (with custom SMTP if configured)
     *
     * @param int|null $organizationId
     * @return MailerInterface
     */
    public static function getMailerForOrganization(?int $organizationId): MailerInterface
    {
        // Use default mailer if no organization
        if (!$organizationId) {
            return Yii::$app->mailer;
        }

        $org = Organization::findOne($organizationId);
        if (!$org || !$org->hasSmtpSettings()) {
            return Yii::$app->mailer;
        }

        $smtp = $org->getSmtpSettings();

        // Create custom mailer with org SMTP
        $transport = [
            'class' => 'Swift_SmtpTransport',
            'host' => $smtp['host'],
            'port' => $smtp['port'] ?? 587,
            'encryption' => $smtp['encryption'] ?? 'tls',
        ];

        if (!empty($smtp['username'])) {
            $transport['username'] = $smtp['username'];
        }
        if (!empty($smtp['password'])) {
            $transport['password'] = $smtp['password'];
        }

        return Yii::createObject([
            'class' => 'yii\swiftmailer\Mailer',
            'transport' => $transport,
            'useFileTransport' => false,
        ]);
    }

    // =========================================================================
    // Content Compilation
    // =========================================================================

    /**
     * Render campaign content for a recipient
     *
     * @param EmailCampaign $campaign
     * @param EmailCampaignRecipient $recipient
     * @return string HTML content
     */
    public static function renderContent(EmailCampaign $campaign, EmailCampaignRecipient $recipient): string
    {
        // Use cached HTML if available
        if (!empty($campaign->content_html)) {
            return self::replaceMergeTags($campaign->content_html, $recipient->getMergeDataArray());
        }

        // Compile from blocks
        $blocks = $campaign->getContentBlocksArray();
        $html = self::compileBlocks($blocks);

        // Replace merge tags
        return self::replaceMergeTags($html, $recipient->getMergeDataArray());
    }

    /**
     * Render plain text version
     *
     * @param EmailCampaign $campaign
     * @param EmailCampaignRecipient $recipient
     * @return string
     */
    public static function renderPlainText(EmailCampaign $campaign, EmailCampaignRecipient $recipient): string
    {
        if (!empty($campaign->content_text)) {
            return self::replaceMergeTags($campaign->content_text, $recipient->getMergeDataArray());
        }

        // Strip HTML from rendered content
        $html = self::renderContent($campaign, $recipient);
        return strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $html));
    }

    /**
     * Compile Editor.js blocks to HTML
     *
     * @param array $blocks
     * @return string
     */
    public static function compileBlocks(array $blocks): string
    {
        if (empty($blocks)) {
            return '';
        }

        // Handle Editor.js format
        $blockList = $blocks['blocks'] ?? $blocks;

        $html = '';
        foreach ($blockList as $block) {
            $type = $block['type'] ?? 'paragraph';
            $data = $block['data'] ?? [];

            switch ($type) {
                case 'header':
                    $level = $data['level'] ?? 2;
                    $html .= "<h{$level}>" . ($data['text'] ?? '') . "</h{$level}>\n";
                    break;

                case 'paragraph':
                    $html .= '<p>' . ($data['text'] ?? '') . "</p>\n";
                    break;

                case 'list':
                    $tag = ($data['style'] ?? 'unordered') === 'ordered' ? 'ol' : 'ul';
                    $html .= "<{$tag}>\n";
                    foreach ($data['items'] ?? [] as $item) {
                        $html .= '<li>' . $item . "</li>\n";
                    }
                    $html .= "</{$tag}>\n";
                    break;

                case 'image':
                    $src = $data['file']['url'] ?? $data['url'] ?? '';
                    $caption = $data['caption'] ?? '';
                    $html .= '<img src="' . htmlspecialchars($src) . '" alt="' . htmlspecialchars($caption) . "\" style=\"max-width:100%;height:auto;\" />\n";
                    if ($caption) {
                        $html .= '<p class="caption">' . $caption . "</p>\n";
                    }
                    break;

                case 'quote':
                    $html .= '<blockquote>' . ($data['text'] ?? '') . "</blockquote>\n";
                    if (!empty($data['caption'])) {
                        $html .= '<cite>' . $data['caption'] . "</cite>\n";
                    }
                    break;

                case 'delimiter':
                    $html .= "<hr />\n";
                    break;

                case 'button':
                    $href = $data['link'] ?? '#';
                    $text = $data['text'] ?? T::t('Click Here');
                    $html .= '<p><a href="' . htmlspecialchars($href) . '" style="display:inline-block;padding:12px 24px;background:#007bff;color:#fff;text-decoration:none;border-radius:4px;">' . htmlspecialchars($text) . "</a></p>\n";
                    break;

                default:
                    // Fallback for unknown block types
                    if (!empty($data['text'])) {
                        $html .= '<p>' . $data['text'] . "</p>\n";
                    }
            }
        }

        return $html;
    }

    /**
     * Replace merge tags in content
     *
     * @param string $content
     * @param array $mergeData
     * @return string
     */
    public static function replaceMergeTags(string $content, array $mergeData): string
    {
        foreach ($mergeData as $key => $value) {
            if (is_string($value) || is_numeric($value)) {
                $content = str_replace('{{' . $key . '}}', $value, $content);
                $content = str_replace('{{ ' . $key . ' }}', $value, $content);
            }
        }

        // Add common merge tags
        $content = str_replace('{{site_name}}', Yii::$app->name, $content);
        $content = str_replace('{{ site_name }}', Yii::$app->name, $content);
        $content = str_replace('{{current_year}}', date('Y'), $content);
        $content = str_replace('{{ current_year }}', date('Y'), $content);

        return $content;
    }

    // =========================================================================
    // Entity Auto-Population
    // =========================================================================

    /**
     * Populate campaign content from linked entity
     *
     * @param string $entityType Entity type (event, product, content)
     * @param int $entityId Entity ID
     * @return array Content data for campaign
     */
    public static function populateFromEntity(string $entityType, int $entityId): array
    {
        switch ($entityType) {
            case EmailCampaign::ENTITY_EVENT:
                return self::populateFromEvent($entityId);

            case EmailCampaign::ENTITY_PRODUCT:
                return self::populateFromProduct($entityId);

            case EmailCampaign::ENTITY_CONTENT:
                return self::populateFromContent($entityId);

            default:
                return [];
        }
    }

    /**
     * Populate from event
     *
     * @param int $eventId
     * @return array
     */
    protected static function populateFromEvent(int $eventId): array
    {
        $event = ContentEvent::findOne($eventId);
        if (!$event || !$event->content) {
            return [];
        }

        $content = $event->content;

        return [
            'name' => T::t('Campaign for: {title}', ['title' => $content->title]),
            'subject' => $content->title,
            'preview_text' => $content->excerpt,
            'content_blocks' => json_encode([
                'blocks' => [
                    ['type' => 'header', 'data' => ['text' => $content->title, 'level' => 1]],
                    ['type' => 'paragraph', 'data' => ['text' => $content->excerpt]],
                    ['type' => 'paragraph', 'data' => ['text' => T::t('Date: {date}', ['date' => Yii::$app->formatter->asDatetime($event->start_datetime)])]],
                    ['type' => 'paragraph', 'data' => ['text' => T::t('Location: {location}', ['location' => $event->location_name])]],
                    ['type' => 'button', 'data' => ['text' => T::t('Register Now'), 'link' => $content->getUrl()]],
                ],
            ]),
        ];
    }

    /**
     * Populate from product
     *
     * @param int $productId
     * @return array
     */
    protected static function populateFromProduct(int $productId): array
    {
        $product = Product::findOne($productId);
        if (!$product) {
            return [];
        }

        return [
            'name' => T::t('Campaign for: {title}', ['title' => $product->name]),
            'subject' => $product->name,
            'preview_text' => $product->short_description,
            'content_blocks' => json_encode([
                'blocks' => [
                    ['type' => 'header', 'data' => ['text' => $product->name, 'level' => 1]],
                    ['type' => 'paragraph', 'data' => ['text' => $product->short_description]],
                    ['type' => 'paragraph', 'data' => ['text' => T::t('Price: {price}', ['price' => Yii::$app->formatter->asCurrency($product->price, $product->currency)])]],
                    ['type' => 'button', 'data' => ['text' => T::t('View Product'), 'link' => $product->getUrl()]],
                ],
            ]),
        ];
    }

    /**
     * Populate from content
     *
     * @param int $contentId
     * @return array
     */
    protected static function populateFromContent(int $contentId): array
    {
        $content = Content::findOne($contentId);
        if (!$content) {
            return [];
        }

        return [
            'name' => T::t('Campaign for: {title}', ['title' => $content->title]),
            'subject' => $content->title,
            'preview_text' => $content->excerpt,
            'content_blocks' => json_encode([
                'blocks' => [
                    ['type' => 'header', 'data' => ['text' => $content->title, 'level' => 1]],
                    ['type' => 'paragraph', 'data' => ['text' => $content->excerpt]],
                    ['type' => 'button', 'data' => ['text' => T::t('Read More'), 'link' => $content->getUrl()]],
                ],
            ]),
        ];
    }

    // =========================================================================
    // Statistics
    // =========================================================================

    /**
     * Get campaign statistics summary
     *
     * @param int|null $organizationId Filter by organization
     * @param int $days Number of days to look back
     * @return array
     */
    public static function getStats(?int $organizationId = null, int $days = 30): array
    {
        $query = EmailCampaign::find()
            ->where(['deleted_at' => null])
            ->andWhere(['>=', 'created_at', time() - ($days * 86400)]);

        if ($organizationId !== null) {
            $query->andWhere(['organization_id' => $organizationId]);
        }

        $campaigns = $query->all();

        $stats = [
            'total_campaigns' => count($campaigns),
            'sent_campaigns' => 0,
            'total_sent' => 0,
            'total_opened' => 0,
            'total_clicked' => 0,
            'total_bounced' => 0,
            'total_unsubscribed' => 0,
            'avg_open_rate' => 0,
            'avg_click_rate' => 0,
        ];

        $openRates = [];
        $clickRates = [];

        foreach ($campaigns as $campaign) {
            if ($campaign->status === EmailCampaign::STATUS_SENT) {
                $stats['sent_campaigns']++;
                $stats['total_sent'] += $campaign->sent_count;
                $stats['total_opened'] += $campaign->opened_count;
                $stats['total_clicked'] += $campaign->clicked_count;
                $stats['total_bounced'] += $campaign->bounced_count;
                $stats['total_unsubscribed'] += $campaign->unsubscribed_count;

                if ($campaign->sent_count > 0) {
                    $openRates[] = ($campaign->opened_count / $campaign->sent_count) * 100;
                    if ($campaign->opened_count > 0) {
                        $clickRates[] = ($campaign->clicked_count / $campaign->opened_count) * 100;
                    }
                }
            }
        }

        if (!empty($openRates)) {
            $stats['avg_open_rate'] = round(array_sum($openRates) / count($openRates), 2);
        }
        if (!empty($clickRates)) {
            $stats['avg_click_rate'] = round(array_sum($clickRates) / count($clickRates), 2);
        }

        return $stats;
    }

    /**
     * Get statistics for a specific campaign
     *
     * @param int $campaignId
     * @return array
     */
    public static function getCampaignStats(int $campaignId): array
    {
        $campaign = EmailCampaign::findOne($campaignId);
        if (!$campaign) {
            return [];
        }

        return $campaign->getStats();
    }
}
