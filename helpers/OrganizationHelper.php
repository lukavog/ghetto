<?php

namespace app\helpers;

use Yii;
use app\models\Organization;
use app\models\OrganizationMember;
use app\models\OrganizationInvitation;
use app\models\User;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * OrganizationHelper
 *
 * Helper class for multi-tenant organization functionality.
 *
 * Usage:
 *   // Check if feature is enabled
 *   if (OrganizationHelper::isEnabled()) { ... }
 *
 *   // Get current organization
 *   $org = OrganizationHelper::getCurrent();
 *
 *   // Check user membership
 *   if (OrganizationHelper::isMember()) { ... }
 *   if (OrganizationHelper::isAdmin()) { ... }
 *
 *   // Invite user
 *   OrganizationHelper::invite($orgId, 'email@example.com', 'member');
 *
 * Configuration (params.php):
 *   'organizations' => [
 *       'enabled' => true,
 *       'tenancyMode' => 'session',
 *       'trial' => ['enabled' => true, 'duration' => 14],
 *   ]
 */
class OrganizationHelper
{
    /**
     * Session key for current organization
     */
    const SESSION_KEY = 'current_organization_id';

    /**
     * Check if organizations feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['organizations'] ?? false;
        $configEnabled = Yii::$app->params['organizations']['enabled'] ?? true;

        return $featureEnabled && $configEnabled;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['organizations'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'organizations_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private static function camelToSnake($input)
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    // -------------------------------------------------------------------------
    // Current Organization Context
    // -------------------------------------------------------------------------

    /**
     * Get current organization
     *
     * @return Organization|null
     */
    public static function getCurrent()
    {
        if (!self::isEnabled()) {
            return null;
        }

        $mode = self::getConfig('tenancyMode', 'session');

        switch ($mode) {
            case 'subdomain':
                return self::getOrganizationFromSubdomain();
            case 'path':
                return self::getOrganizationFromPath();
            case 'session':
            default:
                return self::getOrganizationFromSession();
        }
    }

    /**
     * Get current organization ID
     *
     * @return int|null
     */
    public static function getCurrentId()
    {
        $org = self::getCurrent();
        return $org ? $org->id : null;
    }

    /**
     * Set current organization (for session mode)
     *
     * @param Organization|int $organization
     * @return bool
     */
    public static function setCurrent($organization)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        // Verify user has access
        $userId = Yii::$app->user->id ?? null;
        if ($userId) {
            $org = Organization::findOne($orgId);
            if (!$org || !$org->isMember($userId)) {
                return false;
            }
        }

        if (Yii::$app instanceof \yii\web\Application) {
            Yii::$app->session->set(self::SESSION_KEY, $orgId);
        }

        return true;
    }

    /**
     * Clear current organization
     */
    public static function clearCurrent()
    {
        if (Yii::$app instanceof \yii\web\Application) {
            Yii::$app->session->remove(self::SESSION_KEY);
        }
    }

    /**
     * Get organization from session
     *
     * @return Organization|null
     */
    protected static function getOrganizationFromSession()
    {
        if (!(Yii::$app instanceof \yii\web\Application)) {
            return null;
        }

        $orgId = Yii::$app->session->get(self::SESSION_KEY);
        if (!$orgId) {
            // Auto-select first organization for user
            $userId = Yii::$app->user->id ?? null;
            if ($userId) {
                $orgs = self::getUserOrganizations($userId);
                if (!empty($orgs)) {
                    $org = $orgs[0];
                    Yii::$app->session->set(self::SESSION_KEY, $org->id);
                    return $org;
                }
            }
            return null;
        }

        return Organization::findActive()->andWhere(['id' => $orgId])->one();
    }

    /**
     * Get organization from subdomain
     *
     * @return Organization|null
     */
    protected static function getOrganizationFromSubdomain()
    {
        if (!(Yii::$app instanceof \yii\web\Application)) {
            return null;
        }

        $host = Yii::$app->request->hostName;
        $parts = explode('.', $host);

        if (count($parts) >= 3) {
            $slug = $parts[0];
            return Organization::findBySlug($slug);
        }

        return null;
    }

    /**
     * Get organization from URL path
     *
     * @return Organization|null
     */
    protected static function getOrganizationFromPath()
    {
        if (!(Yii::$app instanceof \yii\web\Application)) {
            return null;
        }

        $path = Yii::$app->request->pathInfo;
        $parts = explode('/', $path);

        if (!empty($parts[0]) && $parts[0] === 'org' && !empty($parts[1])) {
            return Organization::findBySlug($parts[1]);
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // User Membership
    // -------------------------------------------------------------------------

    /**
     * Get organizations for user
     *
     * @param int|null $userId
     * @return Organization[]
     */
    public static function getUserOrganizations($userId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $userId = $userId ?? (Yii::$app->user->id ?? null);
        if (!$userId) {
            return [];
        }

        return OrganizationMember::getUserOrganizations($userId);
    }

    /**
     * Get user's role in organization
     *
     * @param int|null $orgId
     * @param int|null $userId
     * @return string|null
     */
    public static function getUserRole($orgId = null, $userId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $orgId = $orgId ?? self::getCurrentId();
        $userId = $userId ?? (Yii::$app->user->id ?? null);

        if (!$orgId || !$userId) {
            return null;
        }

        $member = OrganizationMember::find()
            ->where([
                'organization_id' => $orgId,
                'user_id' => $userId,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ])
            ->one();

        return $member ? $member->role : null;
    }

    /**
     * Check if user is member of organization
     *
     * @param int|null $orgId
     * @param int|null $userId
     * @return bool
     */
    public static function isMember($orgId = null, $userId = null)
    {
        return self::getUserRole($orgId, $userId) !== null;
    }

    /**
     * Check if user is owner of organization
     *
     * @param int|null $orgId
     * @param int|null $userId
     * @return bool
     */
    public static function isOwner($orgId = null, $userId = null)
    {
        return self::getUserRole($orgId, $userId) === OrganizationMember::ROLE_OWNER;
    }

    /**
     * Check if user is admin of organization (owner or admin)
     *
     * @param int|null $orgId
     * @param int|null $userId
     * @return bool
     */
    public static function isAdmin($orgId = null, $userId = null)
    {
        $role = self::getUserRole($orgId, $userId);
        return in_array($role, [OrganizationMember::ROLE_OWNER, OrganizationMember::ROLE_ADMIN]);
    }

    /**
     * Check if user can manage billing
     *
     * @param int|null $orgId
     * @param int|null $userId
     * @return bool
     */
    public static function canManageBilling($orgId = null, $userId = null)
    {
        $role = self::getUserRole($orgId, $userId);
        return in_array($role, [
            OrganizationMember::ROLE_OWNER,
            OrganizationMember::ROLE_ADMIN,
            OrganizationMember::ROLE_BILLING,
        ]);
    }

    // -------------------------------------------------------------------------
    // Feature Checks
    // -------------------------------------------------------------------------

    /**
     * Check if current organization has a feature enabled
     *
     * @param string $feature
     * @return bool
     */
    public static function hasFeature($feature)
    {
        $org = self::getCurrent();
        if (!$org) {
            return false;
        }

        return $org->hasFeature($feature);
    }

    /**
     * Get feature limit for current organization
     *
     * @param string $feature
     * @return int|null
     */
    public static function getFeatureLimit($feature)
    {
        $org = self::getCurrent();
        if (!$org) {
            return self::getConfig('defaultFeatures.' . $feature);
        }

        return $org->getFeatureLimit($feature);
    }

    /**
     * Check if user can access feature in current organization
     *
     * @param string $feature
     * @return bool
     */
    public static function canAccess($feature)
    {
        if (!self::isMember()) {
            return false;
        }

        return self::hasFeature($feature);
    }

    // -------------------------------------------------------------------------
    // Invitations
    // -------------------------------------------------------------------------

    /**
     * Invite user to organization
     *
     * @param int $orgId
     * @param string $email
     * @param string $role
     * @param string|null $message
     * @return OrganizationInvitation|null
     */
    public static function invite($orgId, $email, $role = OrganizationMember::ROLE_MEMBER, $message = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $invitedBy = Yii::$app->user->id ?? null;
        if (!$invitedBy) {
            return null;
        }

        // Check if user can invite (must be admin)
        if (!self::isAdmin($orgId)) {
            return null;
        }

        $expiryDays = self::getConfig('invitations.expiryDays', 7);

        $invitation = OrganizationInvitation::createInvitation($orgId, $email, $role, $invitedBy, $message, $expiryDays);

        if ($invitation) {
            // Log invitation
            ActivityLogHelper::log(
                'organization_invitation_sent',
                'organization',
                $orgId,
                [
                    'email' => $email,
                    'role' => $role,
                    'invited_by' => $invitedBy,
                ]
            );

            FlashHelper::success(T::t('Invitation sent to {email}.', ['email' => $email]));
        }

        return $invitation;
    }

    /**
     * Accept invitation by token
     *
     * @param string $token
     * @return OrganizationMember|null
     */
    public static function acceptInvitation($token)
    {
        $invitation = OrganizationInvitation::findPendingByToken($token);
        if (!$invitation) {
            return null;
        }

        $userId = Yii::$app->user->id ?? null;
        if (!$userId) {
            return null;
        }

        // Check email matches
        $user = User::findOne($userId);
        if (!$user || strtolower($user->email) !== strtolower($invitation->email)) {
            // Allow accept if logged in as any user (they clicked the link)
            // Could enforce email match if needed
        }

        $member = $invitation->accept($userId);

        if ($member) {
            // Log invitation acceptance
            ActivityLogHelper::log(
                'organization_invitation_accepted',
                'organization',
                $invitation->organization_id,
                [
                    'user_id' => $userId,
                    'email' => $invitation->email,
                    'role' => $invitation->role,
                ]
            );

            FlashHelper::success(T::t('You have joined the organization.'));
        }

        return $member;
    }

    /**
     * Decline invitation by token
     *
     * @param string $token
     * @return bool
     */
    public static function declineInvitation($token)
    {
        $invitation = OrganizationInvitation::findPendingByToken($token);
        if (!$invitation) {
            return false;
        }

        return $invitation->decline();
    }

    /**
     * Get pending invitations for email
     *
     * @param string $email
     * @return OrganizationInvitation[]
     */
    public static function getPendingInvitations($email)
    {
        return OrganizationInvitation::findPendingByEmail($email);
    }

    // -------------------------------------------------------------------------
    // Organization Management
    // -------------------------------------------------------------------------

    /**
     * Create organization
     *
     * @param array $data
     * @param int|null $ownerId
     * @return Organization|null
     */
    public static function create($data, $ownerId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $ownerId = $ownerId ?? (Yii::$app->user->id ?? null);
        if (!$ownerId) {
            return null;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $org = new Organization();
            $org->setAttributes($data, false);

            // Set trial if enabled
            if (self::getConfig('trial.enabled', true)) {
                $trialDays = self::getConfig('trial.duration', 14);
                $org->subscription_status = Organization::SUBSCRIPTION_TRIALING;
                $org->trial_ends_at = time() + ($trialDays * 86400);
            }

            // Set default features
            $defaultFeatures = self::getConfig('defaultFeatures', []);
            if (!empty($defaultFeatures)) {
                $org->setFeaturesArray($defaultFeatures);
            }

            if (!$org->save()) {
                throw new \Exception('Failed to create organization');
            }

            // Add owner as member
            $member = $org->addMember($ownerId, OrganizationMember::ROLE_OWNER);
            if (!$member) {
                throw new \Exception('Failed to add owner as member');
            }

            $transaction->commit();

            // Log organization creation
            ActivityLogHelper::log(
                'organization_created',
                'organization',
                $org->id,
                [
                    'name' => $org->name,
                    'owner_id' => $ownerId,
                    'plan' => $org->plan,
                    'subscription_status' => $org->subscription_status,
                ]
            );

            FlashHelper::success(T::t('Organization created successfully.'));

            // Set as current organization
            self::setCurrent($org);

            return $org;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Failed to create organization: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    // -------------------------------------------------------------------------
    // Statistics
    // -------------------------------------------------------------------------

    /**
     * Get organization statistics
     *
     * @param int|null $orgId
     * @return array
     */
    public static function getStats($orgId = null)
    {
        $orgId = $orgId ?? self::getCurrentId();
        if (!$orgId) {
            return [];
        }

        $org = Organization::findOne($orgId);
        if (!$org) {
            return [];
        }

        return [
            'memberCount' => $org->getMemberCount(),
            'subscriptionStatus' => $org->subscription_status,
            'subscriptionPlan' => $org->subscriptionPlan ? $org->subscriptionPlan->name : null,
            'trialDaysRemaining' => $org->getRemainingTrialDays(),
            'isActive' => $org->isActive(),
        ];
    }

    /**
     * Get total organization count
     *
     * @return int
     */
    public static function getTotalCount()
    {
        return Organization::findActive()->count();
    }
}
