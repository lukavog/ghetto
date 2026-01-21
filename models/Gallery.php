<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\SluggableBehavior;
use app\helpers\T;

/**
 * Gallery model for image/video album collections
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $cover_image
 * @property int $is_public
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 *
 * @property User $createdBy
 * @property GalleryItem[] $items
 * @property GalleryItem[] $activeItems
 */
class Gallery extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_DRAFT = 5;
    const STATUS_ACTIVE = 10;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%gallery}}';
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
            [
                'class' => SluggableBehavior::class,
                'attribute' => 'name',
                'slugAttribute' => 'slug',
                'ensureUnique' => true,
                'immutable' => true,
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
            [['description'], 'string'],
            [['is_public', 'sort_order', 'status', 'created_at', 'updated_at', 'created_by'], 'integer'],
            [['name', 'slug'], 'string', 'max' => 255],
            [['cover_image'], 'string', 'max' => 500],
            [['slug'], 'unique'],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['sort_order', 'default', 'value' => 0],
            ['is_public', 'default', 'value' => 1],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_DRAFT, self::STATUS_ACTIVE]],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
        ];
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
            'cover_image' => T::t('Cover Image'),
            'is_public' => T::t('Public'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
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
     * Gets query for [[Items]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getItems()
    {
        return $this->hasMany(GalleryItem::class, ['gallery_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Gets query for active [[Items]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getActiveItems()
    {
        return $this->hasMany(GalleryItem::class, ['gallery_id' => 'id'])
            ->where(['status' => GalleryItem::STATUS_ACTIVE])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Get public items
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPublicItems()
    {
        return $this->hasMany(GalleryItem::class, ['gallery_id' => 'id'])
            ->where(['status' => GalleryItem::STATUS_ACTIVE, 'is_public' => 1])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Find active galleries
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find public galleries
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPublic()
    {
        return static::findActive()->andWhere(['is_public' => 1]);
    }

    /**
     * Find by slug
     *
     * @param string $slug
     * @return static|null
     */
    public static function findBySlug($slug)
    {
        return static::findActive()->andWhere(['slug' => $slug])->one();
    }

    /**
     * Get all galleries ordered by sort_order
     *
     * @param int|null $limit
     * @return static[]
     */
    public static function getAll($limit = null)
    {
        $query = static::findActive()->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_DESC]);

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->all();
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     *
     * @return array
     */
    public static function getStatusLabels()
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get cover image URL
     *
     * @return string|null
     */
    public function getCoverImageUrl()
    {
        if (!empty($this->cover_image)) {
            if (strpos($this->cover_image, 'http') === 0) {
                return $this->cover_image;
            }
            return Yii::getAlias('@web/' . ltrim($this->cover_image, '/'));
        }

        // Return first item's image as fallback
        $firstItem = $this->getActiveItems()->one();
        if ($firstItem) {
            return $firstItem->getThumbnailUrl();
        }

        return null;
    }

    /**
     * Get item count
     *
     * @return int
     */
    public function getItemCount()
    {
        return $this->getActiveItems()->count();
    }

    /**
     * Get public URL
     *
     * @return string
     */
    public function getUrl()
    {
        return Yii::$app->urlManager->createUrl(['gallery/view', 'slug' => $this->slug]);
    }
}
