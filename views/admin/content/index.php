<?php

/**
 * Content Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\ContentSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $stats
 * @var app\models\ContentType[] $contentTypes
 * @var array $categories
 * @var string $typeFilter
 * @var string $statusFilter
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use yii\widgets\Pjax;
use app\helpers\T;
use app\models\Content;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminGridCard;
use app\widgets\admin\StatusBadgeColumn;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;
use app\widgets\admin\FilterTabs;

$this->title = T::t('Content');

echo Html::beginTag('div', ['class' => 'admin-content-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage content items.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Content',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total'], 'label' => 'Total', 'color' => 'primary'],
            ['value' => $stats['published'], 'label' => 'Published', 'color' => 'success'],
            ['value' => $stats['draft'], 'label' => 'Drafts', 'color' => 'secondary'],
            ['value' => $stats['pending'], 'label' => 'Pending', 'color' => 'warning'],
        ],
    ]);

    // Build type filters with counts (cast ID to string for proper comparison)
    $typeFilters = ['' => ['label' => 'All Types', 'count' => $stats['total']]];
    foreach ($contentTypes as $type) {
        $count = Content::find()->where(['content_type_id' => $type->id, 'deleted_at' => null])->count();
        $typeFilters[(string)$type->id] = ['label' => $type->label, 'count' => $count];
    }

    echo FilterTabs::widget([
        'filters' => $typeFilters,
        'currentFilter' => $typeFilter,
        'filterParam' => 'type',
        'type' => 'pills',
        'preserveParams' => ['status'],
    ]);

    // Status filter (pills style)
    echo FilterTabs::widget([
        'filters' => [
            '' => ['label' => 'All', 'count' => $stats['total']],
            Content::STATUS_PUBLISHED => ['label' => 'Published', 'count' => $stats['published'], 'badgeClass' => 'bg-success'],
            Content::STATUS_DRAFT => ['label' => 'Draft', 'count' => $stats['draft'], 'badgeClass' => 'bg-secondary'],
            Content::STATUS_PENDING => ['label' => 'Pending', 'count' => $stats['pending'], 'badgeClass' => 'bg-warning'],
        ],
        'currentFilter' => $statusFilter,
        'filterParam' => 'status',
        'type' => 'pills',
        'preserveParams' => ['type'],
    ]);

    Pjax::begin(['id' => 'pjax-grid-view', 'timeout' => 5000]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'label' => T::t('Image'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            if (!empty($model->featured_image)) {
                                return Html::img($model->getFeaturedImageThumbUrl(), [
                                    'class' => 'img-thumbnail',
                                    'style' => 'width: 60px; height: 45px; object-fit: cover;',
                                    'alt' => Html::encode($model->title),
                                ]);
                            }
                            // Placeholder
                            return Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-image text-muted']), [
                                'class' => 'd-flex align-items-center justify-content-center bg-light rounded',
                                'style' => 'width: 60px; height: 45px;',
                            ]);
                        },
                    ],
                    [
                        'attribute' => 'title',
                        'value' => function ($model) use ($typeFilter) {
                            // Type badge (hide when filtered by type)
                            $typeBadge = '';
                            if ($model->contentType && empty($typeFilter)) {
                                $typeBadge = Html::tag('span', Html::encode($model->contentType->label), [
                                    'class' => 'badge bg-secondary bg-opacity-25 text-body me-2',
                                ]);
                            }

                            // Title
                            $title = Html::encode($model->title);

                            // Featured star
                            $featured = '';
                            if ($model->is_featured) {
                                $featured = ' ' . Html::tag('i', '', ['class' => 'fas fa-star text-warning', 'title' => T::t('Featured')]);
                            }

                            return $typeBadge . $title . $featured;
                        },
                        'format' => 'raw',
                    ],
                    [
                        'attribute' => 'status',
                        'filter' => false,
                        'value' => function ($model) {
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'author_id',
                        'label' => T::t('Author'),
                        'value' => function ($model) {
                            return $model->author ? Html::encode($model->author->username) : '-';
                        },
                        'filter' => false,
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'view_count',
                        'label' => T::t('Views'),
                        'headerOptions' => ['style' => 'width: 80px'],
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'published_at',
                        'value' => function ($model) {
                            return $model->published_at
                                ? Yii::$app->formatter->asDatetime($model->published_at)
                                : Html::tag('em', T::t('Not published'), ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                        'filter' => false,
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $items = [];

                            // View
                            $items[] = AdminActionsDropdown::viewItem(['view', 'id' => $model->id]);

                            // Edit (conditional)
                            if ($model->canEdit()) {
                                $items[] = AdminActionsDropdown::editItem(['update', 'id' => $model->id]);
                            }

                            // Publish/Unpublish (conditional on permission)
                            if (Yii::$app->user->can('publishContent')) {
                                if ($model->isPublished()) {
                                    $items[] = AdminActionsDropdown::item(
                                        'Unpublish',
                                        ['unpublish', 'id' => $model->id],
                                        'fas fa-eye-slash',
                                        ['type' => 'ajax', 'class' => 'text-success']
                                    );
                                } else {
                                    $items[] = AdminActionsDropdown::item(
                                        'Publish',
                                        ['publish', 'id' => $model->id],
                                        'fas fa-globe',
                                        ['type' => 'ajax', 'class' => 'text-success']
                                    );
                                }
                            }

                            // Toggle Featured (AJAX)
                            $items[] = AdminActionsDropdown::item(
                                $model->is_featured ? 'Unfeature' : 'Feature',
                                ['toggle-featured', 'id' => $model->id],
                                'fas fa-star',
                                ['type' => 'ajax', 'class' => 'text-warning']
                            );

                            // Delete (conditional on permission)
                            if (Yii::$app->user->can('deleteContent')) {
                                $items[] = AdminActionsDropdown::divider();
                                $items[] = AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this content?']
                                );
                            }

                            return $items;
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

    Pjax::end();

echo Html::endTag('div');
