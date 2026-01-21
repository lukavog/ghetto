<?php

/**
 * Admin Error View
 *
 * @var yii\web\View $this
 * @var string $name Error name (e.g., "Forbidden", "Not Found")
 * @var string $message Error message
 * @var int $code HTTP status code
 * @var string|null $feature Disabled feature name (if applicable)
 * @var Exception|null $exception The exception object (if available)
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = $name;

// Icon mapping based on status code
$icons = [
    400 => 'fas fa-exclamation-circle',
    401 => 'fas fa-user-lock',
    403 => 'fas fa-ban',
    404 => 'fas fa-search',
    500 => 'fas fa-server',
];
$icon = $icons[$code] ?? 'fas fa-exclamation-triangle';

// Color mapping based on status code
$colors = [
    400 => 'warning',
    401 => 'info',
    403 => 'danger',
    404 => 'secondary',
    500 => 'danger',
];
$color = $colors[$code] ?? 'warning';

echo Html::beginTag('div', ['class' => 'admin-error-page']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-6 col-md-8']);

            echo Html::beginTag('div', ['class' => 'card border-' . $color]);

                // Header
                echo Html::beginTag('div', ['class' => 'card-header bg-' . $color . ' text-white text-center py-4']);
                    echo Html::tag('i', '', ['class' => $icon . ' fa-4x mb-3']);
                    echo Html::tag('h1', Html::encode($code), ['class' => 'display-1 fw-bold mb-0']);
                    echo Html::tag('h4', Html::encode($name), ['class' => 'mb-0']);
                echo Html::endTag('div');

                // Body
                echo Html::beginTag('div', ['class' => 'card-body text-center py-4']);

                    echo Html::tag('p', Html::encode($message), ['class' => 'lead mb-4']);

                    // Show feature info if this is a disabled feature error
                    if (!empty($feature)) {
                        echo Html::beginTag('div', ['class' => 'alert alert-warning']);
                            echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                            echo T::t('This feature can be enabled in') . ' ';
                            echo Html::tag('code', 'config/params.php');
                            echo ' ' . T::t('by setting') . ' ';
                            echo Html::tag('code', "features['{$feature}'] = true");
                        echo Html::endTag('div');
                    }

                    // Action buttons
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-center gap-3 mt-4']);

                        // Back button
                        echo Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Go Back'),
                            'javascript:history.back()',
                            ['class' => 'btn btn-outline-secondary']
                        );

                        // Dashboard button
                        echo Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-tachometer-alt me-2']) . T::t('Dashboard'),
                            ['/admin/index'],
                            ['class' => 'btn btn-primary']
                        );

                    echo Html::endTag('div');

                echo Html::endTag('div');

                // Footer with technical info (for debugging)
                if (YII_DEBUG && isset($exception)) {
                    echo Html::beginTag('div', ['class' => 'card-footer bg-light']);
                        echo Html::tag('small', T::t('Debug Info'), ['class' => 'text-muted d-block mb-2']);
                        echo Html::beginTag('div', ['class' => 'font-monospace small']);
                            echo Html::tag('div', 'Exception: ' . get_class($exception));
                            echo Html::tag('div', 'File: ' . $exception->getFile() . ':' . $exception->getLine());
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                }

            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// Custom CSS for the error page
$css = <<<CSS
.admin-error-page {
    padding: 40px 0;
}
.admin-error-page .card {
    box-shadow: var(--shadow-md);
}
.admin-error-page .display-1 {
    font-size: 6rem;
    line-height: 1;
}
CSS;
$this->registerCss($css);
