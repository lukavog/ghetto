<?php
/**
 * Community System Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Communities for discussions, file sharing, and messaging within organizations.
 * Supports public, private, and secret communities with configurable features.
 *
 * Features:
 *   - Discussion threads with replies
 *   - Post types: discussions, questions, announcements, polls, files
 *   - Membership roles: owner, admin, moderator, member
 *   - Private messaging between members
 *   - Like/reaction system
 *   - Pin and lock posts
 *   - Moderation tools
 *   - B2B member organizations (companies as members)
 *   - Organization-specific channels
 *
 * Admin: /admin/communities
 * Helper: CommunityHelper::isEnabled(), ::getCommunities(), ::createPost()
 * Models: Community, CommunityMember, CommunityPost, CommunityMessage,
 *         CommunityOrganization, CommunityChannel, CommunityOrganizationInvitation
 *
 * RBAC Permissions:
 *   - manageCommunities - Full community admin access
 *   - createCommunity - Create new communities
 *   - moderateCommunity - Moderate posts and members
 *   - manageCommunityPosts - Delete/hide any post
 */

return [
    // -------------------------------------------------------------------------
    // General Settings
    // -------------------------------------------------------------------------
    // Settings marked with ⚙️ DB: can be overridden via Admin > Settings > Community
    //
    'defaultType' => 'public',              // ⚙️ DB: community_default_type
    'defaultJoinPolicy' => 'open',          // ⚙️ DB: community_default_join_policy
    'maxCommunitiesPerOrg' => 0,            // 0 = unlimited

    // -------------------------------------------------------------------------
    // Member Organizations (B2B)
    // -------------------------------------------------------------------------
    // Allow organizations (companies) to be members of communities.
    // Users from member orgs get access through their organization.
    //
    'memberOrganizations' => [
        'enabled' => true,                  // Enable B2B organization membership
        'maxOrgsPerCommunity' => 0,         // 0 = unlimited
        'roles' => [                        // Available org roles in communities
            'sponsor' => [
                'label' => 'Sponsor',
                'badge' => 'warning',       // Bootstrap badge color
                'priority' => 1,            // Display priority (lower = higher)
            ],
            'partner' => [
                'label' => 'Partner',
                'badge' => 'info',
                'priority' => 2,
            ],
            'member' => [
                'label' => 'Member',
                'badge' => 'secondary',
                'priority' => 3,
            ],
        ],
        'tiers' => [                        // Membership tiers (optional)
            1 => ['label' => 'Basic', 'badge' => 'secondary'],
            2 => ['label' => 'Plus', 'badge' => 'primary'],
            3 => ['label' => 'Premium', 'badge' => 'warning'],
        ],
        'autoCreateChannel' => true,        // Create org channel on join
        'requireApproval' => false,         // ⚙️ DB: community_org_require_approval
        'invitationExpiry' => 604800,       // Invitation expiry in seconds (7 days)
    ],

    // -------------------------------------------------------------------------
    // Channels
    // -------------------------------------------------------------------------
    // Dedicated spaces within communities (community-wide or org-specific).
    //
    'channels' => [
        'enabled' => true,                  // Enable channel support
        'maxPerCommunity' => 0,             // 0 = unlimited
        'maxPerOrganization' => 5,          // Max org-specific channels per org
        'types' => [                        // Available channel types
            'discussion' => [
                'label' => 'Discussion',
                'icon' => 'bi-chat-dots',
                'description' => 'General discussions and conversations',
            ],
            'announcements' => [
                'label' => 'Announcements',
                'icon' => 'bi-megaphone',
                'description' => 'Important announcements (admins only post)',
            ],
            'files' => [
                'label' => 'Files',
                'icon' => 'bi-folder',
                'description' => 'File sharing and document storage',
            ],
            'events' => [
                'label' => 'Events',
                'icon' => 'bi-calendar-event',
                'description' => 'Community events and meetups',
            ],
        ],
        'defaultType' => 'discussion',
        'visibilityOptions' => [
            'public' => 'Public - Anyone can view',
            'members' => 'Members Only - Community members only',
            'org_only' => 'Organization Only - Specific org members',
            'private' => 'Private - Creator and admins only',
        ],
        'defaultVisibility' => 'members',
    ],

    // -------------------------------------------------------------------------
    // Features (defaults for new communities)
    // -------------------------------------------------------------------------
    //
    'defaultFeatures' => [
        'discussions' => true,              // Enable discussion posts
        'files' => true,                    // ⚙️ DB: community_file_sharing
        'events' => false,                  // Enable community events
        'messaging' => true,                // ⚙️ DB: community_messaging_enabled
        'polls' => true,                    // Enable poll posts
    ],
    'maxPostsPerDay' => 50,                 // ⚙️ DB: community_max_posts_day

    // -------------------------------------------------------------------------
    // Posts Settings
    // -------------------------------------------------------------------------
    //
    'posts' => [
        'allowedTypes' => ['discussion', 'question', 'announcement', 'poll', 'file'],
        'defaultType' => 'discussion',
        'maxTitleLength' => 255,
        'maxContentLength' => 50000,
        'enableMarkdown' => true,
        'enableMentions' => true,           // @username mentions
        'enableAttachments' => true,
        'maxAttachments' => 5,
        'maxAttachmentSize' => 10485760,    // 10MB
    ],

    // -------------------------------------------------------------------------
    // Moderation Settings
    // -------------------------------------------------------------------------
    //
    'moderation' => [
        'requireApproval' => false,         // Posts require mod approval
        'allowGuestViewing' => false,       // Non-members can view public communities
        'reportingEnabled' => true,         // Users can report posts
        'autoHideReported' => 3,            // Auto-hide after N reports (0 = disabled)
    ],

    // -------------------------------------------------------------------------
    // Messaging Settings
    // -------------------------------------------------------------------------
    //
    'messaging' => [
        'enabled' => true,                  // Enable private messaging
        'allowAttachments' => true,
        'maxMessageLength' => 10000,
        'inboxLimit' => 1000,               // Max messages per user (0 = unlimited)
    ],

    // -------------------------------------------------------------------------
    // Notification Settings
    // -------------------------------------------------------------------------
    //
    'notifications' => [
        'newPost' => true,                  // Notify on new posts
        'newReply' => true,                 // Notify on replies to your posts
        'mentions' => true,                 // Notify on @mentions
        'messages' => true,                 // Notify on new messages
    ],

    // -------------------------------------------------------------------------
    // Display Settings
    // -------------------------------------------------------------------------
    //
    'display' => [
        'postsPerPage' => 20,
        'repliesPerPage' => 50,
        'membersPerPage' => 30,
        'showMemberCount' => true,
        'showPostCount' => true,
        'layout' => 'list',                 // list, cards, compact
    ],
];
