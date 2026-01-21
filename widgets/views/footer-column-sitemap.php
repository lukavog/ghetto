<?php

/** @var yii\web\View $this */
/** @var array $column */

use app\helpers\FooterHelper;
use yii\helpers\Html;
use yii\helpers\Url;

$source = $column['source'] ?? 'header';
$showOnlyFooterItems = $column['showOnlyFooterItems'] ?? true;

// Get sitemap items from header
$items = [];
if ($source === 'header') {
    $items = FooterHelper::getHeaderSitemapItems();
}

?>

<?php if (!empty($items)): ?>
    <div class="footer-sitemap">
        <ul class="list-unstyled">
            <?php foreach ($items as $item): ?>
                <li>
                    <a href="<?php echo Url::to($item['url']) ?>" class="footer-link">
                        <?php echo Html::encode($item['label']) ?>
                    </a>
                    <?php if (!empty($item['items'])): ?>
                        <ul class="list-unstyled ms-3">
                            <?php foreach ($item['items'] as $subItem): ?>
                                <li>
                                    <a href="<?php echo Url::to($subItem['url']) ?>" class="footer-link">
                                        <?php echo Html::encode($subItem['label']) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
