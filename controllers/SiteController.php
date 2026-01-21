<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use app\models\LoginForm;
use app\models\ContactForm;
use app\models\SignupForm;
use app\models\PasswordResetRequestForm;
use app\models\ResetPasswordForm;
use app\models\User;
use app\models\SubscribeForm;
use app\models\Subscriber;
use app\helpers\SubscriberHelper;
use app\helpers\ActivityLogHelper;
use app\helpers\ConfigHelper;
use app\helpers\LoginSecurityHelper;
use app\helpers\FlashHelper;
use app\helpers\T;

class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'subscribe' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'app\actions\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        $lockoutStatus = null;

        if ($model->load(Yii::$app->request->post())) {
            // Get lockout status for display
            if (LoginSecurityHelper::isEnabled()) {
                $lockoutStatus = LoginSecurityHelper::getLockoutStatus($model->username);

                // Show warning if close to lockout
                $remainingAttempts = LoginSecurityHelper::getWarningThreshold($model->username);
                if ($remainingAttempts !== null && !LoginSecurityHelper::isLockedOut($model->username)) {
                    FlashHelper::warning(T::t('Warning: {attempts} login attempt(s) remaining before account lockout.', [
                        'attempts' => $remainingAttempts,
                    ]));
                }
            }

            if ($model->login()) {
                // Redirect users with admin panel access to admin panel
                if (Yii::$app->user->can('viewAdminPanel')) {
                    return $this->redirect(['/admin/index']);
                }
                return $this->goBack();
            }
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
            'lockoutStatus' => $lockoutStatus,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        // Log logout before clearing session
        $userId = Yii::$app->user->id;
        if ($userId) {
            ActivityLogHelper::logLogout($userId);
        }

        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->contact(ConfigHelper::getAdminEmail())) {
            return $this->refresh();
        }
        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    /**
     * Displays test page.
     *
     * @return string
     */
    public function actionTest()
    {
        return $this->render('test');
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout()
    {
        return $this->render('about');
    }

    /**
     * Displays animation libraries demo page.
     *
     * @return string
     */
    public function actionAnimations()
    {
        return $this->render('animations');
    }

    /**
     * Displays background image demo page.
     *
     * @return string
     */
    public function actionBgImage()
    {
        return $this->render('bg-image');
    }

    /**
     * Displays background video demo page.
     *
     * @return string
     */
    public function actionBgVideo()
    {
        return $this->render('bg-video');
    }

    /**
     * Displays theme widget test page.
     *
     * @return string
     */
    public function actionThemeTest()
    {
        return $this->render('theme-test');
    }

    /**
     * Displays widget demo page.
     *
     * @param string $id Widget identifier
     * @return string
     * @throws \yii\web\NotFoundHttpException if the widget is not found
     */
    public function actionWidget($id)
    {
        $widgets = $this->getWidgetsList();

        if (!isset($widgets[$id])) {
            throw new \yii\web\NotFoundHttpException(T::t('Widget demo not found.'));
        }

        return $this->render('widget', [
            'widget' => $widgets[$id],
            'widgetId' => $id,
            'allWidgets' => $widgets,
        ]);
    }

    /**
     * Signs user up.
     *
     * @return Response|string
     */
    public function actionSignup()
    {
        // Check if feature is enabled
        if (!SignupForm::isEnabled()) {
            throw new \yii\web\NotFoundHttpException(T::t('Registration is currently disabled.'));
        }

        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new SignupForm();
        if ($model->load(Yii::$app->request->post()) && $model->signup()) {
            // Check if email verification is required
            $verificationRequired = ConfigHelper::isEmailVerificationRequired();

            if ($verificationRequired) {
                // Redirect to login with message
                return $this->redirect(['login']);
            } else {
                // Auto-login the user
                $loginModel = new LoginForm();
                $loginModel->username = $model->username;
                $loginModel->password = $model->password;
                if ($loginModel->login()) {
                    // Redirect users with admin panel access to admin panel
                    if (Yii::$app->user->can('viewAdminPanel')) {
                        return $this->redirect(['/admin/index']);
                    }
                    return $this->goHome();
                }
                return $this->redirect(['login']);
            }
        }

        return $this->render('signup', [
            'model' => $model,
        ]);
    }

    /**
     * Verify email address
     *
     * @param string $token
     * @return Response
     */
    public function actionVerifyEmail($token)
    {
        try {
            $user = User::findByEmailVerificationToken($token);

            if (!$user) {
                FlashHelper::error(T::t('Invalid or expired verification token.'));
                return $this->redirect(['login']);
            }

            $user->status = User::STATUS_ACTIVE;
            $user->removeEmailVerificationToken();

            if ($user->save(false)) {
                FlashHelper::success(T::t('Your email has been verified! You can now log in.'));
                Yii::info("Email verified for user: {$user->email}", __METHOD__);
            } else {
                FlashHelper::error(T::t('Failed to verify email. Please try again.'));
            }
        } catch (\Exception $e) {
            Yii::error('Email verification failed: ' . $e->getMessage(), __METHOD__);
            FlashHelper::error(T::t('An error occurred during verification.'));
        }

        return $this->redirect(['login']);
    }

    /**
     * Requests password reset.
     *
     * @return Response|string
     */
    public function actionRequestPasswordReset()
    {
        // Check if feature is enabled
        if (!PasswordResetRequestForm::isEnabled()) {
            throw new \yii\web\NotFoundHttpException(T::t('Password reset is currently disabled.'));
        }

        $model = new PasswordResetRequestForm();
        if ($model->load(Yii::$app->request->post()) && $model->sendEmail()) {
            return $this->redirect(['login']);
        }

        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Resets password.
     *
     * @param string $token
     * @return Response|string
     */
    public function actionResetPassword($token)
    {
        // Check if feature is enabled
        if (!PasswordResetRequestForm::isEnabled()) {
            throw new \yii\web\NotFoundHttpException(T::t('Password reset is currently disabled.'));
        }

        try {
            $model = new ResetPasswordForm($token);
        } catch (\yii\base\InvalidArgumentException $e) {
            FlashHelper::error(T::t('Invalid or expired password reset token.'));
            return $this->redirect(['login']);
        }

        if ($model->load(Yii::$app->request->post()) && $model->resetPassword()) {
            return $this->redirect(['login']);
        }

        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }

    /**
     * Newsletter subscription action (AJAX)
     *
     * @return Response
     */
    public function actionSubscribe()
    {
        // Set response format to JSON
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Check if newsletter feature is enabled
        if (!SubscriberHelper::isEnabled()) {
            return [
                'success' => false,
                'message' => T::t('Newsletter subscription is currently disabled.'),
            ];
        }

        $model = new SubscribeForm();

        if ($model->load(Yii::$app->request->post(), '') && $model->subscribe()) {
            // Get success message from configuration
            $successMessage = SubscriberHelper::getMessage(
                'success',
                null,
                T::t('Thank you for subscribing! Please check your email to verify your subscription.')
            );

            return [
                'success' => true,
                'message' => $successMessage,
            ];
        }

        // Return validation errors
        $errors = [];
        foreach ($model->errors as $attribute => $attributeErrors) {
            $errors[$attribute] = $attributeErrors;
        }

        // Get error message (use first error or generic message)
        $errorMessage = $model->hasErrors('email')
            ? $model->getFirstError('email')
            : SubscriberHelper::getMessage('genericError', null, T::t('Please correct the errors and try again.'));

        return [
            'success' => false,
            'message' => $errorMessage,
            'errors' => $errors,
        ];
    }

    /**
     * Verify subscription via email token
     *
     * @param string $token
     * @return Response
     */
    public function actionVerifySubscription($token)
    {
        $subscriber = Subscriber::findByVerificationToken($token);

        if (!$subscriber) {
            FlashHelper::error(T::t('Invalid or expired verification token.'));
            return $this->goHome();
        }

        if ($subscriber->verify()) {
            // Send welcome email
            SubscriberHelper::sendWelcomeEmail($subscriber);

            FlashHelper::success(T::t('Your subscription has been confirmed! Welcome to our newsletter.'));
            Yii::info("Subscription verified for: {$subscriber->email}", __METHOD__);
        } else {
            FlashHelper::error(T::t('Failed to verify subscription. Please try again.'));
        }

        return $this->render('verify-subscription', [
            'subscriber' => $subscriber,
        ]);
    }

    /**
     * Unsubscribe from newsletter
     *
     * @param string $token
     * @return Response|string
     */
    public function actionUnsubscribe($token)
    {
        $subscriber = Subscriber::findByVerificationToken($token);

        if (!$subscriber) {
            FlashHelper::error(T::t('Invalid unsubscribe link.'));
            return $this->goHome();
        }

        // Handle POST request (confirmation)
        if (Yii::$app->request->isPost) {
            if ($subscriber->unsubscribe()) {
                FlashHelper::success(T::t('You have been unsubscribed from our newsletter.'));
                Yii::info("Unsubscribed: {$subscriber->email}", __METHOD__);
            } else {
                FlashHelper::error(T::t('Failed to unsubscribe. Please try again.'));
            }

            return $this->goHome();
        }

        // Show confirmation page
        return $this->render('unsubscribe', [
            'subscriber' => $subscriber,
        ]);
    }

    /**
     * Displays maintenance page.
     *
     * This action is called when the site is in maintenance mode
     * and the user doesn't have bypass permissions.
     *
     * @return string|Response
     */
    public function actionMaintenance()
    {
        // If not in maintenance mode, redirect to home
        if (!ConfigHelper::isMaintenanceMode()) {
            return $this->goHome();
        }

        return $this->render('maintenance');
    }

    /**
     * Displays feature documentation page.
     *
     * @param string $id Feature identifier
     * @return string
     * @throws \yii\web\NotFoundHttpException if the feature is not found
     */
    public function actionFeature($id)
    {
        // Define available features with their documentation
        $features = $this->getFeaturesList();

        if (!isset($features[$id])) {
            throw new \yii\web\NotFoundHttpException(T::t('Feature documentation not found.'));
        }

        return $this->render('feature', [
            'feature' => $features[$id],
            'featureId' => $id,
            'allFeatures' => $features,
        ]);
    }

    /**
     * Get the list of all documented features.
     *
     * @return array
     */
    protected function getFeaturesList()
    {
        return [
            'auth' => [
                'title' => 'Authentication & RBAC',
                'icon' => '🔐',
                'category' => 'Security',
                'adminUrl' => ['/admin/users/index'],
                'tagline' => 'Enterprise-grade user authentication with role-based access control',
                'description' => 'Complete authentication system with database-backed RBAC, supporting superadmin, admin, moderator, and user roles. Includes secure password hashing, session management, and granular permission controls.',
                'designNotes' => [
                    'Login forms should feel welcoming, not intimidating',
                    'Role badges use color psychology: red for admin power, blue for trust',
                    'Permission denied states need empathy - explain what\'s restricted, offer alternatives',
                    'Session timeout warnings prevent frustrating data loss',
                ],
                'marketingPoints' => [
                    'Zero-config RBAC out of the box',
                    'Hierarchical roles (superadmin inherits all)',
                    'Database-driven - no code changes needed',
                    'Yii2 native authManager integration',
                ],
                'techNote' => 'Uses Yii2\'s DbManager for RBAC. Roles stored in auth_item (type=1), permissions (type=2). Check permissions with Yii::$app->user->can(\'permissionName\').',
                'helpers' => ['AdminHelper', 'AuthAssignment'],
                'models' => ['User', 'LoginForm', 'SignupForm'],
                'tables' => ['user', 'auth_item', 'auth_item_child', 'auth_assignment', 'auth_rule'],
                'config' => [
                    'paramsPath' => 'auth',
                    'paramsExample' => [
                        "['auth']['password']['minLength']" => '8',
                        "['auth']['password']['hashCost']" => '13',
                        "['auth']['session']['timeout']" => '7200',
                        "['auth']['rememberMe']['duration']" => '2592000',
                        "['auth']['emailVerification']['required']" => 'false',
                    ],
                    'dbSettings' => [
                        ['key' => 'auth_password_min_length', 'type' => 'number', 'description' => 'Minimum password length', 'relation' => 'override'],
                        ['key' => 'auth_password_hash_cost', 'type' => 'number', 'description' => 'Bcrypt hash cost (10-14)', 'relation' => 'override'],
                        ['key' => 'auth_session_timeout', 'type' => 'number', 'description' => 'Session timeout in seconds', 'relation' => 'override'],
                        ['key' => 'auth_remember_me_duration', 'type' => 'number', 'description' => 'Remember me duration', 'relation' => 'override'],
                        ['key' => 'auth_email_verification_required', 'type' => 'boolean', 'description' => 'Require email verification', 'relation' => 'override'],
                    ],
                ],
            ],
            'login-security' => [
                'title' => 'Login Security',
                'icon' => '🛡️',
                'category' => 'Security',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'Brute-force protection with intelligent account lockout',
                'description' => 'Protects user accounts from brute-force attacks by tracking failed login attempts and implementing temporary lockouts. Configurable thresholds with admin override capabilities.',
                'designNotes' => [
                    'Warning messages before lockout build trust',
                    'Countdown timers reduce support tickets',
                    'Clear lockout in admin panel - power with responsibility',
                    'Don\'t reveal if username exists (security vs UX tradeoff)',
                ],
                'marketingPoints' => [
                    'Automatic brute-force protection',
                    'Configurable attempt limits',
                    'IP and username-based tracking',
                    'Admin can clear lockouts instantly',
                ],
                'techNote' => 'LoginSecurityHelper tracks attempts by username. Uses cache for fast lookups. Threshold configurable in params[\'loginSecurity\'][\'maxAttempts\'].',
                'helpers' => ['LoginSecurityHelper'],
                'models' => ['LoginForm'],
                'tables' => ['user'],
                'config' => [
                    'paramsPath' => 'loginSecurity',
                    'paramsExample' => [
                        "['loginSecurity']['enabled']" => 'true',
                        "['loginSecurity']['maxAttempts']" => '5',
                        "['loginSecurity']['lockoutDuration']" => '900',
                        "['loginSecurity']['warningThreshold']" => '3',
                        "['loginSecurity']['trackByIp']" => 'false',
                    ],
                    'dbSettings' => [
                        ['key' => 'max_login_attempts', 'type' => 'number', 'description' => 'Max failed attempts before lockout', 'relation' => 'related'],
                        ['key' => 'login_lockout_minutes', 'type' => 'number', 'description' => 'Lockout duration in minutes', 'relation' => 'related'],
                    ],
                ],
            ],
            'oauth' => [
                'title' => 'OAuth Social Login',
                'icon' => '🔑',
                'category' => 'Security',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'One-click login with Google, GitHub, and more',
                'description' => 'Social authentication via OAuth 2.0 providers. Users can link multiple providers to a single account. Seamless registration for new users or linking for existing accounts.',
                'designNotes' => [
                    'Provider buttons need brand-accurate colors',
                    'Show linked accounts in profile settings',
                    'Handle "email already exists" gracefully',
                    'Loading states during OAuth redirect flow',
                ],
                'marketingPoints' => [
                    'Reduces signup friction dramatically',
                    'Trusted provider security (Google, GitHub)',
                    'Multiple providers per account',
                    'Auto-creates user profile from OAuth data',
                ],
                'techNote' => 'Uses yiisoft/yii2-authclient. Configure providers in config/web.php authClientCollection. Store tokens in user_oauth table.',
                'helpers' => [],
                'models' => ['UserOauth', 'User'],
                'tables' => ['user', 'user_oauth'],
                'config' => [
                    'paramsPath' => 'oauth',
                    'paramsExample' => [
                        "['oauth']['google']['clientId']" => 'getenv(\'GOOGLE_CLIENT_ID\')',
                        "['oauth']['google']['clientSecret']" => 'getenv(\'GOOGLE_CLIENT_SECRET\')',
                        "['oauth']['github']['clientId']" => 'getenv(\'GITHUB_CLIENT_ID\')',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'OAuth credentials MUST be stored in .env file, never in database or params.php directly. Configure authClientCollection in config/web.php.',
                ],
            ],
            'theme' => [
                'title' => 'Theme System',
                'icon' => '🎨',
                'category' => 'UI/UX',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'Light, dark, and system-aware themes with smooth transitions',
                'description' => 'Complete theming system with CSS custom properties. Supports light, dark, and system preference modes. User choice persisted in cookies. Beautiful transition animations between modes.',
                'designNotes' => [
                    'Dark mode isn\'t just inverted colors - it\'s a whole vibe',
                    'Test contrast ratios in both modes (WCAG AA minimum)',
                    'Transition duration: 200-300ms feels natural',
                    'System mode respects user\'s OS preference',
                ],
                'marketingPoints' => [
                    'Three modes: light, dark, system',
                    'Zero flash on page load',
                    'CSS variables for easy customization',
                    'Multiple widget styles (floating, dropdown, toggle)',
                ],
                'techNote' => 'ThemeHelper manages state. CSS uses [data-theme="dark"] selector. Widget renders in header via params[\'header\'][\'widgets\'][\'theme\'].',
                'helpers' => ['ThemeHelper'],
                'models' => [],
                'tables' => [],
                'config' => [
                    'paramsPath' => 'theme',
                    'paramsExample' => [
                        "['theme']['default']" => '\'system\'',
                        "['theme']['enableTransition']" => 'true',
                        "['theme']['persistChoice']" => 'true',
                        "['theme']['widget']['type']" => '\'floating\'',
                        "['theme']['widget']['position']" => '\'top-right\'',
                    ],
                    'dbSettings' => [
                        ['key' => 'default_theme', 'type' => 'string', 'description' => 'Default theme (light/dark/system)', 'relation' => 'override'],
                    ],
                ],
            ],
            'translations' => [
                'title' => 'Multi-Language System',
                'icon' => '🌐',
                'category' => 'UI/UX',
                'adminUrl' => ['/admin/translations/index'],
                'tagline' => 'Database-driven translations with AI-powered auto-translate',
                'description' => 'Complete internationalization system. All strings use T::t() helper for translation lookup. Supports manual translations, Google Translate, OpenAI, Anthropic Claude, and DeepL for automatic translation.',
                'designNotes' => [
                    'RTL languages need layout consideration',
                    'German text is ~30% longer than English',
                    'Flag emojis are cute but not accessible',
                    'Language switcher placement affects discoverability',
                ],
                'marketingPoints' => [
                    'AI-powered auto-translation',
                    '5 translation providers supported',
                    'Database-cached for performance',
                    'URL-based language switching (/en/, /sl/)',
                ],
                'techNote' => 'T::t() wraps Yii::t() with database fallback and auto-translate. Uses codemix/yii2-localeurls for URL patterns. Translations stored in translation table.',
                'helpers' => ['T'],
                'models' => ['Translation', 'Language'],
                'tables' => ['translation', 'language'],
                'config' => [
                    'paramsPath' => 'translations',
                    'paramsExample' => [
                        "['translations']['enableAutoTranslate']" => 'true',
                        "['translations']['defaultProvider']" => '\'google\'',
                        "['translations']['showInHeader']" => 'true',
                        "['translations']['showFloating']" => 'true',
                        "['translations']['widget']['header']['type']" => '\'dropdown\'',
                    ],
                    'dbSettings' => [
                        ['key' => 'default_language', 'type' => 'string', 'description' => 'Default language code (en, sl)', 'relation' => 'override'],
                    ],
                    'configNote' => 'AI provider API keys (OpenAI, Anthropic) must be in .env file. See params[\'openai\'] and params[\'anthropic\'] sections.',
                ],
            ],
            'animations' => [
                'title' => 'Canvas Animations',
                'icon' => '✨',
                'category' => 'UI/UX',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'Three.js WebGL backgrounds that respond to your theme',
                'description' => 'Stunning background animations using Three.js. Six animation types: particles, waves, cubes, stars, geometric, and network. Per-page configuration with theme-aware color adaptation.',
                'designNotes' => [
                    'Animations should enhance, never distract',
                    'Performance matters: test on mobile devices',
                    'Subtle opacity (0.2-0.4) keeps focus on content',
                    'Disable on admin pages for productivity',
                ],
                'marketingPoints' => [
                    '6 unique animation types',
                    'Per-page customization',
                    'Theme-aware (auto color switching)',
                    'WebGL hardware acceleration',
                ],
                'techNote' => 'CanvasAnimationsHelper renders Three.js canvas. Configure per-route in params[\'canvasAnimations\'][\'pages\']. Respects prefers-reduced-motion.',
                'helpers' => ['CanvasAnimationsHelper'],
                'models' => [],
                'tables' => [],
                'config' => [
                    'paramsPath' => 'canvasAnimations',
                    'paramsExample' => [
                        "['canvasAnimations']['enabled']" => 'true',
                        "['canvasAnimations']['default']['threeJS']['animation']" => '\'cubes\'',
                        "['canvasAnimations']['pages']['site/index']['threeJS']['animation']" => '\'particles\'',
                        "['canvasAnimations']['pages']['site/about']['threeJS']['animation']" => '\'waves\'',
                        "['canvasAnimations']['patterns']['admin/*']['enabled']" => 'false',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Animations are params.php only - no DB settings. Use pages array for per-route config, patterns for wildcards.',
                ],
            ],
            'notifications' => [
                'title' => 'Notification System',
                'icon' => '🔔',
                'category' => 'System',
                'adminUrl' => ['/admin/notifications/index'],
                'tagline' => 'In-app notifications with real-time updates',
                'description' => 'Complete notification system for user alerts. Supports info, success, warning, and error types. Bell icon widget shows unread count. Notification center for viewing history.',
                'designNotes' => [
                    'Unread badge should pop but not scream',
                    'Notification toast duration: 5-8 seconds',
                    'Group similar notifications to reduce noise',
                    'Swipe-to-dismiss on mobile feels intuitive',
                ],
                'marketingPoints' => [
                    'Four notification types with icons',
                    'Unread count in header',
                    'Mark as read/dismiss functionality',
                    'Admin can send to any user',
                ],
                'techNote' => 'NotificationHelper::info($userId, $title, $message). Widget renders bell icon. Notification model handles CRUD. Check /notification for user\'s center.',
                'helpers' => ['NotificationHelper'],
                'models' => ['Notification'],
                'tables' => ['notification'],
                'config' => [
                    'paramsPath' => 'notifications',
                    'paramsExample' => [
                        "['features']['notifications']" => 'true',
                        "['notifications']['showInHeader']" => 'true',
                        "['notifications']['maxDisplayed']" => '5',
                        "['notifications']['autoRefresh']" => 'false',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Notifications are runtime data - stored in notification table, not in system_setting. Feature toggle only in params.php.',
                ],
            ],
            'files' => [
                'title' => 'File Manager',
                'icon' => '📁',
                'category' => 'System',
                'adminUrl' => ['/admin/files/index'],
                'tagline' => 'Secure file uploads with user avatars and media management',
                'description' => 'Complete file upload system with validation, MIME type checking, and organized storage. Special handling for user avatars with automatic resizing. Admin file browser for management.',
                'designNotes' => [
                    'Drag-and-drop feels modern and expected',
                    'Upload progress indicators reduce anxiety',
                    'Preview thumbnails for images',
                    'Clear file size limits upfront',
                ],
                'marketingPoints' => [
                    'Secure upload validation',
                    'User avatar management',
                    'Organized file storage by type',
                    'Admin file browser',
                ],
                'techNote' => 'FileHelper::upload() handles validation and storage. Avatar uploads via FileHelper::uploadAvatar(). Files stored with unique names, original name preserved in DB.',
                'helpers' => ['FileHelper'],
                'models' => ['File'],
                'tables' => ['file'],
                'config' => [
                    'paramsPath' => 'fileUpload',
                    'paramsExample' => [
                        "['features']['fileUpload']" => 'true',
                        "['fileUpload']['maxSize']" => '10485760',
                        "['fileUpload']['allowedExtensions']" => '[\'jpg\', \'png\', \'pdf\']',
                        "['fileUpload']['uploadPath']" => '\'@webroot/uploads\'',
                    ],
                    'dbSettings' => [
                        ['key' => 'max_upload_size_mb', 'type' => 'number', 'description' => 'Maximum file upload size in MB', 'relation' => 'override'],
                        ['key' => 'allowed_file_extensions', 'type' => 'string', 'description' => 'Allowed extensions (comma-separated)', 'relation' => 'override'],
                    ],
                ],
            ],
            'activity-log' => [
                'title' => 'Activity Logs',
                'icon' => '📊',
                'category' => 'System',
                'adminUrl' => ['/admin/activity-logs/index'],
                'tagline' => 'Comprehensive audit trail for all user actions',
                'description' => 'Full audit logging system tracking user actions, system events, and data changes. Records IP addresses, user agents, and before/after values. Essential for compliance and debugging.',
                'designNotes' => [
                    'Timeline view makes logs scannable',
                    'Color-code action types (create=green, delete=red)',
                    'Expandable rows for detailed diff views',
                    'Filters are essential for large datasets',
                ],
                'marketingPoints' => [
                    'Complete audit trail',
                    'IP and user agent tracking',
                    'Before/after value comparison',
                    'Configurable retention period',
                ],
                'techNote' => 'ActivityLog::log() for generic logging. ActivityLogHelper has shortcuts like logLogin(), logLogout(). Old values and new values stored as JSON.',
                'helpers' => ['ActivityLogHelper'],
                'models' => ['ActivityLog'],
                'tables' => ['activity_log'],
                'config' => [
                    'paramsPath' => 'activityLog',
                    'paramsExample' => [
                        "['activityLog']['enabled']" => 'true',
                        "['activityLog']['logActions']" => '[\'login\', \'logout\', \'create\', \'update\', \'delete\']',
                        "['activityLog']['excludeRoutes']" => '[\'site/captcha\']',
                    ],
                    'dbSettings' => [
                        ['key' => 'activity_log_retention_days', 'type' => 'number', 'description' => 'Days to retain logs before cleanup', 'relation' => 'stores'],
                        ['key' => 'activity_log_anonymous_visits', 'type' => 'boolean', 'description' => 'Log anonymous visitor page views', 'relation' => 'stores'],
                    ],
                ],
            ],
            'settings' => [
                'title' => 'System Settings',
                'icon' => '⚙️',
                'category' => 'System',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'Database-driven configuration with type casting and encryption',
                'description' => 'Key-value configuration store in database. Supports multiple types (string, number, boolean, JSON, encrypted). Grouped for organization. Cached for performance with ConfigHelper.',
                'designNotes' => [
                    'Group settings logically (General, Email, Auth...)',
                    'Show descriptions - admins need context',
                    'Dangerous settings need confirmation dialogs',
                    'Visual feedback on save',
                ],
                'marketingPoints' => [
                    'No code changes for config updates',
                    'Type-safe value casting',
                    'Encrypted storage for secrets',
                    'Automatic caching',
                ],
                'techNote' => 'ConfigHelper::get(\'key\', \'default\') with caching. System settings override params.php values. Encrypted type uses Yii::$app->security for storage.',
                'helpers' => ['ConfigHelper'],
                'models' => ['SystemSetting'],
                'tables' => ['system_setting'],
                'config' => [
                    'paramsPath' => 'N/A (this IS the settings system)',
                    'paramsExample' => [
                        "ConfigHelper::get('site_name', 'Default')" => 'Get with fallback',
                        "ConfigHelper::getBool('maintenance_mode')" => 'Type-cast to boolean',
                        "ConfigHelper::set('key', 'value', 'string')" => 'Set and cache',
                    ],
                    'dbSettings' => [
                        ['key' => 'site_name', 'type' => 'string', 'description' => 'Site name displayed in header', 'relation' => 'override'],
                        ['key' => 'site_tagline', 'type' => 'string', 'description' => 'Site tagline/slogan', 'relation' => 'override'],
                        ['key' => 'smtp_password', 'type' => 'encrypted', 'description' => 'SMTP password (encrypted)', 'relation' => 'stores'],
                    ],
                    'configNote' => 'This feature IS the bridge between params.php and database. Priority: DB system_setting > params.php > hardcoded defaults.',
                ],
            ],
            'maintenance' => [
                'title' => 'Maintenance Mode',
                'icon' => '🚧',
                'category' => 'System',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'Graceful site lockdown with admin bypass',
                'description' => 'One-click maintenance mode that blocks all access except for admins. Displays custom message and optional estimated end time. Enable via admin panel or CLI command.',
                'designNotes' => [
                    'Maintenance page should be visually interesting',
                    'Show estimated end time to manage expectations',
                    'Email signup for "notify when back" is nice',
                    'Admin bypass should be clearly indicated',
                ],
                'marketingPoints' => [
                    'One-click activation',
                    'Custom maintenance message',
                    'Admin bypass automatic',
                    'CLI and GUI controls',
                ],
                'techNote' => 'MaintenanceHelper::enable(\'message\', \'end_time\'). Middleware checks ConfigHelper::isMaintenanceMode(). Admins with viewAdminPanel bypass automatically.',
                'helpers' => ['MaintenanceHelper', 'ConfigHelper'],
                'models' => ['SystemSetting'],
                'tables' => ['system_setting'],
                'config' => [
                    'paramsPath' => 'maintenance',
                    'paramsExample' => [
                        "['features']['maintenance']" => 'true',
                        "['maintenance']['bypassRoles']" => '[\'superadmin\', \'admin\']',
                        "['maintenance']['excludeRoutes']" => '[\'site/login\', \'site/maintenance\']',
                    ],
                    'dbSettings' => [
                        ['key' => 'maintenance_mode', 'type' => 'boolean', 'description' => 'Enable/disable maintenance mode', 'relation' => 'override'],
                        ['key' => 'maintenance_message', 'type' => 'string', 'description' => 'Message displayed during maintenance', 'relation' => 'stores'],
                        ['key' => 'maintenance_end_time', 'type' => 'string', 'description' => 'Estimated end time (optional)', 'relation' => 'stores'],
                    ],
                ],
            ],
            'flash-messages' => [
                'title' => 'Flash Messages',
                'icon' => '💬',
                'category' => 'System',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'Beautiful user feedback with Bootstrap 5 and Toastr support',
                'description' => 'Enhanced flash message system supporting multiple styles. Works with Bootstrap 5 alerts and Toastr notifications. Consistent API for success, error, warning, and info messages.',
                'designNotes' => [
                    'Success = green, Error = red, Warning = yellow, Info = blue',
                    'Toast position: top-right is standard',
                    'Auto-dismiss after 5 seconds, but stay on hover',
                    'Icons add quick visual recognition',
                ],
                'marketingPoints' => [
                    'Simple FlashHelper API',
                    'Bootstrap 5 and Toastr renderers',
                    'Consistent across application',
                    'Icon support included',
                ],
                'techNote' => 'FlashHelper::success(\'message\') sets session flash. FlashWidget renders with configured style. Toastr requires JS asset bundle.',
                'helpers' => ['FlashHelper'],
                'models' => [],
                'tables' => [],
                'config' => [
                    'paramsPath' => 'flashMessages',
                    'paramsExample' => [
                        "['features']['flashMessages']" => 'true',
                        "['flashMessages']['renderer']" => '\'bootstrap5\'',
                        "['flashMessages']['position']" => '\'top-right\'',
                        "['flashMessages']['duration']" => '5000',
                        "['flashMessages']['showIcons']" => 'true',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Flash messages are session-based, no DB storage. Configure appearance in params.php only.',
                ],
            ],
            'content' => [
                'title' => 'Content Management System',
                'icon' => '📝',
                'category' => 'Content',
                'adminUrl' => ['/admin/content/index'],
                'tagline' => 'Flexible CMS with block editor and multiple content types',
                'description' => 'Complete content management system supporting blog posts, news articles, pages, and custom content types. Features a block-based editor (Editor.js), hierarchical categories, tags, nested comments with moderation, and a versatile ContentWidget for displaying content anywhere.',
                'designNotes' => [
                    'Block editor gives users creative control without breaking design',
                    'Featured content should visually pop on homepage',
                    'Reading time estimates set user expectations',
                    'Comment moderation options balance engagement with spam control',
                ],
                'marketingPoints' => [
                    'Multiple content types (blog, news, articles, pages)',
                    'Block-based editor with 10+ block types',
                    'Hierarchical categories per content type',
                    'Nested comments with moderation levels',
                    'ContentWidget for flexible display layouts',
                ],
                'techNote' => 'ContentHelper provides all content operations. Block editor uses Editor.js stored as JSON in blocks field. ContentWidget renders with list/grid/cards/compact/carousel layouts.',
                'helpers' => ['ContentHelper'],
                'models' => ['Content', 'ContentType', 'ContentCategory', 'ContentTag', 'ContentComment'],
                'tables' => ['content', 'content_type', 'content_category', 'content_tag', 'content_tag_relation', 'content_comment'],
                'config' => [
                    'paramsPath' => 'content',
                    'paramsExample' => [
                        "['features']['content']" => 'true',
                        "['content']['siteLabel']" => '\'Blog\'',
                        "['content']['enabledTypes']" => '[\'blog\', \'news\']',
                        "['content']['comments']['enabled']" => 'true',
                        "['content']['comments']['moderation']" => '\'all\'',
                    ],
                    'dbSettings' => [
                        ['key' => 'content_site_label', 'type' => 'string', 'description' => 'Site label for content section', 'relation' => 'override'],
                        ['key' => 'content_comments_enabled', 'type' => 'boolean', 'description' => 'Enable comments globally', 'relation' => 'override'],
                    ],
                ],
            ],
            'events' => [
                'title' => 'Event Management',
                'icon' => '📅',
                'category' => 'Content',
                'adminUrl' => ['/admin/events/index'],
                'tagline' => 'Complete event system with tickets, registrations, and check-in',
                'description' => 'Full-featured event management extending the content system. Create online or in-person events with flexible ticketing (free, paid, donation, exchange), capacity limits, waitlists, and attendee registration. Includes QR code check-in, calendar integration (ICS), and custom registration questions.',
                'designNotes' => [
                    'Event cards should show date prominently - it\'s the key info',
                    'Ticket selection should feel like shopping - clear prices, availability',
                    'Registration confirmation needs to build excitement',
                    'Check-in scanner works best with large QR code display',
                ],
                'marketingPoints' => [
                    'Four ticket types: free, fixed, donation, exchange',
                    'Online and in-person event support',
                    'Capacity limits with waitlist option',
                    'QR code-based attendee check-in',
                    'Calendar integration (ICS download)',
                    'Custom registration questions',
                ],
                'techNote' => 'EventHelper provides event operations. Events extend Content with ContentEvent model. Tickets in ContentEventTicket, registrations in ContentEventRegistration. Check-in via unique tokens.',
                'helpers' => ['EventHelper'],
                'models' => ['ContentEvent', 'ContentEventTicket', 'ContentEventRegistration'],
                'tables' => ['content_event', 'content_event_ticket', 'content_event_registration'],
                'config' => [
                    'paramsPath' => 'events',
                    'paramsExample' => [
                        "['features']['events']" => 'true',
                        "['events']['siteLabel']" => '\'Events\'',
                        "['events']['registration']['guestAllowed']" => 'true',
                        "['events']['registration']['confirmationRequired']" => 'true',
                        "['events']['tickets']['defaultCurrency']" => '\'EUR\'',
                    ],
                    'dbSettings' => [
                        ['key' => 'events_site_label', 'type' => 'string', 'description' => 'Site label for events section', 'relation' => 'override'],
                        ['key' => 'events_default_currency', 'type' => 'string', 'description' => 'Default currency for tickets', 'relation' => 'override'],
                    ],
                ],
            ],
            'chatbot' => [
                'title' => 'AI ChatBot',
                'icon' => '🤖',
                'category' => 'System',
                'adminUrl' => ['/admin/chatbots/index'],
                'tagline' => 'Multi-provider AI chatbots with streaming responses',
                'description' => 'Intelligent chatbot system supporting OpenAI and Anthropic APIs. Configure different chatbots for different page sections with URL pattern matching. Features streaming responses, role-based access control, content awareness, rate limiting, and comprehensive usage analytics.',
                'designNotes' => [
                    'Floating widget should not obstruct content - position matters',
                    'Streaming responses feel conversational and responsive',
                    'Typing indicators reduce perceived wait time',
                    'Clear visual distinction between user and bot messages',
                ],
                'marketingPoints' => [
                    'Two AI providers: OpenAI and Anthropic',
                    'Three display modes: floating, embedded, full-page',
                    'URL-based chatbot selection',
                    'Content-aware responses (blog, events)',
                    'Rate limiting for API cost control',
                    'Detailed usage analytics dashboard',
                ],
                'techNote' => 'ChatBotHelper provides all chatbot operations. ChatBot model stores configuration per bot. Analytics tracked daily in chatbot_analytics. Streaming via Server-Sent Events.',
                'helpers' => ['ChatBotHelper'],
                'models' => ['ChatBot', 'ChatBotAnalytics'],
                'tables' => ['chatbot', 'chatbot_analytics'],
                'config' => [
                    'paramsPath' => 'chatbot',
                    'paramsExample' => [
                        "['features']['chatbot']" => 'true',
                        "['chatbot']['streaming']['enabled']" => 'true',
                        "['chatbot']['defaultProvider']" => '\'openai\'',
                        "['chatbot']['rateLimit']['perHour']" => '20',
                        "['chatbot']['rateLimit']['perDay']" => '100',
                    ],
                    'dbSettings' => [
                        ['key' => 'chatbot_enabled', 'type' => 'boolean', 'description' => 'Enable chatbot feature globally', 'relation' => 'override'],
                        ['key' => 'chatbot_default_provider', 'type' => 'string', 'description' => 'Default AI provider (openai/anthropic)', 'relation' => 'override'],
                    ],
                    'configNote' => 'AI API keys (OpenAI, Anthropic) must be in .env file. Individual chatbot configurations stored in chatbot table.',
                ],
            ],
            'pricing' => [
                'title' => 'Pricing Tables',
                'icon' => '💰',
                'category' => 'System',
                'adminUrl' => ['/admin/pricing/index'],
                'tagline' => 'Beautiful pricing tables for service pages',
                'description' => 'Display pricing plans in various layouts. Supports multiple currencies, billing periods (monthly/yearly/one-time), feature lists, and call-to-action buttons. Perfect for SaaS, services, and subscription-based businesses.',
                'designNotes' => [
                    'Feature the most popular plan with visual emphasis',
                    'Keep pricing clear and easy to compare',
                    'CTA buttons should stand out',
                    'Consider adding a FAQ section below pricing',
                ],
                'marketingPoints' => [
                    '3 layouts: cards, comparison table, minimal',
                    'Multiple currencies (EUR, USD, GBP, etc.)',
                    'Flexible billing periods',
                    'Custom pricing for enterprise plans',
                    'Most Popular badge support',
                    'Admin CRUD at /admin/pricing',
                ],
                'techNote' => 'PricingHelper provides query methods. PricingWidget renders in views. Features stored as JSON array. NULL price = custom pricing.',
                'helpers' => ['PricingHelper'],
                'models' => ['PricingPlan'],
                'tables' => ['pricing_plan'],
                'config' => [
                    'paramsPath' => 'pricing',
                    'paramsExample' => [
                        "['features']['pricing']" => 'true',
                        "['pricing']['defaultCurrency']" => '\'EUR\'',
                        "['pricing']['defaultLayout']" => '\'cards\'',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Pricing plans stored in database. Manage via /admin/pricing.',
                ],
            ],
            'testimonials' => [
                'title' => 'Testimonials',
                'icon' => '💬',
                'category' => 'System',
                'adminUrl' => ['/admin/testimonials/index'],
                'tagline' => 'Customer testimonials and reviews display widget',
                'description' => 'Display customer testimonials and reviews in various layouts. Supports star ratings, author photos, company names, and multiple display layouts including cards, carousel, list, and masonry. Admin panel for easy management.',
                'designNotes' => [
                    'Social proof builds trust - show real customer names',
                    'Photos make testimonials more personal and credible',
                    'Carousel works well for homepage hero sections',
                    'Cards layout great for dedicated testimonials page',
                ],
                'marketingPoints' => [
                    '5 display layouts: cards, carousel, list, grid, masonry',
                    'Star ratings support (1-5)',
                    'Author photos with avatar fallback',
                    'Featured testimonials highlighting',
                    'Source tracking (Google, Facebook, direct)',
                    'Admin CRUD at /admin/testimonials',
                ],
                'techNote' => 'TestimonialHelper provides all query methods. TestimonialWidget renders in views. Model stores author info, content, rating, and source.',
                'helpers' => ['TestimonialHelper'],
                'models' => ['Testimonial'],
                'tables' => ['testimonial'],
                'config' => [
                    'paramsPath' => 'testimonials',
                    'paramsExample' => [
                        "['features']['testimonials']" => 'true',
                        "['testimonials']['showRating']" => 'true',
                        "['testimonials']['defaultLayout']" => '\'cards\'',
                        "['testimonials']['defaultLimit']" => '6',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Testimonials stored in database. Manage via /admin/testimonials.',
                ],
            ],
            'cookie-consent' => [
                'title' => 'Cookie Consent',
                'icon' => '🍪',
                'category' => 'System',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'GDPR-compliant cookie consent banner for EU compliance',
                'description' => 'Customizable cookie consent banner that allows visitors to accept, decline, or customize their cookie preferences. Supports multiple consent categories (necessary, analytics, marketing, preferences) with persistent storage and easy consent checking in code.',
                'designNotes' => [
                    'Banner should be noticeable but not aggressive',
                    'Use clear, simple language - avoid legal jargon',
                    'Customize button empowers privacy-conscious users',
                    'Dark mode support maintains consistent experience',
                ],
                'marketingPoints' => [
                    'GDPR and CCPA compliant',
                    'Customizable consent categories',
                    'Multiple layouts: bar, box, floating',
                    'Easy consent checking in code',
                    'Persistent cookie storage',
                    'Dark mode support',
                ],
                'techNote' => 'CookieConsentHelper manages consent state. Widget renders banner. Check consent with CookieConsentHelper::hasConsent(\'analytics\') before loading tracking scripts.',
                'helpers' => ['CookieConsentHelper'],
                'models' => [],
                'tables' => [],
                'config' => [
                    'paramsPath' => 'cookieConsent',
                    'paramsExample' => [
                        "['features']['cookieConsent']" => 'true',
                        "['cookieConsent']['position']" => '\'bottom\'',
                        "['cookieConsent']['layout']" => '\'bar\'',
                        "['cookieConsent']['showCustomizeButton']" => 'true',
                        "['cookieConsent']['categories']['analytics']" => '[...]',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'No database storage - consent stored in browser cookie. Configure categories and appearance in params.php.',
                ],
            ],
            'organizations' => [
                'title' => 'Organizations (SaaS)',
                'icon' => '🏢',
                'category' => 'Business',
                'adminUrl' => ['/admin/organizations/index'],
                'tagline' => 'Multi-tenant SaaS foundation for organizations and teams',
                'description' => 'Build SaaS applications with organization-based multi-tenancy. Users can create and join multiple organizations with different roles (owner, admin, member, billing). Organizations can have subscriptions, feature limits, and own resources like products and content.',
                'designNotes' => [
                    'Organization switcher should be prominent for multi-org users',
                    'Make role permissions clear in member management UI',
                    'Trial countdown creates urgency for conversion',
                    'Invitation flow should be simple and clear',
                ],
                'marketingPoints' => [
                    'Multi-tenant architecture for SaaS apps',
                    'Flexible roles: owner, admin, member, billing',
                    'Email-based invitations with expiry',
                    'Subscription and trial support',
                    'Per-organization feature limits',
                    '3 tenancy modes: session, subdomain, path',
                    'Admin CRUD at /admin/organizations',
                ],
                'techNote' => 'OrganizationHelper manages context and membership. Use OrganizationHelper::getCurrent() to get current org, ::isMember() for access checks, ::hasFeature() for feature gating.',
                'helpers' => ['OrganizationHelper'],
                'models' => ['Organization', 'OrganizationMember', 'OrganizationInvitation'],
                'tables' => ['organization', 'organization_member', 'organization_invitation'],
                'config' => [
                    'paramsPath' => 'organizations',
                    'paramsExample' => [
                        "['features']['organizations']" => 'true',
                        "['organizations']['tenancyMode']" => '\'session\'',
                        "['organizations']['trial']['enabled']" => 'true',
                        "['organizations']['trial']['duration']" => '14',
                        "['organizations']['defaultFeatures']['maxMembers']" => '5',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Organizations stored in database. Subscription integration with Stripe via stripe_customer_id and stripe_subscription_id fields.',
                ],
            ],
            'payments' => [
                'title' => 'Payment Processing',
                'icon' => '💳',
                'category' => 'Business',
                'adminUrl' => ['/admin/payments/index'],
                'tagline' => 'Unified payment processing with Stripe and PayPal',
                'description' => 'Accept payments via Stripe and PayPal with a unified abstraction layer. Supports one-time payments, subscriptions, refunds, and webhook handling. Full transaction logging for audit and reporting.',
                'designNotes' => [
                    'Payment forms should feel secure and trustworthy',
                    'Show accepted payment methods clearly',
                    'Loading states during payment processing',
                    'Clear success/failure feedback',
                ],
                'marketingPoints' => [
                    'Stripe integration (cards, SEPA, iDEAL)',
                    'PayPal integration',
                    'Subscription billing support',
                    'Full and partial refunds',
                    'Automatic webhook processing',
                    'Transaction audit logging',
                    'Multi-currency support',
                ],
                'techNote' => 'PaymentHelper provides abstraction layer. Install SDKs: composer require stripe/stripe-php paypal/paypal-checkout-sdk. API keys in .env file.',
                'helpers' => ['PaymentHelper'],
                'models' => ['PaymentProvider', 'PaymentTransaction', 'PaymentWebhookLog'],
                'tables' => ['payment_provider', 'payment_transaction', 'payment_webhook_log'],
                'config' => [
                    'paramsPath' => 'payments',
                    'paramsExample' => [
                        "['features']['payments']" => 'true',
                        "['payments']['defaultCurrency']" => '\'EUR\'',
                        "['payments']['defaultProvider']" => '\'stripe\'',
                        "['payments']['stripe']['enabled']" => 'true',
                        "['payments']['stripe']['testMode']" => 'true',
                        "['payments']['refunds']['maxDays']" => '180',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'API keys must be in .env file: STRIPE_SECRET_KEY, STRIPE_PUBLIC_KEY, STRIPE_WEBHOOK_SECRET, PAYPAL_CLIENT_ID, PAYPAL_CLIENT_SECRET.',
                ],
            ],

            'shop' => [
                'title' => 'E-Commerce Shop',
                'icon' => '🛒',
                'category' => 'Business',
                'adminUrl' => ['/admin/shop/products/index'],
                'tagline' => 'Full-featured shop with products, cart, and orders',
                'description' => 'Complete e-commerce solution supporting physical, digital, and service products. Features product variants, inventory tracking, shopping cart, coupon system, and full order management workflow.',
                'designNotes' => [
                    'Product pages should highlight key info: price, images, variants',
                    'Cart should be accessible from any page (mini cart)',
                    'Clear inventory status (in stock, low stock, out of stock)',
                    'Checkout flow should be simple and focused',
                    'Order confirmation with clear next steps',
                ],
                'marketingPoints' => [
                    'Physical, digital, and service products',
                    'Product variants (size, color, etc.)',
                    'Inventory tracking with low stock alerts',
                    'Guest and user checkout',
                    'Coupon and discount system',
                    'Digital download management',
                    'Order status tracking',
                    'Integrates with payment system',
                ],
                'techNote' => 'ShopHelper provides product queries, cart operations, and order creation. Cart persists for guests via session, merged on login. Order workflow: pending → confirmed → processing → shipped → delivered.',
                'helpers' => ['ShopHelper'],
                'models' => ['Product', 'ProductCategory', 'ProductVariant', 'Cart', 'ShopOrder', 'ShopOrderItem', 'ShopCoupon'],
                'tables' => ['product', 'product_category', 'product_variant', 'cart', 'shop_order', 'shop_order_item', 'shop_coupon'],
                'config' => [
                    'paramsPath' => 'shop',
                    'paramsExample' => [
                        "['features']['shop']" => 'true',
                        "['shop']['currency']" => '\'EUR\'',
                        "['shop']['taxRate']" => '20',
                        "['shop']['taxIncluded']" => 'true',
                        "['shop']['products']['allowVariants']" => 'true',
                        "['shop']['products']['trackInventory']" => 'true',
                        "['shop']['checkout']['allowGuestCheckout']" => 'true',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Supports multiple currencies. Tax settings configurable per product or globally. Digital products stored in runtime/downloads.',
                ],
            ],

            'invoicing' => [
                'title' => 'Invoicing & Billing',
                'icon' => '📄',
                'category' => 'Business',
                'adminUrl' => ['/admin/invoices/index'],
                'tagline' => 'Professional invoices and subscription management',
                'description' => 'Generate invoices from orders or standalone. Supports partial payments, PDF generation, and email delivery. Integrated subscription billing with trial periods and automatic renewal.',
                'designNotes' => [
                    'Invoice view should be clean and printable',
                    'Payment status clearly visible',
                    'Overdue invoices highlighted',
                    'Subscription status with next billing date',
                    'Easy payment recording interface',
                ],
                'marketingPoints' => [
                    'Create invoices from shop orders',
                    'Standalone invoice creation',
                    'PDF invoice generation',
                    'Partial payment tracking',
                    'Automatic overdue detection',
                    'Recurring subscriptions',
                    'Trial period support',
                    'Stripe subscription integration',
                ],
                'techNote' => 'InvoiceHelper for invoice operations. Invoice workflow: draft → sent → viewed → paid. Subscription workflow: trialing → active → past_due → canceled. Links to PaymentHelper for transactions.',
                'helpers' => ['InvoiceHelper'],
                'models' => ['Invoice', 'InvoiceItem', 'InvoicePayment', 'Subscription'],
                'tables' => ['invoice', 'invoice_item', 'invoice_payment', 'subscription'],
                'config' => [
                    'paramsPath' => 'invoicing',
                    'paramsExample' => [
                        "['features']['invoicing']" => 'true',
                        "['invoicing']['numberPrefix']" => '\'INV\'',
                        "['invoicing']['dueDays']" => '30',
                        "['invoicing']['currency']" => '\'EUR\'',
                        "['invoicing']['pdf']['enabled']" => 'true',
                        "['invoicing']['subscriptions']['trialDays']" => '14',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Configure company details in invoicing.company for invoice headers. PDF generation requires mpdf/mpdf package.',
                ],
            ],

            'booking' => [
                'title' => 'Booking/Appointments',
                'icon' => '📅',
                'category' => 'Business',
                'adminUrl' => ['/admin/bookings/index'],
                'tagline' => 'Service scheduling and appointment management',
                'description' => 'Full booking system for services and appointments. Define bookable services with duration, pricing, and capacity. Set weekly availability schedules with holiday exceptions. Customers can book online with optional payment. Includes check-in system with QR codes and feedback collection.',
                'designNotes' => [
                    'Calendar view for date/time selection',
                    'Clear availability indicators',
                    'Mobile-friendly booking flow',
                    'Confirmation and reminder emails',
                    'Service cards with pricing and duration',
                    'QR code for check-in display',
                ],
                'marketingPoints' => [
                    'Bookable services with flexible pricing',
                    'Weekly recurring schedules',
                    'Holiday and exception management',
                    'Online, physical, or hybrid locations',
                    'Configurable cancellation policies',
                    'Optional upfront payment or deposit',
                    'ICS calendar integration',
                    'QR code-based check-in',
                    'Rescheduling support',
                    'Post-appointment feedback and ratings',
                ],
                'techNote' => 'BookingHelper for booking operations. BookingService defines services with duration and availability. Booking workflow: pending → confirmed → completed. Integrates with PaymentHelper for paid bookings. ICS generation for calendar apps.',
                'helpers' => ['BookingHelper'],
                'models' => ['BookingService', 'BookingAvailability', 'BookingException', 'Booking'],
                'tables' => ['booking_service', 'booking_availability', 'booking_exception', 'booking'],
                'config' => [
                    'paramsPath' => 'booking',
                    'paramsExample' => [
                        "['features']['booking']" => 'true',
                        "['booking']['currency']" => '\'EUR\'',
                        "['booking']['timezone']" => '\'Europe/Ljubljana\'',
                        "['booking']['slotInterval']" => '30',
                        "['booking']['defaults']['duration']" => '60',
                        "['booking']['cancellation']['defaultPolicy']" => '\'flexible\'',
                        "['booking']['notifications']['sendReminders']" => 'true',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Services can link to shop products for unified catalog. Availability schedules support per-service or organization-wide exceptions.',
                ],
            ],

            'crm' => [
                'title' => 'CRM (Customer Relationship Management)',
                'icon' => '👥',
                'category' => 'Business',
                'adminUrl' => ['/admin/crm/contacts/index'],
                'tagline' => 'Manage contacts, activities, and sales pipeline',
                'description' => 'Complete CRM system for managing leads, customers, and sales opportunities. Track contact information, log activities (calls, emails, meetings), and manage deals through a customizable pipeline. Integrates with shop orders to automatically create customer contacts and track lifetime value.',
                'designNotes' => [
                    'Contact list with search and filters',
                    'Contact detail view with activity timeline',
                    'Kanban board for deal pipeline',
                    'Color-coded contact tags',
                    'Lead score indicators',
                    'Activity logging quick actions',
                    'Import/export functionality',
                ],
                'marketingPoints' => [
                    'Lead, customer, partner, vendor management',
                    'Lead scoring for prioritization',
                    'Activity tracking (notes, calls, emails, meetings)',
                    'Deal pipeline with customizable stages',
                    'Weighted deal values and forecasting',
                    'Contact tagging for segmentation',
                    'Lifetime value tracking',
                    'Automatic contact creation from orders',
                    'CSV import and export',
                    'Dashboard analytics',
                ],
                'techNote' => 'CrmHelper for all CRM operations. CrmContact supports multiple types (lead, customer, partner, vendor). CrmDeal pipeline: lead → qualified → proposal → negotiation → won/lost. Auto-integrates with shop orders via CrmHelper::createFromOrder().',
                'helpers' => ['CrmHelper'],
                'models' => ['CrmContact', 'CrmContactTag', 'CrmContactActivity', 'CrmDeal'],
                'tables' => ['crm_contact', 'crm_contact_tag', 'crm_contact_tag_relation', 'crm_contact_activity', 'crm_deal'],
                'config' => [
                    'paramsPath' => 'crm',
                    'paramsExample' => [
                        "['features']['crm']" => 'true',
                        "['crm']['currency']" => '\'EUR\'',
                        "['crm']['contacts']['autoCreateFromOrders']" => 'true',
                        "['crm']['contacts']['scoring']['enabled']" => 'true',
                        "['crm']['deals']['defaultStage']" => '\'lead\'',
                        "['crm']['integrations']['shop']['enabled']" => 'true',
                        "['crm']['display']['pipelineView']" => '\'board\'',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Integrates with Shop for automatic contact creation. Lead scoring is configurable. Pipeline stages can be customized in params.php.',
                ],
            ],

            'community' => [
                'title' => 'Community System',
                'icon' => '💬',
                'category' => 'Business',
                'adminUrl' => ['/admin/communities/index'],
                'tagline' => 'Discussion forums and private messaging within organizations',
                'description' => 'Create communities for discussions, file sharing, and member messaging within organizations. Supports public, private, and secret communities with configurable features. Members can post discussions, ask questions, run polls, and send private messages.',
                'designNotes' => [
                    'Community list with member counts',
                    'Discussion thread view with replies',
                    'Post types: discussion, question, announcement, poll',
                    'Member directory with roles',
                    'Private messaging inbox',
                    'Like/reaction buttons on posts',
                    'Pin and lock post controls for moderators',
                ],
                'marketingPoints' => [
                    'Public, private, or secret communities',
                    'Configurable features per community',
                    'Discussion threads with replies',
                    'Questions, announcements, polls',
                    'Member roles: owner, admin, moderator, member',
                    'Private messaging between members',
                    'Like and reaction system',
                    'Moderation tools (pin, lock, hide, ban)',
                    'File attachments on posts',
                ],
                'techNote' => 'CommunityHelper for all community operations. Community types: public (visible to all), private (visible but requires join), secret (invite only). Membership requires approval based on join_policy setting.',
                'helpers' => ['CommunityHelper'],
                'models' => ['Community', 'CommunityMember', 'CommunityPost', 'CommunityMessage'],
                'tables' => ['community', 'community_member', 'community_post', 'community_post_like', 'community_message'],
                'config' => [
                    'paramsPath' => 'community',
                    'paramsExample' => [
                        "['features']['community']" => 'true',
                        "['community']['defaultType']" => '\'public\'',
                        "['community']['defaultJoinPolicy']" => '\'open\'',
                        "['community']['defaultFeatures']['messaging']" => 'true',
                        "['community']['posts']['enableMarkdown']" => 'true',
                        "['community']['moderation']['requireApproval']" => 'false',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Communities belong to organizations. Features (discussions, files, events, messaging, polls) are configurable per community.',
                ],
            ],

            'affiliates' => [
                'title' => 'Affiliate/Referral System',
                'icon' => '🔗',
                'category' => 'Business',
                'adminUrl' => ['/admin/affiliates/index'],
                'tagline' => 'Referral tracking with commissions and payouts',
                'description' => 'Complete affiliate program for referral marketing. Users can become affiliates with unique referral codes/links. Track clicks, conversions, and automatically calculate commissions on shop orders or subscriptions. Manage commission approvals and process payouts.',
                'designNotes' => [
                    'Affiliate dashboard with stats',
                    'Referral link/code display',
                    'Click and conversion charts',
                    'Commission history table',
                    'Payout request form',
                    'Admin affiliate management',
                    'Commission approval workflow',
                    'Payout processing interface',
                ],
                'marketingPoints' => [
                    'Unique referral codes and links',
                    'Cookie-based click tracking',
                    'Configurable attribution window',
                    'Percentage or fixed commissions',
                    'Auto-track shop orders',
                    'Auto-track subscriptions',
                    'Commission approval workflow',
                    'Multiple payout methods',
                    'Affiliate dashboard with stats',
                    'Top affiliates leaderboard',
                ],
                'techNote' => 'AffiliateHelper for tracking and commissions. Call AffiliateHelper::trackVisit() early in request lifecycle (e.g., in Application bootstrap). Call AffiliateHelper::recordConversion() when orders are placed. Cookie stores referral code for attribution window.',
                'helpers' => ['AffiliateHelper'],
                'models' => ['Affiliate', 'AffiliateClick', 'AffiliateCommission', 'AffiliatePayout'],
                'tables' => ['affiliate', 'affiliate_click', 'affiliate_commission', 'affiliate_payout'],
                'config' => [
                    'paramsPath' => 'affiliates',
                    'paramsExample' => [
                        "['features']['affiliates']" => 'true',
                        "['affiliates']['autoApprove']" => 'false',
                        "['affiliates']['defaultCommissionRate']" => '10.00',
                        "['affiliates']['defaultCookieDays']" => '30',
                        "['affiliates']['commissions']['trackOrders']" => 'true',
                        "['affiliates']['payouts']['minimumPayout']" => '50.00',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Integrates with Shop for order tracking. Commission approval can be manual or automatic. Payouts can be scheduled or manual.',
                ],
            ],
            'gallery' => [
                'title' => 'Gallery System',
                'icon' => '🖼️',
                'category' => 'Content',
                'adminUrl' => ['/admin/gallery/index'],
                'tagline' => 'Image and video galleries with lightbox and multiple layouts',
                'description' => 'Complete gallery management system for images and videos. Supports multiple layout modes (grid, masonry, carousel, lightbox), YouTube/Vimeo embedding, optional albums, lazy loading, and GLightbox integration. Perfect for portfolios, photo albums, and media showcases.',
                'designNotes' => [
                    'Image aspect ratios matter - offer options (1:1, 4:3, 16:9, auto)',
                    'Lazy loading is essential for performance with large galleries',
                    'Lightbox should support keyboard navigation and touch gestures',
                    'Masonry layouts need proper column balancing on mobile',
                    'Video thumbnails need play icons to set expectations',
                ],
                'marketingPoints' => [
                    '4 layout modes (grid, masonry, carousel, lightbox)',
                    'YouTube & Vimeo video support with thumbnails',
                    'GLightbox with zoom, download, and share',
                    'Album organization with slugs',
                    'Lazy loading for performance',
                    'Responsive with mobile-optimized layouts',
                ],
                'techNote' => 'GalleryWidget accepts images from multiple sources: direct array, File IDs, entity attachments, or gallery albums. GLightbox library handles lightbox functionality. Use GalleryHelper for image normalization and data retrieval.',
                'helpers' => ['GalleryHelper'],
                'models' => ['Gallery', 'GalleryItem', 'File', 'EntityAttachment'],
                'tables' => ['gallery', 'gallery_item', 'file', 'entity_attachment'],
                'config' => [
                    'paramsPath' => 'gallery',
                    'paramsExample' => [
                        "['features']['gallery']" => 'true',
                        "['gallery']['lightbox']['enabled']" => 'true',
                        "['gallery']['lightbox']['loop']" => 'true',
                        "['gallery']['lightbox']['zoomable']" => 'true',
                        "['gallery']['lightbox']['draggable']" => 'true',
                        "['gallery']['lightbox']['slideEffect']" => "'fade'",
                        "['gallery']['showCaptions']" => 'true',
                        "['gallery']['lazyLoad']" => 'true',
                        "['gallery']['showDownload']" => 'false',
                        "['gallery']['animation']['enabled']" => 'true',
                        "['gallery']['animation']['default']" => "'fade-up'",
                    ],
                    'dbSettings' => [
                        ['key' => 'gallery_lightbox_enabled', 'type' => 'boolean', 'description' => 'Enable lightbox globally', 'relation' => 'override'],
                        ['key' => 'gallery_default_layout', 'type' => 'string', 'description' => 'Default gallery layout', 'relation' => 'override'],
                    ],
                ],
            ],
            'pixels' => [
                'title' => 'Marketing Pixels',
                'icon' => '📊',
                'category' => 'Marketing',
                'adminUrl' => ['/admin/pixels/index'],
                'tagline' => 'GDPR-compliant tracking pixels with 13 built-in providers',
                'description' => 'Marketing and analytics pixel management with cookie consent integration. Supports 13 major providers (Facebook Pixel, GA4, GTM, TikTok, LinkedIn, Pinterest, Twitter/X, Snapchat, Klaviyo, Criteo, Bing UET, Reddit) plus custom scripts. Respects GDPR consent categories.',
                'designNotes' => [
                    'Pixels should load after consent is given, not before',
                    'Production-only by default to avoid tracking dev/staging',
                    'Clear admin UI for enable/disable per pixel',
                    'Consent categories: none (essential), analytics, marketing',
                    'Provide testing tools in admin (check pixel firing)',
                ],
                'marketingPoints' => [
                    '13 built-in providers ready to use',
                    'Custom script support for any pixel',
                    'GDPR-compliant with cookie consent',
                    'Production-only mode (configurable)',
                    'Per-pixel consent categories',
                    'Easy enable/disable from admin',
                ],
                'techNote' => 'PixelWidget renders in layout (head and body positions). Pixels load conditionally based on CookieConsentHelper consent. Each pixel has a provider type (built-in or custom) and consent_category (none/analytics/marketing). Custom pixels support head_script and body_script fields.',
                'helpers' => ['PixelHelper', 'CookieConsentHelper'],
                'models' => ['Pixel'],
                'tables' => ['pixel'],
                'config' => [
                    'paramsPath' => 'pixels',
                    'paramsExample' => [
                        "['features']['pixels']" => 'true',
                        "['pixels']['enabled']" => 'true',
                        "['pixels']['respectCookieConsent']" => 'true',
                        "['pixels']['productionOnly']" => 'true',
                    ],
                    'dbSettings' => [
                        ['key' => 'pixels_production_only', 'type' => 'boolean', 'description' => 'Only load pixels in production', 'relation' => 'override'],
                    ],
                    'configNote' => 'Pixel IDs/credentials stored in Pixel model (database). Widget automatically renders in layout. Configure per-pixel settings in admin panel.',
                ],
            ],
            'variables' => [
                'title' => 'Custom Fields (Variables)',
                'icon' => '🔧',
                'category' => 'System',
                'adminUrl' => ['/admin/variables/index'],
                'tagline' => 'Extensible custom fields for any entity with granular permissions',
                'description' => 'Flexible custom field system (Variables) that extends any entity with additional metadata. Supports 14 data types (string, integer, float, boolean, text, JSON, date, datetime, file, color, URL, email, select, multiselect). Includes per-variable view/edit role permissions, validation, encryption, and grouping.',
                'designNotes' => [
                    'Variables shown as separate tab in user settings',
                    'Group related variables together for better UX',
                    'Use appropriate input widgets per data type',
                    'Sensitive variables (SSN, tax ID) should be encrypted',
                    'Select/multiselect need predefined options in JSON config',
                ],
                'marketingPoints' => [
                    '14 data types supported',
                    'Granular role-based permissions per variable',
                    'Apply to any entity (User, Organization, Product, etc.)',
                    'Encryption support for sensitive data',
                    'Custom validation rules (Yii2 validators)',
                    'Grouping and ordering for organization',
                    'Render as form fields automatically',
                ],
                'techNote' => 'Variable model defines field schema. VariableValue stores actual values per entity. VariableHelper::getForEntity() retrieves values. VariableHelper::saveForEntity() persists values. Use VariableHelper::renderInput() to generate form fields. Variables are scoped to entity_type.',
                'helpers' => ['VariableHelper'],
                'models' => ['Variable', 'VariableValue'],
                'tables' => ['variable', 'variable_value'],
                'config' => [
                    'paramsPath' => 'variables',
                    'paramsExample' => [
                        "['features']['variables']" => 'true',
                        "['variables']['enableUserVariables']" => 'true',
                        "['variables']['enableOrganizationVariables']" => 'true',
                    ],
                    'dbSettings' => [],
                    'configNote' => 'Variables configuration is entity-scoped. Create variables via admin panel (/admin/variables). Each variable has entity_type, data_type, and permissions. Values stored in variable_value table.',
                ],
            ],
            'email-tracking' => [
                'title' => 'Email Tracking',
                'icon' => '📧',
                'category' => 'Marketing',
                'adminUrl' => ['/admin/settings/index'],
                'tagline' => 'Track email opens, clicks, and engagement metrics',
                'description' => 'Email tracking system for monitoring email campaign performance. Tracks email opens (1x1 pixel beacon) and link clicks (tracked redirect URLs). Provides engagement analytics per email, campaign, and recipient. Integrates with EmailHelper for automatic tracking injection.',
                'designNotes' => [
                    'Tracking pixels should be 1x1 transparent PNG',
                    'Link tracking should redirect smoothly without delay',
                    'Show open rate, click rate, and unique stats',
                    'Privacy consideration: inform users of tracking',
                    'Respect Do Not Track headers (optional)',
                ],
                'marketingPoints' => [
                    'Track email opens with invisible pixel',
                    'Track link clicks with redirect tracking',
                    'Campaign-level analytics dashboard',
                    'Per-recipient engagement history',
                    'Real-time open/click notifications',
                    'Integration with email campaigns',
                ],
                'techNote' => 'EmailHelper::send() auto-injects tracking pixel and rewrites links. Tracking pixel at /email/track/open/{token}. Click tracking at /email/track/click/{token}. EmailTracking model stores events. Use EmailTrackingHelper for analytics queries.',
                'helpers' => ['EmailTrackingHelper', 'EmailHelper'],
                'models' => ['EmailTracking', 'EmailCampaign'],
                'tables' => ['email_tracking', 'email_campaign'],
                'config' => [
                    'paramsPath' => 'emailTracking',
                    'paramsExample' => [
                        "['features']['emailTracking']" => 'true',
                        "['emailTracking']['trackOpens']" => 'true',
                        "['emailTracking']['trackClicks']" => 'true',
                        "['emailTracking']['respectDoNotTrack']" => 'false',
                    ],
                    'dbSettings' => [
                        ['key' => 'email_tracking_enabled', 'type' => 'boolean', 'description' => 'Enable email tracking', 'relation' => 'override'],
                    ],
                ],
            ],
            'campaigns' => [
                'title' => 'Email Campaigns',
                'icon' => '📨',
                'category' => 'Marketing',
                'adminUrl' => ['/admin/campaigns/index'],
                'tagline' => 'Send targeted email campaigns with templates and scheduling',
                'description' => 'Email marketing campaign system for sending bulk emails to subscribers and users. Supports email templates, audience segmentation, A/B testing, scheduling, and comprehensive analytics. Integrates with subscriber system and email tracking for full campaign lifecycle management.',
                'designNotes' => [
                    'Campaign builder should have drag-drop editor',
                    'Preview emails across devices before sending',
                    'Show estimated send time for large lists',
                    'Pause/resume functionality for long campaigns',
                    'Clear success/failure status per recipient',
                ],
                'marketingPoints' => [
                    'Visual email template builder',
                    'Audience segmentation and targeting',
                    'A/B testing for subject lines and content',
                    'Schedule campaigns for future sending',
                    'Comprehensive analytics (opens, clicks, conversions)',
                    'Integration with subscriber lists',
                    'Queue-based sending for reliability',
                ],
                'techNote' => 'EmailCampaign model defines campaign. EmailCampaignRecipient tracks per-recipient status. Use queue system (yii2-queue) for async sending. CampaignHelper::send() initiates campaign. Template variables support {{name}}, {{email}}, etc. Integrates with EmailTracking for analytics.',
                'helpers' => ['CampaignHelper', 'EmailHelper', 'EmailTrackingHelper'],
                'models' => ['EmailCampaign', 'EmailCampaignRecipient', 'Subscriber'],
                'tables' => ['email_campaign', 'email_campaign_recipient', 'subscriber', 'email_tracking'],
                'config' => [
                    'paramsPath' => 'campaigns',
                    'paramsExample' => [
                        "['features']['campaigns']" => 'true',
                        "['campaigns']['defaultFrom']['email']" => "'noreply@example.com'",
                        "['campaigns']['defaultFrom']['name']" => "'Our Company'",
                        "['campaigns']['batchSize']" => '100',
                        "['campaigns']['throttleDelay']" => '1',
                        "['campaigns']['enableABTesting']" => 'true',
                    ],
                    'dbSettings' => [
                        ['key' => 'campaign_from_email', 'type' => 'string', 'description' => 'Default sender email', 'relation' => 'override'],
                        ['key' => 'campaign_batch_size', 'type' => 'number', 'description' => 'Emails per batch', 'relation' => 'override'],
                    ],
                    'configNote' => 'Email campaigns use background queue for sending. Configure queue component in config/console.php. Templates support variable substitution. Requires email tracking feature for analytics.',
                ],
            ],
        ];
    }

    /**
     * Get the list of all widget demos.
     *
     * @return array
     */
    protected function getWidgetsList()
    {
        return [
            'theme' => [
                'title' => 'Theme Widget',
                'icon' => 'fas fa-palette',
                'category' => 'UI Components',
                'description' => 'A flexible theme switcher widget supporting light, dark, and system-preference modes. Available in multiple display types: floating button, dropdown menu, toggle switch, and segmented control.',
                'widget' => 'ThemeWidget',
                'feature' => 'themeSwitching',
                'featurePage' => 'theme',
                'demos' => [
                    [
                        'title' => 'Floating Button (Default)',
                        'description' => 'Fixed position floating button, typically in the corner of the screen.',
                        'config' => [],
                        'code' => "<?php echo ThemeWidget::widget(); ?>",
                    ],
                    [
                        'title' => 'Dropdown Menu',
                        'description' => 'Bootstrap dropdown menu style, great for headers and navbars.',
                        'config' => ['type' => 'dropdown', 'showLabels' => true],
                        'code' => "<?php echo ThemeWidget::widget([\n    'type' => 'dropdown',\n    'showLabels' => true,\n]); ?>",
                    ],
                    [
                        'title' => 'Toggle Switch',
                        'description' => 'Simple toggle between light and dark modes (no system option).',
                        'config' => ['type' => 'toggle', 'showLabels' => true],
                        'code' => "<?php echo ThemeWidget::widget([\n    'type' => 'toggle',\n    'showLabels' => true,\n]); ?>",
                    ],
                    [
                        'title' => 'Segmented Control',
                        'description' => 'iOS-style segmented control showing all three options.',
                        'config' => ['type' => 'segmented', 'showLabels' => true],
                        'code' => "<?php echo ThemeWidget::widget([\n    'type' => 'segmented',\n    'showLabels' => true,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'type', 'type' => 'string', 'default' => 'floating', 'description' => 'Display type: floating, dropdown, toggle, segmented'],
                    ['name' => 'position', 'type' => 'string', 'default' => 'bottom-right', 'description' => 'Position for floating type: bottom-right, bottom-left, top-right, top-left'],
                    ['name' => 'size', 'type' => 'string', 'default' => 'medium', 'description' => 'Size: small, medium, large'],
                    ['name' => 'shape', 'type' => 'string', 'default' => 'circle', 'description' => 'Shape for floating: circle, square, rounded'],
                    ['name' => 'showLabels', 'type' => 'bool', 'default' => 'true', 'description' => 'Show text labels alongside icons'],
                    ['name' => 'icons', 'type' => 'array', 'default' => "['light' => '☀️', ...]", 'description' => 'Custom icons per theme'],
                    ['name' => 'labels', 'type' => 'array', 'default' => "['light' => 'Light', ...]", 'description' => 'Custom labels per theme'],
                ],
            ],
            'language' => [
                'title' => 'Language Widget',
                'icon' => 'fas fa-globe',
                'category' => 'UI Components',
                'description' => 'A language switcher widget for multi-language sites. Supports dropdown menu, flags-only display, text-only display, and full mode with both flags and names.',
                'widget' => 'LanguageWidget',
                'feature' => 'translations',
                'featurePage' => 'translations',
                'demos' => [
                    [
                        'title' => 'Dropdown with Flags',
                        'description' => 'Standard dropdown showing flag emoji and language name.',
                        'config' => ['type' => 'dropdown', 'layout' => 'flag+name'],
                        'code' => "<?php echo LanguageWidget::widget([\n    'type' => 'dropdown',\n    'layout' => 'flag+name',\n]); ?>",
                    ],
                    [
                        'title' => 'Flags Only',
                        'description' => 'Compact flags-only display.',
                        'config' => ['type' => 'flags', 'layout' => 'flag'],
                        'code' => "<?php echo LanguageWidget::widget([\n    'type' => 'flags',\n    'layout' => 'flag',\n]); ?>",
                    ],
                    [
                        'title' => 'Text with Codes',
                        'description' => 'Text display showing language codes (EN, SL).',
                        'config' => ['type' => 'text', 'layout' => 'code'],
                        'code' => "<?php echo LanguageWidget::widget([\n    'type' => 'text',\n    'layout' => 'code',\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'type', 'type' => 'string', 'default' => 'dropdown', 'description' => 'Display type: dropdown, flags, text, full'],
                    ['name' => 'location', 'type' => 'string', 'default' => 'header', 'description' => 'Context: header, footer, floating'],
                    ['name' => 'layout', 'type' => 'string', 'default' => 'flag', 'description' => 'Layout: flag, name, code, flag+name, flag+code, name+code, flag+name+code'],
                    ['name' => 'size', 'type' => 'string', 'default' => 'medium', 'description' => 'Size: small, medium, large'],
                ],
            ],
            'scroll-to-top' => [
                'title' => 'Scroll To Top Widget',
                'icon' => 'fas fa-arrow-up',
                'category' => 'UI Components',
                'description' => 'A floating button that appears after scrolling and smoothly scrolls to the top of the page when clicked. Configurable position, size, and shape.',
                'widget' => 'ScrollToTopWidget',
                'feature' => 'scrollNavigation',
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Default (Bottom Right)',
                        'description' => 'Standard scroll-to-top button in the bottom-right corner. Scroll down to see it appear.',
                        'config' => [],
                        'code' => "<?php echo ScrollToTopWidget::widget(); ?>",
                        'note' => 'This widget appears only after scrolling down the page.',
                    ],
                    [
                        'title' => 'Large Rounded',
                        'description' => 'Larger button with rounded corners.',
                        'config' => ['size' => 'large', 'shape' => 'rounded'],
                        'code' => "<?php echo ScrollToTopWidget::widget([\n    'size' => 'large',\n    'shape' => 'rounded',\n]); ?>",
                        'note' => 'Preview shown statically. In production, appears on scroll.',
                    ],
                ],
                'options' => [
                    ['name' => 'position', 'type' => 'string', 'default' => 'bottom-right', 'description' => 'Position: bottom-right, bottom-left, top-right, top-left'],
                    ['name' => 'size', 'type' => 'string', 'default' => 'medium', 'description' => 'Size: small, medium, large'],
                    ['name' => 'shape', 'type' => 'string', 'default' => 'circle', 'description' => 'Shape: circle, rounded, square'],
                    ['name' => 'icon', 'type' => 'string', 'default' => 'fas fa-arrow-up', 'description' => 'FontAwesome icon class'],
                    ['name' => 'forceShow', 'type' => 'bool', 'default' => 'false', 'description' => 'Show even if disabled in config'],
                ],
            ],
            'pricing' => [
                'title' => 'Pricing Widget',
                'icon' => 'fas fa-tags',
                'category' => 'Marketing',
                'description' => 'Display pricing plans in beautiful layouts. Supports cards, comparison table, and minimal styles. Perfect for SaaS pricing pages, service offerings, and subscription plans.',
                'widget' => 'PricingWidget',
                'feature' => 'pricing',
                'featurePage' => 'pricing',
                'demos' => [
                    [
                        'title' => 'Cards Layout',
                        'description' => 'Card-based grid layout, ideal for 2-4 pricing plans.',
                        'config' => ['layout' => 'cards'],
                        'code' => "<?php echo PricingWidget::widget([\n    'layout' => 'cards',\n]); ?>",
                    ],
                    [
                        'title' => 'Comparison Table',
                        'description' => 'Feature comparison table showing all plans side by side.',
                        'config' => ['layout' => 'table'],
                        'code' => "<?php echo PricingWidget::widget([\n    'layout' => 'table',\n]); ?>",
                    ],
                    [
                        'title' => 'Minimal Layout',
                        'description' => 'Clean, text-focused minimal layout.',
                        'config' => ['layout' => 'minimal'],
                        'code' => "<?php echo PricingWidget::widget([\n    'layout' => 'minimal',\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'layout', 'type' => 'string', 'default' => 'cards', 'description' => 'Layout: cards, table, minimal'],
                    ['name' => 'title', 'type' => 'string', 'default' => 'null', 'description' => 'Optional section title'],
                    ['name' => 'subtitle', 'type' => 'string', 'default' => 'null', 'description' => 'Optional subtitle'],
                    ['name' => 'showBillingToggle', 'type' => 'bool', 'default' => 'false', 'description' => 'Show monthly/yearly toggle'],
                    ['name' => 'plans', 'type' => 'array', 'default' => 'null', 'description' => 'Custom plans array (overrides query)'],
                ],
            ],
            'testimonials' => [
                'title' => 'Testimonial Widget',
                'icon' => 'fas fa-quote-left',
                'category' => 'Marketing',
                'description' => 'Display customer testimonials and reviews. Supports cards, carousel, list, and masonry layouts. Show star ratings, author photos, and company names.',
                'widget' => 'TestimonialWidget',
                'feature' => 'testimonials',
                'featurePage' => 'testimonials',
                'demos' => [
                    [
                        'title' => 'Cards Grid',
                        'description' => 'Responsive card grid with testimonials.',
                        'config' => ['layout' => 'cards', 'limit' => 3, 'showRating' => true],
                        'code' => "<?php echo TestimonialWidget::widget([\n    'layout' => 'cards',\n    'limit' => 3,\n    'showRating' => true,\n]); ?>",
                    ],
                    [
                        'title' => 'Carousel',
                        'description' => 'Bootstrap carousel slider for testimonials.',
                        'config' => ['layout' => 'carousel', 'limit' => 5],
                        'code' => "<?php echo TestimonialWidget::widget([\n    'layout' => 'carousel',\n    'limit' => 5,\n]); ?>",
                    ],
                    [
                        'title' => 'List View',
                        'description' => 'Compact horizontal list layout.',
                        'config' => ['layout' => 'list', 'limit' => 4],
                        'code' => "<?php echo TestimonialWidget::widget([\n    'layout' => 'list',\n    'limit' => 4,\n]); ?>",
                    ],
                    [
                        'title' => 'Masonry',
                        'description' => 'Pinterest-style masonry layout.',
                        'config' => ['layout' => 'masonry', 'columns' => 2],
                        'code' => "<?php echo TestimonialWidget::widget([\n    'layout' => 'masonry',\n    'columns' => 2,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'layout', 'type' => 'string', 'default' => 'cards', 'description' => 'Layout: cards, carousel, list, masonry'],
                    ['name' => 'limit', 'type' => 'int', 'default' => '3', 'description' => 'Number of testimonials to display'],
                    ['name' => 'columns', 'type' => 'int', 'default' => '3', 'description' => 'Grid columns for cards/masonry'],
                    ['name' => 'featured', 'type' => 'bool', 'default' => 'false', 'description' => 'Show only featured testimonials'],
                    ['name' => 'showRating', 'type' => 'bool', 'default' => 'true', 'description' => 'Show star ratings'],
                    ['name' => 'showImage', 'type' => 'bool', 'default' => 'true', 'description' => 'Show author avatar'],
                ],
            ],
            'newsletter' => [
                'title' => 'Newsletter Widget',
                'icon' => 'fas fa-envelope',
                'category' => 'Marketing',
                'description' => 'Newsletter subscription form widget. Supports footer inline, standalone inline, and floating popup styles. Integrated with the subscriber system.',
                'widget' => 'NewsletterWidget',
                'feature' => 'subscriber',
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Footer Style',
                        'description' => 'Compact horizontal form for footer placement.',
                        'config' => ['type' => 'footer'],
                        'code' => "<?php echo NewsletterWidget::widget([\n    'type' => 'footer',\n]); ?>",
                    ],
                    [
                        'title' => 'Inline Form',
                        'description' => 'Full form with title and description for page content.',
                        'config' => ['type' => 'inline', 'showTitle' => true],
                        'code' => "<?php echo NewsletterWidget::widget([\n    'type' => 'inline',\n    'showTitle' => true,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'type', 'type' => 'string', 'default' => 'footer', 'description' => 'Display type: footer, inline, floating'],
                    ['name' => 'showTitle', 'type' => 'bool', 'default' => 'true', 'description' => 'Show title/heading'],
                    ['name' => 'position', 'type' => 'string', 'default' => 'bottom-right', 'description' => 'Position for floating type'],
                    ['name' => 'size', 'type' => 'string', 'default' => 'md', 'description' => 'Size: sm, md, lg'],
                ],
            ],
            'content' => [
                'title' => 'Content Widget',
                'icon' => 'fas fa-newspaper',
                'category' => 'Content Display',
                'description' => 'Display content items (blog posts, news, articles, pages) in various layouts. Filter by type, category, or tag. Supports list, grid, carousel, and card layouts.',
                'widget' => 'ContentWidget',
                'feature' => 'content',
                'featurePage' => 'content',
                'demos' => [
                    [
                        'title' => 'Cards Grid',
                        'description' => 'Blog posts in a card grid layout.',
                        'config' => ['type' => 'blog', 'layout' => 'cards', 'limit' => 3],
                        'code' => "<?php echo ContentWidget::widget([\n    'type' => 'blog',\n    'layout' => 'cards',\n    'limit' => 3,\n]); ?>",
                    ],
                    [
                        'title' => 'List View',
                        'description' => 'Vertical list with thumbnails.',
                        'config' => ['type' => 'news', 'layout' => 'list', 'limit' => 5],
                        'code' => "<?php echo ContentWidget::widget([\n    'type' => 'news',\n    'layout' => 'list',\n    'limit' => 5,\n]); ?>",
                    ],
                    [
                        'title' => 'Carousel',
                        'description' => 'Featured content carousel.',
                        'config' => ['featured' => true, 'layout' => 'carousel', 'limit' => 5],
                        'code' => "<?php echo ContentWidget::widget([\n    'featured' => true,\n    'layout' => 'carousel',\n    'limit' => 5,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'type', 'type' => 'string', 'default' => 'null', 'description' => 'Content type: blog, news, article, page'],
                    ['name' => 'layout', 'type' => 'string', 'default' => 'list', 'description' => 'Layout: list, grid, carousel, cards'],
                    ['name' => 'limit', 'type' => 'int', 'default' => '5', 'description' => 'Number of items to display'],
                    ['name' => 'category', 'type' => 'string|int', 'default' => 'null', 'description' => 'Filter by category slug or ID'],
                    ['name' => 'tag', 'type' => 'string', 'default' => 'null', 'description' => 'Filter by tag slug'],
                    ['name' => 'featured', 'type' => 'bool', 'default' => 'false', 'description' => 'Show only featured content'],
                    ['name' => 'showImage', 'type' => 'bool', 'default' => 'true', 'description' => 'Show featured image'],
                    ['name' => 'showExcerpt', 'type' => 'bool', 'default' => 'true', 'description' => 'Show content excerpt'],
                ],
            ],
            'events' => [
                'title' => 'Event Widget',
                'icon' => 'fas fa-calendar-alt',
                'category' => 'Content Display',
                'description' => 'Display events in various layouts. Filter by featured, online, upcoming, or past events. Supports list, grid, cards, compact, and calendar layouts.',
                'widget' => 'EventWidget',
                'feature' => 'events',
                'featurePage' => 'events',
                'demos' => [
                    [
                        'title' => 'Upcoming Events Cards',
                        'description' => 'Upcoming events in a card layout.',
                        'config' => ['layout' => 'cards', 'limit' => 3],
                        'code' => "<?php echo EventWidget::widget([\n    'layout' => 'cards',\n    'limit' => 3,\n]); ?>",
                    ],
                    [
                        'title' => 'Featured Events',
                        'description' => 'Featured events in grid layout.',
                        'config' => ['featured' => true, 'layout' => 'grid', 'limit' => 4],
                        'code' => "<?php echo EventWidget::widget([\n    'featured' => true,\n    'layout' => 'grid',\n    'limit' => 4,\n]); ?>",
                    ],
                    [
                        'title' => 'Compact List',
                        'description' => 'Minimal info compact list.',
                        'config' => ['layout' => 'compact', 'limit' => 5],
                        'code' => "<?php echo EventWidget::widget([\n    'layout' => 'compact',\n    'limit' => 5,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'layout', 'type' => 'string', 'default' => 'list', 'description' => 'Layout: list, grid, cards, compact, calendar'],
                    ['name' => 'limit', 'type' => 'int', 'default' => '5', 'description' => 'Number of events to display'],
                    ['name' => 'featured', 'type' => 'bool', 'default' => 'false', 'description' => 'Show only featured events'],
                    ['name' => 'online', 'type' => 'bool', 'default' => 'false', 'description' => 'Show only online events'],
                    ['name' => 'past', 'type' => 'bool', 'default' => 'false', 'description' => 'Show past events instead of upcoming'],
                    ['name' => 'showImage', 'type' => 'bool', 'default' => 'true', 'description' => 'Show event image'],
                    ['name' => 'showPrices', 'type' => 'bool', 'default' => 'true', 'description' => 'Show ticket prices'],
                ],
            ],
            'attachments' => [
                'title' => 'Attachments Widget',
                'icon' => 'fas fa-paperclip',
                'category' => 'Content Display',
                'description' => 'Display file attachments for any entity (content, events, products). Supports list and grid layouts with download counts and file type grouping.',
                'widget' => 'AttachmentsWidget',
                'feature' => null,
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'List Layout',
                        'description' => 'Vertical list with file details.',
                        'config' => ['entityType' => 'Content', 'entityId' => 1, 'layout' => 'list'],
                        'code' => "<?php echo AttachmentsWidget::widget([\n    'entityType' => 'Content',\n    'entityId' => \$model->id,\n    'layout' => 'list',\n]); ?>",
                        'note' => 'Requires an entity with attachments. Shows empty state if none.',
                    ],
                    [
                        'title' => 'Grid with Grouping',
                        'description' => 'Grid layout grouped by file type.',
                        'config' => ['entityType' => 'Content', 'entityId' => 1, 'layout' => 'grid', 'groupByType' => true],
                        'code' => "<?php echo AttachmentsWidget::widget([\n    'entityType' => 'Content',\n    'entityId' => \$model->id,\n    'layout' => 'grid',\n    'groupByType' => true,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'entityType', 'type' => 'string', 'default' => 'required', 'description' => 'Entity class: Content, ContentEvent, Product'],
                    ['name' => 'entityId', 'type' => 'int', 'default' => 'required', 'description' => 'Entity ID'],
                    ['name' => 'layout', 'type' => 'string', 'default' => 'list', 'description' => 'Layout: list, grid'],
                    ['name' => 'showDownloadCount', 'type' => 'bool', 'default' => 'true', 'description' => 'Show download statistics'],
                    ['name' => 'groupByType', 'type' => 'bool', 'default' => 'false', 'description' => 'Group files by type (images, docs, etc.)'],
                ],
            ],
            'section-navigation' => [
                'title' => 'Section Navigation Widget',
                'icon' => 'fas fa-ellipsis-v',
                'category' => 'Navigation',
                'description' => 'Fixed navigation dots and arrows for navigating between page sections. Perfect for long-form landing pages. Sections must have data-section attribute.',
                'widget' => 'SectionNavigationWidget',
                'feature' => 'scrollNavigation',
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Dots with Arrows',
                        'description' => 'Dot indicators with up/down navigation arrows.',
                        'config' => ['showDots' => true, 'showArrows' => true, 'position' => 'right'],
                        'code' => "<?php echo SectionNavigationWidget::widget([\n    'showDots' => true,\n    'showArrows' => true,\n    'position' => 'right',\n]); ?>",
                        'note' => 'Add data-section="Name" to your page sections.',
                    ],
                    [
                        'title' => 'Dots with Labels',
                        'description' => 'Show section labels on hover.',
                        'config' => ['showDots' => true, 'showLabels' => true, 'showArrows' => false],
                        'code' => "<?php echo SectionNavigationWidget::widget([\n    'showDots' => true,\n    'showLabels' => true,\n    'showArrows' => false,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'position', 'type' => 'string', 'default' => 'right', 'description' => 'Position: left, right, none'],
                    ['name' => 'showDots', 'type' => 'bool', 'default' => 'true', 'description' => 'Show dot indicators'],
                    ['name' => 'showArrows', 'type' => 'bool', 'default' => 'true', 'description' => 'Show up/down arrows'],
                    ['name' => 'showLabels', 'type' => 'bool', 'default' => 'false', 'description' => 'Show section names'],
                    ['name' => 'size', 'type' => 'string', 'default' => 'medium', 'description' => 'Size: small, medium, large'],
                ],
            ],
            'notifications' => [
                'title' => 'Notification Bell Widget',
                'icon' => 'fas fa-bell',
                'category' => 'Notifications',
                'description' => 'Header notification bell icon with unread count badge and dropdown menu. Shows recent notifications with links to notification center.',
                'widget' => 'NotificationBellWidget',
                'feature' => 'notifications',
                'featurePage' => 'notifications',
                'demos' => [
                    [
                        'title' => 'Header Bell',
                        'description' => 'Notification bell as it appears in the header.',
                        'config' => [],
                        'code' => "<?php echo NotificationBellWidget::widget(); ?>",
                        'note' => 'Requires authenticated user. Shows unread count badge.',
                    ],
                ],
                'options' => [
                    ['name' => 'maxInDropdown', 'type' => 'int', 'default' => '5', 'description' => 'Max notifications in dropdown'],
                    ['name' => 'headerStyle', 'type' => 'bool', 'default' => 'false', 'description' => 'Use header dropdown styling'],
                ],
            ],
            'cookie-consent' => [
                'title' => 'Cookie Consent Widget',
                'icon' => 'fas fa-cookie-bite',
                'category' => 'Notifications',
                'description' => 'GDPR-compliant cookie consent banner. Supports bar, box, and floating positions. Allows users to accept all, decline, or customize cookie preferences.',
                'widget' => 'CookieConsentWidget',
                'feature' => 'cookieConsent',
                'featurePage' => 'cookie-consent',
                'demos' => [
                    [
                        'title' => 'Bottom Bar',
                        'description' => 'Full-width bar at the bottom of the page.',
                        'config' => ['position' => 'bottom', 'layout' => 'bar'],
                        'code' => "<?php echo CookieConsentWidget::widget([\n    'position' => 'bottom',\n    'layout' => 'bar',\n]); ?>",
                        'note' => 'Widget appears only if consent not yet given.',
                    ],
                    [
                        'title' => 'Top Bar',
                        'description' => 'Fixed bar at the top of the page.',
                        'config' => ['position' => 'top', 'layout' => 'bar'],
                        'code' => "<?php echo CookieConsentWidget::widget([\n    'position' => 'top',\n    'layout' => 'bar',\n]); ?>",
                    ],
                    [
                        'title' => 'Floating Box',
                        'description' => 'Floating consent box in the corner.',
                        'config' => ['position' => 'floating', 'layout' => 'box'],
                        'code' => "<?php echo CookieConsentWidget::widget([\n    'position' => 'floating',\n    'layout' => 'box',\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'position', 'type' => 'string', 'default' => 'bottom', 'description' => 'Position: bottom, top, floating'],
                    ['name' => 'layout', 'type' => 'string', 'default' => 'bar', 'description' => 'Layout: bar, box'],
                ],
            ],
            'canvas-animations' => [
                'title' => 'Canvas Animations Widget',
                'icon' => 'fas fa-magic',
                'category' => 'Visual Effects',
                'description' => 'Beautiful background animations using Three.js WebGL. Supports particles, waves, cubes, stars, geometric, and network animations. Theme-aware with per-page configuration.',
                'widget' => 'CanvasAnimationsWidget',
                'feature' => 'backgroundAnimations',
                'featurePage' => 'animations',
                'demos' => [
                    [
                        'title' => 'Default Animation',
                        'description' => 'Uses the configured animation for the current page.',
                        'config' => [],
                        'code' => "<?php echo CanvasAnimationsWidget::widget(); ?>",
                        'note' => 'Animation type depends on page configuration in params.php.',
                    ],
                ],
                'options' => [
                    ['name' => 'route', 'type' => 'string', 'default' => 'auto', 'description' => 'Override current route for config lookup'],
                    ['name' => 'config', 'type' => 'array', 'default' => 'null', 'description' => 'Override configuration entirely'],
                    ['name' => 'canvasId', 'type' => 'string', 'default' => 'canvas-animation', 'description' => 'Custom canvas element ID'],
                ],
            ],
            'seat-map' => [
                'title' => 'Seat Map Widget',
                'icon' => 'fas fa-chair',
                'category' => 'Interactive',
                'description' => 'Interactive seat selection grid for events with assigned seating. Shows seat availability, categories with colors, and accessibility indicators.',
                'widget' => 'SeatMapWidget',
                'feature' => 'events',
                'featurePage' => 'events',
                'demos' => [
                    [
                        'title' => 'Interactive Seat Selection',
                        'description' => 'Grid layout with selectable seats.',
                        'config' => ['event' => 'ContentEvent model', 'inputName' => 'seat_id'],
                        'code' => "<?php echo SeatMapWidget::widget([\n    'event' => \$event,\n    'inputName' => 'seat_id',\n]); ?>",
                        'note' => 'Requires an event with seat layout configured.',
                    ],
                    [
                        'title' => 'Read-Only Display',
                        'description' => 'View-only seat map showing availability.',
                        'config' => ['event' => 'ContentEvent model', 'readOnly' => true],
                        'code' => "<?php echo SeatMapWidget::widget([\n    'event' => \$event,\n    'readOnly' => true,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'event', 'type' => 'ContentEvent', 'default' => 'required', 'description' => 'Event model with seat layout'],
                    ['name' => 'inputName', 'type' => 'string', 'default' => 'seat_id', 'description' => 'Hidden input field name'],
                    ['name' => 'selectedSeatId', 'type' => 'int', 'default' => 'null', 'description' => 'Pre-selected seat ID'],
                    ['name' => 'readOnly', 'type' => 'bool', 'default' => 'false', 'description' => 'Disable seat selection'],
                    ['name' => 'ticket', 'type' => 'ContentEventTicket', 'default' => 'null', 'description' => 'Filter seats by ticket category'],
                ],
            ],
            'gallery' => [
                'title' => 'Gallery Widget',
                'icon' => 'fas fa-images',
                'category' => 'Content Display',
                'description' => 'Display images and videos in beautiful layouts with lightbox support. Supports grid, masonry, carousel, and lightbox-only layouts. Includes lazy loading, aspect ratio control, and video playback.',
                'widget' => 'GalleryWidget',
                'feature' => 'gallery',
                'featurePage' => 'gallery',
                'demos' => [
                    [
                        'title' => 'Grid Layout',
                        'description' => 'Responsive grid with equal-height images.',
                        'config' => [
                            'images' => [
                                'https://picsum.photos/800/600?random=1',
                                'https://picsum.photos/800/600?random=2',
                                'https://picsum.photos/800/600?random=3',
                                'https://picsum.photos/800/600?random=4',
                            ],
                            'layout' => 'grid',
                            'columns' => 4,
                            'lightboxEnabled' => true,
                        ],
                        'code' => "<?php echo GalleryWidget::widget([\n    'images' => ['/img/1.jpg', '/img/2.jpg', '/img/3.jpg'],\n    'layout' => 'grid',\n    'columns' => 4,\n    'lightboxEnabled' => true,\n]); ?>",
                    ],
                    [
                        'title' => 'Masonry Layout',
                        'description' => 'Pinterest-style masonry grid with natural heights.',
                        'config' => [
                            'images' => [
                                'https://picsum.photos/800/600?random=5',
                                'https://picsum.photos/600/800?random=6',
                                'https://picsum.photos/800/800?random=7',
                                'https://picsum.photos/800/600?random=8',
                            ],
                            'layout' => 'masonry',
                            'columns' => 3,
                        ],
                        'code' => "<?php echo GalleryWidget::widget([\n    'images' => [...],\n    'layout' => 'masonry',\n    'columns' => 3,\n]); ?>",
                    ],
                    [
                        'title' => 'Carousel',
                        'description' => 'Bootstrap carousel with automatic slideshow.',
                        'config' => [
                            'images' => [
                                'https://picsum.photos/1200/600?random=9',
                                'https://picsum.photos/1200/600?random=10',
                                'https://picsum.photos/1200/600?random=11',
                            ],
                            'layout' => 'carousel',
                            'autoplay' => true,
                            'interval' => 3000,
                        ],
                        'code' => "<?php echo GalleryWidget::widget([\n    'images' => [...],\n    'layout' => 'carousel',\n    'autoplay' => true,\n]); ?>",
                    ],
                    [
                        'title' => 'Lightbox with Captions',
                        'description' => 'Thumbnail grid with captions and lightbox.',
                        'config' => [
                            'images' => [
                                ['url' => 'https://picsum.photos/800/600?random=12', 'caption' => 'Beautiful landscape'],
                                ['url' => 'https://picsum.photos/800/600?random=13', 'caption' => 'City skyline'],
                                ['url' => 'https://picsum.photos/800/600?random=14', 'caption' => 'Mountain peak'],
                            ],
                            'layout' => 'lightbox',
                            'showCaptions' => true,
                        ],
                        'code' => "<?php echo GalleryWidget::widget([\n    'images' => [\n        ['url' => '/img/1.jpg', 'caption' => 'Caption 1'],\n        ['url' => '/img/2.jpg', 'caption' => 'Caption 2'],\n    ],\n    'layout' => 'lightbox',\n    'showCaptions' => true,\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'images', 'type' => 'array', 'default' => 'null', 'description' => 'Array of image URLs or data arrays'],
                    ['name' => 'fileIds', 'type' => 'array', 'default' => 'null', 'description' => 'Array of File model IDs'],
                    ['name' => 'entityType', 'type' => 'string', 'default' => 'null', 'description' => 'Entity type for EntityAttachment lookup'],
                    ['name' => 'entityId', 'type' => 'int', 'default' => 'null', 'description' => 'Entity ID for attachments'],
                    ['name' => 'gallerySlug', 'type' => 'string', 'default' => 'null', 'description' => 'Gallery album slug'],
                    ['name' => 'layout', 'type' => 'string', 'default' => 'grid', 'description' => 'Layout: grid, masonry, carousel, lightbox'],
                    ['name' => 'columns', 'type' => 'int', 'default' => '4', 'description' => 'Number of columns (2-6)'],
                    ['name' => 'aspectRatio', 'type' => 'string', 'default' => '4:3', 'description' => 'Aspect ratio: 1:1, 4:3, 16:9, 3:2, auto'],
                    ['name' => 'lightboxEnabled', 'type' => 'bool', 'default' => 'true', 'description' => 'Enable lightbox on click'],
                    ['name' => 'showCaptions', 'type' => 'bool', 'default' => 'false', 'description' => 'Show image captions'],
                    ['name' => 'lazyLoad', 'type' => 'bool', 'default' => 'true', 'description' => 'Enable lazy loading'],
                ],
            ],
            'pixel' => [
                'title' => 'Marketing Pixels Widget',
                'icon' => 'fas fa-chart-line',
                'category' => 'Marketing',
                'description' => 'Renders marketing and analytics tracking pixels with GDPR-compliant cookie consent integration. Supports 13 built-in providers (Facebook, GA4, GTM, TikTok, LinkedIn, Pinterest, Twitter, Snapchat, Klaviyo, Criteo, Bing, Reddit) plus custom scripts.',
                'widget' => 'PixelWidget',
                'feature' => 'pixels',
                'featurePage' => 'pixels',
                'demos' => [
                    [
                        'title' => 'Usage Guide',
                        'description' => 'This widget is integrated into the layout and doesn\'t need manual rendering in views.',
                        'config' => null,
                        'code' => "<!-- In views/layouts/main.php -->\n<?php \$this->head() ?>\necho PixelWidget::widget(['position' => 'head']);\n</head>\n\n<body>\n<!-- Before </body> tag -->\necho PixelWidget::widget(['position' => 'body']);\n<?php \$this->endBody() ?>\n</body>",
                        'note' => 'Pixels are managed at /admin/pixels. Widget respects cookie consent categories.',
                    ],
                ],
                'options' => [
                    ['name' => 'position', 'type' => 'string', 'default' => 'head', 'description' => 'Position: head or body'],
                ],
            ],
            'hero-section' => [
                'title' => 'Hero Section Widget',
                'icon' => 'fas fa-star',
                'category' => 'Layout',
                'description' => 'Configurable hero sections for landing pages. Supports badges, titles, subtitles, multiple buttons, background images/colors, full-height sections, and various style variants.',
                'widget' => 'HeroSectionWidget',
                'feature' => null,
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Basic Hero',
                        'description' => 'Simple hero with title, subtitle, and call-to-action button.',
                        'config' => [
                            'title' => 'Welcome to Our Platform',
                            'subtitle' => 'Build amazing applications with our powerful template.',
                            'primaryButton' => ['label' => 'Get Started', 'url' => '#', 'class' => 'btn btn-primary btn-lg'],
                        ],
                        'code' => "<?php echo HeroSectionWidget::widget([\n    'title' => 'Welcome to Our Platform',\n    'subtitle' => 'Build amazing applications with our powerful template.',\n    'primaryButton' => ['label' => 'Get Started', 'url' => ['#']],\n]); ?>",
                    ],
                    [
                        'title' => 'Hero with Badge & Two Buttons',
                        'description' => 'Hero with badge, primary, and secondary buttons.',
                        'config' => [
                            'badge' => 'New Release',
                            'title' => 'Production-Ready Yii2 Template',
                            'subtitle' => 'Everything you need to build professional web applications.',
                            'primaryButton' => ['label' => 'Explore Features', 'url' => '#'],
                            'secondaryButton' => ['label' => 'View Docs', 'url' => '#'],
                        ],
                        'code' => "<?php echo HeroSectionWidget::widget([\n    'badge' => 'New Release',\n    'title' => 'Production-Ready Yii2 Template',\n    'subtitle' => 'Everything you need to build professional web applications.',\n    'primaryButton' => ['label' => 'Explore Features', 'url' => ['#']],\n    'secondaryButton' => ['label' => 'View Docs', 'url' => ['#']],\n]); ?>",
                    ],
                    [
                        'title' => 'Dark Variant',
                        'description' => 'Hero with dark background variant.',
                        'config' => [
                            'title' => 'Dark Mode Hero',
                            'subtitle' => 'Beautiful dark theme styling.',
                            'variant' => 'dark',
                            'primaryButton' => ['label' => 'Learn More', 'url' => '#'],
                        ],
                        'code' => "<?php echo HeroSectionWidget::widget([\n    'title' => 'Dark Mode Hero',\n    'variant' => 'dark',\n    'primaryButton' => ['label' => 'Learn More', 'url' => ['#']],\n]); ?>",
                    ],
                    [
                        'title' => 'Full Height with Background Image',
                        'description' => 'Full viewport height hero with background image and overlay.',
                        'config' => [
                            'title' => 'Amazing Product',
                            'subtitle' => 'Transform your workflow today.',
                            'fullHeight' => true,
                            'backgroundImage' => 'https://picsum.photos/1920/1080',
                            'overlay' => true,
                            'overlayOpacity' => 0.5,
                            'primaryButton' => ['label' => 'Get Started', 'url' => '#'],
                        ],
                        'code' => "<?php echo HeroSectionWidget::widget([\n    'title' => 'Amazing Product',\n    'fullHeight' => true,\n    'backgroundImage' => '@web/images/hero-bg.jpg',\n    'overlay' => true,\n    'overlayOpacity' => 0.6,\n    'primaryButton' => ['label' => 'Get Started', 'url' => ['#']],\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'badge', 'type' => 'string', 'default' => 'null', 'description' => 'Badge text above title'],
                    ['name' => 'title', 'type' => 'string', 'default' => "''", 'description' => 'Main title text'],
                    ['name' => 'subtitle', 'type' => 'string', 'default' => 'null', 'description' => 'Subtitle/description text'],
                    ['name' => 'primaryButton', 'type' => 'array', 'default' => 'null', 'description' => 'Primary button config'],
                    ['name' => 'secondaryButton', 'type' => 'array', 'default' => 'null', 'description' => 'Secondary button config'],
                    ['name' => 'variant', 'type' => 'string', 'default' => 'light', 'description' => 'Variant: light, dark, primary, gradient'],
                    ['name' => 'fullHeight', 'type' => 'bool', 'default' => 'false', 'description' => 'Make hero full viewport height'],
                    ['name' => 'backgroundImage', 'type' => 'string', 'default' => 'null', 'description' => 'Background image URL'],
                    ['name' => 'overlay', 'type' => 'bool', 'default' => 'false', 'description' => 'Add dark overlay on background'],
                    ['name' => 'centered', 'type' => 'bool', 'default' => 'true', 'description' => 'Center content horizontally'],
                ],
            ],
            'accordion' => [
                'title' => 'Accordion Widget',
                'icon' => 'fas fa-list-ul',
                'category' => 'Layout',
                'description' => 'Bootstrap 5 accordion component with collapsible sections. Perfect for FAQs, feature lists, and grouped content. Supports flush style, icons, and always-open mode.',
                'widget' => 'AccordionWidget',
                'feature' => null,
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Basic Accordion',
                        'description' => 'Standard accordion with multiple collapsible sections.',
                        'config' => [
                            'items' => [
                                ['title' => 'What is this template?', 'content' => 'This is a production-ready Yii2 application template with authentication, RBAC, multi-language support, and advanced features.', 'expanded' => true],
                                ['title' => 'What features are included?', 'content' => 'Features include user authentication, admin panel, content management, events system, e-commerce, booking, CRM, and much more.'],
                                ['title' => 'How do I get started?', 'content' => 'Clone the repository, run composer install, configure your database, and run the migrations. Check the README for detailed instructions.'],
                            ],
                        ],
                        'code' => "<?php echo AccordionWidget::widget([\n    'items' => [\n        ['title' => 'Section 1', 'content' => 'Content...', 'expanded' => true],\n        ['title' => 'Section 2', 'content' => 'Content...'],\n    ],\n]); ?>",
                    ],
                    [
                        'title' => 'FAQ with Icons',
                        'description' => 'Accordion styled as FAQ with question icons.',
                        'config' => [
                            'items' => [
                                ['title' => 'How do I reset my password?', 'content' => 'Click the "Forgot Password" link on the login page and follow the email instructions.', 'icon' => 'fas fa-question-circle'],
                                ['title' => 'Where can I find my order?', 'content' => 'Navigate to your profile and click on the "Orders" tab to view all your orders.', 'icon' => 'fas fa-question-circle'],
                                ['title' => 'How do I contact support?', 'content' => 'Use the contact form on the Contact Us page or email support@example.com.', 'icon' => 'fas fa-question-circle'],
                            ],
                        ],
                        'code' => "<?php echo AccordionWidget::widget([\n    'items' => [\n        ['title' => 'Question?', 'content' => 'Answer...', 'icon' => 'fas fa-question-circle'],\n    ],\n]); ?>",
                    ],
                    [
                        'title' => 'Flush Style',
                        'description' => 'Borderless accordion with flush style.',
                        'config' => [
                            'flush' => true,
                            'items' => [
                                ['title' => 'Profile Settings', 'content' => 'Manage your profile information and preferences.'],
                                ['title' => 'Account Security', 'content' => 'Change your password and manage security settings.'],
                                ['title' => 'Notifications', 'content' => 'Configure your notification preferences.'],
                            ],
                        ],
                        'code' => "<?php echo AccordionWidget::widget([\n    'flush' => true,\n    'items' => [...],\n]); ?>",
                    ],
                    [
                        'title' => 'Always Open Mode',
                        'description' => 'Multiple sections can be expanded simultaneously.',
                        'config' => [
                            'alwaysOpen' => true,
                            'items' => [
                                ['title' => 'Overview', 'content' => 'General information about the feature.', 'expanded' => true],
                                ['title' => 'Configuration', 'content' => 'How to configure and customize.', 'expanded' => true],
                                ['title' => 'Advanced Usage', 'content' => 'Advanced tips and tricks.'],
                            ],
                        ],
                        'code' => "<?php echo AccordionWidget::widget([\n    'alwaysOpen' => true,\n    'items' => [...],\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'items', 'type' => 'array', 'default' => '[]', 'description' => 'Accordion items (title, content, expanded, icon, etc.)'],
                    ['name' => 'flush', 'type' => 'bool', 'default' => 'false', 'description' => 'Use flush (borderless) style'],
                    ['name' => 'alwaysOpen', 'type' => 'bool', 'default' => 'false', 'description' => 'Allow multiple sections open at once'],
                    ['name' => 'translate', 'type' => 'bool', 'default' => 'true', 'description' => 'Translate titles and content'],
                ],
            ],
            'tabs' => [
                'title' => 'Tabs Widget',
                'icon' => 'fas fa-folder',
                'category' => 'Layout',
                'description' => 'Bootstrap 5 tabs/pills navigation component. Perfect for organizing related content in tabbed interfaces. Supports vertical layout, icons, badges, and justified distribution.',
                'widget' => 'TabsWidget',
                'feature' => null,
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Basic Tabs',
                        'description' => 'Standard horizontal tabs with content panels.',
                        'config' => [
                            'items' => [
                                ['label' => 'Home', 'content' => 'Welcome to the home tab. This is where your main content goes.', 'active' => true],
                                ['label' => 'Profile', 'content' => 'This is the profile tab with user information and settings.'],
                                ['label' => 'Messages', 'content' => 'View and manage your messages here.', 'badge' => 5],
                            ],
                        ],
                        'code' => "<?php echo TabsWidget::widget([\n    'items' => [\n        ['label' => 'Home', 'content' => 'Home content...', 'active' => true],\n        ['label' => 'Profile', 'content' => 'Profile content...'],\n    ],\n]); ?>",
                    ],
                    [
                        'title' => 'Pills Style',
                        'description' => 'Rounded pills navigation style.',
                        'config' => [
                            'type' => 'pills',
                            'items' => [
                                ['label' => 'Overview', 'content' => 'Overview and introduction to the topic.', 'active' => true],
                                ['label' => 'Features', 'content' => 'Detailed list of available features.'],
                                ['label' => 'Pricing', 'content' => 'Pricing plans and options.'],
                            ],
                        ],
                        'code' => "<?php echo TabsWidget::widget([\n    'type' => 'pills',\n    'items' => [...],\n]); ?>",
                    ],
                    [
                        'title' => 'Tabs with Icons & Badges',
                        'description' => 'Tabs with FontAwesome icons and notification badges.',
                        'config' => [
                            'items' => [
                                ['label' => 'Dashboard', 'icon' => 'fas fa-home', 'content' => 'Dashboard overview with statistics and charts.', 'active' => true],
                                ['label' => 'Notifications', 'icon' => 'fas fa-bell', 'content' => 'Your recent notifications.', 'badge' => 3, 'badgeClass' => 'bg-danger'],
                                ['label' => 'Settings', 'icon' => 'fas fa-cog', 'content' => 'Application settings and preferences.'],
                            ],
                        ],
                        'code' => "<?php echo TabsWidget::widget([\n    'items' => [\n        ['label' => 'Dashboard', 'icon' => 'fas fa-home', 'content' => '...', 'active' => true],\n        ['label' => 'Notifications', 'icon' => 'fas fa-bell', 'content' => '...', 'badge' => 3],\n    ],\n]); ?>",
                    ],
                    [
                        'title' => 'Vertical Tabs',
                        'description' => 'Sidebar-style vertical tab navigation.',
                        'config' => [
                            'vertical' => true,
                            'verticalNavSize' => 'col-3',
                            'verticalContentSize' => 'col-9',
                            'items' => [
                                ['label' => 'General', 'content' => 'General settings and preferences.', 'active' => true],
                                ['label' => 'Security', 'content' => 'Password and security options.'],
                                ['label' => 'Privacy', 'content' => 'Privacy and data protection settings.'],
                                ['label' => 'Notifications', 'content' => 'Email and push notification preferences.'],
                            ],
                        ],
                        'code' => "<?php echo TabsWidget::widget([\n    'vertical' => true,\n    'items' => [...],\n]); ?>",
                    ],
                    [
                        'title' => 'Justified Tabs',
                        'description' => 'Tabs that fill the entire width equally.',
                        'config' => [
                            'justified' => true,
                            'items' => [
                                ['label' => 'Tab One', 'content' => 'First tab content.', 'active' => true],
                                ['label' => 'Tab Two', 'content' => 'Second tab content.'],
                                ['label' => 'Tab Three', 'content' => 'Third tab content.'],
                            ],
                        ],
                        'code' => "<?php echo TabsWidget::widget([\n    'justified' => true,\n    'items' => [...],\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'items', 'type' => 'array', 'default' => '[]', 'description' => 'Tab items (label, content, active, icon, badge, etc.)'],
                    ['name' => 'type', 'type' => 'string', 'default' => 'tabs', 'description' => 'Type: tabs, pills, underline'],
                    ['name' => 'vertical', 'type' => 'bool', 'default' => 'false', 'description' => 'Use vertical layout'],
                    ['name' => 'fill', 'type' => 'bool', 'default' => 'false', 'description' => 'Fill the width proportionally'],
                    ['name' => 'justified', 'type' => 'bool', 'default' => 'false', 'description' => 'Justify tabs to full width equally'],
                    ['name' => 'translate', 'type' => 'bool', 'default' => 'true', 'description' => 'Translate labels'],
                ],
            ],
            'share-buttons' => [
                'title' => 'Share Buttons Widget',
                'icon' => 'fas fa-share-alt',
                'category' => 'Marketing',
                'description' => 'Social sharing buttons for content. Supports 8 platforms (Facebook, Twitter, LinkedIn, Pinterest, WhatsApp, Telegram, Reddit, Email) plus copy link. Configurable layouts, native brand colors, and popup windows.',
                'widget' => 'ShareButtonsWidget',
                'feature' => null,
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Default Share Buttons',
                        'description' => 'Standard horizontal layout with labels.',
                        'config' => [
                            'url' => 'https://example.com',
                            'title' => 'Check out this awesome page!',
                            'platforms' => ['facebook', 'twitter', 'linkedin', 'whatsapp'],
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo ShareButtonsWidget::widget([\n    'url' => Yii::\$app->request->absoluteUrl,\n    'title' => \$model->title,\n]); ?>",
                    ],
                    [
                        'title' => 'Icon-Only Buttons',
                        'description' => 'Compact icon-only display.',
                        'config' => [
                            'url' => 'https://example.com',
                            'title' => 'Share this',
                            'platforms' => ['facebook', 'twitter', 'linkedin', 'pinterest', 'whatsapp'],
                            'showLabels' => false,
                            'size' => 'lg',
                        ],
                        'code' => "<?php echo ShareButtonsWidget::widget([\n    'showLabels' => false,\n    'size' => 'lg',\n]); ?>",
                    ],
                    [
                        'title' => 'Brand Colors',
                        'description' => 'Buttons with native platform brand colors.',
                        'config' => [
                            'url' => 'https://example.com',
                            'title' => 'Share this article',
                            'platforms' => ['facebook', 'twitter', 'linkedin', 'reddit'],
                            'useNativeColors' => true,
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo ShareButtonsWidget::widget([\n    'useNativeColors' => true,\n]); ?>",
                    ],
                    [
                        'title' => 'With Copy Link',
                        'description' => 'Include a copy-to-clipboard button.',
                        'config' => [
                            'url' => 'https://example.com/article/123',
                            'title' => 'Amazing Article',
                            'platforms' => ['facebook', 'twitter', 'email'],
                            'showCopyLink' => true,
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo ShareButtonsWidget::widget([\n    'showCopyLink' => true,\n    'platforms' => ['facebook', 'twitter', 'email'],\n]); ?>",
                    ],
                    [
                        'title' => 'Vertical Layout',
                        'description' => 'Stacked vertical button layout.',
                        'config' => [
                            'url' => 'https://example.com',
                            'title' => 'Share vertically',
                            'platforms' => ['facebook', 'twitter', 'linkedin'],
                            'layout' => 'vertical',
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo ShareButtonsWidget::widget([\n    'layout' => 'vertical',\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'url', 'type' => 'string', 'default' => 'current page', 'description' => 'URL to share'],
                    ['name' => 'title', 'type' => 'string', 'default' => 'page title', 'description' => 'Title/text to share'],
                    ['name' => 'platforms', 'type' => 'array', 'default' => "['facebook', 'twitter', 'linkedin', 'whatsapp']", 'description' => 'Platforms to show'],
                    ['name' => 'showLabels', 'type' => 'bool', 'default' => 'true', 'description' => 'Show text labels'],
                    ['name' => 'showCopyLink', 'type' => 'bool', 'default' => 'false', 'description' => 'Include copy link button'],
                    ['name' => 'layout', 'type' => 'string', 'default' => 'horizontal', 'description' => 'Layout: horizontal, vertical'],
                    ['name' => 'size', 'type' => 'string', 'default' => 'md', 'description' => 'Size: sm, md, lg'],
                    ['name' => 'useNativeColors', 'type' => 'bool', 'default' => 'false', 'description' => 'Use platform brand colors'],
                    ['name' => 'usePopup', 'type' => 'bool', 'default' => 'true', 'description' => 'Open in popup windows'],
                ],
            ],
            'countdown' => [
                'title' => 'Countdown Widget',
                'icon' => 'fas fa-clock',
                'category' => 'Interactive',
                'description' => 'JavaScript countdown timer to a target date/time. Supports multiple layouts (default, compact, card, minimal), custom labels, timezone handling, and completion callbacks.',
                'widget' => 'CountdownWidget',
                'feature' => null,
                'featurePage' => null,
                'demos' => [
                    [
                        'title' => 'Default Layout',
                        'description' => 'Standard countdown with all time units.',
                        'config' => [
                            'targetDate' => date('Y-m-d H:i:s', strtotime('+7 days')),
                            'title' => 'Event Starts In',
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo CountdownWidget::widget([\n    'targetDate' => '2025-12-31 23:59:59',\n    'title' => 'Event Starts In',\n]); ?>",
                    ],
                    [
                        'title' => 'Card Layout',
                        'description' => 'Bootstrap card style countdown.',
                        'config' => [
                            'targetDate' => date('Y-m-d H:i:s', strtotime('+3 days')),
                            'layout' => 'card',
                            'title' => 'Sale Ends In',
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo CountdownWidget::widget([\n    'targetDate' => \$saleEndDate,\n    'layout' => 'card',\n    'title' => 'Sale Ends In',\n]); ?>",
                    ],
                    [
                        'title' => 'Compact Format',
                        'description' => 'Inline compact countdown (00:00:00:00).',
                        'config' => [
                            'targetDate' => date('Y-m-d H:i:s', strtotime('+1 day')),
                            'layout' => 'compact',
                            'title' => 'Time Remaining',
                        ],
                        'code' => "<?php echo CountdownWidget::widget([\n    'targetDate' => \$deadline,\n    'layout' => 'compact',\n]); ?>",
                    ],
                    [
                        'title' => 'Minimal Layout',
                        'description' => 'Inline minimal format (00d 00h 00m 00s).',
                        'config' => [
                            'targetDate' => date('Y-m-d H:i:s', strtotime('+5 days')),
                            'layout' => 'minimal',
                            'showSeconds' => true,
                        ],
                        'code' => "<?php echo CountdownWidget::widget([\n    'targetDate' => \$eventDate,\n    'layout' => 'minimal',\n]); ?>",
                    ],
                    [
                        'title' => 'Without Seconds',
                        'description' => 'Countdown showing only days, hours, and minutes.',
                        'config' => [
                            'targetDate' => date('Y-m-d H:i:s', strtotime('+10 days')),
                            'title' => 'Launch Date',
                            'showSeconds' => false,
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo CountdownWidget::widget([\n    'targetDate' => \$launchDate,\n    'showSeconds' => false,\n]); ?>",
                    ],
                    [
                        'title' => 'With Expired Message',
                        'description' => 'Shows custom message when countdown reaches zero.',
                        'config' => [
                            'targetDate' => date('Y-m-d H:i:s', strtotime('+2 days')),
                            'title' => 'Registration Closes In',
                            'expiredMessage' => 'Registration is now closed!',
                            'showLabels' => true,
                        ],
                        'code' => "<?php echo CountdownWidget::widget([\n    'targetDate' => \$deadline,\n    'expiredMessage' => 'Event has started!',\n]); ?>",
                    ],
                ],
                'options' => [
                    ['name' => 'targetDate', 'type' => 'string|DateTime', 'default' => 'required', 'description' => 'Target date/time'],
                    ['name' => 'timezone', 'type' => 'string', 'default' => 'app timezone', 'description' => 'Timezone for target date'],
                    ['name' => 'layout', 'type' => 'string', 'default' => 'default', 'description' => 'Layout: default, compact, card, minimal'],
                    ['name' => 'title', 'type' => 'string', 'default' => 'null', 'description' => 'Title above countdown'],
                    ['name' => 'showLabels', 'type' => 'bool', 'default' => 'true', 'description' => 'Show labels (Days, Hours, etc.)'],
                    ['name' => 'showDays', 'type' => 'bool', 'default' => 'true', 'description' => 'Show days counter'],
                    ['name' => 'showHours', 'type' => 'bool', 'default' => 'true', 'description' => 'Show hours counter'],
                    ['name' => 'showMinutes', 'type' => 'bool', 'default' => 'true', 'description' => 'Show minutes counter'],
                    ['name' => 'showSeconds', 'type' => 'bool', 'default' => 'true', 'description' => 'Show seconds counter'],
                    ['name' => 'expiredMessage', 'type' => 'string', 'default' => 'null', 'description' => 'Message when countdown expires'],
                    ['name' => 'hideOnExpired', 'type' => 'bool', 'default' => 'false', 'description' => 'Hide widget when expired'],
                ],
            ],
        ];
    }

    /**
     * Displays ContentWidget showcase page.
     *
     * @return string
     */
    public function actionContentShowcase()
    {
        return $this->render('content-showcase');
    }
}
