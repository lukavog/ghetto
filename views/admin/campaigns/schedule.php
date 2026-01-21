<?php

/**
 * Schedule Campaign View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Schedule Campaign: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-campaigns-schedule']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['view', 'id' => $model->id],
        'backLabel' => $model->name,
    ]);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-6']);

            $form = ActiveForm::begin([
                'id' => 'schedule-form',
            ]);

            echo AdminCard::widget([
                'title' => T::t('Schedule Send'),
                'icon' => 'fas fa-calendar',
                'content' => function () use ($form, $model) {
                    $html = '';

                    // Campaign summary
                    $html .= Html::beginTag('div', ['class' => 'alert alert-info']);
                        $html .= Html::tag('strong', Html::encode($model->name));
                        $html .= Html::tag('br');
                        $html .= Html::tag('small', T::t('{count} recipients', ['count' => $model->total_recipients]));
                    $html .= Html::endTag('div');

                    // Date/time picker
                    $html .= Html::beginTag('div', ['class' => 'mb-3']);
                        $html .= Html::label(T::t('Send Date & Time'), 'scheduled_at', ['class' => 'form-label']);
                        $html .= Html::input('datetime-local', 'scheduled_at', $model->scheduled_at ? date('Y-m-d\TH:i', strtotime($model->scheduled_at)) : date('Y-m-d\TH:i', strtotime('+1 hour')), [
                            'class' => 'form-control',
                            'id' => 'scheduled_at',
                            'required' => true,
                            'min' => date('Y-m-d\TH:i', strtotime('+5 minutes')),
                        ]);
                        $html .= Html::tag('div', T::t('Must be at least 5 minutes in the future.'), ['class' => 'form-text']);
                    $html .= Html::endTag('div');

                    // Timezone notice
                    $html .= Html::tag('div',
                        Html::tag('i', '', ['class' => 'fas fa-globe me-1']) .
                        T::t('Times are in server timezone: {tz}', ['tz' => date_default_timezone_get()]),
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
                            Html::tag('i', '', ['class' => 'fas fa-calendar-check me-2']) . T::t('Schedule Campaign'),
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
