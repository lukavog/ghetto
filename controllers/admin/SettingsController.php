<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\SystemSetting;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\ConfigHelper;
use app\helpers\T;

/**
 * SettingsController manages system settings.
 */
class SettingsController extends Controller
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
                            if (!AdminHelper::isEnabled()) {
                                throw new ForbiddenHttpException(T::t('Admin panel is currently disabled.'));
                            }
                            if (!RbacHelper::checkAccess('manageSettings')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage settings.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'update' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Displays all settings grouped by category.
     *
     * @return string
     */
    public function actionIndex()
    {
        // Get feature status for display
        $featureStatus = $this->getFeatureStatus();

        // Get all settings grouped
        $settings = SystemSetting::find()
            ->orderBy(['setting_group' => SORT_ASC, 'sort_order' => SORT_ASC, 'setting_key' => SORT_ASC])
            ->all();

        // Group settings
        $groups = [];
        foreach ($settings as $setting) {
            $group = $setting->setting_group ?: 'general';
            if (!isset($groups[$group])) {
                $groups[$group] = [];
            }
            $groups[$group][] = $setting;
        }

        // Group labels (organized by category)
        $groupLabels = [
            // Core
            'general' => T::t('General'),
            'appearance' => T::t('Appearance'),
            'seo' => T::t('SEO'),
            // Security
            'auth' => T::t('Authentication'),
            'limits' => T::t('Limits'),
            'api' => T::t('API'),
            // Communication
            'email' => T::t('Email'),
            'notifications' => T::t('Notifications'),
            // Content
            'content' => T::t('Content'),
            'events' => T::t('Events'),
            // Commerce
            'shop' => T::t('Shop'),
            'payments' => T::t('Payments'),
            'invoicing' => T::t('Invoicing'),
            // Business
            'booking' => T::t('Booking'),
            'crm' => T::t('CRM'),
            // SaaS
            'organizations' => T::t('Organizations'),
            'community' => T::t('Community'),
            'affiliates' => T::t('Affiliates'),
            // AI
            'chatbot' => T::t('ChatBot'),
            // Legacy
            'features' => T::t('Features'),
        ];

        // Group icons
        $groupIcons = [
            // Core
            'general' => 'fas fa-cog',
            'appearance' => 'fas fa-palette',
            'seo' => 'fas fa-search',
            // Security
            'auth' => 'fas fa-lock',
            'limits' => 'fas fa-tachometer-alt',
            'api' => 'fas fa-plug',
            // Communication
            'email' => 'fas fa-envelope',
            'notifications' => 'fas fa-bell',
            // Content
            'content' => 'fas fa-file-alt',
            'events' => 'fas fa-calendar-alt',
            // Commerce
            'shop' => 'fas fa-shopping-cart',
            'payments' => 'fas fa-credit-card',
            'invoicing' => 'fas fa-file-invoice-dollar',
            // Business
            'booking' => 'fas fa-calendar-check',
            'crm' => 'fas fa-address-book',
            // SaaS
            'organizations' => 'fas fa-building',
            'community' => 'fas fa-comments',
            'affiliates' => 'fas fa-link',
            // AI
            'chatbot' => 'fas fa-robot',
            // Legacy
            'features' => 'fas fa-toggle-on',
        ];

        return $this->render('index', [
            'groups' => $groups,
            'groupLabels' => $groupLabels,
            'groupIcons' => $groupIcons,
            'featureStatus' => $featureStatus,
        ]);
    }

    /**
     * Get feature status for all toggleable features
     *
     * @return array Array with 'enabled' and 'disabled' feature lists
     */
    protected function getFeatureStatus()
    {
        $features = Yii::$app->params['features'] ?? [];

        // Feature display names and categories
        $featureInfo = [
            // UI/UX
            'themeSwitching' => ['name' => T::t('Theme Switching'), 'category' => 'ui', 'icon' => 'fas fa-palette'],
            'translations' => ['name' => T::t('Multi-Language'), 'category' => 'ui', 'icon' => 'fas fa-language'],
            'header' => ['name' => T::t('Header'), 'category' => 'ui', 'icon' => 'fas fa-heading'],
            'footer' => ['name' => T::t('Footer'), 'category' => 'ui', 'icon' => 'fas fa-shoe-prints'],
            'newsletter' => ['name' => T::t('Newsletter'), 'category' => 'ui', 'icon' => 'fas fa-envelope'],
            'backgroundAnimations' => ['name' => T::t('Background Animations'), 'category' => 'ui', 'icon' => 'fas fa-magic'],
            'seo' => ['name' => T::t('SEO'), 'category' => 'ui', 'icon' => 'fas fa-search'],
            'breadcrumbs' => ['name' => T::t('Breadcrumbs'), 'category' => 'ui', 'icon' => 'fas fa-ellipsis-h'],

            // Security & Auth
            'rbac' => ['name' => T::t('RBAC'), 'category' => 'security', 'icon' => 'fas fa-shield-alt', 'critical' => true],
            'userLogin' => ['name' => T::t('User Login'), 'category' => 'security', 'icon' => 'fas fa-sign-in-alt'],
            'userRegistration' => ['name' => T::t('User Registration'), 'category' => 'security', 'icon' => 'fas fa-user-plus'],
            'emailVerification' => ['name' => T::t('Email Verification'), 'category' => 'security', 'icon' => 'fas fa-envelope-open'],
            'passwordReset' => ['name' => T::t('Password Reset'), 'category' => 'security', 'icon' => 'fas fa-key'],
            'oauth' => ['name' => T::t('OAuth Social Login'), 'category' => 'security', 'icon' => 'fab fa-google'],
            'loginSecurity' => ['name' => T::t('Login Security'), 'category' => 'security', 'icon' => 'fas fa-lock'],

            // Admin & System
            'admin' => ['name' => T::t('Admin Panel'), 'category' => 'system', 'icon' => 'fas fa-tachometer-alt', 'critical' => true],
            'maintenance' => ['name' => T::t('Maintenance Mode'), 'category' => 'system', 'icon' => 'fas fa-tools'],
            'flashMessages' => ['name' => T::t('Flash Messages'), 'category' => 'system', 'icon' => 'fas fa-comment-alt'],
            'fileUpload' => ['name' => T::t('File Upload'), 'category' => 'system', 'icon' => 'fas fa-upload'],
            'notifications' => ['name' => T::t('Notifications'), 'category' => 'system', 'icon' => 'fas fa-bell'],

            // Content
            'content' => ['name' => T::t('Content CMS'), 'category' => 'content', 'icon' => 'fas fa-file-alt'],
            'events' => ['name' => T::t('Events'), 'category' => 'content', 'icon' => 'fas fa-calendar-alt'],
            'chatbot' => ['name' => T::t('ChatBot'), 'category' => 'content', 'icon' => 'fas fa-robot'],

            // Widgets
            'cookieConsent' => ['name' => T::t('Cookie Consent'), 'category' => 'widgets', 'icon' => 'fas fa-cookie-bite'],
            'testimonials' => ['name' => T::t('Testimonials'), 'category' => 'widgets', 'icon' => 'fas fa-quote-left'],
            'pricing' => ['name' => T::t('Pricing Tables'), 'category' => 'widgets', 'icon' => 'fas fa-tags'],

            // Business & SaaS
            'organizations' => ['name' => T::t('Organizations'), 'category' => 'business', 'icon' => 'fas fa-building'],
            'payments' => ['name' => T::t('Payments'), 'category' => 'business', 'icon' => 'fas fa-credit-card'],
            'shop' => ['name' => T::t('Shop'), 'category' => 'business', 'icon' => 'fas fa-shopping-cart'],
            'invoicing' => ['name' => T::t('Invoicing'), 'category' => 'business', 'icon' => 'fas fa-file-invoice-dollar'],
            'booking' => ['name' => T::t('Booking'), 'category' => 'business', 'icon' => 'fas fa-calendar-check'],
            'crm' => ['name' => T::t('CRM'), 'category' => 'business', 'icon' => 'fas fa-address-book'],
            'community' => ['name' => T::t('Community'), 'category' => 'business', 'icon' => 'fas fa-comments'],
            'affiliates' => ['name' => T::t('Affiliates'), 'category' => 'business', 'icon' => 'fas fa-link'],
        ];

        $enabled = [];
        $disabled = [];

        foreach ($featureInfo as $key => $info) {
            $isEnabled = $features[$key] ?? false;
            $item = array_merge($info, [
                'key' => $key,
                'enabled' => $isEnabled,
            ]);

            if ($isEnabled) {
                $enabled[] = $item;
            } else {
                $disabled[] = $item;
            }
        }

        return [
            'enabled' => $enabled,
            'disabled' => $disabled,
            'totalEnabled' => count($enabled),
            'totalDisabled' => count($disabled),
        ];
    }

    /**
     * Updates a single setting via AJAX.
     *
     * @return Response
     */
    public function actionUpdate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $key = Yii::$app->request->post('key');
        $value = Yii::$app->request->post('value');

        if (empty($key)) {
            return [
                'success' => false,
                'message' => T::t('Setting key is required.'),
            ];
        }

        $setting = SystemSetting::findOne(['setting_key' => $key]);

        if (!$setting) {
            return [
                'success' => false,
                'message' => T::t('Setting not found.'),
            ];
        }

        $oldValue = $setting->setting_value;

        // Handle different types
        switch ($setting->setting_type) {
            case 'boolean':
                $value = $value === 'true' || $value === '1' || $value === true ? '1' : '0';
                break;
            case 'number':
                $value = (string)(int)$value;
                break;
            case 'json':
                // Validate JSON
                if (!empty($value) && json_decode($value) === null && json_last_error() !== JSON_ERROR_NONE) {
                    return [
                        'success' => false,
                        'message' => T::t('Invalid JSON format.'),
                    ];
                }
                break;
            case 'encrypted':
                // Only update if not masked
                if ($value === '********') {
                    return [
                        'success' => true,
                        'message' => T::t('Setting unchanged.'),
                    ];
                }
                break;
        }

        $setting->setting_value = $value;

        if ($setting->save()) {
            // Clear config cache
            Yii::$app->cache->delete('system_settings_all');

            // Log the change
            ActivityLog::log('admin.setting.update', [
                'entity_type' => 'SystemSetting',
                'entity_id' => $setting->id,
                'old_value' => ['key' => $key, 'value' => $setting->setting_type === 'encrypted' ? '[REDACTED]' : $oldValue],
                'new_value' => ['key' => $key, 'value' => $setting->setting_type === 'encrypted' ? '[REDACTED]' : $value],
            ]);

            return [
                'success' => true,
                'message' => T::t('Setting updated successfully.'),
            ];
        }

        return [
            'success' => false,
            'message' => T::t('Failed to update setting.'),
        ];
    }

    /**
     * Creates a new setting.
     *
     * @return Response
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $key = Yii::$app->request->post('key');
        $value = Yii::$app->request->post('value', '');
        $type = Yii::$app->request->post('type', 'string');
        $group = Yii::$app->request->post('group', 'general');
        $description = Yii::$app->request->post('description', '');

        if (empty($key)) {
            return [
                'success' => false,
                'message' => T::t('Setting key is required.'),
            ];
        }

        // Check if exists
        if (SystemSetting::findOne(['setting_key' => $key])) {
            return [
                'success' => false,
                'message' => T::t('Setting with this key already exists.'),
            ];
        }

        $setting = new SystemSetting([
            'setting_key' => $key,
            'setting_value' => $value,
            'setting_type' => $type,
            'setting_group' => $group,
            'description' => $description,
        ]);

        if ($setting->save()) {
            ActivityLog::log('admin.setting.create', [
                'entity_type' => 'SystemSetting',
                'entity_id' => $setting->id,
                'new_value' => ['key' => $key, 'type' => $type, 'group' => $group],
            ]);

            return [
                'success' => true,
                'message' => T::t('Setting created successfully.'),
            ];
        }

        return [
            'success' => false,
            'message' => T::t('Failed to create setting.'),
        ];
    }
}
