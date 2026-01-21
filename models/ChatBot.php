<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;

/**
 * ChatBot model for AI chatbot configurations
 *
 * @property int $id
 * @property string $name
 * @property string $title
 * @property string|null $description
 * @property string $system_prompt
 * @property string|null $welcome_message
 * @property string $display_type
 * @property string $provider
 * @property string|null $model
 * @property float $temperature
 * @property int $max_tokens_response
 * @property int $max_tokens_conversation
 * @property int $rate_limit_hour
 * @property int $rate_limit_day
 * @property string|null $content_awareness
 * @property string|null $url_patterns
 * @property string|null $allowed_roles
 * @property string|null $position
 * @property string|null $appearance
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_at
 *
 * @property User $createdBy
 * @property User $updatedBy
 * @property ChatBotAnalytics[] $analytics
 */
class ChatBot extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 9;
    const STATUS_ACTIVE = 10;

    /**
     * Display type constants
     */
    const DISPLAY_FLOATING = 'floating';
    const DISPLAY_EMBEDDED = 'embedded';
    const DISPLAY_FULLPAGE = 'fullpage';

    /**
     * Provider constants
     */
    const PROVIDER_OPENAI = 'openai';
    const PROVIDER_ANTHROPIC = 'anthropic';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%chatbot}}';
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
                'value' => function () {
                    return time();
                },
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'title', 'system_prompt'], 'required'],
            [['description', 'system_prompt', 'welcome_message'], 'string'],
            [['temperature'], 'number', 'min' => 0, 'max' => 2],
            [['max_tokens_response', 'max_tokens_conversation', 'rate_limit_hour', 'rate_limit_day', 'sort_order', 'status', 'created_at', 'updated_at', 'created_by', 'updated_by', 'deleted_at'], 'integer'],
            [['content_awareness', 'url_patterns', 'allowed_roles', 'position', 'appearance'], 'string'],
            [['name'], 'string', 'max' => 100],
            [['title', 'model'], 'string', 'max' => 255],
            [['display_type'], 'in', 'range' => [self::DISPLAY_FLOATING, self::DISPLAY_EMBEDDED, self::DISPLAY_FULLPAGE]],
            [['provider'], 'in', 'range' => [self::PROVIDER_OPENAI, self::PROVIDER_ANTHROPIC]],
            [['display_type'], 'default', 'value' => self::DISPLAY_FLOATING],
            [['provider'], 'default', 'value' => self::PROVIDER_OPENAI],
            [['temperature'], 'default', 'value' => 0.7],
            [['max_tokens_response'], 'default', 'value' => 500],
            [['max_tokens_conversation'], 'default', 'value' => 4000],
            [['rate_limit_hour'], 'default', 'value' => 30],
            [['rate_limit_day'], 'default', 'value' => 100],
            [['sort_order'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
            [['updated_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['updated_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Internal Name',
            'title' => 'Display Title',
            'description' => 'Description',
            'system_prompt' => 'System Prompt',
            'welcome_message' => 'Welcome Message',
            'display_type' => 'Display Type',
            'provider' => 'AI Provider',
            'model' => 'Model',
            'temperature' => 'Temperature',
            'max_tokens_response' => 'Max Tokens (Response)',
            'max_tokens_conversation' => 'Max Tokens (Conversation)',
            'rate_limit_hour' => 'Rate Limit (per hour)',
            'rate_limit_day' => 'Rate Limit (per day)',
            'content_awareness' => 'Content Awareness',
            'url_patterns' => 'URL Patterns',
            'allowed_roles' => 'Allowed Roles',
            'position' => 'Position',
            'appearance' => 'Appearance',
            'sort_order' => 'Sort Order',
            'status' => 'Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Gets query for [[UpdatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * Gets query for [[Analytics]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAnalytics()
    {
        return $this->hasMany(ChatBotAnalytics::class, ['chatbot_id' => 'id']);
    }

    /**
     * Scope: Active chatbots only
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()
            ->where(['status' => self::STATUS_ACTIVE])
            ->andWhere(['deleted_at' => null]);
    }

    /**
     * Scope: Ordered by sort_order
     *
     * @return \yii\db\ActiveQuery
     */
    public static function ordered()
    {
        return static::find()
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Scope: Active and ordered
     *
     * @return \yii\db\ActiveQuery
     */
    public static function activeOrdered()
    {
        return static::find()
            ->where(['status' => self::STATUS_ACTIVE])
            ->andWhere(['deleted_at' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Check if user has access to this chatbot
     *
     * @param int|null $userId
     * @return bool
     */
    public function canAccess($userId = null)
    {
        $roles = $this->getAllowedRolesArray();

        // No role restrictions = public access
        if (empty($roles)) {
            return true;
        }

        // Guest cannot access role-restricted chatbots
        if (Yii::$app->user->isGuest) {
            return false;
        }

        // Check if user has any of the allowed roles
        foreach ($roles as $role) {
            if (Yii::$app->user->can($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if URL matches this chatbot's patterns
     *
     * @param string $url
     * @return bool
     */
    public function matchesUrl($url)
    {
        $patterns = $this->getUrlPatternsArray();

        // No patterns = matches nothing (use for default bot with highest sort_order)
        if (empty($patterns)) {
            return false;
        }

        foreach ($patterns as $pattern) {
            // Convert glob pattern to regex
            $regex = '/^' . str_replace(['*', '/'], ['.*', '\/'], preg_quote($pattern, '/')) . '$/';
            $regex = str_replace('\.\*', '.*', $regex); // Restore .* from escaped \.\*

            if (preg_match($regex, $url)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get content awareness as array
     *
     * @return array
     */
    public function getContentAwarenessArray()
    {
        if (empty($this->content_awareness)) {
            return [];
        }

        try {
            return Json::decode($this->content_awareness);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set content awareness from array
     *
     * @param array $value
     */
    public function setContentAwarenessArray($value)
    {
        $this->content_awareness = Json::encode($value);
    }

    /**
     * Get URL patterns as array
     *
     * @return array
     */
    public function getUrlPatternsArray()
    {
        if (empty($this->url_patterns)) {
            return [];
        }

        try {
            return Json::decode($this->url_patterns);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set URL patterns from array
     *
     * @param array $value
     */
    public function setUrlPatternsArray($value)
    {
        $this->url_patterns = Json::encode($value);
    }

    /**
     * Get allowed roles as array
     *
     * @return array
     */
    public function getAllowedRolesArray()
    {
        if (empty($this->allowed_roles)) {
            return [];
        }

        try {
            return Json::decode($this->allowed_roles);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set allowed roles from array
     *
     * @param array $value
     */
    public function setAllowedRolesArray($value)
    {
        $this->allowed_roles = Json::encode($value);
    }

    /**
     * Get position as array
     *
     * @return array
     */
    public function getPositionArray()
    {
        if (empty($this->position)) {
            return ['position' => 'bottom-right'];
        }

        try {
            return Json::decode($this->position);
        } catch (\Exception $e) {
            return ['position' => 'bottom-right'];
        }
    }

    /**
     * Set position from array
     *
     * @param array $value
     */
    public function setPositionArray($value)
    {
        $this->position = Json::encode($value);
    }

    /**
     * Get appearance as array
     *
     * @return array
     */
    public function getAppearanceArray()
    {
        if (empty($this->appearance)) {
            return [];
        }

        try {
            return Json::decode($this->appearance);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set appearance from array
     *
     * @param array $value
     */
    public function setAppearanceArray($value)
    {
        $this->appearance = Json::encode($value);
    }

    /**
     * Get display type options
     *
     * @return array
     */
    public static function getDisplayTypeOptions()
    {
        return [
            self::DISPLAY_FLOATING => 'Floating Widget',
            self::DISPLAY_EMBEDDED => 'Embedded Panel',
            self::DISPLAY_FULLPAGE => 'Full Page',
        ];
    }

    /**
     * Get display type label
     *
     * @return string
     */
    public function getDisplayTypeLabel()
    {
        $options = self::getDisplayTypeOptions();
        return $options[$this->display_type] ?? $this->display_type;
    }

    /**
     * Get provider options
     *
     * @return array
     */
    public static function getProviderOptions()
    {
        return [
            self::PROVIDER_OPENAI => 'OpenAI',
            self::PROVIDER_ANTHROPIC => 'Anthropic',
        ];
    }

    /**
     * Get provider label
     *
     * @return string
     */
    public function getProviderLabel()
    {
        $options = self::getProviderOptions();
        return $options[$this->provider] ?? $this->provider;
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_INACTIVE => 'Inactive',
            self::STATUS_DELETED => 'Deleted',
        ];
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $options = self::getStatusOptions();
        return $options[$this->status] ?? 'Unknown';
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
            self::STATUS_INACTIVE => 'bg-warning',
            self::STATUS_DELETED => 'bg-danger',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Check if chatbot is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE && $this->deleted_at === null;
    }

    /**
     * Soft delete the chatbot
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = time();
        $this->status = self::STATUS_DELETED;
        return $this->save(false);
    }

    /**
     * Restore soft deleted chatbot
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        $this->status = self::STATUS_ACTIVE;
        return $this->save(false);
    }

    /**
     * Get the effective model to use
     *
     * @return string
     */
    public function getEffectiveModel()
    {
        if (!empty($this->model)) {
            return $this->model;
        }

        if ($this->provider === self::PROVIDER_OPENAI) {
            return Yii::$app->params['openai']['model'] ?? 'gpt-4o-mini';
        }

        if ($this->provider === self::PROVIDER_ANTHROPIC) {
            return Yii::$app->params['anthropic']['defaultModel'] ?? 'claude-haiku-3-5-20250219';
        }

        return 'gpt-4o-mini';
    }

    /**
     * Get available roles for selection
     *
     * @return array
     */
    public static function getAvailableRoles()
    {
        $authManager = Yii::$app->authManager;
        if (!$authManager) {
            return [];
        }

        $roles = $authManager->getRoles();
        $result = [];

        foreach ($roles as $role) {
            $result[$role->name] = $role->name;
        }

        return $result;
    }

    /**
     * Get content type options for content awareness
     *
     * @return array
     */
    public static function getContentTypeOptions()
    {
        return [
            'blog' => 'Blog Posts',
            'article' => 'Articles',
            'news' => 'News',
            'page' => 'Pages',
            'events' => 'Events',
        ];
    }
}
