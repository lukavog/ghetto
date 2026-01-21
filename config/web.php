<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
$urls = require __DIR__ . '/urls.php';

$config = [
    'id' => 'basic',
    'basePath' => dirname(__DIR__),
    'bootstrap' => [
        'log',
        'app\components\LanguageBootstrap',
    ],
    // Language is now handled by codemix/yii2-localeurls via urlManager
    // The actual default is loaded from database by LocaleUrlManager
    // This 'en' is just a safe fallback before database is available
    'language' => 'en', // Fallback language (overridden by database default)
    'sourceLanguage' => 'en', // Source language for translations
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => $_ENV['COOKIE_VALIDATION_KEY'] ?? 'GpUZLQh5EAknBcMU-gfKx7ndz2vU3uw5',
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
            'loginUrl' => ['site/login'],
        ],
        'authManager' => [
            'class' => 'yii\rbac\DbManager',
            'cache' => 'cache', // Enable caching for better performance
            'defaultRoles' => ['user'], // Roles assigned to all authenticated users
        ],
        'authClientCollection' => [
            'class' => 'yii\authclient\Collection',
            'clients' => call_user_func(function() use ($params) {
                // Dynamically build OAuth clients from params.php
                if (!($params['features']['oauth'] ?? false)) {
                    return [];
                }

                $clients = [];
                $providers = $params['oauth']['providers'] ?? [];

                foreach ($providers as $name => $providerConfig) {
                    if (!($providerConfig['enabled'] ?? false)) {
                        continue;
                    }

                    // Skip if credentials are missing
                    if (empty($providerConfig['clientId']) || empty($providerConfig['clientSecret'])) {
                        continue;
                    }

                    // Build client configuration
                    $classMap = [
                        'google' => 'yii\authclient\clients\Google',
                        'github' => 'yii\authclient\clients\GitHub',
                        'facebook' => 'yii\authclient\clients\Facebook',
                        'linkedin' => 'yii\authclient\clients\LinkedIn',
                        'twitter' => 'yii\authclient\clients\Twitter',
                    ];

                    $clientClass = $classMap[$name] ?? 'yii\authclient\OAuth2';

                    $clientConfig = [
                        'class' => $clientClass,
                        'clientId' => $providerConfig['clientId'],
                        'clientSecret' => $providerConfig['clientSecret'],
                    ];

                    // Add scopes if specified
                    if (!empty($providerConfig['scopes'])) {
                        $clientConfig['scope'] = implode(' ', $providerConfig['scopes']);
                    }

                    // Add custom endpoints for Discord
                    if ($name === 'discord') {
                        $clientConfig['authUrl'] = 'https://discord.com/api/oauth2/authorize';
                        $clientConfig['tokenUrl'] = 'https://discord.com/api/oauth2/token';
                        $clientConfig['apiBaseUrl'] = 'https://discord.com/api/v10';
                    }

                    $clients[$name] = $clientConfig;
                }

                return $clients;
            }),
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@app/mail',
            // File transport in dev unless MAILER_USE_SMTP=true in .env
            // Set MAILER_USE_SMTP=true to test real email sending in development
            'useFileTransport' => YII_ENV_DEV && !(($_ENV['MAILER_USE_SMTP'] ?? 'false') === 'true'),
            'transport' => [
                'scheme' => 'smtps',
                'host' => $_ENV['SMTP_HOST'] ?? 'smtp.example.com',
                'username' => $_ENV['SMTP_USERNAME'] ?? 'noreply@example.com',
                'password' => $_ENV['SMTP_PASSWORD'] ?? '',
                'port' => (int)($_ENV['SMTP_PORT'] ?? 465),
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'class' => 'app\components\LocaleUrlManager',
            // Languages are loaded dynamically from database by LocaleUrlManager
            'enableDefaultLanguageUrlCode' => true, // Always show language in URL (/en/about, /sl/about)
            'enablePrettyUrl' => true,
            'showScriptName' => true,
            'rules' => $urls, // Loaded from config/urls.php
        ],
    ],
    // Application-level behaviors
    'as maintenance' => [
        'class' => 'app\components\MaintenanceFilter',
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
