<?php

/**
 * User Profile View
 *
 * Combined view/edit profile page for authenticated users.
 *
 * @var yii\web\View $this
 * @var app\models\User $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\SeoHelper;
use app\helpers\ConfigHelper;

SeoHelper::setTitle(T::t('My Profile'));

$this->params['breadcrumbs'][] = T::t('My Profile');

$allowUsernameChange = ConfigHelper::getBool('allow_username_change', false);
$allowEmailChange = ConfigHelper::getBool('allow_email_change', true);

echo Html::beginTag('div', ['class' => 'user-profile py-4']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Profile Header
            echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                echo Html::beginTag('div', ['class' => 'avatar-wrapper mb-3']);
                    echo Html::tag('div',
                        Html::tag('i', '', ['class' => 'fas fa-user fa-3x']),
                        ['class' => 'avatar-placeholder avatar-lg rounded-circle d-inline-flex align-items-center justify-content-center']
                    );
                echo Html::endTag('div');
                echo Html::tag('h2', Html::encode($model->username), ['class' => 'mb-1']);
                echo Html::tag('p', Html::encode($model->email), ['class' => 'text-muted']);
            echo Html::endTag('div');

            // Profile Form Card
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5',
                        Html::tag('i', '', ['class' => 'fas fa-user-edit me-2']) . T::t('Edit Profile'),
                        ['class' => 'mb-0']
                    );
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    $form = ActiveForm::begin([
                        'id' => 'profile-form',
                        'action' => ['profile'],
                        'method' => 'post',
                        'options' => ['class' => 'form-horizontal'],
                    ]);

                        // Username field
                        if ($allowUsernameChange) {
                            echo $form->field($model, 'username')->textInput([
                                'maxlength' => true,
                                'class' => 'form-control',
                            ]);
                        } else {
                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::tag('label', T::t('Username'), ['class' => 'form-label']);
                                echo Html::textInput('username_display', $model->username, [
                                    'class' => 'form-control',
                                    'disabled' => true,
                                ]);
                                echo Html::tag('small', T::t('Username cannot be changed.'), ['class' => 'form-text text-muted']);
                            echo Html::endTag('div');
                        }

                        // Email field
                        if ($allowEmailChange) {
                            echo $form->field($model, 'email')->textInput([
                                'maxlength' => true,
                                'type' => 'email',
                                'class' => 'form-control',
                            ]);
                        } else {
                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::tag('label', T::t('Email'), ['class' => 'form-label']);
                                echo Html::textInput('email_display', $model->email, [
                                    'class' => 'form-control',
                                    'disabled' => true,
                                ]);
                                echo Html::tag('small', T::t('Email cannot be changed.'), ['class' => 'form-text text-muted']);
                            echo Html::endTag('div');
                        }

                        // Account Info (read-only)
                        echo Html::beginTag('div', ['class' => 'row mb-3']);
                            echo Html::beginTag('div', ['class' => 'col-md-6']);
                                echo Html::tag('label', T::t('Member Since'), ['class' => 'form-label']);
                                echo Html::tag('p',
                                    Yii::$app->formatter->asDatetime($model->created_at),
                                    ['class' => 'form-control-plaintext']
                                );
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'col-md-6']);
                                echo Html::tag('label', T::t('Last Login'), ['class' => 'form-label']);
                                echo Html::tag('p',
                                    $model->last_login_at
                                        ? Yii::$app->formatter->asDatetime($model->last_login_at)
                                        : Html::tag('em', T::t('Never'), ['class' => 'text-muted']),
                                    ['class' => 'form-control-plaintext']
                                );
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Submit button
                        echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mt-4']);
                            echo Html::a(
                                Html::tag('i', '', ['class' => 'fas fa-cog me-2']) . T::t('Settings'),
                                ['settings'],
                                ['class' => 'btn btn-outline-primary']
                            );
                            echo Html::submitButton(
                                Html::tag('i', '', ['class' => 'fas fa-save me-2']) . T::t('Save Changes'),
                                ['class' => 'btn btn-primary']
                            );
                        echo Html::endTag('div');

                    ActiveForm::end();

                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
