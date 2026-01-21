<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use app\helpers\T;

/**
 * Testimonial model for customer testimonials/reviews
 *
 * @property int $id
 * @property string $author_name
 * @property string|null $author_title
 * @property string|null $author_company
 * @property string|null $author_image
 * @property string $content
 * @property int|null $rating
 * @property string|null $source
 * @property string|null $source_url
 * @property int $is_featured
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 *
 * @property User $createdBy
 */
class Testimonial extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_DRAFT = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Source constants
     */
    const SOURCE_DIRECT = 'direct';
    const SOURCE_GOOGLE = 'google';
    const SOURCE_FACEBOOK = 'facebook';
    const SOURCE_TRUSTPILOT = 'trustpilot';
    const SOURCE_OTHER = 'other';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%testimonial}}';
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
            [['author_name', 'content'], 'required'],
            [['content'], 'string'],
            [['rating'], 'integer', 'min' => 1, 'max' => 5],
            [['is_featured', 'sort_order', 'status', 'created_at', 'updated_at', 'created_by'], 'integer'],
            [['author_name', 'author_title', 'author_company'], 'string', 'max' => 100],
            [['author_image'], 'string', 'max' => 255],
            [['source'], 'string', 'max' => 50],
            [['source_url'], 'string', 'max' => 500],
            [['source_url'], 'url', 'skipOnEmpty' => true],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['sort_order', 'default', 'value' => 0],
            ['is_featured', 'default', 'value' => 0],
            ['source', 'default', 'value' => self::SOURCE_DIRECT],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_DRAFT, self::STATUS_ACTIVE]],
            ['source', 'in', 'range' => [self::SOURCE_DIRECT, self::SOURCE_GOOGLE, self::SOURCE_FACEBOOK, self::SOURCE_TRUSTPILOT, self::SOURCE_OTHER]],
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
            'author_name' => T::t('Author Name'),
            'author_title' => T::t('Title/Position'),
            'author_company' => T::t('Company'),
            'author_image' => T::t('Photo'),
            'content' => T::t('Testimonial'),
            'rating' => T::t('Rating'),
            'source' => T::t('Source'),
            'source_url' => T::t('Source URL'),
            'is_featured' => T::t('Featured'),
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
     * Find active testimonials
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find featured testimonials
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findFeatured()
    {
        return static::findActive()->andWhere(['is_featured' => 1]);
    }

    /**
     * Get all testimonials ordered by sort_order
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
     * Get featured testimonials
     *
     * @param int|null $limit
     * @return static[]
     */
    public static function getFeatured($limit = null)
    {
        $query = static::findFeatured()->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_DESC]);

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
     * Get source label
     *
     * @return string
     */
    public function getSourceLabel()
    {
        return self::getSourceLabels()[$this->source] ?? T::t('Unknown');
    }

    /**
     * Get all source labels
     *
     * @return array
     */
    public static function getSourceLabels()
    {
        return [
            self::SOURCE_DIRECT => T::t('Direct'),
            self::SOURCE_GOOGLE => T::t('Google'),
            self::SOURCE_FACEBOOK => T::t('Facebook'),
            self::SOURCE_TRUSTPILOT => T::t('Trustpilot'),
            self::SOURCE_OTHER => T::t('Other'),
        ];
    }

    /**
     * Get author display name with company
     *
     * @return string
     */
    public function getAuthorDisplay()
    {
        $parts = [$this->author_name];

        if (!empty($this->author_title)) {
            $parts[] = $this->author_title;
        }

        if (!empty($this->author_company)) {
            $parts[] = $this->author_company;
        }

        return implode(', ', $parts);
    }

    /**
     * Get author image URL or default avatar
     *
     * @return string
     */
    public function getAuthorImageUrl()
    {
        if (!empty($this->author_image)) {
            return Yii::getAlias('@web/' . ltrim($this->author_image, '/'));
        }

        // Return a default avatar with initials
        $initials = $this->getInitials();
        return "https://ui-avatars.com/api/?name=" . urlencode($initials) . "&background=random&size=100";
    }

    /**
     * Get author initials for avatar fallback
     *
     * @return string
     */
    public function getInitials()
    {
        $words = explode(' ', $this->author_name);
        $initials = '';

        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= mb_substr($word, 0, 1);
            }
        }

        return mb_strtoupper(mb_substr($initials, 0, 2));
    }

    /**
     * Render star rating HTML
     *
     * @return string
     */
    public function getRatingStars()
    {
        if ($this->rating === null) {
            return '';
        }

        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= $this->rating) {
                $html .= '<i class="fas fa-star text-warning"></i>';
            } else {
                $html .= '<i class="far fa-star text-warning"></i>';
            }
        }

        return $html;
    }

    /**
     * Get excerpt of content
     *
     * @param int $length
     * @return string
     */
    public function getExcerpt($length = 150)
    {
        $content = strip_tags($this->content);

        if (mb_strlen($content) <= $length) {
            return $content;
        }

        return mb_substr($content, 0, $length) . '...';
    }
}
