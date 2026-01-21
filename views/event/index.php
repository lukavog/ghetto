<?php

/**
 * Events Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var string $filter
 * @var string $filterLabel
 * @var app\models\ContentEvent[] $featured
 */

use yii\bootstrap5\Html;
use yii\widgets\ListView;
use yii\widgets\LinkPager;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = $filterLabel;
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Discover our upcoming events and register to attend.'));

echo Html::beginTag('div', ['class' => 'event-index']);

    // Header
    echo Html::beginTag('div', ['class' => 'event-header mb-4']);
        echo Html::tag('h1', T::t('Events'), ['class' => 'display-5']);
        echo Html::tag('p', T::t('Discover our upcoming events and register to attend.'), ['class' => 'lead text-muted']);
    echo Html::endTag('div');

    // Filter tabs
    echo Html::beginTag('ul', ['class' => 'nav nav-pills mb-4']);
        $filters = [
            'upcoming' => T::t('Upcoming'),
            'past' => T::t('Past'),
            'online' => T::t('Online'),
        ];
        foreach ($filters as $key => $label) {
            $active = ($filter === $key) ? ' active' : '';
            echo Html::tag('li',
                Html::a($label, ['event/index', 'filter' => $key], ['class' => 'nav-link' . $active]),
                ['class' => 'nav-item']
            );
        }
    echo Html::endTag('ul');

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            if ($dataProvider->count > 0) {
                echo ListView::widget([
                    'dataProvider' => $dataProvider,
                    'itemView' => '_item',
                    'layout' => "{items}\n{pager}",
                    'itemOptions' => ['tag' => false],
                    'pager' => [
                        'class' => LinkPager::class,
                        'options' => ['class' => 'pagination justify-content-center'],
                        'linkContainerOptions' => ['class' => 'page-item'],
                        'linkOptions' => ['class' => 'page-link'],
                        'disabledListItemSubTagOptions' => ['class' => 'page-link'],
                    ],
                ]);
            } else {
                echo Html::beginTag('div', ['class' => 'alert alert-info']);
                    echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                    echo T::t('No events available.');
                echo Html::endTag('div');
            }

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Featured events
            if (!empty($featured)) {
                echo Html::beginTag('div', ['class' => 'card mb-4']);
                    echo Html::tag('div', Html::tag('h5', T::t('Featured Events'), ['class' => 'mb-0']), ['class' => 'card-header']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                        foreach ($featured as $event) {
                            echo Html::beginTag('li', ['class' => 'mb-3']);
                                echo Html::a(Html::encode($event->content->title), ['event/view', 'slug' => $event->content->slug], ['class' => 'fw-bold']);
                                echo Html::tag('br');
                                echo Html::tag('small', Yii::$app->formatter->asDate($event->start_datetime), ['class' => 'text-muted']);
                            echo Html::endTag('li');
                        }
                        echo Html::endTag('ul');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Quick links
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::tag('div', Html::tag('h5', T::t('Quick Links'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                        echo Html::tag('li', Html::a(Html::tag('i', '', ['class' => 'fas fa-calendar me-2']) . T::t('My Registrations'), ['event/my-registrations']), ['class' => 'mb-2']);
                    echo Html::endTag('ul');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
