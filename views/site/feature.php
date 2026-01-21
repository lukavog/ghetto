<?php

/** @var yii\web\View $this */
/** @var array $feature */
/** @var string $featureId */
/** @var array $allFeatures */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = $feature['title'];
SeoHelper::setTitle($this->title);
SeoHelper::setDescription($feature['tagline']);
$this->params['breadcrumbs'][] = ['label' => T::t('Features'), 'url' => ['/site/index', '#' => 'features']];
$this->params['breadcrumbs'][] = $this->title;

// Group features by category for sidebar
$categories = [];
foreach ($allFeatures as $id => $f) {
    $cat = $f['category'];
    if (!isset($categories[$cat])) {
        $categories[$cat] = [];
    }
    $categories[$cat][$id] = $f;
}
?>
<?php
echo Html::beginTag('div', ['class' => 'site-feature']);
    echo Html::beginTag('div', ['class' => 'container py-4']);
        echo Html::beginTag('div', ['class' => 'row']);

            // Sidebar Navigation
            echo Html::beginTag('div', ['class' => 'col-lg-3 mb-4']);
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm sticky-top', 'style' => 'top: 100px;']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h6', T::t('All Features'), ['class' => 'text-uppercase text-muted mb-3 small']);

                        foreach ($categories as $categoryName => $categoryFeatures) {
                            echo Html::tag('div', Html::encode(T::t($categoryName)), ['class' => 'fw-bold small text-primary-brand mb-2 mt-3']);
                            echo Html::beginTag('nav', ['class' => 'nav flex-column']);
                            foreach ($categoryFeatures as $id => $f) {
                                $isActive = ($id === $featureId) ? ' active fw-bold text-primary-brand' : ' text-link';
                                echo Html::a(
                                    $f['icon'] . ' ' . Html::encode(T::t($f['title'])),
                                    ['/site/feature', 'id' => $id],
                                    ['class' => 'nav-link py-1 small' . $isActive]
                                );
                            }
                            echo Html::endTag('nav');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Main Content
            echo Html::beginTag('div', ['class' => 'col-lg-9']);

                // Hero Section
                echo Html::beginTag('div', ['class' => 'mb-5']);
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-start mb-3']);
                        echo Html::beginTag('div', ['class' => 'd-flex align-items-center']);
                            echo Html::tag('span', $feature['icon'], ['class' => 'display-4 me-3']);
                            echo Html::beginTag('div');
                                echo Html::tag('span', Html::encode(T::t($feature['category'])), ['class' => 'badge bg-primary mb-1']);
                                echo Html::tag('h1', Html::encode(T::t($feature['title'])), ['class' => 'display-5 mb-0']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                        if (!empty($feature['adminUrl'])) {
                            echo Html::a(
                                '<i class="fas fa-cog me-2"></i>' . T::t('Admin Settings'),
                                $feature['adminUrl'],
                                ['class' => 'btn btn-primary']
                            );
                        }
                    echo Html::endTag('div');
                    echo Html::tag('p', Html::encode(T::t($feature['tagline'])), ['class' => 'lead text-muted']);
                echo Html::endTag('div');

                // Description Card
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm mb-4']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4']);
                        echo Html::tag('h2', T::t('Overview'), ['class' => 'h4 mb-3']);
                        echo Html::tag('p', Html::encode(T::t($feature['description'])), ['class' => 'mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                // Two Column Layout
                echo Html::beginTag('div', ['class' => 'row g-4 mb-4']);

                    // Design Notes (for designer)
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm h-100']);
                            echo Html::beginTag('div', ['class' => 'card-body p-4']);
                                echo Html::tag('h3', T::t('Design Considerations'), ['class' => 'h5 mb-3 text-accent']);
                                echo Html::tag('p', T::t('UX patterns and visual design notes for this feature:'), ['class' => 'text-muted small mb-3']);
                                echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                                foreach ($feature['designNotes'] as $note) {
                                    echo Html::tag('li', Html::beginTag('span', ['class' => 'text-accent me-2']) . '&bull;' . Html::endTag('span') . Html::encode(T::t($note)), ['class' => 'mb-2']);
                                }
                                echo Html::endTag('ul');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                    // Marketing Points
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm h-100']);
                            echo Html::beginTag('div', ['class' => 'card-body p-4']);
                                echo Html::tag('h3', T::t('Key Benefits'), ['class' => 'h5 mb-3 text-primary-brand']);
                                echo Html::tag('p', T::t('What makes this feature stand out:'), ['class' => 'text-muted small mb-3']);
                                echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                                foreach ($feature['marketingPoints'] as $point) {
                                    echo Html::tag('li', Html::beginTag('span', ['class' => 'text-success me-2']) . '&check;' . Html::endTag('span') . Html::encode(T::t($point)), ['class' => 'mb-2']);
                                }
                                echo Html::endTag('ul');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                echo Html::endTag('div');

                // Technical Note (info alert)
                echo Html::beginTag('div', ['class' => 'alert alert-info border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'd-flex']);
                        echo Html::tag('div', '<i class="fas fa-code me-2"></i>', ['class' => 'flex-shrink-0']);
                        echo Html::beginTag('div');
                            echo Html::tag('strong', T::t('Technical Note'));
                            echo Html::tag('p', Html::encode(T::t($feature['techNote'])), ['class' => 'mb-0 mt-1']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                // Integration Reference
                echo Html::beginTag('div', ['class' => 'row g-4 mb-4']);

                    // Helpers
                    if (!empty($feature['helpers'])) {
                        echo Html::beginTag('div', ['class' => 'col-md-4']);
                            echo Html::beginTag('div', ['class' => 'card border-0 bg-light h-100']);
                                echo Html::beginTag('div', ['class' => 'card-body']);
                                    echo Html::tag('h5', T::t('Helpers'), ['class' => 'h6 text-muted mb-2']);
                                    foreach ($feature['helpers'] as $helper) {
                                        echo Html::tag('code', Html::encode($helper), ['class' => 'd-block mb-1']);
                                    }
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    }

                    // Models
                    if (!empty($feature['models'])) {
                        echo Html::beginTag('div', ['class' => 'col-md-4']);
                            echo Html::beginTag('div', ['class' => 'card border-0 bg-light h-100']);
                                echo Html::beginTag('div', ['class' => 'card-body']);
                                    echo Html::tag('h5', T::t('Models'), ['class' => 'h6 text-muted mb-2']);
                                    foreach ($feature['models'] as $model) {
                                        echo Html::tag('code', Html::encode($model), ['class' => 'd-block mb-1']);
                                    }
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    }

                    // Database Tables
                    if (!empty($feature['tables'])) {
                        echo Html::beginTag('div', ['class' => 'col-md-4']);
                            echo Html::beginTag('div', ['class' => 'card border-0 bg-light h-100']);
                                echo Html::beginTag('div', ['class' => 'card-body']);
                                    echo Html::tag('h5', T::t('Database Tables'), ['class' => 'h6 text-muted mb-2']);
                                    foreach ($feature['tables'] as $table) {
                                        echo Html::tag('code', Html::encode($table), ['class' => 'd-block mb-1']);
                                    }
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    }

                echo Html::endTag('div');

                // Configuration Section
                if (!empty($feature['config'])) {
                    $config = $feature['config'];

                    echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm mb-4']);
                        echo Html::beginTag('div', ['class' => 'card-body p-4']);
                            echo Html::tag('h3', T::t('Configuration'), ['class' => 'h5 mb-4']);

                            // Legend
                            echo Html::beginTag('div', ['class' => 'mb-4 p-3 bg-light rounded']);
                                echo Html::tag('h6', T::t('Config Relationship Legend'), ['class' => 'small text-muted mb-2']);
                                echo Html::beginTag('div', ['class' => 'd-flex flex-wrap gap-3 small']);
                                    echo Html::tag('span', '<span class="text-warning me-1">&#9881;</span> ' . T::t('DB overrides params.php'), ['class' => 'text-muted']);
                                    echo Html::tag('span', '<span class="text-info me-1">&#128279;</span> ' . T::t('DB related setting'), ['class' => 'text-muted']);
                                    echo Html::tag('span', '<span class="text-success me-1">&#128203;</span> ' . T::t('DB stores value only'), ['class' => 'text-muted']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                            // params.php section
                            echo Html::tag('h6', T::t('params.php Configuration'), ['class' => 'text-primary-brand mb-3']);
                            echo Html::tag('p', T::t('Config path:') . ' ' . Html::tag('code', 'params[\'' . Html::encode($config['paramsPath']) . '\']'), ['class' => 'small text-muted mb-2']);

                            if (!empty($config['paramsExample'])) {
                                echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded mb-4']);
                                    foreach ($config['paramsExample'] as $path => $value) {
                                        echo Html::tag('code', Html::encode("params{$path}") . ' => ' . Html::encode($value), ['class' => 'd-block mb-1']);
                                    }
                                echo Html::endTag('div');
                            }

                            // DB Settings Table
                            if (!empty($config['dbSettings'])) {
                                echo Html::tag('h6', T::t('Database Settings (system_setting table)'), ['class' => 'text-primary-brand mb-3']);
                                echo Html::beginTag('div', ['class' => 'table-responsive']);
                                    echo Html::beginTag('table', ['class' => 'table table-sm table-bordered mb-4']);
                                        echo Html::beginTag('thead', ['class' => 'table-light']);
                                            echo Html::beginTag('tr');
                                                echo Html::tag('th', T::t('Key'), ['class' => 'small']);
                                                echo Html::tag('th', T::t('Type'), ['class' => 'small']);
                                                echo Html::tag('th', T::t('Description'), ['class' => 'small']);
                                                echo Html::tag('th', T::t('Relation'), ['class' => 'small text-center', 'style' => 'width: 80px;']);
                                            echo Html::endTag('tr');
                                        echo Html::endTag('thead');
                                        echo Html::beginTag('tbody');
                                            foreach ($config['dbSettings'] as $setting) {
                                                $relationIcon = '';
                                                $relationTitle = '';
                                                switch ($setting['relation']) {
                                                    case 'override':
                                                        $relationIcon = '<span class="text-warning">&#9881;</span>';
                                                        $relationTitle = T::t('Overrides params.php');
                                                        break;
                                                    case 'related':
                                                        $relationIcon = '<span class="text-info">&#128279;</span>';
                                                        $relationTitle = T::t('Related setting');
                                                        break;
                                                    case 'stores':
                                                        $relationIcon = '<span class="text-success">&#128203;</span>';
                                                        $relationTitle = T::t('DB stores only');
                                                        break;
                                                }
                                                echo Html::beginTag('tr');
                                                    echo Html::tag('td', Html::tag('code', Html::encode($setting['key']), ['class' => 'small']));
                                                    echo Html::tag('td', Html::tag('span', Html::encode($setting['type']), ['class' => 'badge bg-secondary']));
                                                    echo Html::tag('td', Html::encode($setting['description']), ['class' => 'small']);
                                                    echo Html::tag('td', $relationIcon, ['class' => 'text-center', 'title' => $relationTitle]);
                                                echo Html::endTag('tr');
                                            }
                                        echo Html::endTag('tbody');
                                    echo Html::endTag('table');
                                echo Html::endTag('div');
                            }

                            // Config Note
                            if (!empty($config['configNote'])) {
                                echo Html::beginTag('div', ['class' => 'alert alert-secondary border-0 mb-0']);
                                    echo Html::tag('strong', '<i class="fas fa-info-circle me-2"></i>' . T::t('Note:') . ' ');
                                    echo Html::encode($config['configNote']);
                                echo Html::endTag('div');
                            }

                        echo Html::endTag('div');
                    echo Html::endTag('div');
                }

                // Navigation
                echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mt-5 pt-4 border-top']);
                    // Previous feature
                    $featureIds = array_keys($allFeatures);
                    $currentIndex = array_search($featureId, $featureIds);
                    $prevId = $currentIndex > 0 ? $featureIds[$currentIndex - 1] : null;
                    $nextId = $currentIndex < count($featureIds) - 1 ? $featureIds[$currentIndex + 1] : null;

                    if ($prevId) {
                        echo Html::a(
                            '<i class="fas fa-arrow-left me-2"></i>' . $allFeatures[$prevId]['icon'] . ' ' . Html::encode($allFeatures[$prevId]['title']),
                            ['/site/feature', 'id' => $prevId],
                            ['class' => 'btn btn-outline-secondary']
                        );
                    } else {
                        echo Html::tag('div');
                    }

                    // Admin Settings button (center)
                    if (!empty($feature['adminUrl'])) {
                        echo Html::a(
                            '<i class="fas fa-cog me-2"></i>' . T::t('Admin Settings'),
                            $feature['adminUrl'],
                            ['class' => 'btn btn-brand-primary']
                        );
                    }

                    if ($nextId) {
                        echo Html::a(
                            Html::encode($allFeatures[$nextId]['title']) . ' ' . $allFeatures[$nextId]['icon'] . ' <i class="fas fa-arrow-right ms-2"></i>',
                            ['/site/feature', 'id' => $nextId],
                            ['class' => 'btn btn-outline-secondary']
                        );
                    } else {
                        echo Html::tag('div');
                    }
                echo Html::endTag('div');

            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');
echo Html::endTag('div');
?>
