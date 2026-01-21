<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Test Layout');
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Layout wireframe test page'));
$this->params['breadcrumbs'][] = $this->title;
?>
<?php
echo Html::beginTag('div', ['class' => 'site-test']);

    // ==========================================
    // HERO SECTION
    // ==========================================
    echo Html::beginTag('section', ['class' => 'hero-section bg-light py-5']);
        echo Html::beginTag('div', ['class' => 'container']);
            echo Html::beginTag('div', ['class' => 'row align-items-center']);

                // Left Column - Image
                echo Html::beginTag('div', ['class' => 'col-lg-6 mb-4 mb-lg-0']);
                    echo Html::beginTag('div', ['class' => 'hero-image bg-secondary d-flex align-items-center justify-content-center', 'style' => 'height: 300px; border-radius: 8px;']);
                        echo Html::tag('span', T::t('IMAGE'), ['class' => 'text-white fs-4 fw-bold']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                // Right Column - Content
                echo Html::beginTag('div', ['class' => 'col-lg-6']);
                    echo Html::beginTag('div', ['class' => 'hero-content ps-lg-4']);
                        echo Html::tag('h1', T::t('Welcome to Our Platform'), ['class' => 'display-5 fw-bold mb-3']);
                        echo Html::tag('p', T::t('Discover amazing features and powerful tools designed to help you succeed. Our platform provides everything you need to grow your business.'), ['class' => 'lead text-muted mb-4']);
                        echo Html::a(T::t('Get Started'), ['#'], ['class' => 'btn btn-primary btn-lg px-4']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // ==========================================
    // FEATURE GRID
    // ==========================================
    echo Html::beginTag('section', ['class' => 'feature-grid py-5']);
        echo Html::beginTag('div', ['class' => 'container']);

            // Section Title
            echo Html::beginTag('div', ['class' => 'text-center mb-5']);
                echo Html::tag('h2', T::t('Our Features'), ['class' => 'h3 fw-bold']);
            echo Html::endTag('div');

            // Feature Cards Row
            echo Html::beginTag('div', ['class' => 'row g-4']);

                // Feature data
                $features = [
                    [
                        'icon' => 'bi-lightning-charge',
                        'title' => T::t('Fast Performance'),
                        'description' => T::t('Optimized for speed and efficiency, delivering lightning-fast results every time.'),
                    ],
                    [
                        'icon' => 'bi-shield-check',
                        'title' => T::t('Secure & Reliable'),
                        'description' => T::t('Built with security in mind, ensuring your data is always protected and safe.'),
                    ],
                    [
                        'icon' => 'bi-gear',
                        'title' => T::t('Easy Configuration'),
                        'description' => T::t('Simple setup process with intuitive controls and flexible customization options.'),
                    ],
                ];

                foreach ($features as $feature) {
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo Html::beginTag('div', ['class' => 'card h-100 border-0 text-center p-4']);
                            echo Html::beginTag('div', ['class' => 'card-body']);
                                // Icon Box
                                echo Html::beginTag('div', ['class' => 'feature-icon bg-secondary d-inline-flex align-items-center justify-content-center mb-3', 'style' => 'width: 80px; height: 80px; border-radius: 8px;']);
                                    echo Html::tag('i', '', ['class' => $feature['icon'] . ' text-white fs-2']);
                                echo Html::endTag('div');
                                // Title
                                echo Html::tag('h3', $feature['title'], ['class' => 'h5 fw-bold mb-2']);
                                // Description
                                echo Html::tag('p', $feature['description'], ['class' => 'text-muted mb-0']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                }

            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // ==========================================
    // CONTENT SECTION
    // ==========================================
    echo Html::beginTag('section', ['class' => 'content-section bg-light py-5']);
        echo Html::beginTag('div', ['class' => 'container']);
            echo Html::beginTag('div', ['class' => 'row']);

                // Left Column - Sidebar
                echo Html::beginTag('div', ['class' => 'col-lg-4 mb-4 mb-lg-0']);
                    echo Html::beginTag('div', ['class' => 'sidebar bg-secondary d-flex align-items-center justify-content-center', 'style' => 'height: 350px; border-radius: 8px;']);
                        echo Html::tag('span', T::t('SIDEBAR'), ['class' => 'text-white fs-4 fw-bold']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                // Right Column - Content Blocks
                echo Html::beginTag('div', ['class' => 'col-lg-8']);
                    echo Html::beginTag('div', ['class' => 'content-blocks']);

                        // Text Block 1
                        echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm mb-3']);
                            echo Html::beginTag('div', ['class' => 'card-body']);
                                echo Html::tag('h4', T::t('Getting Started Guide'), ['class' => 'h5 fw-bold mb-2']);
                                echo Html::tag('p', T::t('Learn how to set up your account and configure your first project in just a few simple steps.'), ['class' => 'text-muted mb-0']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Text Block 2
                        echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm mb-4']);
                            echo Html::beginTag('div', ['class' => 'card-body']);
                                echo Html::tag('h4', T::t('Advanced Configuration'), ['class' => 'h5 fw-bold mb-2']);
                                echo Html::tag('p', T::t('Dive deeper into the settings and customize every aspect of your experience to match your needs.'), ['class' => 'text-muted mb-0']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Paragraph Lines (simulating text content)
                        echo Html::beginTag('div', ['class' => 'paragraph-lines']);
                            echo Html::tag('div', '', ['class' => 'bg-secondary rounded mb-2', 'style' => 'height: 12px; width: 100%;']);
                            echo Html::tag('div', '', ['class' => 'bg-secondary rounded mb-2', 'style' => 'height: 12px; width: 95%;']);
                            echo Html::tag('div', '', ['class' => 'bg-secondary rounded mb-2', 'style' => 'height: 12px; width: 88%;']);
                            echo Html::tag('div', '', ['class' => 'bg-secondary rounded', 'style' => 'height: 12px; width: 60%;']);
                        echo Html::endTag('div');

                    echo Html::endTag('div');
                echo Html::endTag('div');

            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

echo Html::endTag('div');
?>
