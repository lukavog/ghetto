<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\ConfigHelper;
use app\helpers\ActivityLogHelper;
use app\helpers\MaintenanceHelper;
use app\helpers\ContentHelper;
use app\helpers\NotificationHelper;
use app\helpers\EventHelper;
use app\helpers\ShopHelper;
use app\helpers\CrmHelper;
use app\helpers\CampaignHelper;
use app\helpers\SubscriberHelper;
use app\helpers\T;
use app\models\User;
use app\models\ActivityLog;
use app\models\Content;
use app\models\ContentEvent;
use app\models\ContentEventRegistration;
use app\models\ShopOrder;
use app\models\CrmContact;
use app\models\CrmDeal;
use app\models\Subscriber;

/**
 * AdminController
 *
 * Base admin controller with dashboard and quick actions.
 * Requires 'viewAdminPanel' permission for all actions.
 */
class AdminController extends Controller
{
    /**
     * @var string Admin layout
     */
    public $layout = 'admin';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            // Check if admin feature is enabled
                            if (!AdminHelper::isEnabled()) {
                                throw new ForbiddenHttpException(T::t('Admin panel is currently disabled.'));
                            }

                            // Check if user has permission to access admin panel
                            if (!RbacHelper::checkAccess('viewAdminPanel')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to access the admin panel.'));
                            }

                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'clear-cache' => ['post'],
                    'toggle-maintenance' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Dashboard action.
     *
     * Displays admin dashboard with statistics and recent activity.
     *
     * @return string
     */
    public function actionIndex()
    {
        // Log dashboard access
        ActivityLog::log('admin.dashboard.view');

        // =====================================================================
        // User Statistics
        // =====================================================================
        $totalUsers = User::find()->count();
        $activeUsers = User::find()->where(['status' => User::STATUS_ACTIVE])->count();

        // Today's signups
        $todayStart = strtotime('today midnight');
        $usersToday = User::find()
            ->where(['>=', 'created_at', $todayStart])
            ->count();

        // This month signups
        $monthStart = strtotime('first day of this month');
        $newUsersThisMonth = User::find()
            ->where(['>=', 'created_at', $monthStart])
            ->count();

        // Last month for comparison
        $lastMonthStart = strtotime('first day of last month');
        $lastMonthEnd = strtotime('last day of last month');
        $usersLastMonth = User::find()
            ->where(['>=', 'created_at', $lastMonthStart])
            ->andWhere(['<=', 'created_at', $lastMonthEnd])
            ->count();

        // Growth percentage
        $userGrowth = $usersLastMonth > 0
            ? round((($newUsersThisMonth - $usersLastMonth) / $usersLastMonth) * 100, 1)
            : ($newUsersThisMonth > 0 ? 100 : 0);

        // Verified vs Unverified (users with null email_verification_token are verified)
        $verifiedUsers = User::find()
            ->where(['email_verification_token' => null])
            ->andWhere(['status' => User::STATUS_ACTIVE])
            ->count();
        $unverifiedUsers = $activeUsers - $verifiedUsers;

        // Online users (active in last 15 minutes)
        $onlineThreshold = time() - (15 * 60);
        $onlineUsers = User::find()
            ->where(['>=', 'last_login_at', $onlineThreshold])
            ->count();

        // Last registered user
        $lastUser = User::find()
            ->orderBy(['created_at' => SORT_DESC])
            ->one();

        // Users by role
        $usersByRole = (new \yii\db\Query())
            ->select(['item_name', 'COUNT(*) as count'])
            ->from('{{%auth_assignment}}')
            ->groupBy('item_name')
            ->all();

        // =====================================================================
        // Activity Log Statistics
        // =====================================================================
        $totalLogs = ActivityLog::find()->count();
        $recentActivityDays = AdminHelper::getDashboardConfig('recentActivityDays', 7);
        $recentActivityLimit = AdminHelper::getDashboardConfig('recentActivityLimit', 10);

        // Today's activity
        $logsToday = ActivityLog::find()
            ->where(['>=', 'created_at', $todayStart])
            ->count();

        // Unique active users today
        $activeUsersToday = ActivityLog::find()
            ->select('user_id')
            ->where(['>=', 'created_at', $todayStart])
            ->andWhere(['not', ['user_id' => null]])
            ->distinct()
            ->count();

        // Most active user (last 7 days)
        $mostActiveUserData = ActivityLog::find()
            ->select(['user_id', 'COUNT(*) as count'])
            ->where(['>=', 'created_at', time() - (7 * 86400)])
            ->andWhere(['not', ['user_id' => null]])
            ->groupBy('user_id')
            ->orderBy(['count' => SORT_DESC])
            ->asArray()
            ->one();
        $mostActiveUser = $mostActiveUserData ? User::findOne($mostActiveUserData['user_id']) : null;
        $mostActiveUserCount = $mostActiveUserData['count'] ?? 0;

        // Last activity
        $lastActivity = ActivityLog::find()
            ->orderBy(['created_at' => SORT_DESC])
            ->with('user')
            ->one();

        // Recent activities
        $recentActivities = ActivityLog::find()
            ->where(['>=', 'created_at', time() - ($recentActivityDays * 86400)])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($recentActivityLimit)
            ->with('user')
            ->all();

        // Top actions in last 30 days
        $topActionsLimit = AdminHelper::getDashboardConfig('topActionsLimit', 5);
        $topActions = ActivityLog::find()
            ->select(['action', 'COUNT(*) as count'])
            ->where(['>=', 'created_at', time() - (30 * 86400)])
            ->groupBy('action')
            ->orderBy(['count' => SORT_DESC])
            ->limit($topActionsLimit)
            ->asArray()
            ->all();

        // =====================================================================
        // Feature-based Statistics
        // =====================================================================

        // Content Statistics
        $contentStats = [];
        if (ContentHelper::isEnabled()) {
            $contentStats = [
                'total' => Content::find()->count(),
                'published' => Content::find()->where(['status' => Content::STATUS_PUBLISHED])->count(),
                'drafts' => Content::find()->where(['status' => Content::STATUS_DRAFT])->count(),
                'pending' => Content::find()->where(['status' => Content::STATUS_PENDING])->count(),
                'thisMonth' => Content::find()->where(['>=', 'created_at', $monthStart])->count(),
            ];
        }

        // Event Statistics
        $eventStats = [];
        if (EventHelper::isEnabled()) {
            $upcomingEvents = ContentEvent::find()
                ->where(['>', 'start_datetime', date('Y-m-d H:i:s')])
                ->andWhere(['event_status' => ContentEvent::EVENT_STATUS_SCHEDULED])
                ->count();

            $totalRegistrations = ContentEventRegistration::find()
                ->where(['status' => ContentEventRegistration::STATUS_CONFIRMED])
                ->count();

            $registrationsThisMonth = ContentEventRegistration::find()
                ->where(['status' => ContentEventRegistration::STATUS_CONFIRMED])
                ->andWhere(['>=', 'created_at', $monthStart])
                ->count();

            $eventStats = [
                'total' => ContentEvent::find()->count(),
                'upcoming' => $upcomingEvents,
                'totalRegistrations' => $totalRegistrations,
                'registrationsThisMonth' => $registrationsThisMonth,
            ];
        }

        // Shop/Commerce Statistics
        $shopStats = [];
        if (ShopHelper::isEnabled()) {
            $ordersThisMonth = ShopOrder::find()
                ->where(['>=', 'created_at', $monthStart])
                ->count();

            $revenueThisMonth = ShopOrder::find()
                ->where(['>=', 'created_at', $monthStart])
                ->andWhere(['not in', 'status', [ShopOrder::STATUS_CANCELED, ShopOrder::STATUS_REFUNDED]])
                ->sum('total') ?: 0;

            $pendingOrders = ShopOrder::find()
                ->where(['status' => ShopOrder::STATUS_PENDING])
                ->count();

            $shopStats = [
                'totalOrders' => ShopOrder::find()->count(),
                'ordersThisMonth' => $ordersThisMonth,
                'revenueThisMonth' => $revenueThisMonth,
                'pendingOrders' => $pendingOrders,
            ];
        }

        // CRM Statistics
        $crmStats = [];
        if (CrmHelper::isEnabled()) {
            $crmStats = [
                'totalContacts' => CrmContact::find()->count(),
                'leads' => CrmContact::find()->where(['type' => 'lead'])->count(),
                'customers' => CrmContact::find()->where(['type' => 'customer'])->count(),
                'contactsThisMonth' => CrmContact::find()->where(['>=', 'created_at', $monthStart])->count(),
                'totalDeals' => CrmDeal::find()->count(),
                'openDeals' => CrmDeal::find()->where(['not in', 'stage', ['won', 'lost']])->count(),
                'dealValue' => CrmDeal::find()->where(['not in', 'stage', ['lost']])->sum('value') ?: 0,
            ];
        }

        // Subscriber/Newsletter Statistics
        $subscriberStats = [];
        if (SubscriberHelper::isEnabled()) {
            $subscriberStats = [
                'total' => Subscriber::find()->count(),
                'confirmed' => Subscriber::find()->where(['status' => Subscriber::STATUS_ACTIVE])->count(),
                'thisMonth' => Subscriber::find()->where(['>=', 'created_at', $monthStart])->count(),
            ];
        }

        // Quick actions data
        $maintenanceActive = MaintenanceHelper::isActive();
        $features = [
            'content' => ContentHelper::isEnabled(),
            'notifications' => NotificationHelper::isEnabled(),
            'events' => EventHelper::isEnabled(),
            'maintenance' => MaintenanceHelper::isEnabled(),
            'shop' => ShopHelper::isEnabled(),
            'crm' => CrmHelper::isEnabled(),
            'campaigns' => CampaignHelper::isEnabled(),
            'newsletter' => SubscriberHelper::isEnabled(),
            'testimonials' => Yii::$app->params['features']['testimonials'] ?? false,
            'pricing' => Yii::$app->params['features']['pricing'] ?? false,
            'fileUpload' => Yii::$app->params['features']['fileUpload'] ?? false,
            'translations' => Yii::$app->params['features']['translations'] ?? false,
            'invoicing' => Yii::$app->params['features']['invoicing'] ?? false,
            'booking' => Yii::$app->params['features']['booking'] ?? false,
        ];

        return $this->render('index', [
            // User stats
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'usersToday' => $usersToday,
            'newUsersThisMonth' => $newUsersThisMonth,
            'userGrowth' => $userGrowth,
            'verifiedUsers' => $verifiedUsers,
            'unverifiedUsers' => $unverifiedUsers,
            'onlineUsers' => $onlineUsers,
            'lastUser' => $lastUser,
            'usersByRole' => $usersByRole,

            // Activity stats
            'totalLogs' => $totalLogs,
            'logsToday' => $logsToday,
            'activeUsersToday' => $activeUsersToday,
            'mostActiveUser' => $mostActiveUser,
            'mostActiveUserCount' => $mostActiveUserCount,
            'lastActivity' => $lastActivity,
            'recentActivities' => $recentActivities,
            'topActions' => $topActions,

            // Feature stats
            'contentStats' => $contentStats,
            'eventStats' => $eventStats,
            'shopStats' => $shopStats,
            'crmStats' => $crmStats,
            'subscriberStats' => $subscriberStats,

            // Other
            'maintenanceActive' => $maintenanceActive,
            'features' => $features,
        ]);
    }

    /**
     * Clear cache action.
     *
     * Clears application cache. Requires 'manageSettings' permission.
     *
     * @return Response
     */
    public function actionClearCache()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Check permission
        if (!RbacHelper::checkAccess('manageSettings')) {
            return [
                'success' => false,
                'message' => T::t('You do not have permission to manage settings.'),
            ];
        }

        try {
            // Clear cache
            Yii::$app->cache->flush();

            // Log action
            ActivityLog::log('admin.cache.clear');

            return [
                'success' => true,
                'message' => T::t('Cache cleared successfully.'),
            ];
        } catch (\Exception $e) {
            Yii::error('Failed to clear cache: ' . $e->getMessage(), __METHOD__);

            return [
                'success' => false,
                'message' => T::t('Failed to clear cache.'),
            ];
        }
    }

    /**
     * Toggle maintenance mode action.
     *
     * Toggles maintenance mode on/off. Requires 'manageSettings' permission.
     *
     * @return Response
     */
    public function actionToggleMaintenance()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Check permission
        if (!RbacHelper::checkAccess('manageSettings')) {
            return [
                'success' => false,
                'message' => T::t('You do not have permission to manage settings.'),
            ];
        }

        try {
            // Get current mode
            $currentMode = ConfigHelper::getBool('maintenance_mode', false);
            $newMode = !$currentMode;

            // Update setting
            ConfigHelper::set('maintenance_mode', $newMode);

            // Log action
            ActivityLogHelper::logMaintenanceMode($newMode);

            $message = $newMode
                ? T::t('Maintenance mode enabled.')
                : T::t('Maintenance mode disabled.');

            return [
                'success' => true,
                'message' => $message,
                'maintenanceMode' => $newMode,
            ];
        } catch (\Exception $e) {
            Yii::error('Failed to toggle maintenance mode: ' . $e->getMessage(), __METHOD__);

            return [
                'success' => false,
                'message' => T::t('Failed to toggle maintenance mode.'),
            ];
        }
    }
}
