<?php

/**
 * Content Type View
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = $model->label;

echo Html::beginTag('div', ['class' => 'admin-content-type-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Content Types'),
        'titleHtml' => Html::tag('i', '', ['class' => $model->icon ?? 'fas fa-file-alt', 'style' => 'font-size: 1.5rem; margin-right: 10px;']) .
            Html::tag('span', Html::encode($model->label), ['style' => 'font-size: 1.25rem; font-weight: bold;']) . ' ' .
            Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]),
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
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure?'),
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-md-6']);

            echo AdminCard::widget([
                'title' => 'Details',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-borderless'],
                    'attributes' => [
                        'id',
                        'name',
                        'label',
                        'slug',
                        'icon',
                        'description:ntext',
                        'sort_order',
                        [
                            'attribute' => 'created_at',
                            'value' => Yii::$app->formatter->asDatetime($model->created_at),
                        ],
                        [
                            'attribute' => 'updated_at',
                            'value' => Yii::$app->formatter->asDatetime($model->updated_at),
                        ],
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-6']);

            // Settings card
            $settingsContent = '';
            $settings = $model->getSettingsArray();
            if (!empty($settings)) {
                $settingsContent .= Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                foreach ($settings as $key => $value) {
                    $icon = $value ? 'fa-check text-success' : 'fa-times text-danger';
                    $settingsContent .= Html::tag('li', Html::tag('i', '', ['class' => 'fas ' . $icon . ' me-2']) . ucfirst($key));
                }
                $settingsContent .= Html::endTag('ul');
            } else {
                $settingsContent = Html::tag('p', T::t('No settings configured.'), ['class' => 'text-muted mb-0']);
            }

            echo AdminCard::widget([
                'title' => 'Settings',
                'content' => $settingsContent,
            ]);

            // Allowed blocks card
            $blocksContent = '';
            $blocks = $model->getAllowedBlocksArray();
            if (!empty($blocks)) {
                $blocksContent .= Html::beginTag('div', ['class' => 'row']);
                foreach ($blocks as $type => $config) {
                    $enabled = $config['enabled'] ?? false;
                    $max = $config['max'] ?? -1;
                    $class = $enabled ? 'bg-success' : 'bg-secondary';
                    $maxLabel = $max == -1 ? T::t('unlimited') : $max;

                    $blocksContent .= Html::beginTag('div', ['class' => 'col-6 mb-2']);
                        $blocksContent .= Html::tag('span', ucfirst($type), ['class' => 'badge ' . $class . ' me-1']);
                        if ($enabled) {
                            $blocksContent .= Html::tag('small', '(max: ' . $maxLabel . ')', ['class' => 'text-muted']);
                        }
                    $blocksContent .= Html::endTag('div');
                }
                $blocksContent .= Html::endTag('div');
            } else {
                $blocksContent = Html::tag('p', T::t('All blocks allowed.'), ['class' => 'text-muted mb-0']);
            }

            echo AdminCard::widget([
                'title' => 'Allowed Blocks',
                'options' => ['class' => 'card'],
                'content' => $blocksContent,
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
