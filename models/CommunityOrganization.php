<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * CommunityOrganization model
 *
 * Organizations as members of communities (B2B community model).
 * Allows multiple companies to join a community managed by owner organization.
 *
 * @property int $id
 * @property int $community_id
 * @property int $organization_id
 * @property string $role
 * @property int $tier
 * @property string|null $permissions
 * @property string|null $settings
 * @property int $member_count
 * @property int|null $invited_by
 * @property int|null $invited_at
 * @property int|null $approved_by
 * @property int|null $approved_at
 * @property int|null $joined_at
 * @property int|null $expires_at
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Community $community
 * @property Organization $organization
 * @property User $invitedByUser
 * @property User $approvedByUser
 * @property CommunityChannel $defaultChannel
 */
class CommunityOrganization extends ActiveRecord
{
    /**
     * Role constants
     */
    const ROLE_SPONSOR = 'sponsor';
    const ROLE_PARTNER = 'partner';
    const ROLE_MEMBER = 'member';

    /**
     * Tier constants
     */
    const TIER_BASIC = 1;
    const TIER_PLUS = 2;
    const TIER_PREMIUM = 3;

    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_PENDING = 5;
    const STATUS_ACTIVE = 10;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%community_organization}}';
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
            [['community_id', 'organization_id'], 'required'],
            [['community_id', 'organization_id', 'tier', 'member_count', 'status'], 'integer'],
            [['invited_by', 'approved_by', 'invited_at', 'approved_at', 'joined_at', 'expires_at'], 'integer'],
            [['created_at', 'updated_at'], 'integer'],
            [['permissions', 'settings'], 'string'],
            ['role', 'default', 'value' => self::ROLE_MEMBER],
            ['role', 'in', 'range' => array_keys(self::getRoleOptions())],
            ['tier', 'default', 'value' => self::TIER_BASIC],
            ['tier', 'in', 'range' => [self::TIER_BASIC, self::TIER_PLUS, self::TIER_PREMIUM]],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_PENDING, self::STATUS_ACTIVE]],
            ['member_count', 'default', 'value' => 0],
            [['community_id', 'organization_id'], 'unique', 'targetAttribute' => ['community_id', 'organization_id'], 'message' => T::t('Organization is already a member of this community.')],
            [['community_id'], 'exist', 'skipOnError' => true, 'targetClass' => Community::class, 'targetAttribute' => ['community_id' => 'id']],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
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
            'organization_id' => T::t('Organization'),
            'role' => T::t('Role'),
            'tier' => T::t('Tier'),
            'permissions' => T::t('Permissions'),
            'settings' => T::t('Settings'),
            'member_count' => T::t('Members'),
            'invited_by' => T::t('Invited By'),
            'invited_at' => T::t('Invited At'),
            'approved_by' => T::t('Approved By'),
            'approved_at' => T::t('Approved At'),
            'joined_at' => T::t('Joined At'),
            'expires_at' => T::t('Expires At'),
            'status' => T::t('Status'),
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
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getInvitedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'invited_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getApprovedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'approved_by']);
    }

    /**
     * Get organization's default channel in this community
     *
     * @return \yii\db\ActiveQuery
     */
    public function getDefaultChannel()
    {
        return $this->hasOne(CommunityChannel::class, ['organization_id' => 'organization_id', 'community_id' => 'community_id'])
            ->andWhere(['is_default' => 1]);
    }

    /**
     * Get all channels for this organization in the community
     *
     * @return \yii\db\ActiveQuery
     */
    public function getChannels()
    {
        return $this->hasMany(CommunityChannel::class, ['organization_id' => 'organization_id', 'community_id' => 'community_id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active memberships
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find pending memberships
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPending()
    {
        return static::find()->where(['status' => self::STATUS_PENDING]);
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
     * Find by organization
     *
     * @param int $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization($organizationId)
    {
        return self::findActive()->andWhere(['organization_id' => $organizationId]);
    }

    /**
     * Check if organization is member of community
     *
     * @param int $communityId
     * @param int $organizationId
     * @return bool
     */
    public static function isMember($communityId, $organizationId)
    {
        return self::findActive()
            ->andWhere(['community_id' => $communityId, 'organization_id' => $organizationId])
            ->exists();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if membership is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if membership is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if membership is expired
     *
     * @return bool
     */
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at < time();
    }

    /**
     * Check if role is sponsor
     *
     * @return bool
     */
    public function isSponsor()
    {
        return $this->role === self::ROLE_SPONSOR;
    }

    /**
     * Check if role is partner
     *
     * @return bool
     */
    public function isPartner()
    {
        return $this->role === self::ROLE_PARTNER;
    }

    /**
     * Get role label
     *
     * @return string
     */
    public function getRoleLabel()
    {
        return self::getRoleOptions()[$this->role] ?? $this->role;
    }

    /**
     * Get tier label
     *
     * @return string
     */
    public function getTierLabel()
    {
        return self::getTierOptions()[$this->tier] ?? T::t('Unknown');
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        return self::getStatusOptions()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Approve pending membership
     *
     * @param int $userId User who approves
     * @return bool
     */
    public function approve($userId)
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $this->status = self::STATUS_ACTIVE;
        $this->approved_by = $userId;
        $this->approved_at = time();
        $this->joined_at = time();

        if ($this->save(false)) {
            $this->community->updateCounters(['organization_count' => 1]);
            return true;
        }

        return false;
    }

    /**
     * Get permissions as array
     *
     * @return array
     */
    public function getPermissionsArray()
    {
        if (empty($this->permissions)) {
            return [];
        }

        $decoded = Json::decode($this->permissions);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set permissions from array
     *
     * @param array $permissions
     */
    public function setPermissionsArray($permissions)
    {
        $this->permissions = Json::encode($permissions);
    }

    /**
     * Check if has permission
     *
     * @param string $permission
     * @return bool|null null means use role default
     */
    public function hasPermission($permission)
    {
        $permissions = $this->getPermissionsArray();
        return $permissions[$permission] ?? null;
    }

    /**
     * Get settings as array
     *
     * @return array
     */
    public function getSettingsArray()
    {
        if (empty($this->settings)) {
            return [];
        }

        $decoded = Json::decode($this->settings);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Get setting value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting($key, $default = null)
    {
        $settings = $this->getSettingsArray();
        return $settings[$key] ?? $default;
    }

    /**
     * Recalculate member count
     * Counts active users from this organization who are members of the community
     *
     * @return void
     */
    public function recalculateMemberCount()
    {
        // Count users from this org who are direct community members
        $count = CommunityMember::find()
            ->innerJoin('{{%organization_member}} om', '{{%community_member}}.user_id = om.user_id')
            ->where([
                '{{%community_member}}.community_id' => $this->community_id,
                '{{%community_member}}.status' => CommunityMember::STATUS_ACTIVE,
                'om.organization_id' => $this->organization_id,
                'om.status' => OrganizationMember::STATUS_ACTIVE,
            ])
            ->count();

        $this->updateAttributes(['member_count' => $count]);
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
            self::ROLE_SPONSOR => T::t('Sponsor'),
            self::ROLE_PARTNER => T::t('Partner'),
            self::ROLE_MEMBER => T::t('Member'),
        ];
    }

    /**
     * Get tier options
     *
     * @return array
     */
    public static function getTierOptions()
    {
        return [
            self::TIER_BASIC => T::t('Basic'),
            self::TIER_PLUS => T::t('Plus'),
            self::TIER_PREMIUM => T::t('Premium'),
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
            self::STATUS_DELETED => T::t('Deleted'),
        ];
    }
}
