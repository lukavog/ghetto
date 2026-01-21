<?php
/**
 * Mega Menu Footer Partial
 *
 * Renders the footer links bar at the bottom of a mega menu.
 *
 * @var array $footer Footer configuration with links
 */

use yii\helpers\Html;
use yii\helpers\Url;
use app\helpers\T;

$links = $footer['links'] ?? [];
?>

<?php echo Html::beginTag('div', ['class' => 'megamenu-footer']); ?>

    <?php echo Html::beginTag('div', ['class' => 'megamenu-footer__links']); ?>
        <?php foreach ($links as $link): ?>
            <?php
            $url = is_array($link['url']) ? Url::to($link['url']) : $link['url'];

            // Build link content
            $linkContent = '';
            if (!empty($link['icon'])) {
                $linkContent .= Html::tag('i', '', ['class' => $link['icon']]);
            }
            $linkContent .= Html::encode($link['label']);

            // Determine link class
            $linkClass = !empty($link['class']) ? $link['class'] : 'megamenu-footer__link';

            echo Html::a($linkContent, $url, [
                'class' => $linkClass,
            ]);
            ?>
        <?php endforeach; ?>
    <?php echo Html::endTag('div'); ?>

<?php echo Html::endTag('div'); ?>
