<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * CommunityPost model
 *
 * Discussion posts and threads within communities.
 *
 * @property int $id
 * @property int $community_id
 * @property int|null $channel_id
 * @property int $user_id
 * @property int|null $parent_id
 * @property string $type
 * @property string|null $title
 * @property string $content
 * @property string|null $content_html
 * @property array|null $attachments
 * @property array|null $poll_data
 * @property int $is_pinned
 * @property int $is_locked
 * @property int $like_count
 * @property int $reply_count
 * @property int $view_count
 * @property int|null $last_reply_at
 * @property int|null $last_reply_by
 * @property string $status
 * @property int|null $moderated_by
 * @property int|null $moderated_at
 * @property string|null $moderation_reason
 * @property string|null $ip_address
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Community $community
 * @property CommunityChannel $channel
 * @property User $user
 * @property CommunityPost $parent
 * @property CommunityPost[] $replies
 * @property User $lastReplyBy
 */
class CommunityPost extends ActiveRecord
{
    /**
     * Post type constants
     */
    const TYPE_DISCUSSION = 'discussion';
    const TYPE_QUESTION = 'question';
    const TYPE_ANNOUNCEMENT = 'announcement';
    const TYPE_POLL = 'poll';
    const TYPE_FILE = 'file';

    /**
     * Status constants
     */
    const STATUS_PUBLISHED = 'published';
    const STATUS_PENDING = 'pending';
    const STATUS_HIDDEN = 'hidden';
    const STATUS_DELETED = 'deleted';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%community_post}}';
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
            [['community_id', 'user_id', 'content'], 'required'],
            [['community_id', 'channel_id', 'user_id', 'parent_id', 'like_count', 'reply_count', 'view_count'], 'integer'],
            [['last_reply_at', 'last_reply_by', 'moderated_by', 'moderated_at', 'created_at', 'updated_at'], 'integer'],
            [['is_pinned', 'is_locked'], 'boolean'],
            [['is_pinned', 'is_locked'], 'default', 'value' => 0],
            [['like_count', 'reply_count', 'view_count'], 'default', 'value' => 0],
            [['content', 'content_html'], 'string'],
            [['attachments', 'poll_data'], 'safe'],
            [['title', 'moderation_reason'], 'string', 'max' => 255],
            [['ip_address'], 'string', 'max' => 45],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['type'], 'default', 'value' => self::TYPE_DISCUSSION],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_PUBLISHED],
            [['community_id'], 'exist', 'skipOnError' => true, 'targetClass' => Community::class, 'targetAttribute' => ['community_id' => 'id']],
            [['channel_id'], 'exist', 'skipOnError' => true, 'targetClass' => CommunityChannel::class, 'targetAttribute' => ['channel_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['parent_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['parent_id' => 'id']],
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
            'channel_id' => T::t('Channel'),
            'user_id' => T::t('Author'),
            'parent_id' => T::t('Parent Post'),
            'type' => T::t('Type'),
            'title' => T::t('Title'),
            'content' => T::t('Content'),
            'content_html' => T::t('Content HTML'),
            'attachments' => T::t('Attachments'),
            'poll_data' => T::t('Poll Data'),
            'is_pinned' => T::t('Pinned'),
            'is_locked' => T::t('Locked'),
            'like_count' => T::t('Likes'),
            'reply_count' => T::t('Replies'),
            'view_count' => T::t('Views'),
            'last_reply_at' => T::t('Last Reply'),
            'last_reply_by' => T::t('Last Reply By'),
            'status' => T::t('Status'),
            'moderated_by' => T::t('Moderated By'),
            'moderated_at' => T::t('Moderated At'),
            'moderation_reason' => T::t('Moderation Reason'),
            'ip_address' => T::t('IP Address'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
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
    public function getChannel()
    {
        return $this->hasOne(CommunityChannel::class, ['id' => 'channel_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getParent()
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getReplies()
    {
        return $this->hasMany(self::class, ['parent_id' => 'id'])
            ->andWhere(['status' => self::STATUS_PUBLISHED])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLastReplyBy()
    {
        return $this->hasOne(User::class, ['id' => 'last_reply_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLikes()
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])
            ->viaTable('{{%community_post_like}}', ['post_id' => 'id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find published posts
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPublished()
    {
        return self::find()->where(['status' => self::STATUS_PUBLISHED]);
    }

    /**
     * Find top-level posts (threads)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findThreads()
    {
        return self::findPublished()->andWhere(['parent_id' => null]);
    }

    /**
     * Find by community
     *
     * @param int $communityId
     * @return \yii\db\ActiveQuery
     */
    public static function findByCommunity($communityId)
    {
        return self::findThreads()
            ->andWhere(['community_id' => $communityId])
            ->orderBy(['is_pinned' => SORT_DESC, 'last_reply_at' => SORT_DESC]);
    }

    /**
     * Find pinned posts
     *
     * @param int $communityId
     * @return \yii\db\ActiveQuery
     */
    public static function findPinned($communityId)
    {
        return self::findByCommunity($communityId)->andWhere(['is_pinned' => 1]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if post is published
     *
     * @return bool
     */
    public function isPublished()
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * Check if post is a thread (top-level)
     *
     * @return bool
     */
    public function isThread()
    {
        return $this->parent_id === null;
    }

    /**
     * Check if post is a reply
     *
     * @return bool
     */
    public function isReply()
    {
        return $this->parent_id !== null;
    }

    /**
     * Check if user can edit
     *
     * @param int $userId
     * @return bool
     */
    public function canEdit($userId)
    {
        if ($this->user_id === $userId) {
            return true;
        }
        return $this->community->isAdmin($userId);
    }

    /**
     * Check if user can delete
     *
     * @param int $userId
     * @return bool
     */
    public function canDelete($userId)
    {
        if ($this->user_id === $userId) {
            return true;
        }
        return $this->community->isModerator($userId);
    }

    /**
     * Check if user has liked
     *
     * @param int $userId
     * @return bool
     */
    public function hasLiked($userId)
    {
        return (new \yii\db\Query())
            ->from('{{%community_post_like}}')
            ->where(['post_id' => $this->id, 'user_id' => $userId])
            ->exists();
    }

    /**
     * Like post
     *
     * @param int $userId
     * @param string $reaction
     * @return bool
     */
    public function like($userId, $reaction = 'like')
    {
        if ($this->hasLiked($userId)) {
            return false;
        }

        Yii::$app->db->createCommand()
            ->insert('{{%community_post_like}}', [
                'post_id' => $this->id,
                'user_id' => $userId,
                'reaction' => $reaction,
                'created_at' => time(),
            ])
            ->execute();

        $this->updateCounters(['like_count' => 1]);
        return true;
    }

    /**
     * Unlike post
     *
     * @param int $userId
     * @return bool
     */
    public function unlike($userId)
    {
        $deleted = Yii::$app->db->createCommand()
            ->delete('{{%community_post_like}}', [
                'post_id' => $this->id,
                'user_id' => $userId,
            ])
            ->execute();

        if ($deleted) {
            $this->updateCounters(['like_count' => -1]);
        }

        return $deleted > 0;
    }

    /**
     * Toggle like
     *
     * @param int $userId
     * @return bool New like state (true = liked)
     */
    public function toggleLike($userId)
    {
        if ($this->hasLiked($userId)) {
            $this->unlike($userId);
            return false;
        } else {
            $this->like($userId);
            return true;
        }
    }

    /**
     * Add reply
     *
     * @param int $userId
     * @param string $content
     * @return static|null
     */
    public function addReply($userId, $content)
    {
        $reply = new self();
        $reply->community_id = $this->community_id;
        $reply->user_id = $userId;
        $reply->parent_id = $this->id;
        $reply->type = self::TYPE_DISCUSSION;
        $reply->content = $content;
        $reply->ip_address = Yii::$app->request->userIP;

        if ($reply->save()) {
            $this->updateAttributes([
                'last_reply_at' => time(),
                'last_reply_by' => $userId,
            ]);
            $this->updateCounters(['reply_count' => 1]);

            // Update member's post count
            $member = $this->community->getMemberRecord($userId);
            if ($member) {
                $member->updateCounters(['post_count' => 1]);
            }

            return $reply;
        }

        return null;
    }

    /**
     * Increment view count
     *
     * @return void
     */
    public function incrementViews()
    {
        $this->updateCounters(['view_count' => 1]);
    }

    /**
     * Pin post
     *
     * @return bool
     */
    public function pin()
    {
        return $this->updateAttributes(['is_pinned' => 1]);
    }

    /**
     * Unpin post
     *
     * @return bool
     */
    public function unpin()
    {
        return $this->updateAttributes(['is_pinned' => 0]);
    }

    /**
     * Lock post (no more replies)
     *
     * @return bool
     */
    public function lock()
    {
        return $this->updateAttributes(['is_locked' => 1]);
    }

    /**
     * Unlock post
     *
     * @return bool
     */
    public function unlock()
    {
        return $this->updateAttributes(['is_locked' => 0]);
    }

    /**
     * Hide post (moderation)
     *
     * @param int $moderatorId
     * @param string|null $reason
     * @return bool
     */
    public function hide($moderatorId, $reason = null)
    {
        $this->status = self::STATUS_HIDDEN;
        $this->moderated_by = $moderatorId;
        $this->moderated_at = time();
        $this->moderation_reason = $reason;
        return $this->save(false);
    }

    /**
     * Restore post
     *
     * @return bool
     */
    public function restore()
    {
        $this->status = self::STATUS_PUBLISHED;
        $this->moderated_by = null;
        $this->moderated_at = null;
        $this->moderation_reason = null;
        return $this->save(false);
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $types = self::getTypeOptions();
        return $types[$this->type] ?? $this->type;
    }

    /**
     * Get type icon
     *
     * @return string
     */
    public function getTypeIcon()
    {
        $icons = [
            self::TYPE_DISCUSSION => 'bi-chat-dots',
            self::TYPE_QUESTION => 'bi-question-circle',
            self::TYPE_ANNOUNCEMENT => 'bi-megaphone',
            self::TYPE_POLL => 'bi-bar-chart',
            self::TYPE_FILE => 'bi-file-earmark',
        ];
        return $icons[$this->type] ?? 'bi-chat';
    }

    /**
     * Get content excerpt
     *
     * @param int $length
     * @return string
     */
    public function getExcerpt($length = 200)
    {
        $text = strip_tags($this->content);
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length) . '...';
    }

    // -------------------------------------------------------------------------
    // Poll Methods
    // -------------------------------------------------------------------------

    /**
     * Check if post is a poll
     *
     * @return bool
     */
    public function isPoll()
    {
        return $this->type === self::TYPE_POLL && !empty($this->poll_data);
    }

    /**
     * Get poll options
     *
     * @return array
     */
    public function getPollOptions()
    {
        if (!$this->isPoll()) {
            return [];
        }
        return $this->poll_data['options'] ?? [];
    }

    /**
     * Vote on poll
     *
     * @param int $userId
     * @param int $optionIndex
     * @return bool
     */
    public function votePoll($userId, $optionIndex)
    {
        if (!$this->isPoll()) {
            return false;
        }

        $data = $this->poll_data;
        $votes = $data['votes'] ?? [];

        // Check if already voted
        if (isset($votes[$userId])) {
            return false;
        }

        $votes[$userId] = $optionIndex;
        $data['votes'] = $votes;
        $this->poll_data = $data;

        return $this->save(false);
    }

    /**
     * Get poll results
     *
     * @return array
     */
    public function getPollResults()
    {
        if (!$this->isPoll()) {
            return [];
        }

        $options = $this->getPollOptions();
        $votes = $this->poll_data['votes'] ?? [];
        $totalVotes = count($votes);

        $results = [];
        foreach ($options as $index => $option) {
            $count = count(array_filter($votes, fn($v) => $v === $index));
            $results[] = [
                'option' => $option,
                'count' => $count,
                'percentage' => $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0,
            ];
        }

        return $results;
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_DISCUSSION => T::t('Discussion'),
            self::TYPE_QUESTION => T::t('Question'),
            self::TYPE_ANNOUNCEMENT => T::t('Announcement'),
            self::TYPE_POLL => T::t('Poll'),
            self::TYPE_FILE => T::t('File'),
        ];
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_PUBLISHED => T::t('Published'),
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_HIDDEN => T::t('Hidden'),
            self::STATUS_DELETED => T::t('Deleted'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert && $this->isThread() && $this->isPublished()) {
            $this->community->updateCounters(['post_count' => 1]);

            // Update channel post count if assigned to a channel
            if ($this->channel_id && $this->channel) {
                $this->channel->updateLastPost($this->user_id);
                $this->channel->updateCounters(['post_count' => 1]);
            }

            // Update member's post count
            $member = $this->community->getMemberRecord($this->user_id);
            if ($member) {
                $member->updateCounters(['post_count' => 1]);
            }
        }
    }
}
