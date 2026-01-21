<?php

namespace app\helpers;

use Yii;
use app\models\CrmContact;
use app\models\CrmContactTag;
use app\models\CrmContactActivity;
use app\models\CrmDeal;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * CRM Helper
 *
 * Provides helper methods for CRM operations including contacts, tags, activities, and deals.
 */
class CrmHelper
{
    /**
     * Check if CRM feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['crm'] ?? false;
    }

    /**
     * Get CRM configuration
     *
     * @param string|null $key Dot notation key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['crm'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'crm_' . self::camelToSnake($key);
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
    // Contact Methods
    // =========================================================================

    /**
     * Get contacts with optional filters
     *
     * @param int $limit
     * @param array $options Filter options (type, status, assigned_to, organization_id)
     * @return CrmContact[]
     */
    public static function getContacts($limit = 20, $options = [])
    {
        $query = CrmContact::findActive()->limit($limit);

        if (!empty($options['type'])) {
            $query->andWhere(['type' => $options['type']]);
        }
        if (!empty($options['status'])) {
            $query->andWhere(['status' => $options['status']]);
        }
        if (!empty($options['assigned_to'])) {
            $query->andWhere(['assigned_to' => $options['assigned_to']]);
        }
        if (!empty($options['organization_id'])) {
            $query->andWhere(['organization_id' => $options['organization_id']]);
        }
        if (!empty($options['orderBy'])) {
            $query->orderBy($options['orderBy']);
        } else {
            $query->orderBy(['created_at' => SORT_DESC]);
        }

        return $query->all();
    }

    /**
     * Get leads
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return CrmContact[]
     */
    public static function getLeads($limit = 20, $organizationId = null)
    {
        return self::getContacts($limit, [
            'type' => CrmContact::TYPE_LEAD,
            'organization_id' => $organizationId,
        ]);
    }

    /**
     * Get customers
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return CrmContact[]
     */
    public static function getCustomers($limit = 20, $organizationId = null)
    {
        return self::getContacts($limit, [
            'type' => CrmContact::TYPE_CUSTOMER,
            'organization_id' => $organizationId,
        ]);
    }

    /**
     * Get recent contacts
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return CrmContact[]
     */
    public static function getRecent($limit = 10, $organizationId = null)
    {
        return self::getContacts($limit, [
            'organization_id' => $organizationId,
            'orderBy' => ['created_at' => SORT_DESC],
        ]);
    }

    /**
     * Get contacts by assigned user
     *
     * @param int $userId
     * @param int $limit
     * @return CrmContact[]
     */
    public static function getAssignedTo($userId, $limit = 50)
    {
        return self::getContacts($limit, [
            'assigned_to' => $userId,
        ]);
    }

    /**
     * Search contacts
     *
     * @param string $query
     * @param int $limit
     * @return CrmContact[]
     */
    public static function search($query, $limit = 20)
    {
        return CrmContact::search($query)->limit($limit)->all();
    }

    /**
     * Get or create contact by email
     *
     * @param string $email
     * @param array $data Additional contact data
     * @return CrmContact|null
     */
    public static function getOrCreateByEmail($email, $data = [])
    {
        $contact = CrmContact::findByEmail($email)->one();

        if ($contact) {
            return $contact;
        }

        $contact = new CrmContact();
        $contact->email = $email;
        $contact->type = $data['type'] ?? CrmContact::TYPE_LEAD;
        $contact->source = $data['source'] ?? 'unknown';

        if (isset($data['first_name'])) {
            $contact->first_name = $data['first_name'];
        }
        if (isset($data['last_name'])) {
            $contact->last_name = $data['last_name'];
        }
        if (isset($data['company'])) {
            $contact->company = $data['company'];
        }
        if (isset($data['phone'])) {
            $contact->phone = $data['phone'];
        }
        if (isset($data['organization_id'])) {
            $contact->organization_id = $data['organization_id'];
        }

        return $contact->save() ? $contact : null;
    }

    /**
     * Create contact
     *
     * @param array $data
     * @return CrmContact|null
     */
    public static function createContact($data)
    {
        $contact = new CrmContact();
        $contact->setAttributes($data, false);

        return $contact->save() ? $contact : null;
    }

    /**
     * Convert lead to customer
     *
     * @param int $contactId
     * @return bool
     */
    public static function convertToCustomer($contactId)
    {
        $contact = CrmContact::findOne($contactId);
        if (!$contact) {
            return false;
        }

        $result = $contact->convertToCustomer();

        if ($result) {
            // Log lead conversion
            ActivityLogHelper::log(
                'crm_lead_converted',
                'crm_contact',
                $contact->id,
                [
                    'email' => $contact->email,
                    'name' => $contact->name,
                    'old_type' => 'lead',
                    'new_type' => 'customer',
                ]
            );

            FlashHelper::success(T::t('Lead converted to customer successfully.'));
        }

        return $result;
    }

    // =========================================================================
    // Tag Methods
    // =========================================================================

    /**
     * Get all tags
     *
     * @param int|null $organizationId
     * @return CrmContactTag[]
     */
    public static function getTags($organizationId = null)
    {
        return CrmContactTag::findByOrganization($organizationId)->all();
    }

    /**
     * Get popular tags
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return CrmContactTag[]
     */
    public static function getPopularTags($limit = 10, $organizationId = null)
    {
        return CrmContactTag::findPopular($limit, $organizationId);
    }

    /**
     * Get or create tag
     *
     * @param string $name
     * @param int|null $organizationId
     * @return CrmContactTag
     */
    public static function getOrCreateTag($name, $organizationId = null)
    {
        return CrmContactTag::getOrCreate($name, $organizationId);
    }

    /**
     * Tag a contact
     *
     * @param int $contactId
     * @param int|string|CrmContactTag $tag Tag ID, name, or model
     * @param int|null $organizationId Required if $tag is a string
     * @return bool
     */
    public static function tagContact($contactId, $tag, $organizationId = null)
    {
        $contact = CrmContact::findOne($contactId);
        if (!$contact) {
            return false;
        }

        if (is_string($tag)) {
            $tag = self::getOrCreateTag($tag, $organizationId);
        }

        return $contact->addTag($tag);
    }

    /**
     * Remove tag from contact
     *
     * @param int $contactId
     * @param int|CrmContactTag $tag
     * @return bool
     */
    public static function untagContact($contactId, $tag)
    {
        $contact = CrmContact::findOne($contactId);
        if (!$contact) {
            return false;
        }

        return $contact->removeTag($tag);
    }

    // =========================================================================
    // Activity Methods
    // =========================================================================

    /**
     * Get recent activities
     *
     * @param int $limit
     * @param int|null $contactId
     * @return CrmContactActivity[]
     */
    public static function getRecentActivities($limit = 20, $contactId = null)
    {
        $query = CrmContactActivity::find()
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit);

        if ($contactId) {
            $query->andWhere(['contact_id' => $contactId]);
        }

        return $query->all();
    }

    /**
     * Get contact activities
     *
     * @param int $contactId
     * @param int $limit
     * @return CrmContactActivity[]
     */
    public static function getContactActivities($contactId, $limit = 50)
    {
        return CrmContactActivity::findByContact($contactId)->limit($limit)->all();
    }

    /**
     * Get scheduled activities
     *
     * @param int|null $userId Filter by assigned user
     * @param int $limit
     * @return CrmContactActivity[]
     */
    public static function getScheduledActivities($userId = null, $limit = 20)
    {
        $query = CrmContactActivity::findScheduled()->limit($limit);

        if ($userId) {
            $query->andWhere(['created_by' => $userId]);
        }

        return $query->all();
    }

    /**
     * Get overdue activities
     *
     * @param int|null $userId
     * @param int $limit
     * @return CrmContactActivity[]
     */
    public static function getOverdueActivities($userId = null, $limit = 20)
    {
        $query = CrmContactActivity::findOverdue()->limit($limit);

        if ($userId) {
            $query->andWhere(['created_by' => $userId]);
        }

        return $query->all();
    }

    /**
     * Log activity for contact
     *
     * @param int $contactId
     * @param string $type
     * @param string|null $subject
     * @param string|null $description
     * @param array $options
     * @return CrmContactActivity|null
     */
    public static function logActivity($contactId, $type, $subject = null, $description = null, $options = [])
    {
        $contact = CrmContact::findOne($contactId);
        if (!$contact) {
            return null;
        }
        return $contact->logActivity($type, $subject, $description, $options);
    }

    /**
     * Create note for contact
     *
     * @param int $contactId
     * @param string $description
     * @param array $options
     * @return CrmContactActivity|null
     */
    public static function createNote($contactId, $description, $options = [])
    {
        return CrmContactActivity::createNote($contactId, $description, $options);
    }

    /**
     * Log call for contact
     *
     * @param int $contactId
     * @param string $direction 'inbound' or 'outbound'
     * @param int|null $duration Duration in minutes
     * @param array $options
     * @return CrmContactActivity|null
     */
    public static function logCall($contactId, $direction, $duration = null, $options = [])
    {
        return CrmContactActivity::createCall($contactId, $direction, $duration, $options);
    }

    /**
     * Log email for contact
     *
     * @param int $contactId
     * @param string $direction 'inbound' or 'outbound'
     * @param string $subject
     * @param array $options
     * @return CrmContactActivity|null
     */
    public static function logEmail($contactId, $direction, $subject, $options = [])
    {
        return CrmContactActivity::createEmail($contactId, $direction, $subject, $options);
    }

    /**
     * Schedule meeting for contact
     *
     * @param int $contactId
     * @param string $subject
     * @param int $scheduledAt Unix timestamp
     * @param int|null $duration Duration in minutes
     * @param array $options
     * @return CrmContactActivity|null
     */
    public static function scheduleMeeting($contactId, $subject, $scheduledAt, $duration = null, $options = [])
    {
        return CrmContactActivity::scheduleMeeting($contactId, $subject, $scheduledAt, $duration, $options);
    }

    /**
     * Create task for contact
     *
     * @param int $contactId
     * @param string $subject
     * @param int|null $dueAt Unix timestamp
     * @param array $options
     * @return CrmContactActivity|null
     */
    public static function createTask($contactId, $subject, $dueAt = null, $options = [])
    {
        return CrmContactActivity::createTask($contactId, $subject, $dueAt, $options);
    }

    // =========================================================================
    // Deal Methods
    // =========================================================================

    /**
     * Get deals
     *
     * @param int $limit
     * @param array $options Filter options (stage, organization_id, assigned_to)
     * @return CrmDeal[]
     */
    public static function getDeals($limit = 20, $options = [])
    {
        $query = CrmDeal::find()->limit($limit);

        if (!empty($options['stage'])) {
            $query->andWhere(['stage' => $options['stage']]);
        }
        if (!empty($options['organization_id'])) {
            $query->andWhere(['organization_id' => $options['organization_id']]);
        }
        if (!empty($options['assigned_to'])) {
            $query->andWhere(['assigned_to' => $options['assigned_to']]);
        }
        if (isset($options['open']) && $options['open']) {
            $query->andWhere(['not in', 'stage', [CrmDeal::STAGE_WON, CrmDeal::STAGE_LOST]]);
        }
        if (!empty($options['orderBy'])) {
            $query->orderBy($options['orderBy']);
        } else {
            $query->orderBy(['created_at' => SORT_DESC]);
        }

        return $query->all();
    }

    /**
     * Get open deals
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return CrmDeal[]
     */
    public static function getOpenDeals($limit = 50, $organizationId = null)
    {
        return self::getDeals($limit, [
            'open' => true,
            'organization_id' => $organizationId,
            'orderBy' => ['value' => SORT_DESC],
        ]);
    }

    /**
     * Get deals by stage
     *
     * @param string $stage
     * @param int $limit
     * @param int|null $organizationId
     * @return CrmDeal[]
     */
    public static function getDealsByStage($stage, $limit = 50, $organizationId = null)
    {
        return self::getDeals($limit, [
            'stage' => $stage,
            'organization_id' => $organizationId,
        ]);
    }

    /**
     * Get deals closing soon
     *
     * @param int $days
     * @param int|null $organizationId
     * @return CrmDeal[]
     */
    public static function getDealsClosingSoon($days = 30, $organizationId = null)
    {
        $query = CrmDeal::findClosingSoon($days);
        if ($organizationId) {
            $query->andWhere(['organization_id' => $organizationId]);
        }
        return $query->all();
    }

    /**
     * Get overdue deals
     *
     * @param int|null $organizationId
     * @return CrmDeal[]
     */
    public static function getOverdueDeals($organizationId = null)
    {
        $query = CrmDeal::findOverdue();
        if ($organizationId) {
            $query->andWhere(['organization_id' => $organizationId]);
        }
        return $query->all();
    }

    /**
     * Get deals for contact
     *
     * @param int $contactId
     * @return CrmDeal[]
     */
    public static function getContactDeals($contactId)
    {
        return CrmDeal::findByContact($contactId)->all();
    }

    /**
     * Create deal
     *
     * @param int $contactId
     * @param string $name
     * @param float $value
     * @param array $options
     * @return CrmDeal|null
     */
    public static function createDeal($contactId, $name, $value, $options = [])
    {
        return CrmDeal::createForContact($contactId, $name, $value, $options);
    }

    /**
     * Update deal stage
     *
     * @param int $dealId
     * @param string $stage
     * @return bool
     */
    public static function updateDealStage($dealId, $stage)
    {
        $deal = CrmDeal::findOne($dealId);
        if (!$deal) {
            return false;
        }

        $oldStage = $deal->stage;
        $result = $deal->updateStage($stage);

        if ($result) {
            // Log deal stage update
            ActivityLogHelper::log(
                'crm_deal_stage_updated',
                'crm_deal',
                $deal->id,
                [
                    'title' => $deal->title,
                    'old_stage' => $oldStage,
                    'new_stage' => $stage,
                ]
            );
        }

        return $result;
    }

    /**
     * Mark deal as won
     *
     * @param int $dealId
     * @param float|null $actualValue
     * @return bool
     */
    public static function wonDeal($dealId, $actualValue = null)
    {
        $deal = CrmDeal::findOne($dealId);
        if (!$deal) {
            return false;
        }

        $result = $deal->markWon($actualValue);

        if ($result) {
            // Log deal won
            ActivityLogHelper::log(
                'crm_deal_won',
                'crm_deal',
                $deal->id,
                [
                    'title' => $deal->title,
                    'value' => $actualValue ?? $deal->value,
                    'contact_id' => $deal->contact_id,
                ]
            );

            FlashHelper::success(T::t('Deal marked as won!'));
        }

        return $result;
    }

    /**
     * Mark deal as lost
     *
     * @param int $dealId
     * @param string|null $reason
     * @return bool
     */
    public static function lostDeal($dealId, $reason = null)
    {
        $deal = CrmDeal::findOne($dealId);
        if (!$deal) {
            return false;
        }

        $result = $deal->markLost($reason);

        if ($result) {
            // Log deal lost
            ActivityLogHelper::log(
                'crm_deal_lost',
                'crm_deal',
                $deal->id,
                [
                    'title' => $deal->title,
                    'value' => $deal->value,
                    'reason' => $reason,
                ]
            );

            FlashHelper::info(T::t('Deal marked as lost.'));
        }

        return $result;
    }

    /**
     * Get pipeline summary
     *
     * @param int|null $organizationId
     * @param int|null $userId
     * @return array
     */
    public static function getPipelineSummary($organizationId = null, $userId = null)
    {
        return CrmDeal::getPipelineSummary($organizationId, $userId);
    }

    // =========================================================================
    // Statistics Methods
    // =========================================================================

    /**
     * Get contact statistics
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getContactStats($organizationId = null)
    {
        $baseQuery = CrmContact::findActive();
        if ($organizationId) {
            $baseQuery->andWhere(['organization_id' => $organizationId]);
        }

        $total = (clone $baseQuery)->count();
        $leads = (clone $baseQuery)->andWhere(['type' => CrmContact::TYPE_LEAD])->count();
        $customers = (clone $baseQuery)->andWhere(['type' => CrmContact::TYPE_CUSTOMER])->count();
        $partners = (clone $baseQuery)->andWhere(['type' => CrmContact::TYPE_PARTNER])->count();

        $thisMonth = date('Y-m-01');
        $newThisMonth = (clone $baseQuery)
            ->andWhere(['>=', 'created_at', strtotime($thisMonth)])
            ->count();

        return [
            'total' => $total,
            'leads' => $leads,
            'customers' => $customers,
            'partners' => $partners,
            'new_this_month' => $newThisMonth,
            'conversion_rate' => $leads > 0 ? round(($customers / ($leads + $customers)) * 100, 1) : 0,
        ];
    }

    /**
     * Get deal statistics
     *
     * @param int|null $organizationId
     * @param string $period 'month', 'quarter', 'year'
     * @return array
     */
    public static function getDealStats($organizationId = null, $period = 'month')
    {
        return CrmDeal::getStats($organizationId, $period);
    }

    /**
     * Get activity statistics
     *
     * @param int|null $organizationId
     * @param string $period 'week', 'month'
     * @return array
     */
    public static function getActivityStats($organizationId = null, $period = 'month')
    {
        $startDate = $period === 'week'
            ? date('Y-m-d', strtotime('-7 days'))
            : date('Y-m-01');

        $baseQuery = CrmContactActivity::find()
            ->andWhere(['>=', 'created_at', strtotime($startDate)]);

        if ($organizationId) {
            $baseQuery->innerJoin('{{%crm_contact}} c', 'c.id = contact_id')
                ->andWhere(['c.organization_id' => $organizationId]);
        }

        $stats = [];
        foreach (CrmContactActivity::getTypeOptions() as $type => $label) {
            $stats[$type] = (clone $baseQuery)->andWhere(['type' => $type])->count();
        }

        $stats['total'] = array_sum($stats);

        return $stats;
    }

    /**
     * Get dashboard summary
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getDashboardSummary($organizationId = null)
    {
        return [
            'contacts' => self::getContactStats($organizationId),
            'deals' => self::getDealStats($organizationId),
            'pipeline' => self::getPipelineSummary($organizationId),
            'activities' => self::getActivityStats($organizationId),
        ];
    }

    // =========================================================================
    // Import/Export Methods
    // =========================================================================

    /**
     * Export contacts to CSV
     *
     * @param array $contactIds
     * @param array $fields Fields to export
     * @return string CSV content
     */
    public static function exportContactsCsv($contactIds = [], $fields = [])
    {
        if (empty($fields)) {
            $fields = [
                'first_name', 'last_name', 'email', 'phone', 'company',
                'type', 'source', 'city', 'country', 'score',
            ];
        }

        $query = CrmContact::findActive();
        if (!empty($contactIds)) {
            $query->andWhere(['id' => $contactIds]);
        }

        $contacts = $query->all();

        $output = fopen('php://temp', 'r+');

        // Header row
        fputcsv($output, $fields);

        // Data rows
        foreach ($contacts as $contact) {
            $row = [];
            foreach ($fields as $field) {
                $row[] = $contact->$field ?? '';
            }
            fputcsv($output, $row);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * Import contacts from CSV
     *
     * @param string $csvContent
     * @param array $fieldMapping Column to field mapping
     * @param int|null $organizationId
     * @return array ['imported' => int, 'updated' => int, 'errors' => array]
     */
    public static function importContactsCsv($csvContent, $fieldMapping, $organizationId = null)
    {
        $lines = explode("\n", $csvContent);
        $header = str_getcsv(array_shift($lines));

        $imported = 0;
        $updated = 0;
        $errors = [];

        foreach ($lines as $lineNum => $line) {
            if (empty(trim($line))) {
                continue;
            }

            $row = str_getcsv($line);
            $data = [];

            foreach ($fieldMapping as $column => $field) {
                $colIndex = array_search($column, $header);
                if ($colIndex !== false && isset($row[$colIndex])) {
                    $data[$field] = $row[$colIndex];
                }
            }

            if (empty($data['email'])) {
                $errors[] = T::t('Line {line}: Email is required', ['{line}' => $lineNum + 2]);
                continue;
            }

            // Check if contact exists
            $existing = CrmContact::findByEmail($data['email'])->one();

            if ($existing) {
                $existing->setAttributes($data, false);
                if ($existing->save()) {
                    $updated++;
                } else {
                    $errors[] = T::t('Line {line}: {error}', [
                        '{line}' => $lineNum + 2,
                        '{error}' => implode(', ', $existing->getFirstErrors()),
                    ]);
                }
            } else {
                $data['organization_id'] = $organizationId;
                $contact = self::createContact($data);
                if ($contact) {
                    $imported++;
                } else {
                    $errors[] = T::t('Line {line}: Failed to create contact', ['{line}' => $lineNum + 2]);
                }
            }
        }

        // Log import activity
        ActivityLogHelper::log(
            'crm_contacts_imported',
            'crm_contact',
            null,
            [
                'total_lines' => count($lines),
                'imported' => $imported,
                'updated' => $updated,
                'errors_count' => count($errors),
                'organization_id' => $organizationId,
            ]
        );

        // Flash message
        $message = T::t('{imported} contacts imported, {updated} updated, {skipped} skipped.', [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => count($errors),
        ]);
        FlashHelper::success($message);

        return [
            'imported' => $imported,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // Integration Methods
    // =========================================================================

    /**
     * Create contact from shop order
     *
     * @param \app\models\ShopOrder $order
     * @return CrmContact|null
     */
    public static function createFromOrder($order)
    {
        return CrmContact::createFromOrder($order);
    }

    /**
     * Create contact from user registration
     *
     * @param \app\models\User $user
     * @param string $type
     * @return CrmContact|null
     */
    public static function createFromUser($user, $type = CrmContact::TYPE_LEAD)
    {
        return CrmContact::createFromUser($user, $type);
    }

    /**
     * Link contact to user account
     *
     * @param int $contactId
     * @param int $userId
     * @return bool
     */
    public static function linkToUser($contactId, $userId)
    {
        $contact = CrmContact::findOne($contactId);
        if (!$contact) {
            return false;
        }

        $contact->user_id = $userId;
        return $contact->save(false);
    }

    /**
     * Find contact by user
     *
     * @param int $userId
     * @return CrmContact|null
     */
    public static function findByUser($userId)
    {
        return CrmContact::find()->where(['user_id' => $userId])->one();
    }
}
