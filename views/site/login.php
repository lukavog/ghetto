<?php

/** @var yii\web\View $this */
/** @var app\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use app\helpers\OAuthHelper;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Login');
SeoHelper::setTitle($this->title);
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'site-login']);
    echo Html::beginTag('div', ['class' => 'container']);
        echo Html::beginTag('div', ['class' => 'row justify-content-center']);
            echo Html::beginTag('div', ['class' => 'col-md-6 col-lg-5']);
                echo Html::beginTag('div', ['class' => 'card shadow-sm mt-5']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4 p-md-5']);
                        echo Html::tag('h1', Html::encode($this->title), ['class' => 'text-center mb-4']);

                        if (OAuthHelper::isEnabled() && Yii::$app->params['features']['userLogin']) {
                            echo Html::beginTag('div', ['class' => 'oauth-buttons mb-4']);
                                foreach (OAuthHelper::getProvidersForDisplay() as $provider) {
                                    echo Html::a(
                                        Html::tag('i', '', ['class' => $provider['icon'] . ' me-2']) . Html::encode(T::t($provider['buttonText'])),
                                        $provider['authUrl'],
                                        [
                                            'class' => 'btn btn-outline-secondary w-100 mb-2 d-flex align-items-center justify-content-center',
                                            'style' => 'border-color: ' . Html::encode($provider['color']) . '; color: ' . Html::encode($provider['color']),
                                        ]
                                    );
                                }
                            echo Html::endTag('div');

                            echo Html::beginTag('div', ['class' => 'divider my-4']);
                                echo Html::tag('span', T::t(OAuthHelper::getWidgetConfig()['dividerText'] ?? 'OR'), ['class' => 'divider-text']);
                            echo Html::endTag('div');
                        }

                        $form = ActiveForm::begin([
                            'id' => 'login-form',
                            'fieldConfig' => [
                                'template' => "{label}\n{input}\n{error}",
                                'errorOptions' => ['class' => 'invalid-feedback'],
                            ],
                        ]);

                        echo $form->field($model, 'username')->textInput([
                            'autofocus' => true,
                            'placeholder' => T::t('Enter username or email'),
                            'class' => 'form-control'
                        ])->label(T::t('Username or Email'));

                        echo $form->field($model, 'password')->passwordInput([
                            'placeholder' => T::t('Enter password'),
                            'class' => 'form-control'
                        ])->label(T::t('Password'));

                        echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-3']);
                            echo $form->field($model, 'rememberMe')->checkbox([
                                'template' => "{input} {label}",
                                'class' => 'form-check-input'
                            ])->label(T::t('Remember Me'), ['class' => 'form-check-label']);

                            if (Yii::$app->params['features']['passwordReset'] ?? false) {
                                echo Html::a(T::t('Forgot password?'), ['site/request-password-reset'], ['class' => 'text-decoration-none small text-link']);
                            }
                        echo Html::endTag('div');

                        echo Html::beginTag('div', ['class' => 'd-grid gap-2']);
                            echo Html::submitButton(T::t('Login'), ['class' => 'btn btn-brand-primary btn-lg', 'name' => 'login-button']);
                        echo Html::endTag('div');

                        ActiveForm::end();

                        if (Yii::$app->params['features']['userRegistration'] ?? false) {
                            echo Html::beginTag('div', ['class' => 'text-center mt-4']);
                                echo Html::tag('p', T::t('Don\'t have an account?') . ' ' . Html::a(T::t('Sign up'), ['site/signup'], ['class' => 'text-decoration-none fw-bold text-link']), ['class' => 'mb-0']);
                            echo Html::endTag('div');
                        }
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');
echo Html::endTag('div');

$this->registerCss('
.divider {
    display: flex;
    align-items: center;
    text-align: center;
}

.divider::before,
.divider::after {
    content: \'\';
    flex: 1;
    border-bottom: 1px solid var(--border-default);
}

.divider-text {
    padding: 0 10px;
    color: var(--text-muted);
    font-size: 0.875rem;
}

.oauth-buttons .btn:hover {
    transform: translateY(-1px);
    box-shadow: var(--shadow-sm);
    transition: all 0.2s;
}

@media (max-width: 576px) {
    .card-body {
        padding: 1.5rem !important;
    }

    h1 {
        font-size: 1.75rem;
    }
}
');
