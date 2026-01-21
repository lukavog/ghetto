<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;

/**
 * EmailTemplate model
 *
 * Database-driven email templates with multi-language support.
 * Templates can be edited in admin panel and override file-based templates.
 *
 * @property int $id
 * @property string $template_key Unique key (welcome, password_reset, etc.)
 * @property string $name Human-readable name
 * @property string $subject Email subject line
 * @property string $body_html HTML email body
 * @property string|null $body_text Plain text alternative
 * @property string|null $placeholders JSON array of available placeholders
 * @property string $lang_code Language code
 * @property string|null $description Admin notes
 * @property int $is_active Active/inactive flag
 * @property int $is_system Prevent accidental deletion
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 *
 * @property Language $language
 * @property User $createdBy
 * @property User $updatedBy
 */
class EmailTemplate extends ActiveRecord
{
    /**
     * Cache duration for templates (in seconds)
     */
    const CACHE_DURATION = 300;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%email_template}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['template_key', 'name', 'subject', 'body_html', 'lang_code'], 'required'],
            [['body_html', 'body_text', 'placeholders', 'description'], 'string'],
            [['is_active', 'is_system', 'created_at', 'updated_at', 'created_by', 'updated_by'], 'integer'],
            [['template_key'], 'string', 'max' => 100],
            [['name', 'subject'], 'string', 'max' => 255],
            [['lang_code'], 'string', 'max' => 10],
            [['template_key', 'lang_code'], 'unique', 'targetAttribute' => ['template_key', 'lang_code'], 'message' => 'This template already exists for this language.'],
            [['lang_code'], 'exist', 'skipOnError' => true, 'targetClass' => Language::class, 'targetAttribute' => ['lang_code' => 'lang_code']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
            [['updated_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['updated_by' => 'id']],
            [['is_active'], 'default', 'value' => 1],
            [['is_system'], 'default', 'value' => 0],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'template_key' => 'Template Key',
            'name' => 'Name',
            'subject' => 'Subject',
            'body_html' => 'HTML Body',
            'body_text' => 'Plain Text Body',
            'placeholders' => 'Available Placeholders',
            'lang_code' => 'Language',
            'description' => 'Description',
            'is_active' => 'Active',
            'is_system' => 'System Template',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        // Set created_by/updated_by
        if ($insert) {
            $this->created_by = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }
        $this->updated_by = Yii::$app->user->isGuest ? null : Yii::$app->user->id;

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        $this->invalidateCache();
    }

    /**
     * {@inheritdoc}
     */
    public function afterDelete()
    {
        parent::afterDelete();
        $this->invalidateCache();
    }

    /**
     * Gets query for [[Language]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLanguage()
    {
        return $this->hasOne(Language::class, ['lang_code' => 'lang_code']);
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
     * Find template by key and language
     *
     * @param string $templateKey Template key
     * @param string|null $langCode Language code (null for current language)
     * @return static|null
     */
    public static function findByKey($templateKey, $langCode = null)
    {
        $langCode = $langCode ?? Yii::$app->language;

        $cacheKey = "email_template_{$templateKey}_{$langCode}";
        $template = Yii::$app->cache->get($cacheKey);

        if ($template === false) {
            $template = static::find()
                ->where([
                    'template_key' => $templateKey,
                    'lang_code' => $langCode,
                    'is_active' => 1,
                ])
                ->one();

            // Fallback to default language if not found
            if ($template === null && $langCode !== 'en') {
                $template = static::find()
                    ->where([
                        'template_key' => $templateKey,
                        'lang_code' => 'en',
                        'is_active' => 1,
                    ])
                    ->one();
            }

            $cacheDuration = Yii::$app->params['email']['templateCacheDuration'] ?? self::CACHE_DURATION;
            Yii::$app->cache->set($cacheKey, $template, $cacheDuration);
        }

        return $template;
    }

    /**
     * Get placeholders as array
     *
     * @return array
     */
    public function getPlaceholdersArray()
    {
        if (empty($this->placeholders)) {
            return [];
        }

        try {
            return Json::decode($this->placeholders);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set placeholders from array
     *
     * @param array $placeholders
     */
    public function setPlaceholdersArray($placeholders)
    {
        $this->placeholders = Json::encode($placeholders);
    }

    /**
     * Render template with placeholders replaced
     *
     * @param array $params Placeholder values
     * @param bool $html Whether to return HTML (true) or plain text (false)
     * @return string
     */
    public function render($params = [], $html = true)
    {
        $body = $html ? $this->body_html : ($this->body_text ?: strip_tags($this->body_html));

        foreach ($params as $key => $value) {
            $body = str_replace('{{' . $key . '}}', $value, $body);
        }

        return $body;
    }

    /**
     * Render subject with placeholders replaced
     *
     * @param array $params Placeholder values
     * @return string
     */
    public function renderSubject($params = [])
    {
        $subject = $this->subject;

        foreach ($params as $key => $value) {
            $subject = str_replace('{{' . $key . '}}', $value, $subject);
        }

        return $subject;
    }

    /**
     * Invalidate cache for this template
     */
    protected function invalidateCache()
    {
        $cacheKey = "email_template_{$this->template_key}_{$this->lang_code}";
        Yii::$app->cache->delete($cacheKey);

        // Also invalidate English fallback if this is not English
        if ($this->lang_code !== 'en') {
            Yii::$app->cache->delete("email_template_{$this->template_key}_en");
        }
    }

    // =========================================================================
    // Query Scopes
    // =========================================================================

    /**
     * Scope: Only active templates
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()->where(['is_active' => 1]);
    }

    /**
     * Scope: Filter by language
     *
     * @param string $langCode
     * @return \yii\db\ActiveQuery
     */
    public static function byLanguage($langCode)
    {
        return static::find()->where(['lang_code' => $langCode]);
    }

    /**
     * Get all template keys (for dropdowns)
     *
     * @return array
     */
    public static function getTemplateKeys()
    {
        return [
            'welcome' => 'Welcome Email',
            'email-verification' => 'Email Verification',
            'password-reset' => 'Password Reset',
            'password-changed' => 'Password Changed',
            'email-change-verification' => 'Email Change Verification',
            'oauth-linked' => 'OAuth Account Linked',
            'newsletter-verification' => 'Newsletter Verification',
            'newsletter-welcome' => 'Newsletter Welcome',
            'event-confirmation' => 'Event Registration Confirmation',
        ];
    }

    /**
     * Check if template can be deleted
     *
     * @return bool
     */
    public function canDelete()
    {
        return !$this->is_system;
    }
}
