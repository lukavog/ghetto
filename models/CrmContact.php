<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use app\helpers\T;

/**
 * CRM Contact model
 *
 * Represents leads, customers, partners, and vendors in the CRM system.
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $user_id
 * @property string $type
 * @property string $status
 * @property string|null $source
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string|null $company
 * @property string|null $job_title
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $mobile
 * @property string|null $website
 * @property string|null $address_line1
 * @property string|null $address_line2
 * @property string|null $city
 * @property string|null $state
 * @property string|null $postal_code
 * @property string|null $country
 * @property string|null $timezone
 * @property string|null $language
 * @property string|null $avatar_url
 * @property int $score
 * @property float $lifetime_value
 * @property int $order_count
 * @property int|null $last_order_at
 * @property int|null $last_contacted_at
 * @property int|null $last_activity_at
 * @property int $newsletter_subscribed
 * @property int $marketing_consent
 * @property int|null $gdpr_consent_at
 * @property string|null $notes
 * @property array|null $custom_fields
 * @property array|null $social_profiles
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $user
 * @property User $assignedTo
 * @property User $createdBy
 * @property CrmContactTag[] $tags
 * @property CrmContactActivity[] $activities
 * @property CrmDeal[] $deals
 */
class CrmContact extends ActiveRecord
{
    /**
     * Contact type constants
     */
    const TYPE_LEAD = 'lead';
    const TYPE_CUSTOMER = 'customer';
    const TYPE_PARTNER = 'partner';
    const TYPE_VENDOR = 'vendor';
    const TYPE_OTHER = 'other';

    /**
     * Status constants
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_UNSUBSCRIBED = 'unsubscribed';
    const STATUS_BOUNCED = 'bounced';
    const STATUS_DELETED = 'deleted';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%crm_contact}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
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
    public function rules()
    {
        return [
            [['organization_id', 'user_id', 'score', 'order_count', 'assigned_to', 'created_by'], 'integer'],
            [['last_order_at', 'last_contacted_at', 'last_activity_at', 'gdpr_consent_at', 'created_at', 'updated_at'], 'integer'],
            [['newsletter_subscribed', 'marketing_consent'], 'boolean'],
            [['newsletter_subscribed', 'marketing_consent'], 'default', 'value' => 0],
            [['lifetime_value'], 'number'],
            [['lifetime_value'], 'default', 'value' => 0],
            [['score'], 'default', 'value' => 0],
            [['order_count'], 'default', 'value' => 0],
            [['notes'], 'string'],
            [['custom_fields', 'social_profiles'], 'safe'],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['type'], 'default', 'value' => self::TYPE_LEAD],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['first_name', 'last_name', 'job_title', 'city', 'state', 'source', 'outcome'], 'string', 'max' => 100],
            [['company', 'website', 'address_line1', 'address_line2', 'subject'], 'string', 'max' => 255],
            [['email'], 'string', 'max' => 255],
            [['email'], 'email'],
            [['phone', 'mobile', 'postal_code'], 'string', 'max' => 50],
            [['country'], 'string', 'max' => 2],
            [['timezone'], 'string', 'max' => 50],
            [['language'], 'string', 'max' => 5],
            [['avatar_url'], 'string', 'max' => 500],
            [['avatar_url'], 'url'],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['assigned_to'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['assigned_to' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'user_id' => T::t('User Account'),
            'type' => T::t('Type'),
            'status' => T::t('Status'),
            'source' => T::t('Source'),
            'first_name' => T::t('First Name'),
            'last_name' => T::t('Last Name'),
            'company' => T::t('Company'),
            'job_title' => T::t('Job Title'),
            'email' => T::t('Email'),
            'phone' => T::t('Phone'),
            'mobile' => T::t('Mobile'),
            'website' => T::t('Website'),
            'address_line1' => T::t('Address Line 1'),
            'address_line2' => T::t('Address Line 2'),
            'city' => T::t('City'),
            'state' => T::t('State/Province'),
            'postal_code' => T::t('Postal Code'),
            'country' => T::t('Country'),
            'timezone' => T::t('Timezone'),
            'language' => T::t('Language'),
            'avatar_url' => T::t('Avatar URL'),
            'score' => T::t('Lead Score'),
            'lifetime_value' => T::t('Lifetime Value'),
            'order_count' => T::t('Order Count'),
            'last_order_at' => T::t('Last Order'),
            'last_contacted_at' => T::t('Last Contacted'),
            'last_activity_at' => T::t('Last Activity'),
            'newsletter_subscribed' => T::t('Newsletter Subscribed'),
            'marketing_consent' => T::t('Marketing Consent'),
            'gdpr_consent_at' => T::t('GDPR Consent Date'),
            'notes' => T::t('Notes'),
            'custom_fields' => T::t('Custom Fields'),
            'social_profiles' => T::t('Social Profiles'),
            'assigned_to' => T::t('Assigned To'),
            'created_by' => T::t('Created By'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getTags()
    {
        return $this->hasMany(CrmContactTag::class, ['id' => 'tag_id'])
            ->viaTable('{{%crm_contact_tag_relation}}', ['contact_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getActivities()
    {
        return $this->hasMany(CrmContactActivity::class, ['contact_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getDeals()
    {
        return $this->hasMany(CrmDeal::class, ['contact_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active contacts
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find by type
     *
     * @param string $type
     * @return \yii\db\ActiveQuery
     */
    public static function findByType($type)
    {
        return self::findActive()->andWhere(['type' => $type]);
    }

    /**
     * Find leads
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findLeads()
    {
        return self::findByType(self::TYPE_LEAD);
    }

    /**
     * Find customers
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findCustomers()
    {
        return self::findByType(self::TYPE_CUSTOMER);
    }

    /**
     * Find by email
     *
     * @param string $email
     * @return \yii\db\ActiveQuery
     */
    public static function findByEmail($email)
    {
        return self::find()->where(['email' => $email]);
    }

    /**
     * Find by organization
     *
     * @param int $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization($organizationId)
    {
        return self::findActive()->andWhere(['organization_id' => $organizationId]);
    }

    /**
     * Find assigned to user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findAssignedTo($userId)
    {
        return self::findActive()->andWhere(['assigned_to' => $userId]);
    }

    /**
     * Search contacts
     *
     * @param string $query
     * @return \yii\db\ActiveQuery
     */
    public static function search($query)
    {
        return self::findActive()
            ->andWhere([
                'or',
                ['like', 'first_name', $query],
                ['like', 'last_name', $query],
                ['like', 'email', $query],
                ['like', 'company', $query],
                ['like', 'phone', $query],
            ]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Get full name
     *
     * @return string
     */
    public function getFullName()
    {
        $parts = array_filter([$this->first_name, $this->last_name]);
        return implode(' ', $parts) ?: T::t('Unknown');
    }

    /**
     * Get display name (full name or company or email)
     *
     * @return string
     */
    public function getDisplayName()
    {
        $fullName = $this->getFullName();
        if ($fullName !== T::t('Unknown')) {
            return $fullName;
        }
        return $this->company ?: $this->email ?: T::t('Unknown');
    }

    /**
     * Get full address
     *
     * @return string|null
     */
    public function getFullAddress()
    {
        $parts = array_filter([
            $this->address_line1,
            $this->address_line2,
            implode(' ', array_filter([$this->postal_code, $this->city])),
            $this->state,
            $this->country,
        ]);
        return $parts ? implode(', ', $parts) : null;
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $types = self::getTypeOptions();
        return $types[$this->type] ?? $this->type;
    }

    /**
     * Get type badge class
     *
     * @return string
     */
    public function getTypeBadgeClass()
    {
        $classes = [
            self::TYPE_LEAD => 'bg-info',
            self::TYPE_CUSTOMER => 'bg-success',
            self::TYPE_PARTNER => 'bg-primary',
            self::TYPE_VENDOR => 'bg-secondary',
            self::TYPE_OTHER => 'bg-dark',
        ];
        return $classes[$this->type] ?? 'bg-secondary';
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? $this->status;
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_ACTIVE => 'bg-success',
            self::STATUS_INACTIVE => 'bg-secondary',
            self::STATUS_UNSUBSCRIBED => 'bg-warning',
            self::STATUS_BOUNCED => 'bg-danger',
            self::STATUS_DELETED => 'bg-dark',
        ];
        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Check if contact is a lead
     *
     * @return bool
     */
    public function isLead()
    {
        return $this->type === self::TYPE_LEAD;
    }

    /**
     * Check if contact is a customer
     *
     * @return bool
     */
    public function isCustomer()
    {
        return $this->type === self::TYPE_CUSTOMER;
    }

    /**
     * Check if contact is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Convert lead to customer
     *
     * @return bool
     */
    public function convertToCustomer()
    {
        if ($this->type !== self::TYPE_LEAD) {
            return false;
        }
        $this->type = self::TYPE_CUSTOMER;
        return $this->save(false);
    }

    /**
     * Add tag to contact
     *
     * @param int|CrmContactTag $tag
     * @return bool
     */
    public function addTag($tag)
    {
        $tagId = $tag instanceof CrmContactTag ? $tag->id : $tag;

        // Check if already tagged
        $exists = (new \yii\db\Query())
            ->from('{{%crm_contact_tag_relation}}')
            ->where(['contact_id' => $this->id, 'tag_id' => $tagId])
            ->exists();

        if ($exists) {
            return true;
        }

        Yii::$app->db->createCommand()
            ->insert('{{%crm_contact_tag_relation}}', [
                'contact_id' => $this->id,
                'tag_id' => $tagId,
                'created_at' => time(),
            ])
            ->execute();

        // Update tag usage count
        CrmContactTag::updateAllCounters(['usage_count' => 1], ['id' => $tagId]);

        return true;
    }

    /**
     * Remove tag from contact
     *
     * @param int|CrmContactTag $tag
     * @return bool
     */
    public function removeTag($tag)
    {
        $tagId = $tag instanceof CrmContactTag ? $tag->id : $tag;

        $deleted = Yii::$app->db->createCommand()
            ->delete('{{%crm_contact_tag_relation}}', [
                'contact_id' => $this->id,
                'tag_id' => $tagId,
            ])
            ->execute();

        if ($deleted) {
            CrmContactTag::updateAllCounters(['usage_count' => -1], ['id' => $tagId]);
        }

        return $deleted > 0;
    }

    /**
     * Sync tags
     *
     * @param array $tagIds
     * @return void
     */
    public function syncTags($tagIds)
    {
        $currentTags = $this->getTags()->select('id')->column();
        $toAdd = array_diff($tagIds, $currentTags);
        $toRemove = array_diff($currentTags, $tagIds);

        foreach ($toAdd as $tagId) {
            $this->addTag($tagId);
        }
        foreach ($toRemove as $tagId) {
            $this->removeTag($tagId);
        }
    }

    /**
     * Log activity
     *
     * @param string $type
     * @param string|null $subject
     * @param string|null $description
     * @param array $options
     * @return CrmContactActivity|null
     */
    public function logActivity($type, $subject = null, $description = null, $options = [])
    {
        $activity = new CrmContactActivity();
        $activity->contact_id = $this->id;
        $activity->type = $type;
        $activity->subject = $subject;
        $activity->description = $description;

        if (isset($options['deal_id'])) {
            $activity->deal_id = $options['deal_id'];
        }
        if (isset($options['direction'])) {
            $activity->direction = $options['direction'];
        }
        if (isset($options['outcome'])) {
            $activity->outcome = $options['outcome'];
        }
        if (isset($options['duration_minutes'])) {
            $activity->duration_minutes = $options['duration_minutes'];
        }
        if (isset($options['entity_type'])) {
            $activity->entity_type = $options['entity_type'];
        }
        if (isset($options['entity_id'])) {
            $activity->entity_id = $options['entity_id'];
        }
        if (isset($options['metadata'])) {
            $activity->metadata = $options['metadata'];
        }

        if ($activity->save()) {
            $this->updateAttributes(['last_activity_at' => time()]);
            return $activity;
        }

        return null;
    }

    /**
     * Update lifetime value from orders
     *
     * @param float $amount Amount to add
     * @return void
     */
    public function addOrderValue($amount)
    {
        $this->updateCounters([
            'lifetime_value' => $amount,
            'order_count' => 1,
        ]);
        $this->updateAttributes(['last_order_at' => time()]);

        // Auto-convert lead to customer on first order
        if ($this->type === self::TYPE_LEAD) {
            $this->convertToCustomer();
        }
    }

    /**
     * Get custom field value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getCustomField($key, $default = null)
    {
        $fields = $this->custom_fields;
        if (!is_array($fields)) {
            return $default;
        }
        return $fields[$key] ?? $default;
    }

    /**
     * Set custom field value
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function setCustomField($key, $value)
    {
        $fields = $this->custom_fields ?: [];
        $fields[$key] = $value;
        $this->custom_fields = $fields;
    }

    /**
     * Get social profile URL
     *
     * @param string $network linkedin, twitter, facebook, etc.
     * @return string|null
     */
    public function getSocialProfile($network)
    {
        $profiles = $this->social_profiles;
        if (!is_array($profiles)) {
            return null;
        }
        return $profiles[$network] ?? null;
    }

    /**
     * Get initials for avatar
     *
     * @return string
     */
    public function getInitials()
    {
        $first = $this->first_name ? mb_substr($this->first_name, 0, 1) : '';
        $last = $this->last_name ? mb_substr($this->last_name, 0, 1) : '';

        if (!$first && !$last && $this->company) {
            return mb_strtoupper(mb_substr($this->company, 0, 2));
        }

        return mb_strtoupper($first . $last) ?: '?';
    }

    /**
     * Get open deals count
     *
     * @return int
     */
    public function getOpenDealsCount()
    {
        return $this->getDeals()
            ->andWhere(['not in', 'stage', [CrmDeal::STAGE_WON, CrmDeal::STAGE_LOST]])
            ->count();
    }

    /**
     * Get open deals value
     *
     * @return float
     */
    public function getOpenDealsValue()
    {
        return (float) $this->getDeals()
            ->andWhere(['not in', 'stage', [CrmDeal::STAGE_WON, CrmDeal::STAGE_LOST]])
            ->sum('value') ?: 0;
    }

    // -------------------------------------------------------------------------
    // Static Options
    // -------------------------------------------------------------------------

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_LEAD => T::t('Lead'),
            self::TYPE_CUSTOMER => T::t('Customer'),
            self::TYPE_PARTNER => T::t('Partner'),
            self::TYPE_VENDOR => T::t('Vendor'),
            self::TYPE_OTHER => T::t('Other'),
        ];
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_INACTIVE => T::t('Inactive'),
            self::STATUS_UNSUBSCRIBED => T::t('Unsubscribed'),
            self::STATUS_BOUNCED => T::t('Bounced'),
            self::STATUS_DELETED => T::t('Deleted'),
        ];
    }

    /**
     * Get source options
     *
     * @return array
     */
    public static function getSourceOptions()
    {
        return [
            'website' => T::t('Website'),
            'referral' => T::t('Referral'),
            'social_media' => T::t('Social Media'),
            'advertising' => T::t('Advertising'),
            'event' => T::t('Event'),
            'cold_call' => T::t('Cold Call'),
            'email_campaign' => T::t('Email Campaign'),
            'partner' => T::t('Partner'),
            'other' => T::t('Other'),
        ];
    }

    /**
     * Create contact from order
     *
     * @param ShopOrder $order
     * @return static|null
     */
    public static function createFromOrder($order)
    {
        // Check if contact exists by email
        $contact = self::findByEmail($order->email)->one();
        if ($contact) {
            $contact->addOrderValue($order->total);
            return $contact;
        }

        // Create new contact
        $contact = new self();
        $contact->organization_id = $order->organization_id ?? null;
        $contact->user_id = $order->user_id;
        $contact->type = self::TYPE_CUSTOMER;
        $contact->email = $order->email;
        $contact->first_name = $order->billing_first_name ?? null;
        $contact->last_name = $order->billing_last_name ?? null;
        $contact->phone = $order->phone ?? null;
        $contact->address_line1 = $order->billing_address ?? null;
        $contact->city = $order->billing_city ?? null;
        $contact->postal_code = $order->billing_postal_code ?? null;
        $contact->country = $order->billing_country ?? null;
        $contact->source = 'shop';
        $contact->lifetime_value = $order->total;
        $contact->order_count = 1;
        $contact->last_order_at = time();

        if ($contact->save()) {
            return $contact;
        }

        return null;
    }

    /**
     * Create contact from user
     *
     * @param User $user
     * @param string $type
     * @return static|null
     */
    public static function createFromUser($user, $type = self::TYPE_LEAD)
    {
        // Check if contact exists for this user
        $contact = self::find()->where(['user_id' => $user->id])->one();
        if ($contact) {
            return $contact;
        }

        $contact = new self();
        $contact->user_id = $user->id;
        $contact->type = $type;
        $contact->email = $user->email;
        $contact->first_name = $user->username; // Adjust based on your User model
        $contact->source = 'registration';

        if ($contact->save()) {
            return $contact;
        }

        return null;
    }
}
