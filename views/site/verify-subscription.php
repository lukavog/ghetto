<?php

/** @var yii\web\View $this */
/** @var app\models\Subscriber $subscriber */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Subscription Confirmed');
SeoHelper::setTitle($this->title);
$this->params['breadcrumbs'][] = $this->title;
?>
<?php
echo Html::beginTag('div', ['class' => 'site-verify-subscription']);
    echo Html::beginTag('div', ['class' => 'text-center']);
        echo Html::tag('h1', Html::encode($this->title), []);

        if ($subscriber && $subscriber->isActive()) {
            echo Html::beginTag('div', ['class' => 'alert alert-success', 'role' => 'alert']);
                echo Html::tag('h4', T::t('Thank You!'), ['class' => 'alert-heading']);
                echo Html::tag('p', T::t('Your email address') . ' ' . Html::tag('strong', Html::encode($subscriber->email)) . ' ' . T::t('has been successfully verified.'), []);
                echo Html::tag('hr', '', []);
                echo Html::tag('p', T::t('You\'ll now receive our newsletter with the latest updates and news.'), ['class' => 'mb-0']);
            echo Html::endTag('div');

            echo Html::tag('p', Html::a(T::t('Go to Homepage'), ['site/index'], ['class' => 'btn btn-primary']), []);
        } else {
            echo Html::beginTag('div', ['class' => 'alert alert-warning', 'role' => 'alert']);
                echo Html::tag('h4', T::t('Verification Failed'), ['class' => 'alert-heading']);
                echo Html::tag('p', T::t('We couldn\'t verify your subscription. The link may have expired or is invalid.'), []);
            echo Html::endTag('div');

            echo Html::tag('p', Html::a(T::t('Go to Homepage'), ['site/index'], ['class' => 'btn btn-secondary']), []);
        }
    echo Html::endTag('div');
echo Html::endTag('div');
?>
