<?php

/**
 * Private Event Password View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 * @var app\models\Content $content
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Private Event');

echo Html::beginTag('div', ['class' => 'event-password']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-md-6 col-lg-4']);

            echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                echo Html::tag('i', '', ['class' => 'fas fa-lock fa-3x text-muted mb-3']);
                echo Html::tag('h1', T::t('Private Event'), ['class' => 'h3']);
                echo Html::tag('p', T::t('This event requires a password to access.'), ['class' => 'text-muted']);
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo Html::beginForm('', 'post');

                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::tag('label', T::t('Event Password'), ['class' => 'form-label', 'for' => 'password']);
                            echo Html::passwordInput('password', '', ['class' => 'form-control form-control-lg', 'id' => 'password', 'placeholder' => T::t('Enter password...'), 'autofocus' => true]);
                        echo Html::endTag('div');

                        echo Html::beginTag('div', ['class' => 'd-grid gap-2']);
                            echo Html::submitButton(T::t('Access Event'), ['class' => 'btn btn-primary btn-lg']);
                            echo Html::a(T::t('Back to Events'), ['event/index'], ['class' => 'btn btn-outline-secondary']);
                        echo Html::endTag('div');

                    echo Html::endForm();

                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
