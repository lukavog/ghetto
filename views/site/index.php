<?php

/** @var yii\web\View $this */

use app\helpers\ConfigHelper;
use app\helpers\SeoHelper;
use yii\helpers\Html;
use app\helpers\T;

$this->title = T::t(ConfigHelper::getSiteName());
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Build production-ready Yii2 applications with authentication, RBAC, multi-language support, and advanced features out of the box.'));
?>
<?php
echo Html::beginTag('div', ['class' => 'site-index']);

    // Hero Section
    echo Html::beginTag('div', ['class' => 'py-5 text-center', 'data-section' => T::t('Hero')]);
        echo Html::beginTag('div', ['class' => 'container']);
            echo Html::tag('span', T::t('The Ultimate Yii2 Launchpad'), ['class' => 'badge badge-accent mb-3 px-3 py-2']);
            echo Html::tag('h1', T::t('Build Production-Ready Apps at Light Speed'), ['class' => 'display-3 fw-bold mb-4']);
            echo Html::tag('p', T::t('A battle-tested Yii2 template with authentication, RBAC, multi-language support, theme switching, and 12+ production features. Everything you need to launch faster.'), ['class' => 'lead text-muted mb-4 mx-auto', 'style' => 'max-width: 700px;']);
            echo Html::beginTag('div', ['class' => 'd-flex gap-3 justify-content-center flex-wrap']);
                echo Html::a(T::t('Explore Features'), ['/site/feature', 'id' => 'auth'], ['class' => 'btn btn-brand-primary btn-lg px-4']);
                echo Html::a(T::t('View Documentation'), ['/site/about'], ['class' => 'btn btn-outline-secondary btn-lg px-4']);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

    // Stats Bar
    echo Html::beginTag('div', ['class' => 'py-4 border-top border-bottom border-theme', 'data-section' => T::t('Stats')]);
        echo Html::beginTag('div', ['class' => 'container']);
            echo Html::beginTag('div', ['class' => 'row text-center']);
                echo Html::beginTag('div', ['class' => 'col-6 col-md-3 mb-3 mb-md-0']);
                    echo Html::tag('div', '12+', ['class' => 'display-6 fw-bold text-primary-brand']);
                    echo Html::tag('div', T::t('Features'), ['class' => 'text-muted small']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-6 col-md-3 mb-3 mb-md-0']);
                    echo Html::tag('div', '15+', ['class' => 'display-6 fw-bold text-primary-brand']);
                    echo Html::tag('div', T::t('Helpers'), ['class' => 'text-muted small']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-6 col-md-3']);
                    echo Html::tag('div', '12', ['class' => 'display-6 fw-bold text-primary-brand']);
                    echo Html::tag('div', T::t('DB Tables'), ['class' => 'text-muted small']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-6 col-md-3']);
                    echo Html::tag('div', '100%', ['class' => 'display-6 fw-bold text-primary-brand']);
                    echo Html::tag('div', T::t('Configurable'), ['class' => 'text-muted small']);
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

    // Feature Categories
    echo Html::beginTag('div', ['class' => 'py-5', 'id' => 'features', 'data-section' => T::t('Features')]);
        echo Html::beginTag('div', ['class' => 'container']);
            echo Html::tag('h2', T::t('Everything You Need, Nothing You Don\'t'), ['class' => 'text-center mb-2']);
            echo Html::tag('p', T::t('Each feature is toggleable in params.php. Enable what you need, disable what you don\'t.'), ['class' => 'text-center text-muted mb-5']);

            // Security Features
            echo Html::tag('h3', T::t('Security & Authentication'), ['class' => 'h5 text-primary-brand mb-3']);
            echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '🔐', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Authentication & RBAC'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Database-backed role-based access control with superadmin, admin, moderator, and user roles.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'auth'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '🛡️', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Login Security'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Brute-force protection with intelligent lockouts, attempt tracking, and admin override capabilities.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'login-security'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '🔑', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('OAuth Social Login'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('One-click login with Google, GitHub, and more. Link multiple providers to a single account.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'oauth'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

            echo Html::endTag('div');

            // UI/UX Features
            echo Html::tag('h3', T::t('UI/UX & Internationalization'), ['class' => 'h5 text-primary-brand mb-3']);
            echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '🎨', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Theme System'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Light, dark, and system-aware modes with smooth CSS transitions and cookie persistence.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'theme'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '🌐', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Multi-Language'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Database translations with AI-powered auto-translate via Google, OpenAI, Claude, or DeepL.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'translations'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '✨', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Canvas Animations'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Six Three.js WebGL animations with per-page config and theme-aware colors.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'animations'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

            echo Html::endTag('div');

            // System Features
            echo Html::tag('h3', T::t('System & Administration'), ['class' => 'h5 text-primary-brand mb-3']);
            echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '🔔', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Notifications'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('In-app notification system with bell icon widget, unread counts, and admin messaging.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'notifications'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '📁', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('File Manager'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Secure file uploads with validation, user avatars, and admin file browser.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'files'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '📊', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Activity Logs'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Full audit trail with IP tracking, user agents, and before/after comparisons.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'activity-log'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '⚙️', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('System Settings'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Database-driven config with type casting, encryption, and automatic caching.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'settings'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '🚧', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Maintenance Mode'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('One-click site lockdown with custom message, estimated time, and admin bypass.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'maintenance'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body']);
                            echo Html::tag('div', '💬', ['class' => 'display-6 mb-2']);
                            echo Html::tag('h4', T::t('Flash Messages'), ['class' => 'h5']);
                            echo Html::tag('p', T::t('Beautiful user feedback with Bootstrap 5 and Toastr notification styles.'), ['class' => 'text-muted small mb-3']);
                            echo Html::a(T::t('Learn More') . ' &rarr;', ['/site/feature', 'id' => 'flash-messages'], ['class' => 'text-link small text-decoration-none']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');

            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

    // Design Philosophy Section
    echo Html::beginTag('div', ['class' => 'py-5 border-top border-theme', 'data-section' => T::t('Design')]);
        echo Html::beginTag('div', ['class' => 'container']);
            echo Html::beginTag('div', ['class' => 'row align-items-center']);
                echo Html::beginTag('div', ['class' => 'col-lg-6 mb-4 mb-lg-0']);
                    echo Html::tag('span', T::t('For Designers'), ['class' => 'badge badge-accent mb-2']);
                    echo Html::tag('h2', T::t('Built for Design System Integration'), ['class' => 'display-6 mb-3']);
                    echo Html::tag('p', T::t('Every component uses CSS custom properties for easy theming. Design tokens, color variables, and spacing utilities work seamlessly with your Figma or Sketch designs.'), ['class' => 'text-muted mb-4']);
                    echo Html::beginTag('ul', ['class' => 'list-unstyled']);
                        echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . T::t('CSS variables for all colors and spacing'), ['class' => 'mb-2']);
                        echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . T::t('Dark mode with proper contrast ratios'), ['class' => 'mb-2']);
                        echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . T::t('Bootstrap 5 component library'), ['class' => 'mb-2']);
                        echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . T::t('Responsive layouts out of the box'), ['class' => 'mb-2']);
                    echo Html::endTag('ul');
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-lg-6']);
                    echo Html::beginTag('div', ['class' => 'card border-0 bg-dark text-light']);
                        echo Html::beginTag('div', ['class' => 'card-body p-4']);
                            echo Html::tag('code', ':root {', ['class' => 'd-block text-info']);
                            echo Html::tag('code', '  --primary: #0d6efd;', ['class' => 'd-block ps-3']);
                            echo Html::tag('code', '  --bg-color: #ffffff;', ['class' => 'd-block ps-3']);
                            echo Html::tag('code', '  --text-color: #212529;', ['class' => 'd-block ps-3']);
                            echo Html::tag('code', '  --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);', ['class' => 'd-block ps-3']);
                            echo Html::tag('code', '}', ['class' => 'd-block text-info']);
                            echo Html::tag('code', '', ['class' => 'd-block']);
                            echo Html::tag('code', '[data-theme="dark"] {', ['class' => 'd-block text-info']);
                            echo Html::tag('code', '  --bg-color: #1a1a2e;', ['class' => 'd-block ps-3']);
                            echo Html::tag('code', '  --text-color: #f8f9fa;', ['class' => 'd-block ps-3']);
                            echo Html::tag('code', '}', ['class' => 'd-block text-info']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

    // CTA Section
    echo Html::beginTag('div', ['class' => 'py-5 text-center', 'data-section' => T::t('Get Started')]);
        echo Html::beginTag('div', ['class' => 'container']);
            echo Html::tag('h2', T::t('Ready to Launch?'), ['class' => 'display-6 mb-3']);
            echo Html::tag('p', T::t('Get started with Stellar Engine and ship your next project at light speed.'), ['class' => 'text-muted mb-4']);
            echo Html::beginTag('div', ['class' => 'd-flex gap-3 justify-content-center flex-wrap']);
                echo Html::a(T::t('Get Started'), ['/site/contact'], ['class' => 'btn btn-brand-primary btn-lg px-4']);
                echo Html::a(T::t('View on GitHub'), 'https://github.com/lukavog/yii2-basic-template', ['class' => 'btn btn-outline-secondary btn-lg px-4', 'target' => '_blank']);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
?>
