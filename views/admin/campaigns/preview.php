<?php

/**
 * Campaign Email Preview
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 * @var string $html
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Preview: {name}', ['name' => $model->name]);

// Minimal layout for email preview
$this->beginPage();

echo '<!DOCTYPE html>';
echo Html::beginTag('html', ['lang' => Yii::$app->language]);

echo Html::beginTag('head');
    echo Html::tag('meta', '', ['charset' => Yii::$app->charset]);
    echo Html::tag('meta', '', ['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1']);
    echo Html::tag('title', Html::encode($this->title));
    echo Html::tag('style', '
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 20px;
        }
        .preview-header {
            background: #fff;
            border-bottom: 1px solid #ddd;
            padding: 15px 20px;
            margin: -20px -20px 20px -20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .preview-header h5 {
            margin: 0;
            color: #333;
        }
        .preview-meta {
            color: #666;
            font-size: 14px;
        }
        .preview-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .preview-email {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
        }
        .preview-email-header {
            background: #f8f9fa;
            border-bottom: 1px solid #ddd;
            padding: 15px 20px;
        }
        .preview-email-header strong {
            display: block;
            margin-bottom: 5px;
        }
        .preview-email-body {
            padding: 20px;
        }
        .btn-back {
            display: inline-block;
            padding: 8px 16px;
            background: #6c757d;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }
        .btn-back:hover {
            background: #5a6268;
            color: #fff;
        }
    ');
echo Html::endTag('head');

echo Html::beginTag('body');
    $this->beginBody();

    // Preview header bar
    echo Html::beginTag('div', ['class' => 'preview-header']);
        echo Html::beginTag('div');
            echo Html::tag('h5', Html::encode($model->name));
            echo Html::tag('span', T::t('Email Preview'), ['class' => 'preview-meta']);
        echo Html::endTag('div');
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left', 'style' => 'margin-right: 5px']) . T::t('Back to Campaign'),
            ['view', 'id' => $model->id],
            ['class' => 'btn-back']
        );
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'preview-container']);
        echo Html::beginTag('div', ['class' => 'preview-email']);

            // Email header
            echo Html::beginTag('div', ['class' => 'preview-email-header']);
                echo Html::tag('strong', T::t('Subject: {subject}', ['subject' => Html::encode($model->subject)]));
                echo Html::tag('div', T::t('From: {from}', ['from' => Html::encode($model->from_name . ' <' . $model->from_email . '>')]), ['class' => 'preview-meta']);
                if ($model->preview_text) {
                    echo Html::tag('div', T::t('Preview: {text}', ['text' => Html::encode($model->preview_text)]), ['class' => 'preview-meta', 'style' => 'margin-top: 5px; font-style: italic;']);
                }
            echo Html::endTag('div');

            // Email body
            echo Html::beginTag('div', ['class' => 'preview-email-body']);
                echo $html;
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

    $this->endBody();
echo Html::endTag('body');

echo Html::endTag('html');

$this->endPage();
