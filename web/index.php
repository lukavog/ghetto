<?php

require __DIR__ . '/../vendor/autoload.php';

// Load environment variables from .env file
$envPath = dirname(__DIR__);
$dotenv = Dotenv\Dotenv::createUnsafeImmutable($envPath);
$dotenv->safeLoad();

// Define environment constants from .env (default to production for safety)
defined('YII_DEBUG') or define('YII_DEBUG', filter_var($_ENV['YII_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN));
defined('YII_ENV') or define('YII_ENV', $_ENV['YII_ENV'] ?? 'prod');

require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/web.php';

(new yii\web\Application($config))->run();
