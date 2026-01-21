<?php

/**
 * Content Tags Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\ContentTagSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalTags
 * @var int $unusedTags
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Tags');

// Build actions array
$headerActions = [];
if ($unusedTags > 0) {
    $headerActions[] = [
        'label' => 'Cleanup Unused',
        'url' => ['cleanup'],
        'icon' => 'fas fa-broom',
        'class' => 'btn-outline-warning',
        'options' => [
            'data-confirm' => T::t('Delete all unused tags?'),
            'data-method' => 'post',
        ],
    ];
}

echo Html::beginTag('div', ['class' => 'admin-content-tags-index']);

    echo AdminIndexHeader::widget([
        'description' => T::t('Manage content tags.') . ' ' . Html::tag('small', strtr(T::t('Total: {total} tags, {unused} unused'), [
            '{total}' => $totalTags,
            '{unused}' => $unusedTags,
        ]), ['class' => 'text-muted']),
        'createUrl' => ['create'],
        'createLabel' => 'Create Tag',
        'actions' => $headerActions,
    ]);

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    'name',
                    'slug',
                    [
                        'attribute' => 'usage_count',
                        'label' => T::t('Usage'),
                        'value' => function ($model) {
                            $class = $model->usage_count > 0 ? 'bg-success' : 'bg-secondary';
                            return Html::tag('span', $model->usage_count, ['class' => 'badge ' . $class]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'created_at',
                        'value' => function ($model) {
                            return Yii::$app->formatter->asDate($model->created_at);
                        },
                        'filter' => false,
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure?')]
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
