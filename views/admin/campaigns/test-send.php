<?php

/**
 * Test Send Campaign View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Send Test Email: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-campaigns-test-send']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['view', 'id' => $model->id],
        'backLabel' => $model->name,
    ]);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-6']);

            $form = ActiveForm::begin([
                'id' => 'test-send-form',
            ]);

            echo AdminCard::widget([
                'title' => T::t('Send Test Email'),
                'icon' => 'fas fa-vial',
                'content' => function () use ($form, $model) {
                    $html = '';

                    // Campaign summary
                    $html .= Html::beginTag('div', ['class' => 'alert alert-info']);
                        $html .= Html::tag('strong', Html::encode($model->subject));
                        $html .= Html::tag('br');
                        $html .= Html::tag('small', T::t('From: {from}', ['from' => $model->from_name . ' <' . $model->from_email . '>']));
                    $html .= Html::endTag('div');

                    // Email input
                    $html .= Html::beginTag('div', ['class' => 'mb-3']);
                        $html .= Html::label(T::t('Send To Email'), 'test_email', ['class' => 'form-label']);
                        $html .= Html::input('email', 'test_email', Yii::$app->user->identity->email ?? '', [
                            'class' => 'form-control',
                            'id' => 'test_email',
                            'required' => true,
                            'placeholder' => T::t('Enter email address'),
                        ]);
                        $html .= Html::tag('div', T::t('A test email will be sent to this address.'), ['class' => 'form-text']);
                    $html .= Html::endTag('div');

                    // Note about merge tags
                    $html .= Html::tag('div',
                        Html::tag('i', '', ['class' => 'fas fa-info-circle me-1']) .
                        T::t('Merge tags will be replaced with sample data in the test email.'),
                        ['class' => 'text-muted small mb-3']
                    );

                    return $html;
                },
            ]);

            // Submit buttons
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['class' => 'd-grid gap-2']);
                        echo Html::submitButton(
                            Html::tag('i', '', ['class' => 'fas fa-paper-plane me-2']) . T::t('Send Test Email'),
                            ['class' => 'btn btn-primary btn-lg']
                        );
                        echo Html::a(
                            T::t('Cancel'),
                            ['view', 'id' => $model->id],
                            ['class' => 'btn btn-outline-secondary']
                        );
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            ActiveForm::end();

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
