<?php

/** @var yii\web\View $this */
/** @var array $column */

use app\helpers\FooterHelper;
use yii\helpers\Html;

// Get copyright configuration
$copyrightText = FooterHelper::getCopyrightText();
$copyrightConfig = FooterHelper::getConfig('copyright', []);
$alignment = $copyrightConfig['alignment'] ?? 'left';

// CSS class for alignment
$alignmentClass = '';
switch ($alignment) {
    case 'center':
        $alignmentClass = 'text-center';
        break;
    case 'right':
        $alignmentClass = 'text-end';
        break;
    case 'left':
    default:
        $alignmentClass = 'text-start';
        break;
}
?>

<div class="footer-copyright <?php echo $alignmentClass ?>">
    <?php echo $copyrightText ?>
</div>
