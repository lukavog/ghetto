<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * OrganizationInvitation model for pending organization invitations
 *
 * @property int $id
 * @property int $organization_id
 * @property string $email
 * @property string $role
 * @property string $token
 * @property string|null $message
 * @property int $invited_by
 * @property int $expires_at
 * @property int|null $accepted_at
 * @property int|null $declined_at
 * @property int $created_at
 *
 * @property Organization $organization
 * @property User $invitedByUser
 */
class OrganizationInvitation extends ActiveRecord
{
    /**
     * Default expiry days
     */
    const DEFAULT_EXPIRY_DAYS = 7;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%organization_invitation}}';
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
            [['organization_id', 'email', 'token', 'invited_by', 'expires_at'], 'required'],
            [['organization_id', 'invited_by', 'expires_at', 'accepted_at', 'declined_at', 'created_at'], 'integer'],
            [['message'], 'string'],
            [['email'], 'string', 'max' => 255],
            [['email'], 'email'],
            [['token'], 'string', 'max' => 64],
            [['token'], 'unique'],
            ['role', 'default', 'value' => OrganizationMember::ROLE_MEMBER],
            ['role', 'in', 'range' => [
                OrganizationMember::ROLE_OWNER,
                OrganizationMember::ROLE_ADMIN,
                OrganizationMember::ROLE_MEMBER,
                OrganizationMember::ROLE_BILLING,
            ]],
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
            'organization_id' => T::t('Organization'),
            'email' => T::t('Email'),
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
     * Gets query for [[Organization]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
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
     * Generate unique token
     *
     * @return string
     */
    public static function generateToken()
    {
        return Yii::$app->security->generateRandomString(64);
    }

    /**
     * Find invitation by token
     *
     * @param string $token
     * @return static|null
     */
    public static function findByToken($token)
    {
        return static::findOne(['token' => $token]);
    }

    /**
     * Find pending invitation by token
     *
     * @param string $token
     * @return static|null
     */
    public static function findPendingByToken($token)
    {
        return static::find()
            ->where(['token' => $token])
            ->andWhere(['accepted_at' => null])
            ->andWhere(['declined_at' => null])
            ->andWhere(['>', 'expires_at', time()])
            ->one();
    }

    /**
     * Find pending invitations for email
     *
     * @param string $email
     * @return static[]
     */
    public static function findPendingByEmail($email)
    {
        return static::find()
            ->where(['email' => $email])
            ->andWhere(['accepted_at' => null])
            ->andWhere(['declined_at' => null])
            ->andWhere(['>', 'expires_at', time()])
            ->all();
    }

    /**
     * Check if invitation is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->accepted_at === null
            && $this->declined_at === null
            && $this->expires_at > time();
    }

    /**
     * Check if invitation is expired
     *
     * @return bool
     */
    public function isExpired()
    {
        return $this->expires_at <= time();
    }

    /**
     * Check if invitation is accepted
     *
     * @return bool
     */
    public function isAccepted()
    {
        return $this->accepted_at !== null;
    }

    /**
     * Check if invitation is declined
     *
     * @return bool
     */
    public function isDeclined()
    {
        return $this->declined_at !== null;
    }

    /**
     * Get role label
     *
     * @return string
     */
    public function getRoleLabel()
    {
        return OrganizationMember::getRoleLabels()[$this->role] ?? T::t('Unknown');
    }

    /**
     * Get status text
     *
     * @return string
     */
    public function getStatus()
    {
        if ($this->isAccepted()) {
            return 'accepted';
        }
        if ($this->isDeclined()) {
            return 'declined';
        }
        if ($this->isExpired()) {
            return 'expired';
        }
        return 'pending';
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $labels = [
            'accepted' => T::t('Accepted'),
            'declined' => T::t('Declined'),
            'expired' => T::t('Expired'),
            'pending' => T::t('Pending'),
        ];
        return $labels[$this->getStatus()] ?? T::t('Unknown');
    }

    /**
     * Accept invitation
     *
     * @param int $userId User accepting the invitation
     * @return OrganizationMember|null
     */
    public function accept($userId)
    {
        if (!$this->isPending()) {
            return null;
        }

        // Check if user is already a member
        $existingMember = OrganizationMember::find()
            ->where([
                'organization_id' => $this->organization_id,
                'user_id' => $userId,
            ])
            ->one();

        if ($existingMember && $existingMember->status === OrganizationMember::STATUS_ACTIVE) {
            return null; // Already an active member
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            // Mark invitation as accepted
            $this->accepted_at = time();
            if (!$this->save(false, ['accepted_at'])) {
                throw new \Exception('Failed to update invitation');
            }

            // Create or reactivate membership
            if ($existingMember) {
                $existingMember->status = OrganizationMember::STATUS_ACTIVE;
                $existingMember->role = $this->role;
                $existingMember->joined_at = time();
                if (!$existingMember->save(false)) {
                    throw new \Exception('Failed to reactivate membership');
                }
                $member = $existingMember;
            } else {
                $member = new OrganizationMember();
                $member->organization_id = $this->organization_id;
                $member->user_id = $userId;
                $member->role = $this->role;
                $member->invited_by = $this->invited_by;
                $member->invited_at = $this->created_at;
                $member->joined_at = time();
                $member->status = OrganizationMember::STATUS_ACTIVE;

                if (!$member->save()) {
                    throw new \Exception('Failed to create membership');
                }
            }

            $transaction->commit();
            return $member;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Failed to accept invitation: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    /**
     * Decline invitation
     *
     * @return bool
     */
    public function decline()
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->declined_at = time();
        return $this->save(false, ['declined_at']);
    }

    /**
     * Get invitation URL
     *
     * @return string
     */
    public function getInvitationUrl()
    {
        return Yii::$app->urlManager->createAbsoluteUrl([
            '/organization/accept-invitation',
            'token' => $this->token,
        ]);
    }

    /**
     * Create invitation
     *
     * @param int $organizationId
     * @param string $email
     * @param string $role
     * @param int $invitedBy
     * @param string|null $message
     * @param int $expiryDays
     * @return static|null
     */
    public static function createInvitation($organizationId, $email, $role, $invitedBy, $message = null, $expiryDays = null)
    {
        // Check for existing pending invitation
        $existing = static::find()
            ->where([
                'organization_id' => $organizationId,
                'email' => $email,
            ])
            ->andWhere(['accepted_at' => null])
            ->andWhere(['declined_at' => null])
            ->andWhere(['>', 'expires_at', time()])
            ->one();

        if ($existing) {
            return null; // Already has pending invitation
        }

        // Check if email already belongs to a member
        $user = User::findOne(['email' => $email]);
        if ($user) {
            $existingMember = OrganizationMember::find()
                ->where([
                    'organization_id' => $organizationId,
                    'user_id' => $user->id,
                    'status' => OrganizationMember::STATUS_ACTIVE,
                ])
                ->exists();

            if ($existingMember) {
                return null; // Already a member
            }
        }

        $expiryDays = $expiryDays ?? self::DEFAULT_EXPIRY_DAYS;

        $invitation = new static();
        $invitation->organization_id = $organizationId;
        $invitation->email = $email;
        $invitation->role = $role;
        $invitation->token = self::generateToken();
        $invitation->message = $message;
        $invitation->invited_by = $invitedBy;
        $invitation->expires_at = time() + ($expiryDays * 86400);

        return $invitation->save() ? $invitation : null;
    }

    /**
     * Resend invitation (update expiry)
     *
     * @param int $expiryDays
     * @return bool
     */
    public function resend($expiryDays = null)
    {
        if ($this->isAccepted()) {
            return false;
        }

        $expiryDays = $expiryDays ?? self::DEFAULT_EXPIRY_DAYS;

        $this->token = self::generateToken();
        $this->expires_at = time() + ($expiryDays * 86400);
        $this->declined_at = null;

        return $this->save(false, ['token', 'expires_at', 'declined_at']);
    }
}
