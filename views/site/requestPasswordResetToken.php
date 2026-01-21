<?php

/** @var yii\web\View $this */
/** @var app\models\PasswordResetRequestForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Reset Password');
SeoHelper::setTitle($this->title);
$this->params['breadcrumbs'][] = $this->title;
?>
<?php
echo Html::beginTag('div', ['class' => 'site-request-password-reset']);
    echo Html::beginTag('div', ['class' => 'container']);
        echo Html::beginTag('div', ['class' => 'row justify-content-center']);
            echo Html::beginTag('div', ['class' => 'col-md-6 col-lg-5']);
                echo Html::beginTag('div', ['class' => 'card shadow-sm mt-5']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4 p-md-5']);
                        echo Html::tag('h1', Html::encode($this->title), ['class' => 'text-center mb-3']);
                        echo Html::tag('p', T::t('Enter your email address and we\'ll send you a link to reset your password.'), ['class' => 'text-muted text-center mb-4']);

                        $form = ActiveForm::begin([
                            'id' => 'request-password-reset-form',
                            'fieldConfig' => [
                                'template' => "{label}\n{input}\n{error}",
                                'errorOptions' => ['class' => 'invalid-feedback'],
                            ],
                        ]);

                        echo $form->field($model, 'email')->textInput([
                            'autofocus' => true,
                            'type' => 'email',
                            'placeholder' => T::t('Enter your email address'),
                            'class' => 'form-control'
                        ])->label(T::t('Email'));

                        echo Html::beginTag('div', ['class' => 'd-grid gap-2 mt-4']);
                            echo Html::submitButton(T::t('Send Reset Link'), ['class' => 'btn btn-primary btn-lg']);
                        echo Html::endTag('div');

                        ActiveForm::end();

                        if (Yii::$app->params['features']['userLogin']) {
                            echo Html::beginTag('div', ['class' => 'text-center mt-4']);
                                echo Html::tag('p', T::t('Remember your password?') . ' ' . Html::a(T::t('Login'), ['site/login'], ['class' => 'text-decoration-none fw-bold']), ['class' => 'mb-0']);
                            echo Html::endTag('div');
                        }

                        echo Html::beginTag('div', ['class' => 'alert alert-info mt-3 mb-0', 'role' => 'alert']);
                            echo Html::beginTag('small');
                                echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-1']);
                                echo T::t('For security reasons, you can only request a password reset') . ' ';
                                echo (Yii::$app->params['auth']['passwordReset']['maxRequestsPerDay'] ?? 3);
                                echo ' ' . T::t('times per day.');
                            echo Html::endTag('small');
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');
echo Html::endTag('div');

$this->registerCss('
@media (max-width: 576px) {
    .card-body {
        padding: 1.5rem !important;
    }

    h1 {
        font-size: 1.75rem;
    }
}
');
?>
