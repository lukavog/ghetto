<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Json;

/**
 * Notification model for in-app notifications
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $title
 * @property string|null $message
 * @property string|null $icon
 * @property string|null $action_url
 * @property string $source
 * @property int|null $read_at
 * @property int|null $dismissed_at
 * @property int $created_at
 *
 * @property User $user
 */
class Notification extends ActiveRecord
{
    /**
     * Notification type constants
     */
    const TYPE_INFO = 'info';
    const TYPE_SUCCESS = 'success';
    const TYPE_WARNING = 'warning';
    const TYPE_ERROR = 'error';

    /**
     * Source constants
     */
    const SOURCE_SYSTEM = 'system';
    const SOURCE_ADMIN = 'admin';
    const SOURCE_USER = 'user';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%notification}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'title'], 'required'],
            [['user_id', 'read_at', 'dismissed_at', 'created_at'], 'integer'],
            [['message'], 'string'],
            [['type'], 'string', 'max' => 20],
            [['title'], 'string', 'max' => 255],
            [['icon', 'source'], 'string', 'max' => 100],
            [['action_url'], 'string', 'max' => 500],
            ['type', 'default', 'value' => self::TYPE_INFO],
            ['source', 'default', 'value' => self::SOURCE_SYSTEM],
            ['type', 'in', 'range' => [self::TYPE_INFO, self::TYPE_SUCCESS, self::TYPE_WARNING, self::TYPE_ERROR]],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User',
            'type' => 'Type',
            'title' => 'Title',
            'message' => 'Message',
            'icon' => 'Icon',
            'action_url' => 'Action URL',
            'source' => 'Source',
            'read_at' => 'Read At',
            'dismissed_at' => 'Dismissed At',
            'created_at' => 'Created At',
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

        if ($insert && empty($this->created_at)) {
            $this->created_at = time();
        }

        // Set default icon based on type if not provided
        if ($insert && empty($this->icon)) {
            $this->icon = self::getDefaultIcon($this->type);
        }

        return true;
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
     * Mark notification as read
     *
     * @return bool
     */
    public function markAsRead()
    {
        if ($this->read_at === null) {
            $this->read_at = time();
            return $this->save(false);
        }
        return true;
    }

    /**
     * Dismiss notification
     *
     * @return bool
     */
    public function dismiss()
    {
        if ($this->dismissed_at === null) {
            $this->dismissed_at = time();
            return $this->save(false);
        }
        return true;
    }

    /**
     * Check if notification is read
     *
     * @return bool
     */
    public function isRead()
    {
        return $this->read_at !== null;
    }

    /**
     * Check if notification is dismissed
     *
     * @return bool
     */
    public function isDismissed()
    {
        return $this->dismissed_at !== null;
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
            return Yii::t('app', 'Just now');
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return Yii::t('app', '{n} minute ago|{n} minutes ago', ['n' => $minutes]);
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return Yii::t('app', '{n} hour ago|{n} hours ago', ['n' => $hours]);
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return Yii::t('app', '{n} day ago|{n} days ago', ['n' => $days]);
        } else {
            return date('M j, Y', $this->created_at);
        }
    }

    /**
     * Get unread count for a user
     *
     * @param int $userId
     * @return int
     */
    public static function getUnreadCount($userId)
    {
        return static::find()
            ->where(['user_id' => $userId])
            ->andWhere(['read_at' => null])
            ->andWhere(['dismissed_at' => null])
            ->count();
    }

    /**
     * Scope: Unread notifications
     *
     * @return \yii\db\ActiveQuery
     */
    public static function unread()
    {
        return static::find()
            ->where(['read_at' => null])
            ->andWhere(['dismissed_at' => null]);
    }

    /**
     * Scope: For a specific user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function forUser($userId)
    {
        return static::find()
            ->where(['user_id' => $userId])
            ->andWhere(['dismissed_at' => null])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Scope: Recent notifications
     *
     * @param int $limit
     * @return \yii\db\ActiveQuery
     */
    public static function recent($limit = 10)
    {
        return static::find()
            ->andWhere(['dismissed_at' => null])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit);
    }

    /**
     * Mark all as read for a user
     *
     * @param int $userId
     * @return int Number of updated records
     */
    public static function markAllAsRead($userId)
    {
        return static::updateAll(
            ['read_at' => time()],
            [
                'and',
                ['user_id' => $userId],
                ['read_at' => null],
                ['dismissed_at' => null],
            ]
        );
    }

    /**
     * Get default icon for notification type
     *
     * @param string $type
     * @return string
     */
    public static function getDefaultIcon($type)
    {
        $icons = [
            self::TYPE_INFO => 'fas fa-info-circle',
            self::TYPE_SUCCESS => 'fas fa-check-circle',
            self::TYPE_WARNING => 'fas fa-exclamation-triangle',
            self::TYPE_ERROR => 'fas fa-times-circle',
        ];

        return $icons[$type] ?? 'fas fa-bell';
    }

    /**
     * Get type options for dropdown
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_INFO => 'Info',
            self::TYPE_SUCCESS => 'Success',
            self::TYPE_WARNING => 'Warning',
            self::TYPE_ERROR => 'Error',
        ];
    }

    /**
     * Get source options for dropdown
     *
     * @return array
     */
    public static function getSourceOptions()
    {
        return [
            self::SOURCE_SYSTEM => 'System',
            self::SOURCE_ADMIN => 'Admin',
            self::SOURCE_USER => 'User',
        ];
    }

    /**
     * Get CSS class for notification type
     *
     * @return string
     */
    public function getTypeClass()
    {
        $classes = [
            self::TYPE_INFO => 'text-info',
            self::TYPE_SUCCESS => 'text-success',
            self::TYPE_WARNING => 'text-warning',
            self::TYPE_ERROR => 'text-danger',
        ];

        return $classes[$this->type] ?? 'text-secondary';
    }

    /**
     * Get Bootstrap alert class for notification type
     *
     * @return string
     */
    public function getAlertClass()
    {
        $classes = [
            self::TYPE_INFO => 'alert-info',
            self::TYPE_SUCCESS => 'alert-success',
            self::TYPE_WARNING => 'alert-warning',
            self::TYPE_ERROR => 'alert-danger',
        ];

        return $classes[$this->type] ?? 'alert-secondary';
    }

    /**
     * Delete old notifications
     *
     * @param int $days Delete notifications older than this many days
     * @return int Number of deleted records
     */
    public static function deleteOldNotifications($days = 30)
    {
        $timestamp = time() - ($days * 24 * 60 * 60);
        return static::deleteAll(['<', 'created_at', $timestamp]);
    }
}
