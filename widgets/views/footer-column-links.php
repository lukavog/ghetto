<?php

/** @var yii\web\View $this */
/** @var array $column */

use app\helpers\T;
use yii\helpers\Html;
use yii\helpers\Url;

$sections = $column['sections'] ?? [];

?>

<div class="footer-links">
    <?php foreach ($sections as $section): ?>
        <?php
        $heading = $section['heading'] ?? '';
        $links = $section['links'] ?? [];
        ?>
        <?php if ($heading): ?>
            <h6 class="footer-links-heading"><?php echo Html::encode(T::t($heading)) ?></h6>
        <?php endif; ?>
        <ul class="list-unstyled">
            <?php foreach ($links as $link): ?>
                <?php
                $visible = $link['visible'] ?? true;
                if (!$visible) {
                    continue;
                }
                $label = T::t($link['label']);
                $url = $link['url'] ?? '#';
                ?>
                <li>
                    <a href="<?php echo Url::to($url) ?>" class="footer-link">
                        <?php echo Html::encode($label) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>
</div>
