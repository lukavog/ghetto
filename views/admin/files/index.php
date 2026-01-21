<?php

/**
 * Files Index
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var string|null $typeFilter
 * @var array $typeCounts
 * @var int $totalCount
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\File;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\FilterTabs;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Files');

echo Html::beginTag('div', ['class' => 'admin-files-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage uploaded files and documents.',
        'createUrl' => ['upload'],
        'createLabel' => 'Upload File',
        'createIcon' => 'fas fa-upload',
    ]);

    // Build filter tabs from type options with counts
    $filters = ['' => ['label' => 'All', 'count' => $totalCount]];
    foreach (File::getTypeOptions() as $type => $label) {
        $filters[$type] = ['label' => $label, 'count' => $typeCounts[$type] ?? 0];
    }

    echo FilterTabs::widget([
        'filters' => $filters,
        'currentFilter' => $typeFilter,
        'filterParam' => 'type',
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body p-0']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover mb-0'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px;'],
                    ],
                    [
                        'label' => T::t('Preview'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px;'],
                        'value' => function (File $model) {
                            if ($model->isImage()) {
                                return Html::img($model->getUrl(), [
                                    'style' => 'width: 50px; height: 50px; object-fit: cover;',
                                    'class' => 'rounded',
                                ]);
                            }
                            return Html::tag('i', '', ['class' => 'fas fa-file fa-2x text-muted']);
                        },
                    ],
                    [
                        'attribute' => 'original_name',
                        'format' => 'raw',
                        'value' => function (File $model) {
                            return Html::a(Html::encode($model->original_name), ['view', 'id' => $model->id]);
                        },
                    ],
                    [
                        'attribute' => 'type',
                        'value' => function (File $model) {
                            return $model->getTypeLabel();
                        },
                    ],
                    [
                        'label' => T::t('Size'),
                        'value' => function (File $model) {
                            return $model->getSizeFormatted();
                        },
                    ],
                    [
                        'attribute' => 'created_at',
                        'format' => 'datetime',
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::item(
                                    'Download',
                                    ['download', 'id' => $model->id],
                                    'fas fa-download'
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this file?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
