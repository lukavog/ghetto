<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Documentation');
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Complete documentation for the Stellar Engine Yii2 template'));
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'site-about']);
    echo Html::beginTag('div', ['class' => 'container py-4']);

        // Header
        echo Html::beginTag('div', ['class' => 'text-center mb-5']);
            echo Html::tag('h1', T::t('Documentation'), ['class' => 'display-4 mb-3']);
            echo Html::tag('p', T::t('Everything you need to know to get started with Stellar Engine'), ['class' => 'lead text-muted']);
        echo Html::endTag('div');

        // Quick Start
        echo Html::beginTag('div', ['class' => 'row mb-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-8 mx-auto']);
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4']);
                        echo Html::tag('h2', T::t('Quick Start'), ['class' => 'h4 mb-4']);

                        echo Html::tag('h5', T::t('1. Database Setup'), ['class' => 'h6 text-primary-brand mt-4']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded mb-3']);
                            echo Html::tag('code', 'mysql -u root -p database_name < db/schema.sql', ['class' => 'd-block']);
                        echo Html::endTag('div');
                        echo Html::tag('p', T::t('This creates all 12 tables and inserts default data including the admin user.'), ['class' => 'text-muted small']);

                        echo Html::tag('h5', T::t('2. Configure Environment'), ['class' => 'h6 text-primary-brand mt-4']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded mb-3']);
                            echo Html::tag('code', 'cp .env.example .env', ['class' => 'd-block']);
                            echo Html::tag('code', '# Edit .env with your database credentials', ['class' => 'd-block text-muted']);
                        echo Html::endTag('div');

                        echo Html::tag('h5', T::t('3. Login with Test Users'), ['class' => 'h6 text-primary-brand mt-4']);
                        echo Html::beginTag('div', ['class' => 'alert alert-info mb-0']);
                            echo Html::tag('div', Html::tag('code', 'superadmin / superadmin') . ' - ' . T::t('Full system access'), ['class' => 'mb-1']);
                            echo Html::tag('div', Html::tag('code', 'admin / admin') . ' - ' . T::t('User and content management'), ['class' => 'mb-1']);
                            echo Html::tag('div', Html::tag('code', 'moderator / moderator') . ' - ' . T::t('Content management only'), ['class' => 'mb-1']);
                            echo Html::tag('div', Html::tag('code', 'user / user') . ' - ' . T::t('Basic access'), ['class' => 'mb-0']);
                        echo Html::endTag('div');
                        echo Html::tag('small', T::t('For production: delete test users and create secure accounts!'), ['class' => 'text-danger d-block mt-2']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Architecture
        echo Html::tag('h2', T::t('Architecture Overview'), ['class' => 'h4 text-center mb-4']);
        echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h3', T::t('Configuration'), ['class' => 'h5 mb-3']);
                        echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                            echo Html::tag('li', Html::tag('code', 'config/params.php') . ' - ' . T::t('All feature toggles'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'config/web.php') . ' - ' . T::t('Yii2 configuration'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', '.env') . ' - ' . T::t('Secrets (never commit!)'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'db/schema.sql') . ' - ' . T::t('Database setup'), ['class' => 'mb-2']);
                        echo Html::endTag('ul');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h3', T::t('Helpers'), ['class' => 'h5 mb-3']);
                        echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                            echo Html::tag('li', Html::tag('code', 'T::t()') . ' - ' . T::t('Translation'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'ConfigHelper') . ' - ' . T::t('Settings'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'FlashHelper') . ' - ' . T::t('Messages'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'AdminHelper') . ' - ' . T::t('RBAC checks'), ['class' => 'mb-2']);
                        echo Html::endTag('ul');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h3', T::t('Widgets'), ['class' => 'h5 mb-3']);
                        echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                            echo Html::tag('li', Html::tag('code', 'ThemeWidget') . ' - ' . T::t('Theme switcher'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'LanguageWidget') . ' - ' . T::t('Language picker'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'NotificationWidget') . ' - ' . T::t('Bell icon'), ['class' => 'mb-2']);
                            echo Html::tag('li', Html::tag('code', 'NewsletterWidget') . ' - ' . T::t('Subscribe form'), ['class' => 'mb-2']);
                        echo Html::endTag('ul');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

        // Feature Toggles
        echo Html::tag('h2', T::t('Feature Toggles'), ['class' => 'h4 text-center mb-4']);
        echo Html::beginTag('div', ['class' => 'row mb-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-10 mx-auto']);
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4']);
                        echo Html::tag('p', T::t('Every feature can be toggled in') . ' ' . Html::tag('code', 'config/params.php') . ':', ['class' => 'mb-3']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded']);
                            echo Html::tag('code', "'features' => [", ['class' => 'd-block text-info']);
                            echo Html::tag('code', "    'themeSwitching' => true,      // Light/dark/system", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'rbac' => true,                 // Role-based access", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'translations' => true,         // Multi-language", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'userLogin' => true,            // Auth system", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'notifications' => true,        // In-app alerts", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'fileUpload' => true,           // File manager", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'maintenance' => true,          // Maintenance mode", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    // ... and more", ['class' => 'd-block ps-3 text-muted']);
                            echo Html::tag('code', "],", ['class' => 'd-block text-info']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Database Schema
        echo Html::tag('h2', T::t('Database Schema'), ['class' => 'h4 text-center mb-4']);
        echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

            $tables = [
                ['user', T::t('User accounts and authentication')],
                ['user_oauth', T::t('OAuth provider links')],
                ['auth_item', T::t('RBAC roles and permissions')],
                ['auth_item_child', T::t('Role hierarchy')],
                ['auth_assignment', T::t('User role assignments')],
                ['auth_rule', T::t('RBAC business rules')],
                ['system_setting', T::t('Key-value configuration')],
                ['language', T::t('Available languages')],
                ['translation', T::t('Translation strings')],
                ['notification', T::t('In-app notifications')],
                ['file', T::t('Uploaded files')],
                ['activity_log', T::t('Audit trail')],
            ];

            foreach ($tables as $table) {
                echo Html::beginTag('div', ['class' => 'col-md-4 col-lg-3']);
                    echo Html::beginTag('div', ['class' => 'card h-100 border-0 bg-light']);
                        echo Html::beginTag('div', ['class' => 'card-body py-2 px-3']);
                            echo Html::tag('code', $table[0], ['class' => 'd-block']);
                            echo Html::tag('small', $table[1], ['class' => 'text-muted']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

        echo Html::endTag('div');

        // Code Examples
        echo Html::tag('h2', T::t('Common Patterns'), ['class' => 'h4 text-center mb-4']);
        echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h5', T::t('Translations'), ['class' => 'h6 text-primary-brand']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded']);
                            echo Html::tag('code', "// Simple string", ['class' => 'd-block text-muted']);
                            echo Html::tag('code', "T::t('Welcome');", ['class' => 'd-block']);
                            echo Html::tag('code', "", ['class' => 'd-block']);
                            echo Html::tag('code', "// With placeholder", ['class' => 'd-block text-muted']);
                            echo Html::tag('code', "strtr(T::t('Hello, {name}!'), [", ['class' => 'd-block']);
                            echo Html::tag('code', "    '{name}' => \$user->username", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "]);", ['class' => 'd-block']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h5', T::t('Flash Messages'), ['class' => 'h6 text-primary-brand']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded']);
                            echo Html::tag('code', "FlashHelper::success('Saved!');", ['class' => 'd-block']);
                            echo Html::tag('code', "FlashHelper::error('Failed.');", ['class' => 'd-block']);
                            echo Html::tag('code', "FlashHelper::warning('Careful!');", ['class' => 'd-block']);
                            echo Html::tag('code', "FlashHelper::info('Note.');", ['class' => 'd-block']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h5', T::t('RBAC Checks'), ['class' => 'h6 text-primary-brand']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded']);
                            echo Html::tag('code', "// In controller/view", ['class' => 'd-block text-muted']);
                            echo Html::tag('code', "if (Yii::\$app->user->can('manageUsers')) {", ['class' => 'd-block']);
                            echo Html::tag('code', "    // Show admin controls", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "}", ['class' => 'd-block']);
                            echo Html::tag('code', "", ['class' => 'd-block']);
                            echo Html::tag('code', "// Helper shortcuts", ['class' => 'd-block text-muted']);
                            echo Html::tag('code', "AdminHelper::isSuperadmin();", ['class' => 'd-block']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h5', T::t('Notifications'), ['class' => 'h6 text-primary-brand']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded']);
                            echo Html::tag('code', "NotificationHelper::info(", ['class' => 'd-block']);
                            echo Html::tag('code', "    \$userId,", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'Welcome!',", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'Your account is ready.'", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', ");", ['class' => 'd-block']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

        // Important Rules
        echo Html::tag('h2', T::t('Important Rules'), ['class' => 'h4 text-center mb-4']);
        echo Html::beginTag('div', ['class' => 'row mb-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-8 mx-auto']);
                echo Html::beginTag('div', ['class' => 'alert alert-info border-0 shadow-sm']);
                    echo Html::tag('h5', T::t('HTML Rendering'), ['class' => 'alert-heading h6']);
                    echo Html::tag('p', T::t('Always use Html helpers, never raw HTML:'), ['class' => 'mb-2']);
                    echo Html::beginTag('div', ['class' => 'bg-dark text-light p-2 rounded small']);
                        echo Html::tag('code', "Html::tag('div', 'content', ['class' => 'box']);", ['class' => 'd-block']);
                        echo Html::tag('code', "Html::beginTag('div') / Html::endTag('div');", ['class' => 'd-block']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'alert alert-warning border-0 shadow-sm']);
                    echo Html::tag('h5', T::t('All User Strings'), ['class' => 'alert-heading h6']);
                    echo Html::tag('p', T::t('Wrap every user-facing string with T::t():'), ['class' => 'mb-0']);
                    echo Html::beginTag('div', ['class' => 'bg-dark text-light p-2 rounded small mt-2']);
                        echo Html::tag('code', "throw new NotFoundHttpException(T::t('Page not found.'));", ['class' => 'd-block']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'alert alert-danger border-0 shadow-sm mb-0']);
                    echo Html::tag('h5', T::t('Never Commit Secrets'), ['class' => 'alert-heading h6']);
                    echo Html::tag('p', T::t('Keep .env in .gitignore. Use getenv() for API keys.'), ['class' => 'mb-0']);
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // CTA
        echo Html::beginTag('div', ['class' => 'text-center py-4']);
            echo Html::tag('h3', T::t('Ready to Explore?'), ['class' => 'h5 mb-3']);
            echo Html::a(T::t('Browse All Features'), ['/site/feature', 'id' => 'auth'], ['class' => 'btn btn-brand-primary px-4']);
        echo Html::endTag('div');

    echo Html::endTag('div');
echo Html::endTag('div');
