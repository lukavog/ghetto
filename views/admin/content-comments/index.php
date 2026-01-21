<?php

/**
 * Content Comments Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\ContentCommentSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $pendingCount
 * @var int $approvedCount
 * @var int $spamCount
 * @var string|null $currentStatus
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\ContentComment;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;
use app\widgets\admin\FilterTabs;

$this->title = T::t('Comments');

echo Html::beginTag('div', ['class' => 'admin-content-comments-index']);

    // Status tabs
    echo FilterTabs::widget([
        'filters' => [
            '' => 'All',
            'pending' => ['label' => 'Pending', 'count' => $pendingCount, 'badgeClass' => 'bg-warning'],
            'approved' => ['label' => 'Approved', 'count' => $approvedCount, 'badgeClass' => 'bg-success'],
            'spam' => ['label' => 'Spam', 'count' => $spamCount, 'badgeClass' => 'bg-danger'],
        ],
        'currentFilter' => $currentStatus,
        'filterParam' => 'status',
        'options' => ['class' => 'mb-4'],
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
                    [
                        'attribute' => 'author_name',
                        'label' => T::t('Author'),
                        'value' => function ($model) {
                            $name = $model->getAuthorDisplayName();
                            if ($model->user_id) {
                                return Html::a(Html::encode($name), ['/admin/users/view', 'id' => $model->user_id]);
                            }
                            return Html::encode($name) . ' ' . Html::tag('span', T::t('(guest)'), ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                    ],
                    [
                        'attribute' => 'body',
                        'value' => function ($model) {
                            $body = Html::encode(mb_substr($model->body, 0, 100));
                            if (mb_strlen($model->body) > 100) {
                                $body .= '...';
                            }
                            return $body;
                        },
                    ],
                    [
                        'attribute' => 'content_id',
                        'label' => T::t('On'),
                        'value' => function ($model) {
                            if ($model->content) {
                                return Html::a(
                                    Html::encode(mb_substr($model->content->title, 0, 30)),
                                    ['/admin/content/view', 'id' => $model->content_id]
                                );
                            }
                            return '-';
                        },
                        'format' => 'raw',
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'status',
                        'filter' => ContentComment::getStatusOptions(),
                        'value' => function ($model) {
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'created_at',
                        'value' => function ($model) {
                            return $model->getTimeAgo();
                        },
                        'filter' => false,
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $items = [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                            ];

                            // Approve action (if not already approved)
                            if ($model->status !== ContentComment::STATUS_APPROVED) {
                                $items[] = AdminActionsDropdown::item(
                                    'Approve',
                                    ['approve', 'id' => $model->id],
                                    'fas fa-check',
                                    ['type' => 'ajax', 'class' => 'text-success']
                                );
                            }

                            // Spam action (if not already spam)
                            if ($model->status !== ContentComment::STATUS_SPAM) {
                                $items[] = AdminActionsDropdown::item(
                                    'Mark as Spam',
                                    ['spam', 'id' => $model->id],
                                    'fas fa-ban',
                                    ['type' => 'ajax', 'class' => 'text-warning']
                                );
                            }

                            $items[] = AdminActionsDropdown::divider();
                            $items[] = AdminActionsDropdown::deleteItem(
                                ['delete', 'id' => $model->id],
                                ['confirm' => T::t('Are you sure?')]
                            );

                            return $items;
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
