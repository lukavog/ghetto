<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Query;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * EmailCampaignList model for saved audience segments
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $name
 * @property string|null $description
 * @property string|null $criteria
 * @property int $recipient_count
 * @property int|null $last_synced_at
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 *
 * @property Organization $organization
 * @property User $createdBy
 * @property EmailCampaign[] $campaigns
 */
class EmailCampaignList extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_ACTIVE = 10;

    /**
     * Audience source constants
     */
    const SOURCE_SUBSCRIBERS = 'subscribers';
    const SOURCE_CONTACTS = 'contacts';
    const SOURCE_USERS = 'users';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%email_campaign_list}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(),
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterFind()
    {
        parent::afterFind();

        // Ensure criteria is a string
        if (is_array($this->criteria)) {
            $this->criteria = Json::encode($this->criteria, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name'], 'required'],
            [['organization_id', 'recipient_count', 'last_synced_at', 'status', 'created_at', 'updated_at', 'created_by'], 'integer'],
            [['description', 'criteria'], 'string'],
            [['name'], 'string', 'max' => 255],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['recipient_count', 'default', 'value' => 0],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_ACTIVE]],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['criteria'], 'validateJson'],
        ];
    }

    /**
     * Validate JSON fields
     *
     * @param string $attribute
     */
    public function validateJson($attribute)
    {
        if (empty($this->$attribute)) {
            return;
        }

        if (is_string($this->$attribute)) {
            $decoded = json_decode($this->$attribute, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->addError($attribute, T::t('{attribute} must be valid JSON.', ['attribute' => $this->getAttributeLabel($attribute)]));
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'name' => T::t('List Name'),
            'description' => T::t('Description'),
            'criteria' => T::t('Audience Criteria'),
            'recipient_count' => T::t('Recipients'),
            'last_synced_at' => T::t('Last Synced'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
        ];
    }

    // =========================================================================
    // Relations
    // =========================================================================

    /**
     * Gets query for [[Organization]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * Gets query for [[CreatedBy]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Gets query for [[Campaigns]] via junction table
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCampaigns()
    {
        return $this->hasMany(EmailCampaign::class, ['id' => 'campaign_id'])
            ->viaTable('{{%email_campaign_list_campaign}}', ['list_id' => 'id']);
    }

    // =========================================================================
    // Finders
    // =========================================================================

    /**
     * Find active lists
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find lists by organization
     *
     * @param int|null $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization(?int $organizationId)
    {
        return static::findActive()->andWhere(['organization_id' => $organizationId]);
    }

    // =========================================================================
    // Criteria Methods
    // =========================================================================

    /**
     * Get criteria as array
     *
     * @return array
     */
    public function getCriteriaArray(): array
    {
        if (empty($this->criteria)) {
            return [
                'sources' => [],
                'filters' => [],
            ];
        }

        if (is_array($this->criteria)) {
            return $this->criteria;
        }

        $decoded = Json::decode($this->criteria);
        return is_array($decoded) ? $decoded : ['sources' => [], 'filters' => []];
    }

    /**
     * Set criteria from array
     *
     * @param array $criteria
     */
    public function setCriteriaArray(array $criteria): void
    {
        $this->criteria = Json::encode($criteria, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Get selected sources from criteria
     *
     * @return array
     */
    public function getSources(): array
    {
        $criteria = $this->getCriteriaArray();
        return $criteria['sources'] ?? [];
    }

    /**
     * Set sources in criteria
     *
     * @param array $sources
     */
    public function setSources(array $sources): void
    {
        $criteria = $this->getCriteriaArray();
        $criteria['sources'] = $sources;
        $this->setCriteriaArray($criteria);
    }

    /**
     * Get filters from criteria
     *
     * @return array
     */
    public function getFilters(): array
    {
        $criteria = $this->getCriteriaArray();
        return $criteria['filters'] ?? [];
    }

    /**
     * Set filters in criteria
     *
     * @param array $filters
     */
    public function setFilters(array $filters): void
    {
        $criteria = $this->getCriteriaArray();
        $criteria['filters'] = $filters;
        $this->setCriteriaArray($criteria);
    }

    /**
     * Check if list includes a source
     *
     * @param string $source
     * @return bool
     */
    public function hasSource(string $source): bool
    {
        return in_array($source, $this->getSources());
    }

    // =========================================================================
    // Audience Building
    // =========================================================================

    /**
     * Build query for recipients based on criteria
     *
     * @return array Array of recipient data with 'email', 'name', 'source', 'source_id'
     */
    public function getRecipients(): array
    {
        $recipients = [];
        $criteria = $this->getCriteriaArray();
        $sources = $criteria['sources'] ?? [];
        $filters = $criteria['filters'] ?? [];
        $seenEmails = [];

        // Get subscribers
        if (in_array(self::SOURCE_SUBSCRIBERS, $sources)) {
            $query = Subscriber::find()
                ->select(['id', 'email', 'user_id'])
                ->where(['status' => Subscriber::STATUS_ACTIVE])
                ->andWhere(['deleted_at' => null]);

            // Apply org filter if applicable
            // Note: Subscribers are site-wide, but could filter by related user's org membership

            foreach ($query->each() as $subscriber) {
                $email = strtolower($subscriber->email);
                if (!isset($seenEmails[$email])) {
                    $recipients[] = [
                        'email' => $subscriber->email,
                        'name' => null,
                        'source' => 'subscriber',
                        'source_id' => $subscriber->id,
                        'subscriber_id' => $subscriber->id,
                        'contact_id' => null,
                        'user_id' => $subscriber->user_id,
                    ];
                    $seenEmails[$email] = true;
                }
            }
        }

        // Get CRM contacts
        if (in_array(self::SOURCE_CONTACTS, $sources)) {
            $query = CrmContact::find()
                ->select(['id', 'email', 'first_name', 'last_name', 'user_id'])
                ->where(['not', ['email' => null]])
                ->andWhere(['not', ['email' => '']]);

            // Apply org filter
            if ($this->organization_id) {
                $query->andWhere(['organization_id' => $this->organization_id]);
            }

            // Apply marketing consent filter
            if (!empty($filters['requireMarketingConsent'])) {
                $query->andWhere(['marketing_consent' => 1]);
            }

            // Apply contact type filter
            if (!empty($filters['contactTypes'])) {
                $query->andWhere(['type' => $filters['contactTypes']]);
            }

            foreach ($query->each() as $contact) {
                $email = strtolower($contact->email);
                if (!isset($seenEmails[$email])) {
                    $name = trim($contact->first_name . ' ' . $contact->last_name);
                    $recipients[] = [
                        'email' => $contact->email,
                        'name' => $name ?: null,
                        'source' => 'contact',
                        'source_id' => $contact->id,
                        'subscriber_id' => null,
                        'contact_id' => $contact->id,
                        'user_id' => $contact->user_id,
                    ];
                    $seenEmails[$email] = true;
                }
            }
        }

        // Get registered users
        if (in_array(self::SOURCE_USERS, $sources)) {
            $query = User::find()
                ->select(['id', 'email', 'username'])
                ->where(['status' => User::STATUS_ACTIVE]);

            // Apply role filter
            if (!empty($filters['userRoles'])) {
                $userIds = (new Query())
                    ->select('user_id')
                    ->from('{{%auth_assignment}}')
                    ->where(['item_name' => $filters['userRoles']])
                    ->column();
                $query->andWhere(['id' => $userIds]);
            }

            foreach ($query->each() as $user) {
                $email = strtolower($user->email);
                if (!isset($seenEmails[$email])) {
                    $recipients[] = [
                        'email' => $user->email,
                        'name' => $user->username,
                        'source' => 'user',
                        'source_id' => $user->id,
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
     * Sync recipient count from criteria
     *
     * @return int Updated count
     */
    public function syncRecipientCount(): int
    {
        $recipients = $this->getRecipients();
        $this->recipient_count = count($recipients);
        $this->last_synced_at = time();
        $this->save(false, ['recipient_count', 'last_synced_at', 'updated_at']);

        return $this->recipient_count;
    }

    // =========================================================================
    // Status Methods
    // =========================================================================

    /**
     * Check if list is active
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Soft delete list
     *
     * @return bool
     */
    public function softDelete(): bool
    {
        $this->status = self::STATUS_DELETED;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Restore deleted list
     *
     * @return bool
     */
    public function restore(): bool
    {
        $this->status = self::STATUS_ACTIVE;
        return $this->save(false, ['status', 'updated_at']);
    }

    // =========================================================================
    // Labels
    // =========================================================================

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel(): string
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     *
     * @return array
     */
    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get all source labels
     *
     * @return array
     */
    public static function getSourceLabels(): array
    {
        return [
            self::SOURCE_SUBSCRIBERS => T::t('Newsletter Subscribers'),
            self::SOURCE_CONTACTS => T::t('CRM Contacts'),
            self::SOURCE_USERS => T::t('Registered Users'),
        ];
    }

    /**
     * Get dropdown list for forms
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getDropdownList(?int $organizationId = null): array
    {
        return static::findByOrganization($organizationId)
            ->select(['name', 'id'])
            ->indexBy('id')
            ->column();
    }
}
