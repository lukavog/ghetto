<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use app\helpers\T;

/**
 * CRM Deal model
 *
 * Sales deals/opportunities with pipeline stages.
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int $contact_id
 * @property string $name
 * @property float $value
 * @property string $currency
 * @property string $stage
 * @property int $probability
 * @property string|null $expected_close_date
 * @property string|null $actual_close_date
 * @property string|null $source
 * @property string|null $description
 * @property string|null $lost_reason
 * @property array|null $product_ids
 * @property int|null $assigned_to
 * @property int|null $last_activity_at
 * @property float|null $won_value
 * @property array|null $metadata
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property CrmContact $contact
 * @property User $assignedTo
 * @property User $createdBy
 * @property CrmContactActivity[] $activities
 */
class CrmDeal extends ActiveRecord
{
    /**
     * Stage constants
     */
    const STAGE_LEAD = 'lead';
    const STAGE_QUALIFIED = 'qualified';
    const STAGE_PROPOSAL = 'proposal';
    const STAGE_NEGOTIATION = 'negotiation';
    const STAGE_WON = 'won';
    const STAGE_LOST = 'lost';

    /**
     * Default probability by stage
     */
    const STAGE_PROBABILITY = [
        self::STAGE_LEAD => 10,
        self::STAGE_QUALIFIED => 25,
        self::STAGE_PROPOSAL => 50,
        self::STAGE_NEGOTIATION => 75,
        self::STAGE_WON => 100,
        self::STAGE_LOST => 0,
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%crm_deal}}';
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
            [['contact_id', 'name'], 'required'],
            [['organization_id', 'contact_id', 'probability', 'assigned_to', 'created_by'], 'integer'],
            [['last_activity_at', 'created_at', 'updated_at'], 'integer'],
            [['value', 'won_value'], 'number'],
            [['value'], 'default', 'value' => 0],
            [['description'], 'string'],
            [['product_ids', 'metadata'], 'safe'],
            [['expected_close_date', 'actual_close_date'], 'date', 'format' => 'php:Y-m-d'],
            [['stage'], 'in', 'range' => array_keys(self::getStageOptions())],
            [['stage'], 'default', 'value' => self::STAGE_LEAD],
            [['probability'], 'integer', 'min' => 0, 'max' => 100],
            [['probability'], 'default', 'value' => 10],
            [['name', 'lost_reason'], 'string', 'max' => 255],
            [['currency'], 'string', 'max' => 3],
            [['currency'], 'default', 'value' => 'EUR'],
            [['source'], 'string', 'max' => 100],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['contact_id'], 'exist', 'skipOnError' => true, 'targetClass' => CrmContact::class, 'targetAttribute' => ['contact_id' => 'id']],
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
            'contact_id' => T::t('Contact'),
            'name' => T::t('Deal Name'),
            'value' => T::t('Value'),
            'currency' => T::t('Currency'),
            'stage' => T::t('Stage'),
            'probability' => T::t('Probability'),
            'expected_close_date' => T::t('Expected Close Date'),
            'actual_close_date' => T::t('Actual Close Date'),
            'source' => T::t('Source'),
            'description' => T::t('Description'),
            'lost_reason' => T::t('Lost Reason'),
            'product_ids' => T::t('Products'),
            'assigned_to' => T::t('Assigned To'),
            'last_activity_at' => T::t('Last Activity'),
            'won_value' => T::t('Won Value'),
            'metadata' => T::t('Metadata'),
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
    public function getContact()
    {
        return $this->hasOne(CrmContact::class, ['id' => 'contact_id']);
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
    public function getActivities()
    {
        return $this->hasMany(CrmContactActivity::class, ['deal_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find open deals (not won or lost)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findOpen()
    {
        return self::find()->where(['not in', 'stage', [self::STAGE_WON, self::STAGE_LOST]]);
    }

    /**
     * Find by stage
     *
     * @param string $stage
     * @return \yii\db\ActiveQuery
     */
    public static function findByStage($stage)
    {
        return self::find()->where(['stage' => $stage]);
    }

    /**
     * Find won deals
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findWon()
    {
        return self::findByStage(self::STAGE_WON);
    }

    /**
     * Find lost deals
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findLost()
    {
        return self::findByStage(self::STAGE_LOST);
    }

    /**
     * Find by contact
     *
     * @param int $contactId
     * @return \yii\db\ActiveQuery
     */
    public static function findByContact($contactId)
    {
        return self::find()->where(['contact_id' => $contactId]);
    }

    /**
     * Find by organization
     *
     * @param int $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization($organizationId)
    {
        return self::find()->where(['organization_id' => $organizationId]);
    }

    /**
     * Find assigned to user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findAssignedTo($userId)
    {
        return self::find()->where(['assigned_to' => $userId]);
    }

    /**
     * Find closing soon
     *
     * @param int $days
     * @return \yii\db\ActiveQuery
     */
    public static function findClosingSoon($days = 30)
    {
        $futureDate = date('Y-m-d', strtotime("+{$days} days"));
        return self::findOpen()
            ->andWhere(['is not', 'expected_close_date', null])
            ->andWhere(['<=', 'expected_close_date', $futureDate])
            ->orderBy(['expected_close_date' => SORT_ASC]);
    }

    /**
     * Find overdue deals
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findOverdue()
    {
        $today = date('Y-m-d');
        return self::findOpen()
            ->andWhere(['is not', 'expected_close_date', null])
            ->andWhere(['<', 'expected_close_date', $today])
            ->orderBy(['expected_close_date' => SORT_ASC]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Get stage label
     *
     * @return string
     */
    public function getStageLabel()
    {
        $stages = self::getStageOptions();
        return $stages[$this->stage] ?? $this->stage;
    }

    /**
     * Get stage badge class
     *
     * @return string
     */
    public function getStageBadgeClass()
    {
        $classes = [
            self::STAGE_LEAD => 'bg-secondary',
            self::STAGE_QUALIFIED => 'bg-info',
            self::STAGE_PROPOSAL => 'bg-primary',
            self::STAGE_NEGOTIATION => 'bg-warning',
            self::STAGE_WON => 'bg-success',
            self::STAGE_LOST => 'bg-danger',
        ];
        return $classes[$this->stage] ?? 'bg-secondary';
    }

    /**
     * Get stage order/index
     *
     * @return int
     */
    public function getStageOrder()
    {
        $order = [
            self::STAGE_LEAD => 1,
            self::STAGE_QUALIFIED => 2,
            self::STAGE_PROPOSAL => 3,
            self::STAGE_NEGOTIATION => 4,
            self::STAGE_WON => 5,
            self::STAGE_LOST => 6,
        ];
        return $order[$this->stage] ?? 0;
    }

    /**
     * Check if deal is open
     *
     * @return bool
     */
    public function isOpen()
    {
        return !in_array($this->stage, [self::STAGE_WON, self::STAGE_LOST]);
    }

    /**
     * Check if deal is won
     *
     * @return bool
     */
    public function isWon()
    {
        return $this->stage === self::STAGE_WON;
    }

    /**
     * Check if deal is lost
     *
     * @return bool
     */
    public function isLost()
    {
        return $this->stage === self::STAGE_LOST;
    }

    /**
     * Check if deal is overdue
     *
     * @return bool
     */
    public function isOverdue()
    {
        if (!$this->isOpen() || !$this->expected_close_date) {
            return false;
        }
        return $this->expected_close_date < date('Y-m-d');
    }

    /**
     * Get weighted value (value * probability)
     *
     * @return float
     */
    public function getWeightedValue()
    {
        return $this->value * ($this->probability / 100);
    }

    /**
     * Get formatted value
     *
     * @return string
     */
    public function getFormattedValue()
    {
        return Yii::$app->formatter->asCurrency($this->value, $this->currency);
    }

    /**
     * Get formatted weighted value
     *
     * @return string
     */
    public function getFormattedWeightedValue()
    {
        return Yii::$app->formatter->asCurrency($this->getWeightedValue(), $this->currency);
    }

    /**
     * Move to next stage
     *
     * @return bool
     */
    public function advanceStage()
    {
        $stageOrder = [
            self::STAGE_LEAD,
            self::STAGE_QUALIFIED,
            self::STAGE_PROPOSAL,
            self::STAGE_NEGOTIATION,
        ];

        $currentIndex = array_search($this->stage, $stageOrder);
        if ($currentIndex === false || $currentIndex >= count($stageOrder) - 1) {
            return false;
        }

        return $this->updateStage($stageOrder[$currentIndex + 1]);
    }

    /**
     * Update stage with auto-probability
     *
     * @param string $stage
     * @return bool
     */
    public function updateStage($stage)
    {
        $this->stage = $stage;
        $this->probability = self::STAGE_PROBABILITY[$stage] ?? $this->probability;

        if ($stage === self::STAGE_WON) {
            $this->actual_close_date = date('Y-m-d');
            if ($this->won_value === null) {
                $this->won_value = $this->value;
            }
        } elseif ($stage === self::STAGE_LOST) {
            $this->actual_close_date = date('Y-m-d');
        }

        $saved = $this->save(false);

        if ($saved) {
            // Log activity
            CrmContactActivity::createNote(
                $this->contact_id,
                strtr(T::t('Deal stage changed to {stage}'), ['{stage}' => $this->getStageLabel()]),
                ['deal_id' => $this->id]
            );
        }

        return $saved;
    }

    /**
     * Mark as won
     *
     * @param float|null $actualValue
     * @return bool
     */
    public function markWon($actualValue = null)
    {
        if ($actualValue !== null) {
            $this->won_value = $actualValue;
        }
        return $this->updateStage(self::STAGE_WON);
    }

    /**
     * Mark as lost
     *
     * @param string|null $reason
     * @return bool
     */
    public function markLost($reason = null)
    {
        if ($reason) {
            $this->lost_reason = $reason;
        }
        return $this->updateStage(self::STAGE_LOST);
    }

    /**
     * Log activity for this deal
     *
     * @param string $type
     * @param string|null $subject
     * @param string|null $description
     * @param array $options
     * @return CrmContactActivity|null
     */
    public function logActivity($type, $subject = null, $description = null, $options = [])
    {
        $options['deal_id'] = $this->id;
        return $this->contact->logActivity($type, $subject, $description, $options);
    }

    /**
     * Get days until expected close
     *
     * @return int|null
     */
    public function getDaysUntilClose()
    {
        if (!$this->expected_close_date) {
            return null;
        }

        $today = new \DateTime();
        $closeDate = new \DateTime($this->expected_close_date);
        $diff = $today->diff($closeDate);

        return $diff->invert ? -$diff->days : $diff->days;
    }

    /**
     * Get products for this deal
     *
     * @return Product[]
     */
    public function getProducts()
    {
        if (empty($this->product_ids)) {
            return [];
        }

        return Product::find()
            ->where(['id' => $this->product_ids])
            ->all();
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get stage options
     *
     * @return array
     */
    public static function getStageOptions()
    {
        return [
            self::STAGE_LEAD => T::t('Lead'),
            self::STAGE_QUALIFIED => T::t('Qualified'),
            self::STAGE_PROPOSAL => T::t('Proposal'),
            self::STAGE_NEGOTIATION => T::t('Negotiation'),
            self::STAGE_WON => T::t('Won'),
            self::STAGE_LOST => T::t('Lost'),
        ];
    }

    /**
     * Get pipeline stages (open only)
     *
     * @return array
     */
    public static function getPipelineStages()
    {
        return [
            self::STAGE_LEAD => T::t('Lead'),
            self::STAGE_QUALIFIED => T::t('Qualified'),
            self::STAGE_PROPOSAL => T::t('Proposal'),
            self::STAGE_NEGOTIATION => T::t('Negotiation'),
        ];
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
        $query = self::findOpen();

        if ($organizationId) {
            $query->andWhere(['organization_id' => $organizationId]);
        }
        if ($userId) {
            $query->andWhere(['assigned_to' => $userId]);
        }

        $summary = [];
        foreach (self::getPipelineStages() as $stage => $label) {
            $stageQuery = clone $query;
            $deals = $stageQuery->andWhere(['stage' => $stage]);

            $summary[$stage] = [
                'label' => $label,
                'count' => $deals->count(),
                'value' => (float) $deals->sum('value') ?: 0,
                'weighted_value' => (float) $deals->sum('value * probability / 100') ?: 0,
            ];
        }

        return $summary;
    }

    /**
     * Get statistics
     *
     * @param int|null $organizationId
     * @param string $period 'month', 'quarter', 'year'
     * @return array
     */
    public static function getStats($organizationId = null, $period = 'month')
    {
        $startDate = match ($period) {
            'quarter' => date('Y-m-d', strtotime('first day of -2 months')),
            'year' => date('Y-m-d', strtotime('-1 year')),
            default => date('Y-m-d', strtotime('first day of this month')),
        };

        $baseQuery = self::find();
        if ($organizationId) {
            $baseQuery->andWhere(['organization_id' => $organizationId]);
        }

        $openQuery = clone $baseQuery;
        $wonQuery = clone $baseQuery;
        $lostQuery = clone $baseQuery;

        $openDeals = $openQuery->andWhere(['not in', 'stage', [self::STAGE_WON, self::STAGE_LOST]]);
        $wonDeals = $wonQuery->andWhere(['stage' => self::STAGE_WON])
            ->andWhere(['>=', 'actual_close_date', $startDate]);
        $lostDeals = $lostQuery->andWhere(['stage' => self::STAGE_LOST])
            ->andWhere(['>=', 'actual_close_date', $startDate]);

        $wonCount = $wonDeals->count();
        $lostCount = $lostDeals->count();
        $closedCount = $wonCount + $lostCount;

        return [
            'open_count' => $openDeals->count(),
            'open_value' => (float) $openDeals->sum('value') ?: 0,
            'open_weighted' => (float) $openDeals->sum('value * probability / 100') ?: 0,
            'won_count' => $wonCount,
            'won_value' => (float) $wonDeals->sum('won_value') ?: 0,
            'lost_count' => $lostCount,
            'win_rate' => $closedCount > 0 ? round(($wonCount / $closedCount) * 100, 1) : 0,
            'avg_deal_size' => $wonCount > 0 ? (float) $wonDeals->average('won_value') : 0,
        ];
    }

    /**
     * Create deal from contact
     *
     * @param int $contactId
     * @param string $name
     * @param float $value
     * @param array $options
     * @return static|null
     */
    public static function createForContact($contactId, $name, $value, $options = [])
    {
        $contact = CrmContact::findOne($contactId);
        if (!$contact) {
            return null;
        }

        $deal = new self();
        $deal->contact_id = $contactId;
        $deal->organization_id = $contact->organization_id;
        $deal->name = $name;
        $deal->value = $value;

        if (isset($options['stage'])) {
            $deal->stage = $options['stage'];
            $deal->probability = self::STAGE_PROBABILITY[$options['stage']] ?? 10;
        }
        if (isset($options['source'])) {
            $deal->source = $options['source'];
        }
        if (isset($options['expected_close_date'])) {
            $deal->expected_close_date = $options['expected_close_date'];
        }
        if (isset($options['assigned_to'])) {
            $deal->assigned_to = $options['assigned_to'];
        }
        if (isset($options['description'])) {
            $deal->description = $options['description'];
        }
        if (isset($options['currency'])) {
            $deal->currency = $options['currency'];
        }

        if ($deal->save()) {
            // Log activity
            CrmContactActivity::createNote(
                $contactId,
                strtr(T::t('New deal created: {name}'), ['{name}' => $name]),
                ['deal_id' => $deal->id]
            );
            return $deal;
        }

        return null;
    }
}
