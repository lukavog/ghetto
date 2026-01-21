<?php

/**
 * View Seat Layout
 *
 * @var yii\web\View $this
 * @var app\models\EventSeatLayout $model
 * @var array $seatStats
 * @var array $categoryStats
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\QuickActionsCard;

$this->title = $model->name;

echo Html::beginTag('div', ['class' => 'admin-seat-layouts-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Seat Layouts'),
        'actions' => [
            ['label' => T::t('Edit'), 'url' => ['update', 'id' => $model->id], 'icon' => 'fas fa-edit', 'class' => 'btn-primary'],
            ['label' => T::t('Delete'), 'url' => ['delete', 'id' => $model->id], 'icon' => 'fas fa-trash', 'class' => 'btn-outline-danger', 'data-method' => 'post', 'data-confirm' => T::t('Are you sure?')],
        ],
    ]);

    // Stats
    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $seatStats['total'], 'label' => T::t('Total Seats'), 'color' => 'primary', 'icon' => 'fas fa-th'],
            ['value' => $seatStats['available'], 'label' => T::t('Available'), 'color' => 'success', 'icon' => 'fas fa-check'],
            ['value' => $seatStats['blocked'], 'label' => T::t('Blocked'), 'color' => 'secondary', 'icon' => 'fas fa-ban'],
            ['value' => $seatStats['accessible'], 'label' => T::t('Accessible'), 'color' => 'info', 'icon' => 'fas fa-wheelchair'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Layout Details
            echo AdminCard::widget([
                'title' => T::t('Layout Details'),
                'icon' => 'fas fa-info-circle',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        'id',
                        'name',
                        'description:ntext',
                        [
                            'attribute' => 'layout_type',
                            'value' => $model->getTypeLabel(),
                        ],
                        [
                            'label' => T::t('Dimensions'),
                            'value' => (function () use ($model) {
                                if ($model->layout_type === 'grid') {
                                    return T::t('{rows} rows x {cols} seats', ['rows' => $model->rows, 'cols' => $model->columns]);
                                } elseif ($model->layout_type === 'tables') {
                                    $data = $model->getLayoutDataArray();
                                    return T::t('{tables} tables x {seats} seats each', [
                                        'tables' => $data['tables'] ?? '-',
                                        'seats' => $data['seatsPerTable'] ?? '-'
                                    ]);
                                }
                                return '-';
                            })(),
                        ],
                        'total_seats',
                        [
                            'attribute' => 'is_template',
                            'format' => 'raw',
                            'value' => $model->is_template
                                ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-success'])
                                : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']),
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => Html::tag('span', $model->getStatusLabel(), [
                                'class' => 'badge ' . ($model->status === 10 ? 'bg-success' : 'bg-warning')
                            ]),
                        ],
                        [
                            'attribute' => 'created_at',
                            'format' => 'datetime',
                        ],
                        [
                            'attribute' => 'created_by',
                            'value' => $model->createdBy ? $model->createdBy->username : '-',
                        ],
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    ['label' => T::t('Edit Seats'), 'url' => ['update', 'id' => $model->id], 'icon' => 'fas fa-th', 'class' => 'btn-primary'],
                    ['label' => T::t('Regenerate Seats'), 'url' => ['regenerate-seats', 'id' => $model->id], 'icon' => 'fas fa-sync', 'class' => 'btn-outline-warning', 'data-confirm' => T::t('This will delete all existing seats and create new ones. Continue?')],
                ],
            ]);

            // Layout Type & Categories Card (merged)
            $typeIcons = [
                'grid' => 'fas fa-th',
                'tables' => 'fas fa-circle',
            ];
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('i', '', ['class' => ($typeIcons[$model->layout_type] ?? 'fas fa-chair') . ' me-2']);
                    echo Html::tag('span', $model->getTypeLabel(), ['class' => 'fw-medium']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);
                    // Big icon and seat count
                    echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                        echo Html::tag('i', '', ['class' => ($typeIcons[$model->layout_type] ?? 'fas fa-chair') . ' fa-4x text-primary mb-2']);
                        echo Html::tag('h3', $model->total_seats, ['class' => 'mb-0 fw-bold']);
                        echo Html::tag('p', T::t('Total Seats'), ['class' => 'text-body-secondary mb-0']);
                    echo Html::endTag('div');

                    // Categories table
                    echo Html::beginTag('table', ['class' => 'table table-sm mb-0']);
                    echo Html::beginTag('tbody');

                    // Show categories
                    foreach ($categoryStats as $cat) {
                        echo Html::beginTag('tr');
                        echo Html::tag('td', Html::tag('span', '', [
                            'class' => 'd-inline-block rounded',
                            'style' => "width: 20px; height: 20px; background-color: {$cat['color']};"
                        ]), ['style' => 'width: 30px;']);
                        echo Html::tag('td', Html::encode($cat['name']));
                        echo Html::tag('td', $cat['count'], ['class' => 'text-end']);
                        echo Html::endTag('tr');
                    }

                    // Show uncategorized (with thicker top border as separator)
                    echo Html::beginTag('tr', ['style' => 'border-top: 2px solid var(--bs-border-color);']);
                    echo Html::tag('td', Html::tag('span', '?', [
                        'class' => 'd-inline-block rounded text-center text-white fw-bold',
                        'style' => 'width: 20px; height: 20px; background-color: #6c757d; font-size: 12px; line-height: 20px;'
                    ]), ['style' => 'width: 30px;']);
                    echo Html::tag('td', T::t('Uncategorized'), ['class' => 'text-body-secondary']);
                    echo Html::tag('td', $seatStats['uncategorized'], ['class' => 'text-end text-body-secondary']);
                    echo Html::endTag('tr');

                    // Show blocked
                    echo Html::beginTag('tr');
                    echo Html::tag('td', Html::tag('span', '', [
                        'class' => 'd-inline-block rounded',
                        'style' => 'width: 20px; height: 20px; background-color: #95a5a6;'
                    ]), ['style' => 'width: 30px;']);
                    echo Html::tag('td', T::t('Blocked'), ['class' => 'text-body-secondary']);
                    echo Html::tag('td', $seatStats['blocked'], ['class' => 'text-end text-body-secondary']);
                    echo Html::endTag('tr');

                    // Show accessible
                    echo Html::beginTag('tr');
                    echo Html::tag('td', Html::tag('span', '', [
                        'class' => 'd-inline-block rounded',
                        'style' => 'width: 20px; height: 20px; background-color: #3498db; box-shadow: 0 0 0 2px #f1c40f;'
                    ]), ['style' => 'width: 30px;']);
                    echo Html::tag('td', T::t('Accessible'), ['class' => 'text-body-secondary']);
                    echo Html::tag('td', $seatStats['accessible'], ['class' => 'text-end text-body-secondary']);
                    echo Html::endTag('tr');

                    echo Html::endTag('tbody');
                    echo Html::endTag('table');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
