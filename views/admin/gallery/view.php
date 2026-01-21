<?php

/**
 * Gallery View
 *
 * @var yii\web\View $this
 * @var app\models\Gallery $model
 * @var yii\data\ActiveDataProvider $itemsDataProvider
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\GalleryItem;
use app\widgets\admin\AdminViewHeader;

$this->title = $model->name;

echo Html::beginTag('div', ['class' => 'admin-gallery-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Galleries'),
        'actions' => [
            ['label' => T::t('Edit'), 'url' => ['update', 'id' => $model->id], 'icon' => 'fas fa-edit', 'class' => 'btn-primary'],
            ['label' => T::t('Add Item'), 'url' => ['add-item', 'id' => $model->id], 'icon' => 'fas fa-plus', 'class' => 'btn-success'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Gallery items grid
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header d-flex justify-content-between align-items-center']);
                    echo Html::tag('h5', T::t('Gallery Items'), ['class' => 'mb-0']);
                    echo Html::tag('span', $model->getItemCount() . ' ' . T::t('items'), ['class' => 'badge bg-secondary']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    if ($model->getItemCount() > 0) {
                        echo Html::beginTag('div', ['class' => 'row g-3', 'id' => 'gallery-items']);
                        foreach ($model->getActiveItems()->all() as $item) {
                            echo Html::beginTag('div', ['class' => 'col-6 col-md-4 col-lg-3', 'data-id' => $item->id]);
                                echo Html::beginTag('div', ['class' => 'card h-100 gallery-item-card']);
                                    // Image/Video thumbnail
                                    echo Html::beginTag('div', ['class' => 'position-relative', 'style' => 'aspect-ratio: 1/1;']);
                                        $thumb = $item->getThumbnailUrl();
                                        if ($thumb) {
                                            echo Html::img($thumb, [
                                                'class' => 'card-img-top w-100 h-100',
                                                'style' => 'object-fit: cover;',
                                                'alt' => $item->getAltText(),
                                            ]);
                                        } else {
                                            echo Html::beginTag('div', ['class' => 'w-100 h-100 bg-secondary d-flex align-items-center justify-content-center']);
                                                echo Html::tag('i', '', ['class' => 'fas fa-image fa-2x text-white']);
                                            echo Html::endTag('div');
                                        }
                                        // Video overlay
                                        if ($item->isVideo()) {
                                            echo Html::beginTag('div', ['class' => 'position-absolute top-50 start-50 translate-middle']);
                                                echo Html::tag('i', '', ['class' => 'fas fa-play-circle fa-2x text-white']);
                                            echo Html::endTag('div');
                                        }
                                        // Type badge
                                        echo Html::tag('span', $item->getTypeLabel(), [
                                            'class' => 'badge position-absolute top-0 end-0 m-2 bg-' . ($item->isVideo() ? 'danger' : 'primary'),
                                        ]);
                                    echo Html::endTag('div');
                                    // Card body with actions
                                    echo Html::beginTag('div', ['class' => 'card-body p-2']);
                                        if (!empty($item->caption)) {
                                            echo Html::tag('small', Html::encode(mb_substr($item->caption, 0, 30) . (mb_strlen($item->caption) > 30 ? '...' : '')), ['class' => 'd-block text-muted mb-2']);
                                        }
                                        echo Html::beginTag('div', ['class' => 'd-flex gap-1']);
                                            echo Html::a(Html::tag('i', '', ['class' => 'fas fa-edit']), ['update-item', 'id' => $item->id], [
                                                'class' => 'btn btn-sm btn-outline-primary flex-fill',
                                                'title' => T::t('Edit'),
                                            ]);
                                            echo Html::a(Html::tag('i', '', ['class' => 'fas fa-trash']), ['delete-item', 'id' => $item->id], [
                                                'class' => 'btn btn-sm btn-outline-danger flex-fill',
                                                'title' => T::t('Delete'),
                                                'data-confirm' => T::t('Are you sure you want to delete this item?'),
                                                'data-method' => 'post',
                                            ]);
                                        echo Html::endTag('div');
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        }
                        echo Html::endTag('div');
                    } else {
                        echo Html::beginTag('div', ['class' => 'text-center py-5']);
                            echo Html::tag('i', '', ['class' => 'fas fa-images fa-3x text-muted mb-3']);
                            echo Html::tag('p', T::t('No items in this gallery yet.'), ['class' => 'text-muted mb-3']);
                            echo Html::a(Html::tag('i', '', ['class' => 'fas fa-plus me-2']) . T::t('Add Item'), ['add-item', 'id' => $model->id], ['class' => 'btn btn-primary']);
                        echo Html::endTag('div');
                    }

                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Gallery details
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', T::t('Gallery Details'), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('dl', ['class' => 'row mb-0']);

                        echo Html::tag('dt', T::t('Name'), ['class' => 'col-sm-4']);
                        echo Html::tag('dd', Html::encode($model->name), ['class' => 'col-sm-8']);

                        echo Html::tag('dt', T::t('Slug'), ['class' => 'col-sm-4']);
                        echo Html::tag('dd', Html::encode($model->slug), ['class' => 'col-sm-8']);

                        echo Html::tag('dt', T::t('Status'), ['class' => 'col-sm-4']);
                        $statusClass = match ($model->status) {
                            $model::STATUS_ACTIVE => 'success',
                            $model::STATUS_DRAFT => 'warning',
                            default => 'secondary',
                        };
                        echo Html::tag('dd', Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]), ['class' => 'col-sm-8']);

                        echo Html::tag('dt', T::t('Public'), ['class' => 'col-sm-4']);
                        echo Html::tag('dd', $model->is_public ? T::t('Yes') : T::t('No'), ['class' => 'col-sm-8']);

                        echo Html::tag('dt', T::t('Sort Order'), ['class' => 'col-sm-4']);
                        echo Html::tag('dd', $model->sort_order, ['class' => 'col-sm-8']);

                        echo Html::tag('dt', T::t('Created'), ['class' => 'col-sm-4']);
                        echo Html::tag('dd', Yii::$app->formatter->asDatetime($model->created_at), ['class' => 'col-sm-8']);

                    echo Html::endTag('dl');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Description
            if (!empty($model->description)) {
                echo Html::beginTag('div', ['class' => 'card mb-4']);
                    echo Html::tag('div', T::t('Description'), ['class' => 'card-header']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('p', nl2br(Html::encode($model->description)), ['class' => 'mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Quick actions
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::tag('div', T::t('Actions'), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body d-grid gap-2']);
                    echo Html::a(Html::tag('i', '', ['class' => 'fas fa-plus me-2']) . T::t('Add Item'), ['add-item', 'id' => $model->id], ['class' => 'btn btn-success']);
                    echo Html::a(Html::tag('i', '', ['class' => 'fas fa-edit me-2']) . T::t('Edit Gallery'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']);
                    echo Html::a(Html::tag('i', '', ['class' => 'fas fa-trash me-2']) . T::t('Delete Gallery'), ['delete', 'id' => $model->id], [
                        'class' => 'btn btn-outline-danger',
                        'data-confirm' => T::t('Are you sure you want to delete this gallery?'),
                        'data-method' => 'post',
                    ]);
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
