<?php

/**
 * User Form (Partial)
 *
 * @var yii\web\View $this
 * @var app\models\User $model
 * @var array $roles
 * @var string $selectedRole
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\User;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\FormSectionCard;

$isNewRecord = $model->isNewRecord;

$form = ActiveForm::begin([
    'id' => 'user-form',
]);

echo Html::beginTag('div', ['class' => 'row']);

    // Main content
    echo Html::beginTag('div', ['class' => 'col-lg-8']);

        FormSectionCard::begin(['title' => 'User Details']);

            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'username')->textInput([
                        'maxlength' => true,
                        'autofocus' => true,
                        'placeholder' => PlaceholderHelper::get('username'),
                    ]);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'email')->textInput([
                        'maxlength' => true,
                        'placeholder' => PlaceholderHelper::get('email'),
                    ]);
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'password')->passwordInput([
                        'placeholder' => $isNewRecord ? PlaceholderHelper::get('password') : PlaceholderHelper::get('password', null, 'profile'),
                    ])->hint($isNewRecord ? '' : T::t('Leave blank to keep the current password.'));
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    if ($isNewRecord) {
                        echo $form->field($model, 'password_repeat')->passwordInput([
                            'placeholder' => PlaceholderHelper::get('password_repeat'),
                        ]);
                    }
                echo Html::endTag('div');
            echo Html::endTag('div');

        FormSectionCard::end();

    echo Html::endTag('div');

    // Sidebar
    echo Html::beginTag('div', ['class' => 'col-lg-4']);

        // Settings card
        FormSectionCard::begin(['title' => 'Settings']);

            echo Html::beginTag('div', ['class' => 'mb-3']);
                echo Html::label(T::t('Role'), 'role', ['class' => 'form-label']);
                echo Html::dropDownList('role', $selectedRole, $roles, [
                    'class' => 'form-select',
                    'id' => 'role',
                ]);
                echo Html::tag('div', T::t('Select the role for this user.'), ['class' => 'form-text']);
            echo Html::endTag('div');

            if (!$isNewRecord) {
                echo $form->field($model, 'status')->dropDownList([
                    User::STATUS_ACTIVE => T::t('Active'),
                    User::STATUS_INACTIVE => T::t('Inactive'),
                    User::STATUS_DELETED => T::t('Deleted'),
                ], ['class' => 'form-select']);
            }

        FormSectionCard::end();

        // Attachments
        if (!$isNewRecord) {
            echo AttachmentsCard::widget([
                'entityType' => 'User',
                'entityId' => $model->id,
            ]);
        }

        // Submit
        echo AdminFormSubmit::widget([
            'isNewRecord' => $isNewRecord,
            'entityName' => 'User',
            'showCancel' => true,
            'cancelUrl' => ['index'],
        ]);

    echo Html::endTag('div');

echo Html::endTag('div');

ActiveForm::end();
