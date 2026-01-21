<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use app\helpers\T;

/**
 * CommunityMessage model
 *
 * Private messages between community members.
 *
 * @property int $id
 * @property int|null $community_id
 * @property int $sender_id
 * @property int $recipient_id
 * @property int|null $thread_id
 * @property string|null $subject
 * @property string $content
 * @property array|null $attachments
 * @property int $is_read
 * @property int|null $read_at
 * @property int $sender_deleted
 * @property int $recipient_deleted
 * @property int $created_at
 *
 * @property Community $community
 * @property User $sender
 * @property User $recipient
 */
class CommunityMessage extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%community_message}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['sender_id', 'recipient_id', 'content'], 'required'],
            [['community_id', 'sender_id', 'recipient_id', 'thread_id'], 'integer'],
            [['read_at', 'created_at'], 'integer'],
            [['is_read', 'sender_deleted', 'recipient_deleted'], 'boolean'],
            [['is_read', 'sender_deleted', 'recipient_deleted'], 'default', 'value' => 0],
            [['content'], 'string'],
            [['attachments'], 'safe'],
            [['subject'], 'string', 'max' => 255],
            [['community_id'], 'exist', 'skipOnError' => true, 'targetClass' => Community::class, 'targetAttribute' => ['community_id' => 'id']],
            [['sender_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['sender_id' => 'id']],
            [['recipient_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['recipient_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'community_id' => T::t('Community'),
            'sender_id' => T::t('Sender'),
            'recipient_id' => T::t('Recipient'),
            'thread_id' => T::t('Thread'),
            'subject' => T::t('Subject'),
            'content' => T::t('Message'),
            'attachments' => T::t('Attachments'),
            'is_read' => T::t('Read'),
            'read_at' => T::t('Read At'),
            'sender_deleted' => T::t('Sender Deleted'),
            'recipient_deleted' => T::t('Recipient Deleted'),
            'created_at' => T::t('Sent At'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if ($insert && !$this->created_at) {
            $this->created_at = time();
        }
        return parent::beforeSave($insert);
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCommunity()
    {
        return $this->hasOne(Community::class, ['id' => 'community_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSender()
    {
        return $this->hasOne(User::class, ['id' => 'sender_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getRecipient()
    {
        return $this->hasOne(User::class, ['id' => 'recipient_id']);
    }

    /**
     * Get thread messages
     *
     * @return \yii\db\ActiveQuery
     */
    public function getThreadMessages()
    {
        return self::find()
            ->where(['thread_id' => $this->thread_id ?: $this->id])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find inbox for user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findInbox($userId)
    {
        return self::find()
            ->where(['recipient_id' => $userId, 'recipient_deleted' => 0])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find sent messages for user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findSent($userId)
    {
        return self::find()
            ->where(['sender_id' => $userId, 'sender_deleted' => 0])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find unread for user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findUnread($userId)
    {
        return self::findInbox($userId)->andWhere(['is_read' => 0]);
    }

    /**
     * Find conversation between two users
     *
     * @param int $userId1
     * @param int $userId2
     * @param int|null $communityId
     * @return \yii\db\ActiveQuery
     */
    public static function findConversation($userId1, $userId2, $communityId = null)
    {
        $query = self::find()
            ->where([
                'or',
                ['sender_id' => $userId1, 'recipient_id' => $userId2],
                ['sender_id' => $userId2, 'recipient_id' => $userId1],
            ])
            ->orderBy(['created_at' => SORT_ASC]);

        if ($communityId) {
            $query->andWhere(['community_id' => $communityId]);
        }

        return $query;
    }

    /**
     * Get conversations for user (grouped by other party)
     *
     * @param int $userId
     * @return array
     */
    public static function getConversations($userId)
    {
        // Get latest message from each conversation
        $subQuery = self::find()
            ->select(['MAX(id) as id'])
            ->where([
                'or',
                ['and', ['sender_id' => $userId], ['sender_deleted' => 0]],
                ['and', ['recipient_id' => $userId], ['recipient_deleted' => 0]],
            ])
            ->groupBy(['LEAST(sender_id, recipient_id)', 'GREATEST(sender_id, recipient_id)']);

        return self::find()
            ->where(['id' => $subQuery])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if message is read
     *
     * @return bool
     */
    public function isRead()
    {
        return (bool) $this->is_read;
    }

    /**
     * Mark as read
     *
     * @return bool
     */
    public function markAsRead()
    {
        if ($this->is_read) {
            return true;
        }

        $this->is_read = 1;
        $this->read_at = time();
        return $this->save(false);
    }

    /**
     * Mark as unread
     *
     * @return bool
     */
    public function markAsUnread()
    {
        $this->is_read = 0;
        $this->read_at = null;
        return $this->save(false);
    }

    /**
     * Delete for sender
     *
     * @return bool
     */
    public function deleteForSender()
    {
        $this->sender_deleted = 1;
        return $this->save(false);
    }

    /**
     * Delete for recipient
     *
     * @return bool
     */
    public function deleteForRecipient()
    {
        $this->recipient_deleted = 1;
        return $this->save(false);
    }

    /**
     * Delete for user
     *
     * @param int $userId
     * @return bool
     */
    public function deleteFor($userId)
    {
        if ($this->sender_id === $userId) {
            return $this->deleteForSender();
        } elseif ($this->recipient_id === $userId) {
            return $this->deleteForRecipient();
        }
        return false;
    }

    /**
     * Get other party (not the given user)
     *
     * @param int $userId
     * @return User|null
     */
    public function getOtherParty($userId)
    {
        if ($this->sender_id === $userId) {
            return $this->recipient;
        }
        return $this->sender;
    }

    /**
     * Get content preview
     *
     * @param int $length
     * @return string
     */
    public function getPreview($length = 100)
    {
        $text = strip_tags($this->content);
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length) . '...';
    }

    /**
     * Reply to message
     *
     * @param string $content
     * @param array|null $attachments
     * @return static|null
     */
    public function reply($content, $attachments = null)
    {
        $reply = new self();
        $reply->community_id = $this->community_id;
        $reply->sender_id = $this->recipient_id;
        $reply->recipient_id = $this->sender_id;
        $reply->thread_id = $this->thread_id ?: $this->id;
        $reply->subject = $this->subject ? 'Re: ' . $this->subject : null;
        $reply->content = $content;
        $reply->attachments = $attachments;

        return $reply->save() ? $reply : null;
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Send message
     *
     * @param int $senderId
     * @param int $recipientId
     * @param string $content
     * @param array $options
     * @return static|null
     */
    public static function send($senderId, $recipientId, $content, $options = [])
    {
        $message = new self();
        $message->sender_id = $senderId;
        $message->recipient_id = $recipientId;
        $message->content = $content;

        if (isset($options['community_id'])) {
            $message->community_id = $options['community_id'];
        }
        if (isset($options['subject'])) {
            $message->subject = $options['subject'];
        }
        if (isset($options['attachments'])) {
            $message->attachments = $options['attachments'];
        }
        if (isset($options['thread_id'])) {
            $message->thread_id = $options['thread_id'];
        }

        return $message->save() ? $message : null;
    }

    /**
     * Get unread count for user
     *
     * @param int $userId
     * @return int
     */
    public static function getUnreadCount($userId)
    {
        return self::findUnread($userId)->count();
    }

    /**
     * Mark all as read for user
     *
     * @param int $userId
     * @return int Number of messages marked
     */
    public static function markAllAsRead($userId)
    {
        return self::updateAll(
            ['is_read' => 1, 'read_at' => time()],
            ['recipient_id' => $userId, 'is_read' => 0]
        );
    }
}
