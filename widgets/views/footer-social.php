<?php

/** @var yii\web\View $this */
/** @var array $socialLinks */
/** @var array $socialConfig */

use app\helpers\T;
use yii\helpers\Html;

$title = $socialConfig['title'] ?? 'Follow Us';
$customClass = $socialConfig['customClass'] ?? '';
$alignment = $socialConfig['alignment'] ?? 'center';

$alignmentClass = match ($alignment) {
    'left' => 'text-start',
    'right' => 'text-end',
    default => 'text-center',
};

$justifyClass = match ($alignment) {
    'left' => 'justify-content-start',
    'right' => 'justify-content-end',
    default => 'justify-content-center',
};

$class = 'footer-social mt-3 ' . $alignmentClass;
if ($customClass) {
    $class .= ' ' . $customClass;
}

if (!empty($socialLinks)) {
    echo Html::beginTag('div', ['class' => $class]);
        if ($title) {
            echo Html::tag('h6', Html::encode(T::t($title)), ['class' => 'footer-social-title']);
        }
        echo Html::beginTag('div', ['class' => 'footer-social-links ' . $justifyClass]);
            foreach ($socialLinks as $link) {
                $platform = $link['platform'] ?? '';
                $url = $link['url'] ?? '#';
                $icon = $link['icon'] ?? 'fas fa-link';
                $label = ucfirst($platform);

                echo Html::a(
                    Html::tag('i', '', ['class' => $icon]),
                    $url,
                    [
                        'class' => 'footer-social-link',
                        'target' => '_blank',
                        'rel' => 'noopener noreferrer',
                        'title' => $label,
                    ]
                );
            }
        echo Html::endTag('div');
    echo Html::endTag('div');
}
