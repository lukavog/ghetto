<?php

/**
 * Event View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 * @var app\models\Content $content
 * @var app\models\ContentEventTicket[] $tickets
 * @var app\models\ContentEventRegistration|null $userRegistration
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\SeoHelper;
use app\helpers\ContentHelper;
use app\widgets\AttachmentsWidget;

$this->title = $content->title;
SeoHelper::setTitle($this->title);
if ($content->excerpt) {
    SeoHelper::setDescription($content->excerpt);
}

echo Html::beginTag('div', ['class' => 'event-view']);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Header
            echo Html::beginTag('div', ['class' => 'event-header mb-4']);
                if ($content->is_featured) {
                    echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-star me-1']) . T::t('Featured Event'), ['class' => 'badge bg-warning text-dark mb-2']);
                }
                echo Html::tag('h1', Html::encode($content->title), ['class' => 'display-5']);

                // Meta
                echo Html::beginTag('div', ['class' => 'text-muted mb-3']);
                    echo Html::tag('i', '', ['class' => 'far fa-calendar me-1']);
                    echo $event->getFormattedDateRange();
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Featured image
            if ($content->featured_image) {
                echo Html::img($content->getFeaturedImageUrl(), [
                    'class' => 'img-fluid rounded mb-4',
                    'alt' => Html::encode($content->title),
                ]);
            }

            // Content body
            echo Html::beginTag('div', ['class' => 'event-body mb-4']);
                if ($content->blocks) {
                    echo ContentHelper::renderBlocks($content);
                } elseif ($content->excerpt) {
                    echo Html::tag('p', Html::encode($content->excerpt), ['class' => 'lead']);
                }
            echo Html::endTag('div');

            // Location details
            if (!$event->is_online && $event->location_name) {
                echo Html::beginTag('div', ['class' => 'card mb-4']);
                    echo Html::tag('div', Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-2']) . T::t('Location'), ['class' => 'mb-0']), ['class' => 'card-header']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h6', Html::encode($event->location_name));
                        if ($event->location_address) {
                            echo Html::tag('p', Html::encode($event->location_address), ['class' => 'mb-1']);
                        }
                        if ($event->location_city || $event->location_country) {
                            echo Html::tag('p', Html::encode(implode(', ', array_filter([$event->location_city, $event->location_country]))), ['class' => 'mb-0 text-muted']);
                        }
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Online event info
            if ($event->is_online && $event->online_platform) {
                echo Html::beginTag('div', ['class' => 'card mb-4']);
                    echo Html::tag('div', Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-video me-2']) . T::t('Online Event'), ['class' => 'mb-0']), ['class' => 'card-header']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('p', T::t('This event will be held online via {platform}.', ['platform' => Html::encode($event->online_platform)]), ['class' => 'mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Attachments section
            echo AttachmentsWidget::widget([
                'entityType' => 'ContentEvent',
                'entityId' => $event->id,
                'layout' => 'list',
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Registration card
            echo Html::beginTag('div', ['class' => 'card mb-4 sticky-top', 'style' => 'top: 20px;']);
                echo Html::tag('div', Html::tag('h5', T::t('Registration'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    // Check if already registered
                    if ($userRegistration) {
                        echo Html::beginTag('div', ['class' => 'alert alert-success mb-3']);
                            echo Html::tag('i', '', ['class' => 'fas fa-check-circle me-2']);
                            echo T::t('You are registered for this event!');
                        echo Html::endTag('div');
                        echo Html::a(T::t('View My Registration'), ['event/registration', 'token' => $userRegistration->confirmation_token], ['class' => 'btn btn-outline-primary w-100']);

                    } elseif ($event->isRegistrationOpen()) {
                        // Show tickets
                        if (!empty($tickets)) {
                            echo Html::beginTag('ul', ['class' => 'list-group list-group-flush mb-3']);
                            foreach ($tickets as $ticket) {
                                echo Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center px-0']);
                                    echo Html::beginTag('div');
                                        echo Html::tag('strong', Html::encode($ticket->name));
                                        if ($ticket->description) {
                                            echo Html::tag('br');
                                            echo Html::tag('small', Html::encode($ticket->description), ['class' => 'text-muted']);
                                        }
                                    echo Html::endTag('div');
                                    echo Html::tag('span', $ticket->getFormattedPrice(), ['class' => 'badge bg-primary rounded-pill']);
                                echo Html::endTag('li');
                            }
                            echo Html::endTag('ul');

                            echo Html::a(
                                Html::tag('i', '', ['class' => 'fas fa-ticket-alt me-2']) . T::t('Register Now'),
                                ['event/register', 'slug' => $content->slug],
                                ['class' => 'btn btn-primary btn-lg w-100']
                            );
                        } else {
                            echo Html::tag('p', T::t('No tickets available.'), ['class' => 'text-muted mb-0']);
                        }

                    } else {
                        echo Html::beginTag('div', ['class' => 'alert alert-secondary mb-0']);
                            echo Html::tag('i', '', ['class' => 'fas fa-lock me-2']);
                            echo T::t('Registration is currently closed.');
                        echo Html::endTag('div');
                    }

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Event details card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', T::t('Details'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);

                        // Date
                        echo Html::beginTag('li', ['class' => 'mb-2']);
                            echo Html::tag('i', '', ['class' => 'far fa-calendar-alt me-2 text-muted']);
                            echo Html::tag('strong', T::t('Date:'));
                            echo ' ' . Yii::$app->formatter->asDate($event->start_datetime);
                        echo Html::endTag('li');

                        // Time
                        echo Html::beginTag('li', ['class' => 'mb-2']);
                            echo Html::tag('i', '', ['class' => 'far fa-clock me-2 text-muted']);
                            echo Html::tag('strong', T::t('Time:'));
                            echo ' ' . Yii::$app->formatter->asTime($event->start_datetime, 'short');
                            if ($event->end_datetime) {
                                echo ' - ' . Yii::$app->formatter->asTime($event->end_datetime, 'short');
                            }
                        echo Html::endTag('li');

                        // Timezone
                        if ($event->timezone) {
                            echo Html::beginTag('li', ['class' => 'mb-2']);
                                echo Html::tag('i', '', ['class' => 'fas fa-globe me-2 text-muted']);
                                echo Html::tag('strong', T::t('Timezone:'));
                                echo ' ' . Html::encode($event->timezone);
                            echo Html::endTag('li');
                        }

                        // Capacity
                        if ($event->capacity) {
                            $registrationCount = $event->getRegistrations()->andWhere(['status' => ['confirmed', 'attended']])->count();
                            $spotsLeft = max(0, $event->capacity - $registrationCount);
                            echo Html::beginTag('li', ['class' => 'mb-2']);
                                echo Html::tag('i', '', ['class' => 'fas fa-users me-2 text-muted']);
                                echo Html::tag('strong', T::t('Spots Left:'));
                                echo ' ' . $spotsLeft . '/' . $event->capacity;
                            echo Html::endTag('li');
                        }

                    echo Html::endTag('ul');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Add to calendar
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-body text-center']);
                    echo Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-calendar-plus me-2']) . T::t('Add to Calendar'),
                        ['event/calendar', 'slug' => $content->slug],
                        ['class' => 'btn btn-outline-secondary']
                    );
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
