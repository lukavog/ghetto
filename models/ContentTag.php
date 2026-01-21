<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Inflector;
use app\helpers\T;

/**
 * ContentTag model for content tags
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property int $usage_count
 * @property int $created_at
 *
 * @property Content[] $contents
 */
class ContentTag extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content_tag}}';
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
                'updatedAtAttribute' => false,
                'value' => time(),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name'], 'required'],
            [['usage_count', 'created_at'], 'integer'],
            [['description', 'meta_description'], 'string'],
            [['name', 'slug'], 'string', 'max' => 100],
            [['meta_title'], 'string', 'max' => 255],
            [['slug'], 'unique'],
            ['usage_count', 'default', 'value' => 0],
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

        // Auto-generate slug from name if not provided
        if (empty($this->slug)) {
            $this->slug = $this->generateUniqueSlug($this->name);
        }

        return true;
    }

    /**
     * Generate unique slug
     *
     * @param string $name
     * @return string
     */
    protected function generateUniqueSlug($name)
    {
        $slug = Inflector::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while (static::find()->where(['slug' => $slug])->andWhere(['!=', 'id', $this->id ?: 0])->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => T::t('Name'),
            'slug' => T::t('Slug'),
            'description' => T::t('Description'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'usage_count' => T::t('Usage Count'),
            'created_at' => T::t('Created At'),
        ];
    }

    /**
     * Gets query for [[Contents]] via junction table.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContents()
    {
        return $this->hasMany(Content::class, ['id' => 'content_id'])
            ->viaTable('{{%content_tag_relation}}', ['tag_id' => 'id']);
    }

    /**
     * Get published content count
     *
     * @return int
     */
    public function getPublishedContentCount()
    {
        return $this->getContents()
            ->where(['status' => Content::STATUS_PUBLISHED, 'deleted_at' => null])
            ->count();
    }

    /**
     * Find or create tag by name
     *
     * @param string $name
     * @return static
     */
    public static function findOrCreate($name)
    {
        $name = trim($name);
        $slug = Inflector::slug($name);

        $tag = static::findOne(['slug' => $slug]);

        if (!$tag) {
            $tag = new static();
            $tag->name = $name;
            $tag->slug = $slug;
            $tag->save(false);
        }

        return $tag;
    }

    /**
     * Find by slug
     *
     * @param string $slug
     * @return static|null
     */
    public static function findBySlug($slug)
    {
        return static::findOne(['slug' => $slug]);
    }

    /**
     * Update usage count for this tag
     *
     * @return bool
     */
    public function updateUsageCount()
    {
        $this->usage_count = ContentTagRelation::find()
            ->where(['tag_id' => $this->id])
            ->count();

        return $this->save(false);
    }

    /**
     * Update usage counts for all tags
     */
    public static function updateAllUsageCounts()
    {
        $sql = "UPDATE {{%content_tag}} t SET usage_count = (
            SELECT COUNT(*) FROM {{%content_tag_relation}} r WHERE r.tag_id = t.id
        )";

        Yii::$app->db->createCommand($sql)->execute();
    }

    /**
     * Delete unused tags (with 0 usage)
     *
     * @return int Number of deleted tags
     */
    public static function deleteUnused()
    {
        return static::deleteAll(['usage_count' => 0]);
    }

    /**
     * Scope: Popular tags
     *
     * @param int $limit
     * @return \yii\db\ActiveQuery
     */
    public static function popular($limit = 20)
    {
        return static::find()
            ->where(['>', 'usage_count', 0])
            ->orderBy(['usage_count' => SORT_DESC])
            ->limit($limit);
    }

    /**
     * Scope: Recent tags
     *
     * @param int $limit
     * @return \yii\db\ActiveQuery
     */
    public static function recent($limit = 20)
    {
        return static::find()
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit);
    }

    /**
     * Search tags by name
     *
     * @param string $query
     * @param int $limit
     * @return array
     */
    public static function search($query, $limit = 10)
    {
        return static::find()
            ->where(['like', 'name', $query])
            ->orderBy(['usage_count' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get all tags as dropdown options
     *
     * @return array
     */
    public static function getDropdownOptions()
    {
        $tags = static::find()
            ->orderBy(['name' => SORT_ASC])
            ->all();

        $options = [];
        foreach ($tags as $tag) {
            $options[$tag->id] = $tag->name;
        }

        return $options;
    }

    /**
     * Parse tags from comma-separated string
     *
     * @param string $tagString
     * @return array Tag IDs
     */
    public static function parseAndCreate($tagString)
    {
        $tagIds = [];
        $names = array_filter(array_map('trim', explode(',', $tagString)));

        foreach ($names as $name) {
            if (!empty($name)) {
                $tag = static::findOrCreate($name);
                $tagIds[] = $tag->id;
            }
        }

        return $tagIds;
    }
}
