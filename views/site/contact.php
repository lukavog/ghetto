<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\ContactForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\captcha\Captcha;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Get Started');
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Start building with Stellar Engine - the ultimate Yii2 template'));
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'site-contact']);
    echo Html::beginTag('div', ['class' => 'container py-4']);

        // Header
        echo Html::beginTag('div', ['class' => 'text-center mb-5']);
            echo Html::tag('h1', T::t('Get Started'), ['class' => 'display-4 mb-3']);
            echo Html::tag('p', T::t('Choose your path to launch with Stellar Engine'), ['class' => 'lead text-muted']);
        echo Html::endTag('div');

        // Quick Start Options
        echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

            // Option 1: Clone & Go
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '🚀', ['class' => 'display-4 mb-3']);
                        echo Html::tag('h3', T::t('Clone & Launch'), ['class' => 'h5 mb-3 text-primary-brand']);
                        echo Html::tag('p', T::t('Get the code and start building immediately. Perfect for developers who want full control.'), ['class' => 'text-muted small mb-3']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-2 rounded text-start small']);
                            echo Html::tag('code', 'git clone [repo-url]', ['class' => 'd-block']);
                            echo Html::tag('code', 'composer install', ['class' => 'd-block']);
                            echo Html::tag('code', 'mysql < db/schema.sql', ['class' => 'd-block']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Option 2: Composer
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '📦', ['class' => 'display-4 mb-3']);
                        echo Html::tag('h3', T::t('Composer Install'), ['class' => 'h5 mb-3 text-primary-brand']);
                        echo Html::tag('p', T::t('Install via Composer for easy dependency management and updates.'), ['class' => 'text-muted small mb-3']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-2 rounded text-start small']);
                            echo Html::tag('code', 'composer create-project \\', ['class' => 'd-block']);
                            echo Html::tag('code', '  stellar-engine/yii2-template \\', ['class' => 'd-block ps-2']);
                            echo Html::tag('code', '  my-project', ['class' => 'd-block ps-2']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Option 3: Docker
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '🐳', ['class' => 'display-4 mb-3']);
                        echo Html::tag('h3', T::t('Docker Ready'), ['class' => 'h5 mb-3 text-primary-brand']);
                        echo Html::tag('p', T::t('Containerized development environment. Works on any machine with Docker.'), ['class' => 'text-muted small mb-3']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-2 rounded text-start small']);
                            echo Html::tag('code', 'docker-compose up -d', ['class' => 'd-block']);
                            echo Html::tag('code', '# Visit localhost:8080', ['class' => 'd-block text-muted']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

        // Requirements
        echo Html::beginTag('div', ['class' => 'row mb-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-8 mx-auto']);
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4']);
                        echo Html::tag('h2', T::t('Requirements'), ['class' => 'h5 mb-4 text-accent']);
                        echo Html::beginTag('div', ['class' => 'row']);
                            echo Html::beginTag('div', ['class' => 'col-md-6']);
                                echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                                    echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . 'PHP >= 7.4.0', ['class' => 'mb-2']);
                                    echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . 'MySQL 5.7+ / MariaDB 10.3+', ['class' => 'mb-2']);
                                    echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . 'Composer', ['class' => 'mb-2']);
                                echo Html::endTag('ul');
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'col-md-6']);
                                echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                                    echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . 'PDO PHP Extension', ['class' => 'mb-2']);
                                    echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . 'Intl PHP Extension', ['class' => 'mb-2']);
                                    echo Html::tag('li', Html::tag('span', '&check;', ['class' => 'text-success me-2']) . 'MBString PHP Extension', ['class' => 'mb-2']);
                                echo Html::endTag('ul');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Contact Form Section
        echo Html::beginTag('div', ['class' => 'row']);
            echo Html::beginTag('div', ['class' => 'col-lg-8 mx-auto']);

                if (Yii::$app->session->hasFlash('contactFormSubmitted')) {
                    echo Html::beginTag('div', ['class' => 'alert alert-success border-0 shadow-sm']);
                        echo Html::tag('h5', T::t('Message Sent!'), ['class' => 'alert-heading']);
                        echo Html::tag('p', T::t('Thank you for reaching out. We\'ll get back to you soon.'), ['class' => 'mb-0']);
                    echo Html::endTag('div');
                } else {
                    echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm']);
                        echo Html::beginTag('div', ['class' => 'card-body p-4']);
                            echo Html::tag('h2', T::t('Have Questions?'), ['class' => 'h5 mb-2 text-primary-brand']);
                            echo Html::tag('p', T::t('Need help getting started or want to discuss a custom implementation? Drop us a message.'), ['class' => 'text-muted mb-4']);

                            $form = ActiveForm::begin(['id' => 'contact-form']);

                            echo Html::beginTag('div', ['class' => 'row']);
                                echo Html::beginTag('div', ['class' => 'col-md-6']);
                                    echo $form->field($model, 'name')->textInput(['autofocus' => true, 'placeholder' => T::t('Your name')])->label(T::t('Name'));
                                echo Html::endTag('div');
                                echo Html::beginTag('div', ['class' => 'col-md-6']);
                                    echo $form->field($model, 'email')->textInput(['placeholder' => T::t('your@email.com')])->label(T::t('Email'));
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                            echo $form->field($model, 'subject')->textInput(['placeholder' => T::t('What\'s this about?')])->label(T::t('Subject'));
                            echo $form->field($model, 'body')->textarea(['rows' => 5, 'placeholder' => T::t('Tell us about your project or question...')])->label(T::t('Message'));
                            echo $form->field($model, 'verifyCode')->widget(Captcha::class, [
                                'template' => '<div class="row align-items-center"><div class="col-auto">{image}</div><div class="col">{input}</div></div>',
                            ])->label(T::t('Verification'));

                            echo Html::beginTag('div', ['class' => 'form-group mt-4']);
                                echo Html::submitButton(T::t('Send Message'), ['class' => 'btn btn-brand-primary btn-lg', 'name' => 'contact-button']);
                            echo Html::endTag('div');

                            ActiveForm::end();
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                }

            echo Html::endTag('div');
        echo Html::endTag('div');

        // Resources
        echo Html::beginTag('div', ['class' => 'row mt-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-8 mx-auto']);
                echo Html::tag('h3', T::t('Resources'), ['class' => 'h5 text-center mb-4 text-accent']);
                echo Html::beginTag('div', ['class' => 'row g-3']);

                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo Html::beginTag('a', [
                            'href' => 'https://github.com/lukavog/yii2-basic-template',
                            'class' => 'card border-0 bg-light text-decoration-none text-dark h-100 d-block',
                            'target' => '_blank'
                        ]);
                            echo Html::beginTag('div', ['class' => 'text-center py-3']);
                                echo Html::tag('i', '', ['class' => 'fab fa-github me-2']);
                                echo T::t('GitHub Repository');
                            echo Html::endTag('div');
                        echo Html::endTag('a');
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo Html::beginTag('a', [
                            'href' => yii\helpers\Url::to(['/site/about']),
                            'class' => 'card border-0 bg-light text-decoration-none text-dark h-100 d-block'
                        ]);
                            echo Html::beginTag('div', ['class' => 'text-center py-3']);
                                echo Html::tag('i', '', ['class' => 'fas fa-book me-2']);
                                echo T::t('Documentation');
                            echo Html::endTag('div');
                        echo Html::endTag('a');
                    echo Html::endTag('div');

                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');
echo Html::endTag('div');
