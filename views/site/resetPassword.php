<?php

/** @var yii\web\View $this */
/** @var app\models\ResetPasswordForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Reset Password');
SeoHelper::setTitle($this->title);
$this->params['breadcrumbs'][] = $this->title;
?>
<?php
echo Html::beginTag('div', ['class' => 'site-reset-password']);
    echo Html::beginTag('div', ['class' => 'container']);
        echo Html::beginTag('div', ['class' => 'row justify-content-center']);
            echo Html::beginTag('div', ['class' => 'col-md-6 col-lg-5']);
                echo Html::beginTag('div', ['class' => 'card shadow-sm mt-5']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4 p-md-5']);
                        echo Html::tag('h1', Html::encode($this->title), ['class' => 'text-center mb-3']);
                        echo Html::tag('p', T::t('Please choose your new password.'), ['class' => 'text-muted text-center mb-4']);

                        $form = ActiveForm::begin([
                            'id' => 'reset-password-form',
                            'fieldConfig' => [
                                'template' => "{label}\n{input}\n{error}",
                                'errorOptions' => ['class' => 'invalid-feedback'],
                            ],
                        ]);

                        echo $form->field($model, 'password')->passwordInput([
                            'autofocus' => true,
                            'placeholder' => T::t('Enter new password'),
                            'class' => 'form-control'
                        ])->hint(T::t('Minimum') . ' ' . (Yii::$app->params['auth']['password']['minLength'] ?? 8) . ' ' . T::t('characters'))->label(T::t('New Password'));

                        echo $form->field($model, 'password_repeat')->passwordInput([
                            'placeholder' => T::t('Confirm new password'),
                            'class' => 'form-control'
                        ])->label(T::t('Confirm New Password'));

                        echo Html::beginTag('div', ['class' => 'd-grid gap-2 mt-4']);
                            echo Html::submitButton(T::t('Reset Password'), ['class' => 'btn btn-primary btn-lg']);
                        echo Html::endTag('div');

                        ActiveForm::end();

                        if (Yii::$app->params['features']['userLogin']) {
                            echo Html::beginTag('div', ['class' => 'text-center mt-4']);
                                echo Html::tag('p', T::t('Remember your password?') . ' ' . Html::a(T::t('Login'), ['site/login'], ['class' => 'text-decoration-none fw-bold']), ['class' => 'mb-0']);
                            echo Html::endTag('div');
                        }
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
