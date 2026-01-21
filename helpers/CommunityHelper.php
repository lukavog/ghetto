<?php

namespace app\helpers;

use Yii;
use app\models\Community;
use app\models\CommunityMember;
use app\models\CommunityPost;
use app\models\CommunityMessage;
use app\models\CommunityOrganization;
use app\models\CommunityChannel;
use app\models\CommunityOrganizationInvitation;
use app\models\OrganizationMember;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * Community Helper
 *
 * Provides helper methods for community operations including discussions, membership, and messaging.
 */
class CommunityHelper
{
    /**
     * Check if Community feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['community'] ?? false;
    }

    /**
     * Get Community configuration
     *
     * @param string|null $key Dot notation key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['community'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'community_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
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

    // =========================================================================
    // Community Methods
    // =========================================================================

    /**
     * Get communities for organization
     *
     * @param int $organizationId
     * @param int $limit
     * @return Community[]
     */
    public static function getCommunities($organizationId, $limit = 50)
    {
        return Community::findByOrganization($organizationId)
            ->limit($limit)
            ->orderBy(['member_count' => SORT_DESC])
            ->all();
    }

    /**
     * Get communities visible to user
     *
     * @param int $userId
     * @param int $organizationId
     * @param int $limit
     * @return Community[]
     */
    public static function getVisibleCommunities($userId, $organizationId, $limit = 50)
    {
        return Community::findVisibleTo($userId, $organizationId)
            ->limit($limit)
            ->all();
    }

    /**
     * Get user's communities
     *
     * @param int $userId
     * @return Community[]
     */
    public static function getUserCommunities($userId)
    {
        return Community::find()
            ->innerJoin('{{%community_member}} cm', 'cm.community_id = {{%community}}.id')
            ->where(['cm.user_id' => $userId, 'cm.status' => CommunityMember::STATUS_ACTIVE])
            ->andWhere(['{{%community}}.status' => Community::STATUS_ACTIVE])
            ->all();
    }

    /**
     * Get community by slug
     *
     * @param string $slug
     * @param int $organizationId
     * @return Community|null
     */
    public static function getBySlug($slug, $organizationId)
    {
        return Community::findBySlug($slug, $organizationId);
    }

    /**
     * Create community
     *
     * @param int $organizationId
     * @param array $data
     * @return Community|null
     */
    public static function create($organizationId, $data)
    {
        $community = new Community();
        $community->organization_id = $organizationId;
        $community->setAttributes($data, false);

        if ($community->save()) {
            // Add creator as owner
            if (!Yii::$app->user->isGuest) {
                $community->addMember(Yii::$app->user->id, CommunityMember::ROLE_OWNER, false);
            }

            // Log community creation
            ActivityLogHelper::log(
                'community_created',
                'community',
                $community->id,
                [
                    'name' => $community->name,
                    'type' => $community->type,
                    'organization_id' => $organizationId,
                ]
            );

            FlashHelper::success(T::t('Community created successfully.'));

            return $community;
        }

        return null;
    }

    // =========================================================================
    // Membership Methods
    // =========================================================================

    /**
     * Check if user is member
     *
     * @param int $communityId
     * @param int $userId
     * @return bool
     */
    public static function isMember($communityId, $userId)
    {
        $community = Community::findOne($communityId);
        return $community ? $community->isMember($userId) : false;
    }

    /**
     * Get user's role in community
     *
     * @param int $communityId
     * @param int $userId
     * @return string|null
     */
    public static function getMemberRole($communityId, $userId)
    {
        $community = Community::findOne($communityId);
        return $community ? $community->getMemberRole($userId) : null;
    }

    /**
     * Join community
     *
     * @param int $communityId
     * @param int $userId
     * @return CommunityMember|null
     */
    public static function join($communityId, $userId)
    {
        $community = Community::findOne($communityId);
        if (!$community || !$community->canJoin($userId)) {
            return null;
        }

        $member = $community->addMember($userId);

        if ($member) {
            // Log member join
            ActivityLogHelper::log(
                'community_member_joined',
                'community',
                $communityId,
                [
                    'user_id' => $userId,
                    'community_name' => $community->name,
                ]
            );

            FlashHelper::success(T::t('Joined community successfully.'));
        }

        return $member;
    }

    /**
     * Leave community
     *
     * @param int $communityId
     * @param int $userId
     * @return bool
     */
    public static function leave($communityId, $userId)
    {
        $community = Community::findOne($communityId);
        if (!$community) {
            return false;
        }

        // Owners cannot leave
        $member = $community->getMemberRecord($userId);
        if ($member && $member->isOwner()) {
            return false;
        }

        return $community->removeMember($userId);
    }

    /**
     * Get pending membership requests
     *
     * @param int $communityId
     * @return CommunityMember[]
     */
    public static function getPendingMembers($communityId)
    {
        return CommunityMember::find()
            ->where(['community_id' => $communityId, 'status' => CommunityMember::STATUS_PENDING])
            ->orderBy(['created_at' => SORT_ASC])
            ->all();
    }

    /**
     * Approve membership
     *
     * @param int $memberId
     * @param int|null $approvedBy
     * @return bool
     */
    public static function approveMember($memberId, $approvedBy = null)
    {
        $member = CommunityMember::findOne($memberId);
        if (!$member || !$member->isPending()) {
            return false;
        }

        $result = $member->approve($approvedBy);

        if ($result) {
            // Log member approval
            ActivityLogHelper::log(
                'community_member_approved',
                'community',
                $member->community_id,
                [
                    'user_id' => $member->user_id,
                    'membership_id' => $member->id,
                    'approved_by' => $approvedBy,
                ]
            );

            FlashHelper::success(T::t('Member approved successfully.'));
        }

        return $result;
    }

    /**
     * Ban member
     *
     * @param int $memberId
     * @return bool
     */
    public static function banMember($memberId)
    {
        $member = CommunityMember::findOne($memberId);
        if (!$member) {
            return false;
        }

        $result = $member->ban();

        if ($result) {
            // Log member ban
            ActivityLogHelper::log(
                'community_member_banned',
                'community',
                $member->community_id,
                [
                    'user_id' => $member->user_id,
                    'membership_id' => $member->id,
                ]
            );

            FlashHelper::warning(T::t('Member has been banned from the community.'));
        }

        return $result;
    }

    // =========================================================================
    // Post Methods
    // =========================================================================

    /**
     * Get posts for community
     *
     * @param int $communityId
     * @param int $limit
     * @param int $offset
     * @return CommunityPost[]
     */
    public static function getPosts($communityId, $limit = 20, $offset = 0)
    {
        return CommunityPost::findByCommunity($communityId)
            ->limit($limit)
            ->offset($offset)
            ->all();
    }

    /**
     * Get pinned posts
     *
     * @param int $communityId
     * @return CommunityPost[]
     */
    public static function getPinnedPosts($communityId)
    {
        return CommunityPost::findPinned($communityId)->all();
    }

    /**
     * Create post
     *
     * @param int $communityId
     * @param int $userId
     * @param array $data
     * @return CommunityPost|null
     */
    public static function createPost($communityId, $userId, $data)
    {
        $community = Community::findOne($communityId);
        if (!$community || !$community->isMember($userId)) {
            return null;
        }

        $member = $community->getMemberRecord($userId);
        if (!$member->canPost()) {
            return null;
        }

        $post = new CommunityPost();
        $post->community_id = $communityId;
        $post->user_id = $userId;
        $post->ip_address = Yii::$app->request->userIP;
        $post->setAttributes($data, false);

        return $post->save() ? $post : null;
    }

    /**
     * Reply to post
     *
     * @param int $postId
     * @param int $userId
     * @param string $content
     * @return CommunityPost|null
     */
    public static function replyToPost($postId, $userId, $content)
    {
        $post = CommunityPost::findOne($postId);
        if (!$post || $post->is_locked) {
            return null;
        }

        $community = $post->community;
        if (!$community->isMember($userId)) {
            return null;
        }

        $member = $community->getMemberRecord($userId);
        if (!$member->canPost()) {
            return null;
        }

        return $post->addReply($userId, $content);
    }

    /**
     * Toggle like on post
     *
     * @param int $postId
     * @param int $userId
     * @return bool|null New like state or null if not allowed
     */
    public static function toggleLike($postId, $userId)
    {
        $post = CommunityPost::findOne($postId);
        if (!$post) {
            return null;
        }

        if (!$post->community->isMember($userId)) {
            return null;
        }

        return $post->toggleLike($userId);
    }

    // =========================================================================
    // Messaging Methods
    // =========================================================================

    /**
     * Get inbox for user
     *
     * @param int $userId
     * @param int $limit
     * @return CommunityMessage[]
     */
    public static function getInbox($userId, $limit = 50)
    {
        return CommunityMessage::findInbox($userId)->limit($limit)->all();
    }

    /**
     * Get unread count
     *
     * @param int $userId
     * @return int
     */
    public static function getUnreadCount($userId)
    {
        return CommunityMessage::getUnreadCount($userId);
    }

    /**
     * Get conversations
     *
     * @param int $userId
     * @return array
     */
    public static function getConversations($userId)
    {
        return CommunityMessage::getConversations($userId);
    }

    /**
     * Get conversation between users
     *
     * @param int $userId1
     * @param int $userId2
     * @param int|null $communityId
     * @return CommunityMessage[]
     */
    public static function getConversation($userId1, $userId2, $communityId = null)
    {
        return CommunityMessage::findConversation($userId1, $userId2, $communityId)->all();
    }

    /**
     * Send message
     *
     * @param int $senderId
     * @param int $recipientId
     * @param string $content
     * @param array $options
     * @return CommunityMessage|null
     */
    public static function sendMessage($senderId, $recipientId, $content, $options = [])
    {
        // Check if messaging is enabled
        if (isset($options['community_id'])) {
            $community = Community::findOne($options['community_id']);
            if (!$community || !$community->hasFeature('messaging')) {
                return null;
            }
            if (!$community->isMember($senderId) || !$community->isMember($recipientId)) {
                return null;
            }
        }

        return CommunityMessage::send($senderId, $recipientId, $content, $options);
    }

    /**
     * Mark message as read
     *
     * @param int $messageId
     * @param int $userId
     * @return bool
     */
    public static function markAsRead($messageId, $userId)
    {
        $message = CommunityMessage::findOne($messageId);
        if (!$message || $message->recipient_id !== $userId) {
            return false;
        }
        return $message->markAsRead();
    }

    /**
     * Mark all as read
     *
     * @param int $userId
     * @return int
     */
    public static function markAllAsRead($userId)
    {
        return CommunityMessage::markAllAsRead($userId);
    }

    // =========================================================================
    // Member Organization Methods
    // =========================================================================

    /**
     * Add organization to community
     *
     * @param int $communityId
     * @param int $organizationId
     * @param string $role
     * @param array $options Additional options
     * @return CommunityOrganization|null
     */
    public static function addMemberOrganization($communityId, $organizationId, $role = CommunityOrganization::ROLE_MEMBER, $options = [])
    {
        $community = Community::findOne($communityId);
        if (!$community) {
            return null;
        }

        $requireApproval = $options['requireApproval'] ?? false;
        return $community->addMemberOrganization($organizationId, $role, $requireApproval);
    }

    /**
     * Remove organization from community
     *
     * @param int $communityId
     * @param int $organizationId
     * @return bool
     */
    public static function removeMemberOrganization($communityId, $organizationId)
    {
        $community = Community::findOne($communityId);
        return $community ? $community->removeMemberOrganization($organizationId) : false;
    }

    /**
     * Get member organizations for community
     *
     * @param int $communityId
     * @param bool $includeOwner Whether to include owning organization
     * @return CommunityOrganization[]
     */
    public static function getMemberOrganizations($communityId, $includeOwner = false)
    {
        $query = CommunityOrganization::findByCommunity($communityId);

        if (!$includeOwner) {
            $community = Community::findOne($communityId);
            if ($community) {
                $query->andWhere(['<>', 'organization_id', $community->organization_id]);
            }
        }

        return $query->all();
    }

    /**
     * Invite organization to community
     *
     * @param int $communityId
     * @param int $organizationId
     * @param string $role
     * @param string|null $message
     * @return CommunityOrganizationInvitation|null
     */
    public static function inviteOrganization($communityId, $organizationId, $role = CommunityOrganization::ROLE_MEMBER, $message = null)
    {
        $invitedBy = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        if (!$invitedBy) {
            return null;
        }

        return CommunityOrganizationInvitation::create($communityId, $organizationId, $invitedBy, $role, $message);
    }

    /**
     * Check if organization is a member of community
     *
     * @param int $communityId
     * @param int $organizationId
     * @return bool
     */
    public static function isOrganizationMember($communityId, $organizationId)
    {
        return CommunityOrganization::isMember($communityId, $organizationId);
    }

    /**
     * Get organization's role in community
     *
     * @param int $communityId
     * @param int $organizationId
     * @return string|null
     */
    public static function getOrganizationRole($communityId, $organizationId)
    {
        $community = Community::findOne($communityId);
        return $community ? $community->getOrganizationRole($organizationId) : null;
    }

    // =========================================================================
    // Access Check Methods (Implicit Membership)
    // =========================================================================

    /**
     * Check if user can access community (direct member OR via organization)
     *
     * @param int $userId
     * @param int $communityId
     * @return bool
     */
    public static function canAccessCommunity($userId, $communityId)
    {
        $community = Community::findOne($communityId);
        return $community ? $community->canAccess($userId) : false;
    }

    /**
     * Get all communities user can access
     *
     * @param int $userId
     * @return Community[]
     */
    public static function getAccessibleCommunities($userId)
    {
        // Get communities where user is direct member
        $directCommunityIds = CommunityMember::find()
            ->select('community_id')
            ->where(['user_id' => $userId, 'status' => CommunityMember::STATUS_ACTIVE])
            ->column();

        // Get organizations user belongs to
        $userOrgs = OrganizationMember::find()
            ->select('organization_id')
            ->where(['user_id' => $userId, 'status' => OrganizationMember::STATUS_ACTIVE])
            ->column();

        // Get communities where user's organizations are members
        $orgCommunityIds = [];
        if (!empty($userOrgs)) {
            $orgCommunityIds = CommunityOrganization::findActive()
                ->select('community_id')
                ->where(['organization_id' => $userOrgs])
                ->column();
        }

        $allCommunityIds = array_unique(array_merge($directCommunityIds, $orgCommunityIds));

        if (empty($allCommunityIds)) {
            return [];
        }

        return Community::findActive()
            ->andWhere(['id' => $allCommunityIds])
            ->all();
    }

    /**
     * Get organization through which user accesses the community
     *
     * @param int $userId
     * @param int $communityId
     * @return \app\models\Organization|null
     */
    public static function getUserOrganizationInCommunity($userId, $communityId)
    {
        $community = Community::findOne($communityId);
        return $community ? $community->getUserOrganizationInCommunity($userId) : null;
    }

    // =========================================================================
    // Channel Methods
    // =========================================================================

    /**
     * Create a channel in community
     *
     * @param int $communityId
     * @param array $data Channel data
     * @param int|null $organizationId Organization ID for org-specific channel
     * @return CommunityChannel|null
     */
    public static function createChannel($communityId, $data, $organizationId = null)
    {
        $community = Community::findOne($communityId);
        if (!$community) {
            return null;
        }

        $channel = new CommunityChannel();
        $channel->community_id = $communityId;
        $channel->organization_id = $organizationId;
        $channel->setAttributes($data, false);

        if ($channel->save()) {
            $community->updateCounters(['channel_count' => 1]);
            return $channel;
        }

        return null;
    }

    /**
     * Get channels for community
     *
     * @param int $communityId
     * @param int|null $userId Filter by what user can see
     * @return CommunityChannel[]
     */
    public static function getChannels($communityId, $userId = null)
    {
        $query = CommunityChannel::findByCommunity($communityId);

        if ($userId !== null) {
            // Get channels visible to user
            $channels = $query->all();
            return array_filter($channels, fn($c) => $c->canView($userId));
        }

        return $query->all();
    }

    /**
     * Get organization's dedicated channel in community
     *
     * @param int $communityId
     * @param int $organizationId
     * @return CommunityChannel|null
     */
    public static function getOrganizationChannel($communityId, $organizationId)
    {
        return CommunityChannel::findByOrganization($communityId, $organizationId)
            ->andWhere(['is_default' => 1])
            ->one();
    }

    /**
     * Get posts in channel
     *
     * @param int $channelId
     * @param int $limit
     * @param int $offset
     * @return CommunityPost[]
     */
    public static function getChannelPosts($channelId, $limit = 20, $offset = 0)
    {
        return CommunityPost::findThreads()
            ->andWhere(['channel_id' => $channelId])
            ->orderBy(['is_pinned' => SORT_DESC, 'last_reply_at' => SORT_DESC])
            ->limit($limit)
            ->offset($offset)
            ->all();
    }

    /**
     * Check if user can view channel
     *
     * @param int $channelId
     * @param int $userId
     * @return bool
     */
    public static function canViewChannel($channelId, $userId)
    {
        $channel = CommunityChannel::findOne($channelId);
        return $channel ? $channel->canView($userId) : false;
    }

    /**
     * Check if user can post in channel
     *
     * @param int $channelId
     * @param int $userId
     * @return bool
     */
    public static function canPostInChannel($channelId, $userId)
    {
        $channel = CommunityChannel::findOne($channelId);
        return $channel ? $channel->canPost($userId) : false;
    }

    // =========================================================================
    // Statistics Methods
    // =========================================================================

    /**
     * Get community statistics
     *
     * @param int $communityId
     * @return array
     */
    public static function getCommunityStats($communityId)
    {
        $community = Community::findOne($communityId);
        if (!$community) {
            return [];
        }

        $weekAgo = time() - (7 * 86400);

        return [
            'member_count' => $community->member_count,
            'post_count' => $community->post_count,
            'new_members_week' => CommunityMember::findByCommunity($communityId)
                ->andWhere(['>=', 'joined_at', $weekAgo])
                ->count(),
            'new_posts_week' => CommunityPost::findByCommunity($communityId)
                ->andWhere(['>=', 'created_at', $weekAgo])
                ->count(),
        ];
    }

    /**
     * Get organization community summary
     *
     * @param int $organizationId
     * @return array
     */
    public static function getOrganizationSummary($organizationId)
    {
        $communities = Community::findByOrganization($organizationId)->all();

        return [
            'total_communities' => count($communities),
            'total_members' => array_sum(array_map(fn($c) => $c->member_count, $communities)),
            'total_posts' => array_sum(array_map(fn($c) => $c->post_count, $communities)),
            'public_communities' => count(array_filter($communities, fn($c) => $c->isPublic())),
            'private_communities' => count(array_filter($communities, fn($c) => $c->isPrivate())),
        ];
    }
}
