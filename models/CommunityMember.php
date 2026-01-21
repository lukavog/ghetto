<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * CommunityMember model
 *
 * Membership records with roles and permissions.
 *
 * @property int $id
 * @property int $community_id
 * @property int $user_id
 * @property string $role
 * @property string $status
 * @property int $notifications
 * @property int $joined_at
 * @property int|null $approved_by
 * @property int|null $approved_at
 * @property int|null $last_visited_at
 * @property int $post_count
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Community $community
 * @property User $user
 * @property User $approvedBy
 */
class CommunityMember extends ActiveRecord
{
    /**
     * Role constants
     */
    const ROLE_OWNER = 'owner';
    const ROLE_ADMIN = 'admin';
    const ROLE_MODERATOR = 'moderator';
    const ROLE_MEMBER = 'member';

    /**
     * Status constants
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_PENDING = 'pending';
    const STATUS_MUTED = 'muted';
    const STATUS_BANNED = 'banned';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%community_member}}';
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
            [['community_id', 'user_id'], 'required'],
            [['community_id', 'user_id', 'approved_by', 'post_count'], 'integer'],
            [['joined_at', 'approved_at', 'last_visited_at', 'created_at', 'updated_at'], 'integer'],
            [['notifications'], 'boolean'],
            [['notifications'], 'default', 'value' => 1],
            [['post_count'], 'default', 'value' => 0],
            [['role'], 'in', 'range' => array_keys(self::getRoleOptions())],
            [['role'], 'default', 'value' => self::ROLE_MEMBER],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['community_id', 'user_id'], 'unique', 'targetAttribute' => ['community_id', 'user_id']],
            [['community_id'], 'exist', 'skipOnError' => true, 'targetClass' => Community::class, 'targetAttribute' => ['community_id' => 'id']],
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
            'community_id' => T::t('Community'),
            'user_id' => T::t('User'),
            'role' => T::t('Role'),
            'status' => T::t('Status'),
            'notifications' => T::t('Notifications'),
            'joined_at' => T::t('Joined At'),
            'approved_by' => T::t('Approved By'),
            'approved_at' => T::t('Approved At'),
            'last_visited_at' => T::t('Last Visited'),
            'post_count' => T::t('Posts'),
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
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getApprovedBy()
    {
        return $this->hasOne(User::class, ['id' => 'approved_by']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active members
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find pending members
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPending()
    {
        return self::find()->where(['status' => self::STATUS_PENDING]);
    }

    /**
     * Find by community
     *
     * @param int $communityId
     * @return \yii\db\ActiveQuery
     */
    public static function findByCommunity($communityId)
    {
        return self::findActive()->andWhere(['community_id' => $communityId]);
    }

    /**
     * Find by user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findByUser($userId)
    {
        return self::findActive()->andWhere(['user_id' => $userId]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if member is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if member is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if member is muted
     *
     * @return bool
     */
    public function isMuted()
    {
        return $this->status === self::STATUS_MUTED;
    }

    /**
     * Check if member is banned
     *
     * @return bool
     */
    public function isBanned()
    {
        return $this->status === self::STATUS_BANNED;
    }

    /**
     * Check if member is owner
     *
     * @return bool
     */
    public function isOwner()
    {
        return $this->role === self::ROLE_OWNER;
    }

    /**
     * Check if member is admin or owner
     *
     * @return bool
     */
    public function isAdmin()
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN]);
    }

    /**
     * Check if member is moderator or higher
     *
     * @return bool
     */
    public function isModerator()
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN, self::ROLE_MODERATOR]);
    }

    /**
     * Check if member can post
     *
     * @return bool
     */
    public function canPost()
    {
        return $this->isActive() && !$this->isMuted();
    }

    /**
     * Approve membership
     *
     * @param int|null $approvedBy
     * @return bool
     */
    public function approve($approvedBy = null)
    {
        $this->status = self::STATUS_ACTIVE;
        $this->approved_at = time();
        $this->approved_by = $approvedBy ?? Yii::$app->user->id;

        if ($this->save(false)) {
            $this->community->updateCounters(['member_count' => 1]);
            return true;
        }

        return false;
    }

    /**
     * Mute member
     *
     * @return bool
     */
    public function mute()
    {
        $this->status = self::STATUS_MUTED;
        return $this->save(false);
    }

    /**
     * Unmute member
     *
     * @return bool
     */
    public function unmute()
    {
        $this->status = self::STATUS_ACTIVE;
        return $this->save(false);
    }

    /**
     * Ban member
     *
     * @return bool
     */
    public function ban()
    {
        $wasActive = $this->isActive();
        $this->status = self::STATUS_BANNED;

        if ($this->save(false)) {
            if ($wasActive) {
                $this->community->updateCounters(['member_count' => -1]);
            }
            return true;
        }

        return false;
    }

    /**
     * Update role
     *
     * @param string $role
     * @return bool
     */
    public function updateRole($role)
    {
        $this->role = $role;
        return $this->save(false);
    }

    /**
     * Update last visited
     *
     * @return bool
     */
    public function updateLastVisited()
    {
        return $this->updateAttributes(['last_visited_at' => time()]);
    }

    /**
     * Get role label
     *
     * @return string
     */
    public function getRoleLabel()
    {
        $roles = self::getRoleOptions();
        return $roles[$this->role] ?? $this->role;
    }

    /**
     * Get role badge class
     *
     * @return string
     */
    public function getRoleBadgeClass()
    {
        $classes = [
            self::ROLE_OWNER => 'bg-danger',
            self::ROLE_ADMIN => 'bg-warning',
            self::ROLE_MODERATOR => 'bg-info',
            self::ROLE_MEMBER => 'bg-secondary',
        ];
        return $classes[$this->role] ?? 'bg-secondary';
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? $this->status;
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get role options
     *
     * @return array
     */
    public static function getRoleOptions()
    {
        return [
            self::ROLE_OWNER => T::t('Owner'),
            self::ROLE_ADMIN => T::t('Admin'),
            self::ROLE_MODERATOR => T::t('Moderator'),
            self::ROLE_MEMBER => T::t('Member'),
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
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_MUTED => T::t('Muted'),
            self::STATUS_BANNED => T::t('Banned'),
        ];
    }
}
