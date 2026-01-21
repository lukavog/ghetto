<?php

/**
 * Variable View
 *
 * @var yii\web\View $this
 * @var app\models\Variable $model
 * @var int $valueCount
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\models\Variable;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = $model->name;

echo Html::beginTag('div', ['class' => 'admin-variables-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Variables'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'visible' => !$model->is_system,
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure you want to delete this variable?'),
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Variable Details
            echo AdminCard::widget([
                'title' => T::t('Variable Details'),
                'icon' => 'fas fa-info-circle',
                'options' => ['class' => 'card mb-4'],
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        'id',
                        [
                            'attribute' => 'variable_key',
                            'format' => 'raw',
                            'value' => Html::tag('code', Html::encode($model->variable_key)),
                        ],
                        [
                            'attribute' => 'entity_type',
                            'value' => $model->getEntityTypeLabel(),
                        ],
                        [
                            'attribute' => 'data_type',
                            'value' => $model->getDataTypeLabel(),
                        ],
                        'name',
                        [
                            'attribute' => 'description',
                            'value' => $model->description ?: Html::tag('em', T::t('No description'), ['class' => 'text-muted']),
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'placeholder',
                            'value' => $model->placeholder ?: Html::tag('em', T::t('None'), ['class' => 'text-muted']),
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'default_value',
                            'format' => 'raw',
                            'value' => $model->default_value !== null && $model->default_value !== ''
                                ? Html::tag('code', Html::encode($model->default_value))
                                : Html::tag('em', T::t('None'), ['class' => 'text-muted']),
                        ],
                        [
                            'attribute' => 'variable_group',
                            'value' => $model->getGroupLabel(),
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                $class = $model->status == Variable::STATUS_ACTIVE ? 'success' : 'secondary';
                                return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                            },
                        ],
                        [
                            'attribute' => 'sort_order',
                        ],
                    ],
                ]),
            ]);

            // Options (if applicable)
            if ($model->hasOptions()) {
                $optionsContent = Html::beginTag('table', ['class' => 'table table-sm']);
                $optionsContent .= Html::beginTag('thead');
                $optionsContent .= Html::beginTag('tr');
                $optionsContent .= Html::tag('th', T::t('Value'));
                $optionsContent .= Html::tag('th', T::t('Label'));
                $optionsContent .= Html::endTag('tr');
                $optionsContent .= Html::endTag('thead');
                $optionsContent .= Html::beginTag('tbody');
                foreach ($model->getOptionsArray() as $value => $label) {
                    $optionsContent .= Html::beginTag('tr');
                    $optionsContent .= Html::tag('td', Html::tag('code', Html::encode($value)));
                    $optionsContent .= Html::tag('td', Html::encode($label));
                    $optionsContent .= Html::endTag('tr');
                }
                $optionsContent .= Html::endTag('tbody');
                $optionsContent .= Html::endTag('table');

                echo AdminCard::widget([
                    'title' => T::t('Options'),
                    'icon' => 'fas fa-list',
                    'options' => ['class' => 'card mb-4'],
                    'content' => $optionsContent,
                ]);
            }

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Settings
            $settingsContent = Html::beginTag('table', ['class' => 'table table-sm mb-0']);
            $settingsContent .= Html::beginTag('tbody');

            $settingsContent .= Html::beginTag('tr');
            $settingsContent .= Html::tag('td', T::t('Show in Settings'));
            $settingsContent .= Html::tag('td',
                $model->show_in_settings
                    ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-success'])
                    : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']),
                ['class' => 'text-end']
            );
            $settingsContent .= Html::endTag('tr');

            $settingsContent .= Html::beginTag('tr');
            $settingsContent .= Html::tag('td', T::t('Show in Admin'));
            $settingsContent .= Html::tag('td',
                $model->show_in_admin
                    ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-success'])
                    : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']),
                ['class' => 'text-end']
            );
            $settingsContent .= Html::endTag('tr');

            $settingsContent .= Html::beginTag('tr');
            $settingsContent .= Html::tag('td', T::t('Required'));
            $settingsContent .= Html::tag('td',
                $model->is_required
                    ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-warning'])
                    : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']),
                ['class' => 'text-end']
            );
            $settingsContent .= Html::endTag('tr');

            $settingsContent .= Html::beginTag('tr');
            $settingsContent .= Html::tag('td', T::t('System'));
            $settingsContent .= Html::tag('td',
                $model->is_system
                    ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-info'])
                    : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']),
                ['class' => 'text-end']
            );
            $settingsContent .= Html::endTag('tr');

            $settingsContent .= Html::beginTag('tr');
            $settingsContent .= Html::tag('td', T::t('Encrypted'));
            $settingsContent .= Html::tag('td',
                $model->is_encrypted
                    ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-danger'])
                    : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']),
                ['class' => 'text-end']
            );
            $settingsContent .= Html::endTag('tr');

            $settingsContent .= Html::endTag('tbody');
            $settingsContent .= Html::endTag('table');

            echo AdminCard::widget([
                'title' => T::t('Settings'),
                'icon' => 'fas fa-cog',
                'options' => ['class' => 'card mb-4'],
                'content' => $settingsContent,
            ]);

            // Statistics
            $statsContent = Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center']);
            $statsContent .= Html::tag('span', T::t('Values stored'), ['class' => 'text-muted']);
            $statsContent .= Html::tag('span', $valueCount, ['class' => 'badge bg-primary fs-6']);
            $statsContent .= Html::endTag('div');

            echo AdminCard::widget([
                'title' => T::t('Statistics'),
                'icon' => 'fas fa-database',
                'options' => ['class' => 'card mb-4'],
                'content' => $statsContent,
            ]);

            // Timestamps
            $timestampsContent = Html::beginTag('table', ['class' => 'table table-sm mb-0']);
            $timestampsContent .= Html::beginTag('tbody');
            $timestampsContent .= Html::beginTag('tr');
            $timestampsContent .= Html::tag('td', T::t('Created'), ['class' => 'text-muted']);
            $timestampsContent .= Html::tag('td', Yii::$app->formatter->asDatetime($model->created_at), ['class' => 'text-end']);
            $timestampsContent .= Html::endTag('tr');
            $timestampsContent .= Html::beginTag('tr');
            $timestampsContent .= Html::tag('td', T::t('Updated'), ['class' => 'text-muted']);
            $timestampsContent .= Html::tag('td', Yii::$app->formatter->asDatetime($model->updated_at), ['class' => 'text-end']);
            $timestampsContent .= Html::endTag('tr');
            $timestampsContent .= Html::endTag('tbody');
            $timestampsContent .= Html::endTag('table');

            echo AdminCard::widget([
                'title' => T::t('Timestamps'),
                'icon' => 'fas fa-clock',
                'content' => $timestampsContent,
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
