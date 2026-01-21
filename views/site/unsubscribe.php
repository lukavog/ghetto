<?php

/** @var yii\web\View $this */
/** @var app\models\Subscriber $subscriber */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Unsubscribe from Newsletter');
SeoHelper::setTitle($this->title);
$this->params['breadcrumbs'][] = $this->title;
?>
<?php
echo Html::beginTag('div', ['class' => 'site-unsubscribe']);
    echo Html::beginTag('div', ['class' => 'text-center']);
        echo Html::tag('h1', Html::encode($this->title), []);

        if ($subscriber) {
            echo Html::beginTag('div', ['class' => 'alert alert-info', 'role' => 'alert']);
                echo Html::tag('p', T::t('You are about to unsubscribe') . ' ' . Html::tag('strong', Html::encode($subscriber->email)) . ' ' . T::t('from our newsletter.'), []);
                echo Html::tag('p', T::t('We\'re sorry to see you go!'), ['class' => 'mb-0']);
            echo Html::endTag('div');

            echo Html::tag('p', T::t('You will no longer receive our newsletter emails. You can resubscribe at any time.'), ['class' => 'text-muted']);

            $form = ActiveForm::begin([
                'id' => 'unsubscribe-form',
                'method' => 'post',
            ]);

            echo Html::beginTag('div', ['class' => 'form-group']);
                echo Html::submitButton(T::t('Confirm Unsubscribe'), [
                    'class' => 'btn btn-danger',
                    'name' => 'unsubscribe-button'
                ]);
                echo ' ';
                echo Html::a(T::t('Cancel'), ['site/index'], ['class' => 'btn btn-secondary']);
            echo Html::endTag('div');

            ActiveForm::end();
        } else {
            echo Html::beginTag('div', ['class' => 'alert alert-warning', 'role' => 'alert']);
                echo Html::tag('h4', T::t('Invalid Link'), ['class' => 'alert-heading']);
                echo Html::tag('p', T::t('The unsubscribe link is invalid or has expired.'), []);
            echo Html::endTag('div');

            echo Html::tag('p', Html::a(T::t('Go to Homepage'), ['site/index'], ['class' => 'btn btn-secondary']), []);
        }
    echo Html::endTag('div');
echo Html::endTag('div');
?>
