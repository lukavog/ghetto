<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * CommunityOrganizationInvitation model
 *
 * Invitations for organizations to join communities.
 *
 * @property int $id
 * @property int $community_id
 * @property int $organization_id
 * @property string $role
 * @property string $token
 * @property string|null $message
 * @property int $invited_by
 * @property int $expires_at
 * @property int|null $accepted_at
 * @property int|null $declined_at
 * @property int $created_at
 *
 * @property Community $community
 * @property Organization $organization
 * @property User $invitedByUser
 */
class CommunityOrganizationInvitation extends ActiveRecord
{
    /**
     * Token expiry in seconds (7 days)
     */
    const TOKEN_EXPIRY = 604800;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%community_organization_invitation}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'updatedAtAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['community_id', 'organization_id', 'invited_by'], 'required'],
            [['community_id', 'organization_id', 'invited_by', 'expires_at', 'accepted_at', 'declined_at', 'created_at'], 'integer'],
            [['message'], 'string'],
            [['token'], 'string', 'max' => 64],
            ['role', 'default', 'value' => CommunityOrganization::ROLE_MEMBER],
            ['role', 'in', 'range' => array_keys(CommunityOrganization::getRoleOptions())],
            [['token'], 'unique'],
            [['community_id'], 'exist', 'skipOnError' => true, 'targetClass' => Community::class, 'targetAttribute' => ['community_id' => 'id']],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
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
            'community_id' => T::t('Community'),
            'organization_id' => T::t('Organization'),
            'role' => T::t('Role'),
            'token' => T::t('Token'),
            'message' => T::t('Message'),
            'invited_by' => T::t('Invited By'),
            'expires_at' => T::t('Expires At'),
            'accepted_at' => T::t('Accepted At'),
            'declined_at' => T::t('Declined At'),
            'created_at' => T::t('Created At'),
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
            $this->token = Yii::$app->security->generateRandomString(64);
            $this->expires_at = time() + self::TOKEN_EXPIRY;
        }

        return true;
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

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find pending invitations
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPending()
    {
        return static::find()
            ->where(['accepted_at' => null, 'declined_at' => null])
            ->andWhere(['>', 'expires_at', time()]);
    }

    /**
     * Find by token
     *
     * @param string $token
     * @return static|null
     */
    public static function findByToken($token)
    {
        return self::findPending()
            ->andWhere(['token' => $token])
            ->one();
    }

    /**
     * Find by community
     *
     * @param int $communityId
     * @return \yii\db\ActiveQuery
     */
    public static function findByCommunity($communityId)
    {
        return self::findPending()
            ->andWhere(['community_id' => $communityId]);
    }

    /**
     * Find by organization
     *
     * @param int $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization($organizationId)
    {
        return self::findPending()
            ->andWhere(['organization_id' => $organizationId]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if invitation is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->accepted_at === null && $this->declined_at === null;
    }

    /**
     * Check if invitation is expired
     *
     * @return bool
     */
    public function isExpired()
    {
        return $this->expires_at < time();
    }

    /**
     * Check if invitation is valid (pending and not expired)
     *
     * @return bool
     */
    public function isValid()
    {
        return $this->isPending() && !$this->isExpired();
    }

    /**
     * Accept the invitation
     *
     * @return CommunityOrganization|null The created membership or null on failure
     */
    public function accept()
    {
        if (!$this->isValid()) {
            return null;
        }

        // Check if already a member
        if (CommunityOrganization::isMember($this->community_id, $this->organization_id)) {
            $this->accepted_at = time();
            $this->save(false);
            return CommunityOrganization::findActive()
                ->andWhere(['community_id' => $this->community_id, 'organization_id' => $this->organization_id])
                ->one();
        }

        // Create membership
        $membership = new CommunityOrganization();
        $membership->community_id = $this->community_id;
        $membership->organization_id = $this->organization_id;
        $membership->role = $this->role;
        $membership->status = CommunityOrganization::STATUS_ACTIVE;
        $membership->invited_by = $this->invited_by;
        $membership->invited_at = $this->created_at;
        $membership->joined_at = time();

        if ($membership->save()) {
            $this->accepted_at = time();
            $this->save(false);

            // Update community counter
            $this->community->updateCounters(['organization_count' => 1]);

            return $membership;
        }

        return null;
    }

    /**
     * Decline the invitation
     *
     * @return bool
     */
    public function decline()
    {
        if (!$this->isValid()) {
            return false;
        }

        $this->declined_at = time();
        return $this->save(false);
    }

    /**
     * Get role label
     *
     * @return string
     */
    public function getRoleLabel()
    {
        return CommunityOrganization::getRoleOptions()[$this->role] ?? $this->role;
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Create invitation
     *
     * @param int $communityId
     * @param int $organizationId
     * @param int $invitedBy
     * @param string $role
     * @param string|null $message
     * @return static|null
     */
    public static function create($communityId, $organizationId, $invitedBy, $role = CommunityOrganization::ROLE_MEMBER, $message = null)
    {
        // Check if already a member
        if (CommunityOrganization::isMember($communityId, $organizationId)) {
            return null;
        }

        // Check for existing pending invitation
        $existing = self::findPending()
            ->andWhere(['community_id' => $communityId, 'organization_id' => $organizationId])
            ->one();

        if ($existing) {
            return $existing;
        }

        $invitation = new static();
        $invitation->community_id = $communityId;
        $invitation->organization_id = $organizationId;
        $invitation->invited_by = $invitedBy;
        $invitation->role = $role;
        $invitation->message = $message;

        if ($invitation->save()) {
            return $invitation;
        }

        return null;
    }
}
