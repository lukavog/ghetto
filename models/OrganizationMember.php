<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * OrganizationMember model for user-organization relationships
 *
 * @property int $id
 * @property int $organization_id
 * @property int $user_id
 * @property string $role
 * @property string|null $title
 * @property string|null $permissions
 * @property int|null $invited_by
 * @property int|null $invited_at
 * @property int|null $joined_at
 * @property string $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $user
 * @property User $invitedByUser
 */
class OrganizationMember extends ActiveRecord
{
    /**
     * Role constants
     */
    const ROLE_OWNER = 'owner';
    const ROLE_ADMIN = 'admin';
    const ROLE_MEMBER = 'member';
    const ROLE_BILLING = 'billing';

    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_ACTIVE = 'active';
    const STATUS_SUSPENDED = 'suspended';
    const STATUS_REMOVED = 'removed';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%organization_member}}';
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
            [['organization_id', 'user_id'], 'required'],
            [['organization_id', 'user_id', 'invited_by', 'invited_at', 'joined_at', 'created_at', 'updated_at'], 'integer'],
            [['permissions'], 'string'],
            [['title'], 'string', 'max' => 100],
            ['role', 'default', 'value' => self::ROLE_MEMBER],
            ['status', 'default', 'value' => self::STATUS_PENDING],
            ['role', 'in', 'range' => [self::ROLE_OWNER, self::ROLE_ADMIN, self::ROLE_MEMBER, self::ROLE_BILLING]],
            ['status', 'in', 'range' => [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_SUSPENDED, self::STATUS_REMOVED]],
            [['organization_id', 'user_id'], 'unique', 'targetAttribute' => ['organization_id', 'user_id'], 'message' => T::t('User is already a member of this organization.')],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['invited_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['invited_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'user_id' => T::t('User'),
            'role' => T::t('Role'),
            'title' => T::t('Job Title'),
            'permissions' => T::t('Custom Permissions'),
            'invited_by' => T::t('Invited By'),
            'invited_at' => T::t('Invited At'),
            'joined_at' => T::t('Joined At'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * Gets query for [[Organization]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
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
     * Gets query for [[InvitedByUser]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getInvitedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'invited_by']);
    }

    /**
     * Find active members
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Get role label
     *
     * @return string
     */
    public function getRoleLabel()
    {
        return self::getRoleLabels()[$this->role] ?? T::t('Unknown');
    }

    /**
     * Get all role labels
     *
     * @return array
     */
    public static function getRoleLabels()
    {
        return [
            self::ROLE_OWNER => T::t('Owner'),
            self::ROLE_ADMIN => T::t('Admin'),
            self::ROLE_MEMBER => T::t('Member'),
            self::ROLE_BILLING => T::t('Billing'),
        ];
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
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_SUSPENDED => T::t('Suspended'),
            self::STATUS_REMOVED => T::t('Removed'),
        ];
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
     * Check if member is admin (owner or admin)
     *
     * @return bool
     */
    public function isAdmin()
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN]);
    }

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
     * Check if member can manage members
     *
     * @return bool
     */
    public function canManageMembers()
    {
        return $this->isAdmin();
    }

    /**
     * Check if member can manage billing
     *
     * @return bool
     */
    public function canManageBilling()
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN, self::ROLE_BILLING]);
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
     * Check if member has custom permission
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
     * Activate member
     *
     * @return bool
     */
    public function activate()
    {
        $this->status = self::STATUS_ACTIVE;
        $this->joined_at = time();
        return $this->save(false, ['status', 'joined_at', 'updated_at']);
    }

    /**
     * Suspend member
     *
     * @return bool
     */
    public function suspend()
    {
        if ($this->role === self::ROLE_OWNER) {
            return false; // Cannot suspend owner
        }
        $this->status = self::STATUS_SUSPENDED;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Remove member
     *
     * @return bool
     */
    public function remove()
    {
        if ($this->role === self::ROLE_OWNER) {
            return false; // Cannot remove owner
        }
        $this->status = self::STATUS_REMOVED;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Update role
     *
     * @param string $role
     * @return bool
     */
    public function updateRole($role)
    {
        // Cannot change owner role (must transfer ownership)
        if ($this->role === self::ROLE_OWNER) {
            return false;
        }

        // Cannot make someone owner via this method
        if ($role === self::ROLE_OWNER) {
            return false;
        }

        $this->role = $role;
        return $this->save(false, ['role', 'updated_at']);
    }

    /**
     * Get user's organizations
     *
     * @param int $userId
     * @return Organization[]
     */
    public static function getUserOrganizations($userId)
    {
        return Organization::find()
            ->innerJoin('{{%organization_member}}', '{{%organization}}.id = {{%organization_member}}.organization_id')
            ->where([
                '{{%organization_member}}.user_id' => $userId,
                '{{%organization_member}}.status' => self::STATUS_ACTIVE,
            ])
            ->andWhere(['{{%organization}}.status' => Organization::STATUS_ACTIVE])
            ->andWhere(['{{%organization}}.deleted_at' => null])
            ->all();
    }
}
