<?php

/**
 * Admin Dashboard View
 *
 * Displays statistics, recent activity, and quick actions.
 *
 * @var yii\web\View $this
 * @var int $totalUsers
 * @var int $activeUsers
 * @var int $usersToday
 * @var int $newUsersThisMonth
 * @var float $userGrowth
 * @var int $verifiedUsers
 * @var int $unverifiedUsers
 * @var int $onlineUsers
 * @var app\models\User|null $lastUser
 * @var array $usersByRole
 * @var int $totalLogs
 * @var int $logsToday
 * @var int $activeUsersToday
 * @var app\models\User|null $mostActiveUser
 * @var int $mostActiveUserCount
 * @var app\models\ActivityLog|null $lastActivity
 * @var array $recentActivities
 * @var array $topActions
 * @var array $contentStats
 * @var array $eventStats
 * @var array $shopStats
 * @var array $crmStats
 * @var array $subscriberStats
 * @var bool $maintenanceActive
 * @var array $features
 */

use yii\bootstrap5\Html;
use yii\helpers\Url;
use app\helpers\T;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;

$this->title = T::t('Dashboard');

echo Html::beginTag('div', ['class' => 'admin-dashboard']);

    // =========================================================================
    // Row 1: Statistics Cards
    // =========================================================================

    echo Html::beginTag('div', ['class' => 'row g-4 mb-4']);

        // ---------------------------------------------------------------------
        // User Statistics Card
        // ---------------------------------------------------------------------

        if (AdminHelper::getDashboardConfig('showUserStats', true)) {
            echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                echo Html::beginTag('div', ['class' => 'card h-100']);
                    echo Html::beginTag('div', ['class' => 'card-body']);

                        echo Html::tag('h5',
                            Html::tag('i', '', ['class' => 'fas fa-users me-2']) . T::t('User Statistics'),
                            ['class' => 'card-title mb-3']
                        );

                        // Main stat with online indicator
                        echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                            echo Html::beginTag('div');
                                echo Html::tag('h2', $totalUsers, ['class' => 'mb-0 fw-bold']);
                                echo Html::tag('small', T::t('Total Users'), ['class' => 'text-muted']);
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'text-end']);
                                echo Html::tag('span',
                                    Html::tag('i', '', ['class' => 'fas fa-circle text-success me-1', 'style' => 'font-size: 0.5em;']) . $onlineUsers,
                                    ['class' => 'badge bg-success-subtle text-success fs-6']
                                );
                                echo Html::tag('small', T::t('Online'), ['class' => 'text-muted d-block']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Stats grid
                        echo Html::beginTag('div', ['class' => 'row g-2 mb-3']);
                            // Today
                            echo Html::beginTag('div', ['class' => 'col-6']);
                                echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                    echo Html::tag('div', $usersToday, ['class' => 'fw-bold text-primary']);
                                    echo Html::tag('small', T::t('Today'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                            // This Month
                            echo Html::beginTag('div', ['class' => 'col-6']);
                                echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                    echo Html::tag('div', $newUsersThisMonth, ['class' => 'fw-bold text-info']);
                                    echo Html::tag('small', T::t('This Month'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                            // Verified
                            echo Html::beginTag('div', ['class' => 'col-6']);
                                echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                    echo Html::tag('div', $verifiedUsers, ['class' => 'fw-bold text-success']);
                                    echo Html::tag('small', T::t('Verified'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                            // Unverified
                            echo Html::beginTag('div', ['class' => 'col-6']);
                                echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                    echo Html::tag('div', $unverifiedUsers, ['class' => 'fw-bold text-warning']);
                                    echo Html::tag('small', T::t('Unverified'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Growth trend
                        $growthClass = $userGrowth >= 0 ? 'text-success' : 'text-danger';
                        $growthIcon = $userGrowth >= 0 ? 'fa-arrow-up' : 'fa-arrow-down';
                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::tag('span',
                                Html::tag('i', '', ['class' => 'fas ' . $growthIcon . ' me-1']) .
                                abs($userGrowth) . '%',
                                ['class' => 'badge ' . ($userGrowth >= 0 ? 'bg-success' : 'bg-danger') . ' me-2']
                            );
                            echo Html::tag('small', T::t('vs. last month'), ['class' => 'text-muted']);
                        echo Html::endTag('div');

                        // Last registered user
                        if ($lastUser) {
                            echo Html::beginTag('div', ['class' => 'border-top pt-2']);
                                echo Html::tag('small', T::t('Latest'), ['class' => 'text-muted d-block']);
                                echo Html::a(
                                    Html::tag('i', '', ['class' => 'fas fa-user me-1']) . Html::encode($lastUser->username),
                                    ['/admin/users/view', 'id' => $lastUser->id],
                                    ['class' => 'small']
                                );
                                echo Html::tag('small',
                                    ' · ' . Yii::$app->formatter->asRelativeTime($lastUser->created_at),
                                    ['class' => 'text-muted']
                                );
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');

                    // Card footer with link
                    if (RbacHelper::checkAccess('manageUsers')) {
                        echo Html::beginTag('div', ['class' => 'card-footer bg-transparent']);
                            echo Html::a(
                                T::t('Manage Users') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']),
                                ['/admin/users/index'],
                                ['class' => 'text-primary text-decoration-none small']
                            );
                        echo Html::endTag('div');
                    }

                echo Html::endTag('div');
            echo Html::endTag('div');
        }

        // ---------------------------------------------------------------------
        // Activity Log Statistics Card
        // ---------------------------------------------------------------------

        if (AdminHelper::getDashboardConfig('showActivityStats', true)) {
            echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                echo Html::beginTag('div', ['class' => 'card h-100']);
                    echo Html::beginTag('div', ['class' => 'card-body']);

                        echo Html::tag('h5',
                            Html::tag('i', '', ['class' => 'fas fa-clipboard-list me-2']) . T::t('Activity Logs'),
                            ['class' => 'card-title mb-3']
                        );

                        // Main stat with today's count
                        echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                            echo Html::beginTag('div');
                                echo Html::tag('h2', $totalLogs, ['class' => 'mb-0 fw-bold']);
                                echo Html::tag('small', T::t('Total Logs'), ['class' => 'text-muted']);
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'text-end']);
                                echo Html::tag('span', $logsToday, ['class' => 'badge bg-primary-subtle text-primary fs-6']);
                                echo Html::tag('small', T::t('Today'), ['class' => 'text-muted d-block']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Stats grid
                        echo Html::beginTag('div', ['class' => 'row g-2 mb-3']);
                            // Active Users Today
                            echo Html::beginTag('div', ['class' => 'col-6']);
                                echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                    echo Html::tag('div', $activeUsersToday, ['class' => 'fw-bold text-success']);
                                    echo Html::tag('small', T::t('Active Users'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                            // Most Active User
                            echo Html::beginTag('div', ['class' => 'col-6']);
                                echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                    if ($mostActiveUser) {
                                        echo Html::a(
                                            Html::encode($mostActiveUser->username),
                                            ['/admin/users/view', 'id' => $mostActiveUser->id],
                                            ['class' => 'fw-bold text-info text-decoration-none d-block text-truncate']
                                        );
                                    } else {
                                        echo Html::tag('div', '-', ['class' => 'fw-bold text-muted']);
                                    }
                                    echo Html::tag('small', T::t('Top User'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Top Actions (compact)
                        if (!empty($topActions)) {
                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::tag('small', T::t('Top Actions') . ' (' . T::t('30d') . ')', ['class' => 'text-muted d-block mb-2']);
                                echo Html::beginTag('div', ['class' => 'd-flex flex-wrap gap-1']);
                                foreach (array_slice($topActions, 0, 4) as $action) {
                                    echo Html::tag('span',
                                        Html::encode($action['action']) . ' ' . Html::tag('span', $action['count'], ['class' => 'badge bg-secondary']),
                                        ['class' => 'badge bg-light text-dark border']
                                    );
                                }
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        }

                        // Last activity
                        if ($lastActivity) {
                            echo Html::beginTag('div', ['class' => 'border-top pt-2']);
                                echo Html::tag('small', T::t('Last Activity'), ['class' => 'text-muted d-block']);
                                echo Html::tag('span',
                                    $lastActivity->getActionLabel(),
                                    ['class' => 'badge bg-primary me-1']
                                );
                                if ($lastActivity->user) {
                                    echo Html::tag('small', T::t('by') . ' ' . Html::encode($lastActivity->user->username));
                                }
                                echo Html::tag('small',
                                    ' · ' . Yii::$app->formatter->asRelativeTime($lastActivity->created_at),
                                    ['class' => 'text-muted']
                                );
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');

                    // Card footer with link
                    if (RbacHelper::checkAccess('viewActivityLogs')) {
                        echo Html::beginTag('div', ['class' => 'card-footer bg-transparent']);
                            echo Html::a(
                                T::t('View All Logs') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']),
                                ['/admin/activity-log/index'],
                                ['class' => 'text-primary text-decoration-none small']
                            );
                        echo Html::endTag('div');
                    }

                echo Html::endTag('div');
            echo Html::endTag('div');
        }

        // ---------------------------------------------------------------------
        // Quick Actions Card
        // ---------------------------------------------------------------------

        if (AdminHelper::getDashboardConfig('showQuickActions', true)) {
            echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                echo Html::beginTag('div', ['class' => 'card h-100']);
                    echo Html::beginTag('div', ['class' => 'card-body']);

                        echo Html::tag('h5',
                            Html::tag('i', '', ['class' => 'fas fa-bolt']) . ' ' . T::t('Quick Actions'),
                            ['class' => 'card-title mb-3']
                        );

                        // -------------------------------------------------------------
                        // Quick Create Grid (2 columns of icon buttons)
                        // -------------------------------------------------------------
                        echo Html::beginTag('div', ['class' => 'row g-2 mb-3']);

                            // Create User
                            if (RbacHelper::checkAccess('manageUsers')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-user-plus me-2']) . T::t('User'),
                                        ['/admin/users/create'],
                                        ['class' => 'btn btn-primary btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                            // Create Content
                            if ($features['content'] && RbacHelper::checkAccess('createContent')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-file-alt me-2']) . T::t('Content'),
                                        ['/admin/content/create'],
                                        ['class' => 'btn btn-success btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                            // Create Event
                            if ($features['events'] && RbacHelper::checkAccess('createEvent')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-calendar-plus me-2']) . T::t('Event'),
                                        ['/admin/events/create'],
                                        ['class' => 'btn btn-info btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                            // Upload File
                            if ($features['fileUpload'] && RbacHelper::checkAccess('viewActivityLogs')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-upload me-2']) . T::t('File'),
                                        ['/admin/files/upload'],
                                        ['class' => 'btn btn-secondary btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                            // New Campaign
                            if ($features['campaigns'] && RbacHelper::checkAccess('manageCampaigns')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-bullhorn me-2']) . T::t('Campaign'),
                                        ['/admin/campaigns/create'],
                                        ['class' => 'btn btn-warning btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                            // Send Notification
                            if ($features['notifications'] && RbacHelper::checkAccess('viewActivityLogs')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-bell me-2']) . T::t('Notification'),
                                        ['/admin/notifications/send'],
                                        ['class' => 'btn btn-danger btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                        echo Html::endTag('div');

                        // -------------------------------------------------------------
                        // More Actions Dropdown
                        // -------------------------------------------------------------
                        $moreActions = [];

                        // Commerce actions
                        if ($features['shop'] && RbacHelper::checkAccess('createProduct')) {
                            $moreActions['commerce'][] = [
                                'label' => T::t('Create Product'),
                                'url' => Url::to(['/admin/shop/products/create']),
                                'icon' => 'fas fa-box',
                            ];
                        }
                        if ($features['invoicing'] && RbacHelper::checkAccess('createInvoice')) {
                            $moreActions['commerce'][] = [
                                'label' => T::t('Create Invoice'),
                                'url' => Url::to(['/admin/invoices/create']),
                                'icon' => 'fas fa-file-invoice-dollar',
                            ];
                        }
                        if ($features['shop'] && RbacHelper::checkAccess('manageCoupons')) {
                            $moreActions['commerce'][] = [
                                'label' => T::t('Create Coupon'),
                                'url' => Url::to(['/admin/shop/coupons/create']),
                                'icon' => 'fas fa-percent',
                            ];
                        }

                        // CRM actions
                        if ($features['crm'] && RbacHelper::checkAccess('manageContacts')) {
                            $moreActions['crm'][] = [
                                'label' => T::t('Add Contact'),
                                'url' => Url::to(['/admin/crm/contacts/create']),
                                'icon' => 'fas fa-address-book',
                            ];
                        }
                        if ($features['crm'] && RbacHelper::checkAccess('manageDeals')) {
                            $moreActions['crm'][] = [
                                'label' => T::t('Create Deal'),
                                'url' => Url::to(['/admin/crm/deals/create']),
                                'icon' => 'fas fa-handshake',
                            ];
                        }

                        // Booking actions
                        if ($features['booking'] && RbacHelper::checkAccess('createBookingService')) {
                            $moreActions['booking'][] = [
                                'label' => T::t('Add Service'),
                                'url' => Url::to(['/admin/booking/services/create']),
                                'icon' => 'fas fa-calendar-check',
                            ];
                        }

                        // Content actions
                        if ($features['testimonials'] && RbacHelper::checkAccess('manageContent')) {
                            $moreActions['content'][] = [
                                'label' => T::t('Add Testimonial'),
                                'url' => Url::to(['/admin/testimonials/create']),
                                'icon' => 'fas fa-quote-left',
                            ];
                        }
                        if ($features['pricing'] && RbacHelper::checkAccess('manageContent')) {
                            $moreActions['content'][] = [
                                'label' => T::t('Add Pricing Plan'),
                                'url' => Url::to(['/admin/pricing/create']),
                                'icon' => 'fas fa-tags',
                            ];
                        }

                        // Show dropdown if there are more actions
                        if (!empty($moreActions)) {
                            echo Html::beginTag('div', ['class' => 'dropdown mb-3']);
                                echo Html::button(
                                    Html::tag('i', '', ['class' => 'fas fa-plus-circle me-2']) . T::t('More Actions') . ' ' .
                                    Html::tag('i', '', ['class' => 'fas fa-caret-down ms-1']),
                                    [
                                        'class' => 'btn btn-outline-primary btn-sm w-100',
                                        'type' => 'button',
                                        'data-bs-toggle' => 'dropdown',
                                        'aria-expanded' => 'false',
                                    ]
                                );

                                echo Html::beginTag('ul', ['class' => 'dropdown-menu w-100']);

                                $groupLabels = [
                                    'commerce' => T::t('Commerce'),
                                    'crm' => T::t('CRM'),
                                    'booking' => T::t('Booking'),
                                    'content' => T::t('Content'),
                                ];

                                $first = true;
                                foreach ($moreActions as $group => $actions) {
                                    if (!$first) {
                                        echo Html::tag('li', Html::tag('hr', '', ['class' => 'dropdown-divider']));
                                    }
                                    echo Html::tag('li', Html::tag('h6', $groupLabels[$group], ['class' => 'dropdown-header']));
                                    foreach ($actions as $action) {
                                        echo Html::tag('li',
                                            Html::a(
                                                Html::tag('i', '', ['class' => $action['icon'] . ' me-2']) . $action['label'],
                                                $action['url'],
                                                ['class' => 'dropdown-item']
                                            )
                                        );
                                    }
                                    $first = false;
                                }

                                echo Html::endTag('ul');
                            echo Html::endTag('div');
                        }

                        // -------------------------------------------------------------
                        // Utility Buttons
                        // -------------------------------------------------------------
                        echo Html::beginTag('div', ['class' => 'row g-2 mb-3']);

                            if (RbacHelper::checkAccess('manageSettings')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::button(
                                        Html::tag('i', '', ['class' => 'fas fa-broom me-2']) . T::t('Clear Cache'),
                                        [
                                            'class' => 'btn btn-outline-warning btn-sm w-100',
                                            'id' => 'btn-clear-cache',
                                            'data-action' => Url::to(['/admin/clear-cache']),
                                        ]
                                    );
                                echo Html::endTag('div');

                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-cog me-2']) . T::t('Settings'),
                                        ['/admin/settings/index'],
                                        ['class' => 'btn btn-outline-secondary btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                            if (RbacHelper::checkAccess('viewActivityLogs')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-history me-2']) . T::t('Logs'),
                                        ['/admin/activity-log/index'],
                                        ['class' => 'btn btn-outline-secondary btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                            if ($features['translations'] && RbacHelper::checkAccess('manageTranslations')) {
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-language me-2']) . T::t('Translate'),
                                        ['/admin/translations/index'],
                                        ['class' => 'btn btn-outline-secondary btn-sm w-100']
                                    );
                                echo Html::endTag('div');
                            }

                        echo Html::endTag('div');

                        // -------------------------------------------------------------
                        // Maintenance Mode Toggle (Special placement at bottom)
                        // -------------------------------------------------------------
                        if ($features['maintenance'] && RbacHelper::checkAccess('manageSettings')) {
                            $maintenanceClass = $maintenanceActive
                                ? 'alert alert-danger py-2 px-3 mb-0'
                                : 'alert alert-secondary py-2 px-3 mb-0';

                            echo Html::beginTag('div', ['class' => $maintenanceClass]);
                                echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center']);
                                    echo Html::beginTag('div');
                                        echo Html::tag('i', '', ['class' => 'fas fa-tools me-2']);
                                        echo Html::tag('span', T::t('Maintenance'), ['class' => 'fw-medium']);
                                        if ($maintenanceActive) {
                                            echo Html::tag('span', T::t('ON'), ['class' => 'badge bg-danger ms-2']);
                                        }
                                    echo Html::endTag('div');

                                    echo Html::beginTag('div', ['class' => 'form-check form-switch mb-0']);
                                        $switchAttrs = [
                                            'class' => 'form-check-input',
                                            'role' => 'switch',
                                            'id' => 'maintenance-switch',
                                            'data-action' => Url::to(['/admin/toggle-maintenance']),
                                            'style' => 'cursor: pointer; width: 3em; height: 1.5em;',
                                        ];
                                        if ($maintenanceActive) {
                                            $switchAttrs['checked'] = 'checked';
                                        }
                                        echo Html::input('checkbox', 'maintenance_mode', '1', $switchAttrs);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        }

    echo Html::endTag('div');

    // =========================================================================
    // Row 2: Feature-Based Statistics (shown based on enabled features)
    // =========================================================================

    $showFeatureRow = !empty($contentStats) || !empty($eventStats) || !empty($shopStats) || !empty($crmStats) || !empty($subscriberStats);

    if ($showFeatureRow) {
        echo Html::beginTag('div', ['class' => 'row g-4 mb-4']);

            // -----------------------------------------------------------------
            // Content Statistics Card
            // -----------------------------------------------------------------
            if (!empty($contentStats)) {
                echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                    echo Html::beginTag('div', ['class' => 'card h-100']);
                        echo Html::beginTag('div', ['class' => 'card-body']);

                            echo Html::tag('h5',
                                Html::tag('i', '', ['class' => 'fas fa-file-alt me-2']) . T::t('Content'),
                                ['class' => 'card-title mb-3']
                            );

                            // Main stat
                            echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                                echo Html::beginTag('div');
                                    echo Html::tag('h2', $contentStats['total'], ['class' => 'mb-0 fw-bold']);
                                    echo Html::tag('small', T::t('Total Posts'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'text-end']);
                                    echo Html::tag('span', $contentStats['thisMonth'], ['class' => 'badge bg-success-subtle text-success fs-6']);
                                    echo Html::tag('small', T::t('This Month'), ['class' => 'text-muted d-block']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                            // Stats grid
                            echo Html::beginTag('div', ['class' => 'row g-2']);
                                echo Html::beginTag('div', ['class' => 'col-4']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $contentStats['published'], ['class' => 'fw-bold text-success']);
                                        echo Html::tag('small', T::t('Published'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'col-4']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $contentStats['drafts'], ['class' => 'fw-bold text-secondary']);
                                        echo Html::tag('small', T::t('Drafts'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'col-4']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $contentStats['pending'], ['class' => 'fw-bold text-warning']);
                                        echo Html::tag('small', T::t('Pending'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                        echo Html::endTag('div');

                        // Footer
                        if (RbacHelper::checkAccess('createContent')) {
                            echo Html::beginTag('div', ['class' => 'card-footer bg-transparent']);
                                echo Html::a(
                                    T::t('Manage Content') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']),
                                    ['/admin/content/index'],
                                    ['class' => 'text-primary text-decoration-none small']
                                );
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // -----------------------------------------------------------------
            // Events Statistics Card
            // -----------------------------------------------------------------
            if (!empty($eventStats)) {
                echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                    echo Html::beginTag('div', ['class' => 'card h-100']);
                        echo Html::beginTag('div', ['class' => 'card-body']);

                            echo Html::tag('h5',
                                Html::tag('i', '', ['class' => 'fas fa-calendar-alt me-2']) . T::t('Events'),
                                ['class' => 'card-title mb-3']
                            );

                            // Main stat
                            echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                                echo Html::beginTag('div');
                                    echo Html::tag('h2', $eventStats['total'], ['class' => 'mb-0 fw-bold']);
                                    echo Html::tag('small', T::t('Total Events'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'text-end']);
                                    echo Html::tag('span', $eventStats['upcoming'], ['class' => 'badge bg-info-subtle text-info fs-6']);
                                    echo Html::tag('small', T::t('Upcoming'), ['class' => 'text-muted d-block']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                            // Stats grid
                            echo Html::beginTag('div', ['class' => 'row g-2']);
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $eventStats['totalRegistrations'], ['class' => 'fw-bold text-primary']);
                                        echo Html::tag('small', T::t('Registrations'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $eventStats['registrationsThisMonth'], ['class' => 'fw-bold text-success']);
                                        echo Html::tag('small', T::t('This Month'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                        echo Html::endTag('div');

                        // Footer
                        if (RbacHelper::checkAccess('manageEvents')) {
                            echo Html::beginTag('div', ['class' => 'card-footer bg-transparent']);
                                echo Html::a(
                                    T::t('Manage Events') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']),
                                    ['/admin/events/index'],
                                    ['class' => 'text-primary text-decoration-none small']
                                );
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // -----------------------------------------------------------------
            // Commerce Statistics Card
            // -----------------------------------------------------------------
            if (!empty($shopStats)) {
                echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                    echo Html::beginTag('div', ['class' => 'card h-100']);
                        echo Html::beginTag('div', ['class' => 'card-body']);

                            echo Html::tag('h5',
                                Html::tag('i', '', ['class' => 'fas fa-shopping-cart me-2']) . T::t('Commerce'),
                                ['class' => 'card-title mb-3']
                            );

                            // Main stat - Revenue
                            echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                                echo Html::beginTag('div');
                                    echo Html::tag('h2', Yii::$app->formatter->asCurrency($shopStats['revenueThisMonth']), ['class' => 'mb-0 fw-bold']);
                                    echo Html::tag('small', T::t('Revenue This Month'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                                if ($shopStats['pendingOrders'] > 0) {
                                    echo Html::beginTag('div', ['class' => 'text-end']);
                                        echo Html::tag('span', $shopStats['pendingOrders'], ['class' => 'badge bg-warning-subtle text-warning fs-6']);
                                        echo Html::tag('small', T::t('Pending'), ['class' => 'text-muted d-block']);
                                    echo Html::endTag('div');
                                }
                            echo Html::endTag('div');

                            // Stats grid
                            echo Html::beginTag('div', ['class' => 'row g-2']);
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $shopStats['totalOrders'], ['class' => 'fw-bold text-primary']);
                                        echo Html::tag('small', T::t('Total Orders'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'col-6']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $shopStats['ordersThisMonth'], ['class' => 'fw-bold text-success']);
                                        echo Html::tag('small', T::t('This Month'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                        echo Html::endTag('div');

                        // Footer
                        if (RbacHelper::checkAccess('viewOrders')) {
                            echo Html::beginTag('div', ['class' => 'card-footer bg-transparent']);
                                echo Html::a(
                                    T::t('View Orders') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']),
                                    ['/admin/shop/orders/index'],
                                    ['class' => 'text-primary text-decoration-none small']
                                );
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // -----------------------------------------------------------------
            // CRM Statistics Card
            // -----------------------------------------------------------------
            if (!empty($crmStats)) {
                echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                    echo Html::beginTag('div', ['class' => 'card h-100']);
                        echo Html::beginTag('div', ['class' => 'card-body']);

                            echo Html::tag('h5',
                                Html::tag('i', '', ['class' => 'fas fa-address-book me-2']) . T::t('CRM'),
                                ['class' => 'card-title mb-3']
                            );

                            // Main stat
                            echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                                echo Html::beginTag('div');
                                    echo Html::tag('h2', $crmStats['totalContacts'], ['class' => 'mb-0 fw-bold']);
                                    echo Html::tag('small', T::t('Contacts'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'text-end']);
                                    echo Html::tag('span', Yii::$app->formatter->asCurrency($crmStats['dealValue']), ['class' => 'badge bg-light text-dark border fs-6']);
                                    echo Html::tag('small', T::t('Pipeline'), ['class' => 'text-muted d-block']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                            // Stats grid
                            echo Html::beginTag('div', ['class' => 'row g-2']);
                                echo Html::beginTag('div', ['class' => 'col-4']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $crmStats['leads'], ['class' => 'fw-bold text-info']);
                                        echo Html::tag('small', T::t('Leads'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'col-4']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $crmStats['customers'], ['class' => 'fw-bold text-success']);
                                        echo Html::tag('small', T::t('Customers'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'col-4']);
                                    echo Html::beginTag('div', ['class' => 'bg-light rounded p-2 text-center']);
                                        echo Html::tag('div', $crmStats['openDeals'], ['class' => 'fw-bold text-warning']);
                                        echo Html::tag('small', T::t('Deals'), ['class' => 'text-muted small']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                        echo Html::endTag('div');

                        // Footer
                        if (RbacHelper::checkAccess('viewContacts')) {
                            echo Html::beginTag('div', ['class' => 'card-footer bg-transparent']);
                                echo Html::a(
                                    T::t('View Contacts') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']),
                                    ['/admin/crm/contacts/index'],
                                    ['class' => 'text-primary text-decoration-none small']
                                );
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // -----------------------------------------------------------------
            // Newsletter/Subscribers Statistics Card
            // -----------------------------------------------------------------
            if (!empty($subscriberStats)) {
                echo Html::beginTag('div', ['class' => 'col-lg-4 col-md-6']);
                    echo Html::beginTag('div', ['class' => 'card h-100']);
                        echo Html::beginTag('div', ['class' => 'card-body']);

                            echo Html::tag('h5',
                                Html::tag('i', '', ['class' => 'fas fa-envelope me-2']) . T::t('Newsletter'),
                                ['class' => 'card-title mb-3']
                            );

                            // Main stat
                            echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                                echo Html::beginTag('div');
                                    echo Html::tag('h2', $subscriberStats['total'], ['class' => 'mb-0 fw-bold']);
                                    echo Html::tag('small', T::t('Subscribers'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'text-end']);
                                    echo Html::tag('span', '+' . $subscriberStats['thisMonth'], ['class' => 'badge bg-danger-subtle text-danger fs-6']);
                                    echo Html::tag('small', T::t('This Month'), ['class' => 'text-muted d-block']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                            // Confirmed bar
                            $confirmRate = $subscriberStats['total'] > 0
                                ? round(($subscriberStats['confirmed'] / $subscriberStats['total']) * 100)
                                : 0;
                            echo Html::beginTag('div', ['class' => 'mb-2']);
                                echo Html::beginTag('div', ['class' => 'd-flex justify-content-between mb-1']);
                                    echo Html::tag('small', T::t('Confirmed'), ['class' => 'text-muted']);
                                    echo Html::tag('small', $confirmRate . '%', ['class' => 'text-muted']);
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'progress', 'style' => 'height: 6px;']);
                                    echo Html::tag('div', '', [
                                        'class' => 'progress-bar bg-success',
                                        'role' => 'progressbar',
                                        'style' => 'width: ' . $confirmRate . '%',
                                    ]);
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                        echo Html::endTag('div');

                        // Footer
                        if (RbacHelper::checkAccess('manageSubscribers')) {
                            echo Html::beginTag('div', ['class' => 'card-footer bg-transparent']);
                                echo Html::a(
                                    T::t('Manage Subscribers') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']),
                                    ['/admin/subscribers/index'],
                                    ['class' => 'text-primary text-decoration-none small']
                                );
                            echo Html::endTag('div');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

        echo Html::endTag('div');
    }

    // =========================================================================
    // Row 3: Recent Activity Table
    // =========================================================================

    if (!empty($recentActivities)) {
        echo Html::beginTag('div', ['class' => 'row']);
            echo Html::beginTag('div', ['class' => 'col-12']);
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'card-body']);

                        echo Html::tag('h5',
                            Html::tag('i', '', ['class' => 'fas fa-history me-2']) .
                            T::t('Recent Activity') . ' (' . T::t('Last 7 Days') . ')',
                            ['class' => 'card-title mb-4']
                        );

                        echo Html::beginTag('div', ['class' => 'table-responsive']);
                            echo Html::beginTag('table', ['class' => 'table table-hover mb-0']);

                                // Table header
                                echo Html::beginTag('thead');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('th', T::t('Time'));
                                        echo Html::tag('th', T::t('User'));
                                        echo Html::tag('th', T::t('Action'));
                                        echo Html::tag('th', T::t('Entity'));
                                        echo Html::tag('th', T::t('IP Address'));
                                    echo Html::endTag('tr');
                                echo Html::endTag('thead');

                                // Table body
                                echo Html::beginTag('tbody');
                                foreach ($recentActivities as $log) {
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Yii::$app->formatter->asRelativeTime($log->created_at));
                                        echo Html::tag('td', $log->user ? Html::encode($log->user->username) : Html::tag('em', T::t('Guest'), ['class' => 'text-muted']));
                                        echo Html::tag('td', Html::tag('span', $log->getActionLabel(), ['class' => 'badge bg-primary']));
                                        echo Html::tag('td', $log->getEntityLabel() ?: Html::tag('span', '-', ['class' => 'text-muted']));
                                        echo Html::tag('td', Html::tag('code', $log->ip_address ?: '-'));
                                    echo Html::endTag('tr');
                                }
                                echo Html::endTag('tbody');

                            echo Html::endTag('table');
                        echo Html::endTag('div');

                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    } else {
        // Empty state
        echo Html::beginTag('div', ['class' => 'row']);
            echo Html::beginTag('div', ['class' => 'col-12']);
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'admin-empty-state']);
                        echo Html::tag('i', '', ['class' => 'fas fa-inbox']);
                        echo Html::tag('h5', T::t('No Recent Activity'));
                        echo Html::tag('p', T::t('Activity logs from the last 7 days will appear here.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    }

echo Html::endTag('div');
