<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * Translation Model
 *
 * Represents translation entries in the system
 * Works with T helper (app\helpers\T) for database-backed translations
 *
 * @property int $id
 * @property string $original_lang_code Source language code
 * @property string $target_lang_code Target language code
 * @property string $original_value Original text
 * @property string $translated_value Translated text
 * @property string $method Translation method (manual, google, openai, anthropic, deepl)
 * @property string $target Target type (ui, content, item, organization, event)
 * @property int $target_id Entity ID for entity-specific translations
 * @property string $column Column name for field translations
 * @property string $created_at
 * @property int $created_by User ID who created
 * @property string $created_ip IP address of creator
 * @property string $modified_at
 * @property int $updated_by User ID who updated
 * @property string $modified_ip IP address of updater
 * @property string $deleted_at Soft delete timestamp
 */
class Translation extends ActiveRecord
{
    /**
     * Translation methods
     */
    const METHOD_MANUAL = 'manual';
    const METHOD_GOOGLE = 'google';
    const METHOD_AI = 'ai';
    const METHOD_OPENAI = 'openai';
    const METHOD_ANTHROPIC = 'anthropic';
    const METHOD_DEEPL = 'deepl';

    /**
     * Translation targets
     */
    const TARGET_UI = 'ui';
    const TARGET_CONTENT = 'content';
    const TARGET_ITEM = 'item';
    const TARGET_ORGANIZATION = 'organization';
    const TARGET_EVENT = 'event';

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'translation';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['original_lang_code', 'target_lang_code', 'original_value', 'translated_value', 'target'], 'required'],
            [['original_value', 'translated_value'], 'string'],
            [['target_id', 'created_by', 'updated_by'], 'integer'],
            [['created_at', 'modified_at', 'deleted_at'], 'safe'],
            [['original_lang_code', 'target_lang_code'], 'string', 'max' => 10],
            [['method'], 'string', 'max' => 20],
            [['target', 'column'], 'string', 'max' => 100],
            [['created_ip', 'modified_ip'], 'string', 'max' => 45],
            [['method'], 'in', 'range' => [
                self::METHOD_MANUAL,
                self::METHOD_GOOGLE,
                self::METHOD_AI,
                self::METHOD_OPENAI,
                self::METHOD_ANTHROPIC,
                self::METHOD_DEEPL
            ]],
            [['target'], 'in', 'range' => [
                self::TARGET_UI,
                self::TARGET_CONTENT,
                self::TARGET_ITEM,
                self::TARGET_ORGANIZATION,
                self::TARGET_EVENT
            ]],
            ['method', 'default', 'value' => self::METHOD_MANUAL],
            ['target', 'default', 'value' => self::TARGET_UI],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'original_lang_code' => 'Original Language',
            'target_lang_code' => 'Target Language',
            'original_value' => 'Original Text',
            'translated_value' => 'Translated Text',
            'method' => 'Translation Method',
            'target' => 'Target Type',
            'target_id' => 'Target ID',
            'column' => 'Column',
            'created_at' => 'Created At',
            'created_by' => 'Created By',
            'created_ip' => 'Created IP',
            'modified_at' => 'Modified At',
            'updated_by' => 'Updated By',
            'modified_ip' => 'Modified IP',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'modified_at',
                'value' => function() {
                    return date('Y-m-d H:i:s');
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
     * Before save - capture IP address and detect manual edits
     *
     * @param bool $insert
     * @return bool
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $ip = Yii::$app->request->userIP ?? null;

        if ($insert) {
            $this->created_ip = $ip;
        }
        $this->modified_ip = $ip;

        // Auto-set method to 'manual' when translated_value is edited by user
        if (!$insert && $this->isAttributeChanged('translated_value')) {
            $oldMethod = $this->getOldAttribute('method');
            // Only change to manual if not already manual (to detect user edits vs programmatic updates)
            if ($oldMethod !== self::METHOD_MANUAL && !$this->isAttributeChanged('method')) {
                $this->method = self::METHOD_MANUAL;
            }
        }

        return true;
    }

    /**
     * Get translation for specific text
     *
     * @param string $originalValue Original text
     * @param string $targetLangCode Target language code
     * @param string $originalLangCode Original language code
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @return Translation|null
     */
    public static function findTranslation($originalValue, $targetLangCode, $originalLangCode = 'en', $target = self::TARGET_UI, $targetId = null, $column = null)
    {
        $query = static::find()
            ->where([
                'original_value' => $originalValue,
                'original_lang_code' => $originalLangCode,
                'target_lang_code' => $targetLangCode,
                'target' => $target,
            ])
            ->andWhere(['deleted_at' => null]);

        if ($targetId !== null) {
            $query->andWhere(['target_id' => $targetId]);
        } else {
            $query->andWhere(['target_id' => null]);
        }

        if ($column !== null) {
            $query->andWhere(['column' => $column]);
        } else {
            $query->andWhere(['column' => null]);
        }

        return $query->one();
    }

    /**
     * Get all translations for a language pair
     *
     * @param string $targetLangCode Target language code
     * @param string $originalLangCode Original language code
     * @param string $target Target type
     * @return array [original_value => translated_value]
     */
    public static function getAllForLanguagePair($targetLangCode, $originalLangCode = 'en', $target = self::TARGET_UI)
    {
        $translations = static::find()
            ->select(['original_value', 'translated_value'])
            ->where([
                'original_lang_code' => $originalLangCode,
                'target_lang_code' => $targetLangCode,
                'target' => $target,
            ])
            ->andWhere(['deleted_at' => null])
            ->andWhere(['target_id' => null])
            ->andWhere(['column' => null])
            ->asArray()
            ->all();

        $result = [];
        foreach ($translations as $translation) {
            $result[$translation['original_value']] = $translation['translated_value'];
        }

        return $result;
    }

    /**
     * Soft delete
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = date('Y-m-d H:i:s');
        return $this->save(false);
    }

    /**
     * Get method label
     *
     * @return string
     */
    public function getMethodLabel()
    {
        $labels = [
            self::METHOD_MANUAL => 'Manual',
            self::METHOD_GOOGLE => 'Google Translate',
            self::METHOD_AI => 'AI',
            self::METHOD_OPENAI => 'OpenAI',
            self::METHOD_ANTHROPIC => 'Anthropic Claude',
            self::METHOD_DEEPL => 'DeepL',
        ];

        return $labels[$this->method] ?? $this->method;
    }

    /**
     * Get target label
     *
     * @return string
     */
    public function getTargetLabel()
    {
        $labels = [
            self::TARGET_UI => 'UI',
            self::TARGET_CONTENT => 'Content',
            self::TARGET_ITEM => 'Item',
            self::TARGET_ORGANIZATION => 'Organization',
            self::TARGET_EVENT => 'Event',
        ];

        return $labels[$this->target] ?? $this->target;
    }
}
