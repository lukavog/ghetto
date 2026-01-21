<?php

/** @var yii\web\View $this */
/** @var string $copyrightText */
/** @var array $copyrightConfig */

use yii\helpers\Html;

$alignment = $copyrightConfig['alignment'] ?? 'center';
$customClass = $copyrightConfig['customClass'] ?? '';

$alignmentClass = match ($alignment) {
    'left' => 'text-start',
    'right' => 'text-end',
    default => 'text-center',
};

$class = 'footer-copyright mt-3 ' . $alignmentClass;
if ($customClass) {
    $class .= ' ' . $customClass;
}
?>

<div class="<?php echo $class ?>">
    <small class="text-muted">
        <?php echo Html::encode($copyrightText) ?>
    </small>
</div>
