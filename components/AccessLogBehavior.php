<?php

namespace app\components;

use Yii;
use yii\base\Behavior;
use yii\base\Controller;
use yii\web\Application;
use app\helpers\ActivityLogHelper;

/**
 * AccessLogBehavior
 *
 * Logs anonymous visitor page views.
 * Rate-limited to avoid spam (only logs once per session/IP).
 *
 * Usage in config/web.php:
 * ```php
 * 'as accessLog' => [
 *     'class' => AccessLogBehavior::class,
 *     'excludeRoutes' => ['site/error', 'debug/*'], // Optional: routes to exclude
 *     'rateLimit' => 300, // Optional: minimum seconds between logs (default: 5 minutes)
 * ],
 * ```
 */
class AccessLogBehavior extends Behavior
{
    /**
     * @var array Routes to exclude from logging
     */
    public $excludeRoutes = ['site/error', 'debug/*'];

    /**
     * @var int Minimum seconds between logs for same IP (default: 5 minutes)
     */
    public $rateLimit = 300;

    /**
     * {@inheritdoc}
     */
    public function events()
    {
        return [
            Application::EVENT_BEFORE_ACTION => 'beforeAction',
        ];
    }

    /**
     * Before action event - log anonymous visits
     *
     * @param \yii\base\ActionEvent $event
     */
    public function beforeAction($event)
    {
        // Only log if anonymous logging is enabled
        if (!ActivityLogHelper::isAnonymousLoggingEnabled()) {
            return;
        }

        // Only log for guest users
        if (!Yii::$app->user->isGuest) {
            return;
        }

        // Get current route
        $route = $event->action->uniqueId;

        // Check if route should be excluded
        if ($this->shouldExcludeRoute($route)) {
            return;
        }

        // Check rate limit
        if (!$this->checkRateLimit()) {
            return;
        }

        // Log the visit
        ActivityLogHelper::logAnonymousVisit($route);
    }

    /**
     * Check if route should be excluded from logging
     *
     * @param string $route
     * @return bool
     */
    protected function shouldExcludeRoute($route)
    {
        foreach ($this->excludeRoutes as $pattern) {
            // Convert wildcard to regex
            $regex = '/^' . str_replace(['/', '*'], ['\/', '.*'], $pattern) . '$/';
            if (preg_match($regex, $route)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check rate limit (prevent spam logging)
     *
     * @return bool True if logging is allowed, false if rate limit exceeded
     */
    protected function checkRateLimit()
    {
        $ip = Yii::$app->request->userIP;
        $cacheKey = 'access_log_' . md5($ip);

        // Check if already logged recently
        $lastLog = Yii::$app->cache->get($cacheKey);
        if ($lastLog !== false) {
            return false; // Rate limit exceeded
        }

        // Set cache to prevent immediate re-logging
        Yii::$app->cache->set($cacheKey, time(), $this->rateLimit);

        return true;
    }
}
