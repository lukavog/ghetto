<?php

namespace app\actions;

use Yii;
use yii\web\ErrorAction as BaseErrorAction;
use yii\web\HttpException;
use app\helpers\T;

/**
 * ErrorAction - Custom error action with admin panel support
 *
 * This action extends the default Yii2 ErrorAction to provide:
 * - Admin-specific error pages when the error occurs in admin routes
 * - Proper layout selection based on route context
 *
 * Usage in SiteController:
 * ```php
 * public function actions()
 * {
 *     return [
 *         'error' => [
 *             'class' => 'app\actions\ErrorAction',
 *         ],
 *     ];
 * }
 * ```
 */
class ErrorAction extends BaseErrorAction
{
    /**
     * @var string Admin error view file path
     */
    public $adminView = '@app/views/admin/error';

    /**
     * @var string Admin layout to use
     */
    public $adminLayout = 'admin';

    /**
     * @var string Regular error view file path
     */
    public $view = 'error';

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        // Check if this is an admin route error
        if ($this->isAdminRoute()) {
            return $this->renderAdminError();
        }

        // Use default behavior for non-admin routes
        return parent::run();
    }

    /**
     * Check if the error occurred on an admin route
     *
     * @return bool
     */
    protected function isAdminRoute()
    {
        $referrer = Yii::$app->request->referrer;
        $requestedRoute = Yii::$app->requestedRoute ?? '';

        // Check various ways to detect admin context
        // 1. Check the originally requested route (if available in error context)
        if (strpos($requestedRoute, 'admin') === 0) {
            return true;
        }

        // 2. Check referrer URL
        if ($referrer && strpos($referrer, '/admin') !== false) {
            return true;
        }

        // 3. Check the previous URL stored in session or request
        $previousUrl = Yii::$app->request->getPathInfo();
        if (strpos($previousUrl, 'admin') === 0) {
            return true;
        }

        // 4. Check the exception's thrown location if accessible
        $exception = $this->findException();
        if ($exception) {
            $file = $exception->getFile();
            if (strpos($file, 'controllers/admin/') !== false ||
                strpos($file, 'controllers\\admin\\') !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Render admin-specific error page
     *
     * @return string
     */
    protected function renderAdminError()
    {
        $exception = $this->findException();

        if ($exception instanceof HttpException) {
            $code = $exception->statusCode;
        } else {
            $code = 500;
        }

        Yii::$app->response->statusCode = $code;

        $name = $this->getAdminExceptionName($exception);
        $message = $this->getAdminExceptionMessage($exception);

        // Detect feature from exception context
        $feature = $this->detectFeatureFromException($exception);

        // Set admin layout
        $this->controller->layout = $this->adminLayout;

        return $this->controller->render($this->adminView, [
            'name' => $name,
            'message' => $message,
            'code' => $code,
            'feature' => $feature,
            'exception' => YII_DEBUG ? $exception : null,
        ]);
    }

    /**
     * Find the exception that triggered the error
     *
     * @return \Throwable|null
     */
    protected function findException()
    {
        return Yii::$app->errorHandler->exception;
    }

    /**
     * Get human-readable exception name for admin error page
     *
     * @param \Throwable|null $exception
     * @return string
     */
    protected function getAdminExceptionName($exception)
    {
        if ($exception instanceof HttpException) {
            $code = $exception->statusCode;
            $names = [
                400 => T::t('Bad Request'),
                401 => T::t('Unauthorized'),
                403 => T::t('Forbidden'),
                404 => T::t('Not Found'),
                405 => T::t('Method Not Allowed'),
                500 => T::t('Internal Server Error'),
                502 => T::t('Bad Gateway'),
                503 => T::t('Service Unavailable'),
            ];
            return $names[$code] ?? T::t('Error');
        }

        if ($exception) {
            return method_exists($exception, 'getName') ? $exception->getName() : T::t('Error');
        }

        return T::t('Error');
    }

    /**
     * Get exception message for admin error page
     *
     * @param \Throwable|null $exception
     * @return string
     */
    protected function getAdminExceptionMessage($exception)
    {
        if ($exception) {
            if (YII_DEBUG) {
                return $exception->getMessage();
            }

            // In production, show a generic message for 500 errors
            if ($exception instanceof HttpException) {
                return $exception->getMessage() ?: $this->getDefaultMessage($exception->statusCode);
            }

            return T::t('An internal server error occurred.');
        }

        return T::t('The above error occurred while the Web server was processing your request.');
    }

    /**
     * Get default error message for HTTP status code
     *
     * @param int $code
     * @return string
     */
    protected function getDefaultMessage($code)
    {
        $messages = [
            400 => T::t('The request could not be understood by the server.'),
            401 => T::t('You are not authorized to access this page.'),
            403 => T::t('You do not have permission to access this page.'),
            404 => T::t('The requested page could not be found.'),
            405 => T::t('The request method is not allowed.'),
            500 => T::t('An internal server error occurred.'),
            502 => T::t('The server received an invalid response.'),
            503 => T::t('The service is temporarily unavailable.'),
        ];

        return $messages[$code] ?? T::t('An error occurred.');
    }

    /**
     * Detect if the exception is related to a disabled feature
     *
     * @param \Throwable|null $exception
     * @return string|null
     */
    protected function detectFeatureFromException($exception)
    {
        if (!$exception) {
            return null;
        }

        $message = $exception->getMessage();

        // Check if message mentions a disabled feature
        if (strpos($message, 'feature is currently disabled') !== false) {
            // Try to extract feature name from message
            preg_match('/(\w+) feature is currently disabled/', $message, $matches);
            if (!empty($matches[1])) {
                return strtolower($matches[1]);
            }
        }

        return null;
    }
}
