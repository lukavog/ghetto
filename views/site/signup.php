<?php

/** @var yii\web\View $this */
/** @var app\models\SignupForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use app\helpers\OAuthHelper;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Sign Up');
SeoHelper::setTitle($this->title);
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'site-signup']);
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
                            'id' => 'signup-form',
                            'fieldConfig' => [
                                'template' => "{label}\n{input}\n{error}",
                                'errorOptions' => ['class' => 'invalid-feedback'],
                            ],
                        ]);

                        echo $form->field($model, 'username')->textInput([
                            'autofocus' => true,
                            'placeholder' => T::t('Choose a username'),
                            'class' => 'form-control'
                        ])->hint(T::t('Only letters, numbers, underscores and hyphens allowed'))->label(T::t('Username'));

                        echo $form->field($model, 'email')->textInput([
                            'type' => 'email',
                            'placeholder' => T::t('Enter your email'),
                            'class' => 'form-control'
                        ])->label(T::t('Email'));

                        echo $form->field($model, 'password')->passwordInput([
                            'placeholder' => T::t('Create a password'),
                            'class' => 'form-control'
                        ])->hint(T::t('Minimum') . ' ' . (Yii::$app->params['auth']['password']['minLength'] ?? 8) . ' ' . T::t('characters'))->label(T::t('Password'));

                        echo $form->field($model, 'password_repeat')->passwordInput([
                            'placeholder' => T::t('Confirm your password'),
                            'class' => 'form-control'
                        ])->label(T::t('Confirm Password'));

                        echo Html::beginTag('div', ['class' => 'd-grid gap-2 mt-4']);
                            echo Html::submitButton(T::t('Sign Up'), ['class' => 'btn btn-brand-primary btn-lg', 'name' => 'signup-button']);
                        echo Html::endTag('div');

                        ActiveForm::end();

                        if (Yii::$app->params['features']['userLogin']) {
                            echo Html::beginTag('div', ['class' => 'text-center mt-4']);
                                echo Html::tag('p', T::t('Already have an account?') . ' ' . Html::a(T::t('Login'), ['site/login'], ['class' => 'text-decoration-none fw-bold text-link']), ['class' => 'mb-0']);
                            echo Html::endTag('div');
                        }

                        if (Yii::$app->params['features']['emailVerification'] && Yii::$app->params['auth']['emailVerification']['required']) {
                            echo Html::beginTag('div', ['class' => 'alert alert-info mt-3 mb-0', 'role' => 'alert']);
                                echo Html::tag('small', Html::tag('i', '', ['class' => 'fas fa-info-circle me-1']) . T::t('You will need to verify your email address before you can login.'), []);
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
