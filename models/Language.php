<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * Language Model
 *
 * Represents available languages in the system
 *
 * @property int $id
 * @property string $name Language name (e.g., "English", "Slovenian")
 * @property string $lang_code ISO language code (e.g., "en", "sl", "de")
 * @property int $enabled Is language active (1=yes, 0=no)
 * @property int $is_default Is this the default language
 * @property int $sort_order Display order
 * @property string $created_at
 * @property int $created_by
 * @property string $modified_at
 * @property int $modified_by
 * @property string $deleted_at Soft delete timestamp
 */
class Language extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'language';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['name', 'lang_code'], 'required'],
            [['enabled', 'is_default', 'sort_order', 'created_by', 'modified_by'], 'integer'],
            [['created_at', 'modified_at', 'deleted_at'], 'safe'],
            [['name'], 'string', 'max' => 100],
            [['lang_code'], 'string', 'max' => 10],
            [['lang_code'], 'unique', 'targetAttribute' => ['lang_code'], 'filter' => ['deleted_at' => null]],
            ['enabled', 'default', 'value' => 1],
            ['is_default', 'default', 'value' => 0],
            ['sort_order', 'default', 'value' => 0],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Language Name',
            'lang_code' => 'Language Code',
            'enabled' => 'Enabled',
            'is_default' => 'Default Language',
            'sort_order' => 'Sort Order',
            'created_at' => 'Created At',
            'created_by' => 'Created By',
            'modified_at' => 'Modified At',
            'modified_by' => 'Modified By',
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
                'updatedByAttribute' => 'modified_by',
            ],
        ];
    }

    /**
     * Get all enabled languages
     *
     * @return Language[]
     */
    public static function getEnabled()
    {
        return static::find()
            ->where(['enabled' => 1])
            ->andWhere(['deleted_at' => null])
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();
    }

    /**
     * Get enabled languages as array [code => name]
     *
     * @return array
     */
    public static function getEnabledList()
    {
        return static::find()
            ->select(['lang_code', 'name'])
            ->where(['enabled' => 1])
            ->andWhere(['deleted_at' => null])
            ->orderBy(['sort_order' => SORT_ASC])
            ->indexBy('lang_code')
            ->column();
    }

    /**
     * Get enabled language codes
     *
     * @return array
     */
    public static function getEnabledCodes()
    {
        return static::find()
            ->select('lang_code')
            ->where(['enabled' => 1])
            ->andWhere(['deleted_at' => null])
            ->orderBy(['sort_order' => SORT_ASC])
            ->column();
    }

    /**
     * Get default language
     *
     * @return Language|null
     */
    public static function getDefault()
    {
        return static::find()
            ->where(['is_default' => 1, 'enabled' => 1])
            ->andWhere(['deleted_at' => null])
            ->one();
    }

    /**
     * Get default language code
     *
     * @return string
     */
    public static function getDefaultCode()
    {
        $default = static::getDefault();
        return $default ? $default->lang_code : 'en';
    }

    /**
     * Find language by code
     *
     * @param string $code Language code
     * @return Language|null
     */
    public static function findByCode($code)
    {
        return static::find()
            ->where(['lang_code' => $code])
            ->andWhere(['deleted_at' => null])
            ->one();
    }

    /**
     * Check if language code exists and is enabled
     *
     * @param string $code Language code
     * @return bool
     */
    public static function isEnabled($code)
    {
        return static::find()
            ->where(['lang_code' => $code, 'enabled' => 1])
            ->andWhere(['deleted_at' => null])
            ->exists();
    }

    /**
     * Set language as default
     * Removes default status from all other languages
     * Also clears language caches in T helper and LanguageHelper
     *
     * @return bool
     */
    public function setAsDefault()
    {
        $transaction = static::getDb()->beginTransaction();
        try {
            // Remove default from all languages
            static::updateAll(['is_default' => 0], ['is_default' => 1]);

            // Set this as default
            $this->is_default = 1;
            if ($this->save(false)) {
                $transaction->commit();

                // Clear language caches so the new default is picked up
                if (class_exists('app\helpers\T')) {
                    \app\helpers\T::setDefaultLanguage($this->lang_code);
                }
                if (class_exists('app\helpers\LanguageHelper')) {
                    \app\helpers\LanguageHelper::clearCache();
                }

                return true;
            }

            $transaction->rollBack();
            return false;
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Failed to set default language: ' . $e->getMessage(), __METHOD__);
            return false;
        }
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
     * Get language name for display (uses T helper if available)
     *
     * @return string
     */
    public function getDisplayName()
    {
        // Use translation helper if translations are enabled
        if (class_exists('app\helpers\T')) {
            return \app\helpers\T::t($this->name);
        }
        return $this->name;
    }
}
