<?php

/**
 * Testimonials Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalTestimonials
 * @var int $activeTestimonials
 * @var int $featuredTestimonials
 * @var float|null $avgRating
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\models\Testimonial;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminGridCard;
use app\widgets\admin\StatusBadgeColumn;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Testimonials');

echo Html::beginTag('div', ['class' => 'admin-testimonials-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage customer testimonials and reviews.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Testimonial',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalTestimonials, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $activeTestimonials, 'label' => 'Active', 'color' => 'success'],
            ['value' => $featuredTestimonials, 'label' => 'Featured', 'color' => 'warning'],
            ['value' => $avgRating ? $avgRating . '/5' : '-', 'label' => 'Avg Rating', 'color' => 'info'],
        ],
    ]);

    echo AdminGridCard::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            [
                'attribute' => 'id',
                'headerOptions' => ['style' => 'width: 60px'],
            ],
            [
                'attribute' => 'author_name',
                'format' => 'raw',
                'value' => function ($model) {
                    $html = Html::beginTag('div', ['class' => 'd-flex align-items-center']);
                        $html .= Html::img($model->getAuthorImageUrl(), [
                            'class' => 'rounded-circle me-2',
                            'width' => 40,
                            'height' => 40,
                        ]);
                        $html .= Html::beginTag('div');
                            $html .= Html::tag('strong', Html::encode($model->author_name));
                            if ($model->author_company) {
                                $html .= Html::tag('br');
                                $html .= Html::tag('small', Html::encode($model->author_company), ['class' => 'text-muted']);
                            }
                        $html .= Html::endTag('div');
                    $html .= Html::endTag('div');
                    return $html;
                },
            ],
            [
                'attribute' => 'content',
                'value' => function ($model) {
                    return $model->getExcerpt(80);
                },
            ],
            [
                'attribute' => 'rating',
                'format' => 'raw',
                'value' => function ($model) {
                    return $model->rating ? $model->getRatingStars() : '-';
                },
                'headerOptions' => ['style' => 'width: 110px'],
            ],
            [
                'class' => StatusBadgeColumn::class,
                'attribute' => 'is_featured',
                'statusMap' => [
                    1 => ['label' => 'Yes', 'class' => 'warning'],
                    0 => ['label' => 'No', 'class' => 'secondary'],
                ],
                'headerOptions' => ['style' => 'width: 80px'],
            ],
            [
                'class' => StatusBadgeColumn::class,
                'attribute' => 'status',
                'labelMethod' => 'getStatusLabel',
                'statusMap' => [
                    Testimonial::STATUS_ACTIVE => ['label' => 'Active', 'class' => 'success'],
                    Testimonial::STATUS_DRAFT => ['label' => 'Draft', 'class' => 'warning'],
                ],
                'headerOptions' => ['style' => 'width: 80px'],
            ],
            [
                'class' => AdminActionColumn::class,
                'dropdown' => true,
                'dropdownItems' => function ($model) {
                    return [
                        AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                        AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                        AdminActionsDropdown::featuredItem(
                            ['toggle-featured', 'id' => $model->id],
                            $model->is_featured
                        ),
                        AdminActionsDropdown::divider(),
                        AdminActionsDropdown::deleteItem(
                            ['delete', 'id' => $model->id],
                            ['confirm' => 'Are you sure you want to delete this testimonial?']
                        ),
                    ];
                },
            ],
        ],
    ]);

echo Html::endTag('div');
