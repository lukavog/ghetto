<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * ContentComment model for content comments with nested replies
 *
 * @property int $id
 * @property int $content_id
 * @property int|null $parent_id
 * @property int|null $user_id
 * @property string|null $author_name
 * @property string|null $author_email
 * @property string $body
 * @property string $status
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property Content $content
 * @property ContentComment $parent
 * @property ContentComment[] $replies
 * @property User $user
 */
class ContentComment extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_SPAM = 'spam';
    const STATUS_TRASH = 'trash';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content_comment}}';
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
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['content_id', 'body'], 'required'],
            [['content_id', 'parent_id', 'user_id', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['body'], 'string'],
            [['author_name'], 'string', 'max' => 100],
            [['author_email'], 'string', 'max' => 255],
            [['author_email'], 'email'],
            [['status'], 'string', 'max' => 20],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent'], 'string', 'max' => 255],
            ['status', 'default', 'value' => self::STATUS_PENDING],
            ['status', 'in', 'range' => [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_SPAM, self::STATUS_TRASH]],
            [['content_id'], 'exist', 'skipOnError' => true, 'targetClass' => Content::class, 'targetAttribute' => ['content_id' => 'id']],
            [['parent_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['parent_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            // Guest comments require name and email
            [['author_name', 'author_email'], 'required', 'when' => function ($model) {
                return empty($model->user_id);
            }, 'whenClient' => "function (attribute, value) {
                return $('#contentcomment-user_id').val() == '';
            }"],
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

        if ($insert) {
            // Set IP and user agent
            if (empty($this->ip_address)) {
                $this->ip_address = Yii::$app->request->userIP;
            }
            if (empty($this->user_agent)) {
                $this->user_agent = substr(Yii::$app->request->userAgent ?? '', 0, 255);
            }

            // Set user_id if logged in
            if (empty($this->user_id) && !Yii::$app->user->isGuest) {
                $this->user_id = Yii::$app->user->id;
            }
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'content_id' => T::t('Content'),
            'parent_id' => T::t('Reply To'),
            'user_id' => T::t('User'),
            'author_name' => T::t('Name'),
            'author_email' => T::t('Email'),
            'body' => T::t('Comment'),
            'status' => T::t('Status'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'deleted_at' => T::t('Deleted At'),
        ];
    }

    /**
     * Gets query for [[Content]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContent()
    {
        return $this->hasOne(Content::class, ['id' => 'content_id']);
    }

    /**
     * Gets query for [[Parent]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getParent()
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    /**
     * Gets query for [[Replies]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getReplies()
    {
        return $this->hasMany(self::class, ['parent_id' => 'id'])
            ->andWhere(['status' => self::STATUS_APPROVED, 'deleted_at' => null])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Get display name for comment author
     *
     * @return string
     */
    public function getAuthorDisplayName()
    {
        if ($this->user) {
            return $this->user->username;
        }

        return $this->author_name ?: T::t('Anonymous');
    }

    /**
     * Get author avatar URL
     *
     * @param string $default
     * @return string
     */
    public function getAuthorAvatarUrl($default = '')
    {
        if ($this->user) {
            return $this->user->getAvatarUrl();
        }

        // Gravatar for guest comments
        if (!empty($this->author_email)) {
            $hash = md5(strtolower(trim($this->author_email)));
            return "https://www.gravatar.com/avatar/{$hash}?s=48&d=mp";
        }

        return $default;
    }

    /**
     * Check if comment is a reply
     *
     * @return bool
     */
    public function isReply()
    {
        return !empty($this->parent_id);
    }

    /**
     * Get reply count
     *
     * @return int
     */
    public function getReplyCount()
    {
        return $this->getReplies()->count();
    }

    /**
     * Get depth level (for nested comments)
     *
     * @return int
     */
    public function getDepth()
    {
        $depth = 0;
        $parent = $this->parent;

        while ($parent) {
            $depth++;
            $parent = $parent->parent;
        }

        return $depth;
    }

    /**
     * Approve the comment
     *
     * @return bool
     */
    public function approve()
    {
        $this->status = self::STATUS_APPROVED;
        return $this->save(false);
    }

    /**
     * Mark as spam
     *
     * @return bool
     */
    public function markAsSpam()
    {
        $this->status = self::STATUS_SPAM;
        return $this->save(false);
    }

    /**
     * Move to trash
     *
     * @return bool
     */
    public function trash()
    {
        $this->status = self::STATUS_TRASH;
        return $this->save(false);
    }

    /**
     * Soft delete
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = time();
        return $this->save(false);
    }

    /**
     * Restore soft-deleted comment
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        return $this->save(false);
    }

    /**
     * Get time ago string
     *
     * @return string
     */
    public function getTimeAgo()
    {
        $diff = time() - $this->created_at;

        if ($diff < 60) {
            return T::t('Just now');
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return strtr(T::t('{n} minute ago|{n} minutes ago'), ['{n}' => $minutes]);
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return strtr(T::t('{n} hour ago|{n} hours ago'), ['{n}' => $hours]);
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return strtr(T::t('{n} day ago|{n} days ago'), ['{n}' => $days]);
        } else {
            return date('M j, Y', $this->created_at);
        }
    }

    /**
     * Scope: Active (not deleted)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()->where(['deleted_at' => null]);
    }

    /**
     * Scope: Approved comments
     *
     * @return \yii\db\ActiveQuery
     */
    public static function approved()
    {
        return static::active()->andWhere(['status' => self::STATUS_APPROVED]);
    }

    /**
     * Scope: Pending moderation
     *
     * @return \yii\db\ActiveQuery
     */
    public static function pending()
    {
        return static::active()->andWhere(['status' => self::STATUS_PENDING]);
    }

    /**
     * Scope: Spam comments
     *
     * @return \yii\db\ActiveQuery
     */
    public static function spam()
    {
        return static::active()->andWhere(['status' => self::STATUS_SPAM]);
    }

    /**
     * Scope: By content
     *
     * @param int $contentId
     * @return \yii\db\ActiveQuery
     */
    public static function byContent($contentId)
    {
        return static::approved()
            ->andWhere(['content_id' => $contentId])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    /**
     * Scope: Root comments (not replies)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function roots()
    {
        return static::approved()->andWhere(['parent_id' => null]);
    }

    /**
     * Get pending count
     *
     * @return int
     */
    public static function getPendingCount()
    {
        return static::pending()->count();
    }

    /**
     * Get status options for dropdown
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_APPROVED => T::t('Approved'),
            self::STATUS_SPAM => T::t('Spam'),
            self::STATUS_TRASH => T::t('Trash'),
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
        return $options[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_PENDING => 'bg-warning',
            self::STATUS_APPROVED => 'bg-success',
            self::STATUS_SPAM => 'bg-danger',
            self::STATUS_TRASH => 'bg-secondary',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }
}
