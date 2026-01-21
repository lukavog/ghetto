<?php

/** @var yii\web\View $this */
/** @var array $column */
/** @var int $index */

use app\helpers\LanguageHelper;
use app\helpers\FooterHelper;
use app\helpers\SubscriberHelper;
use app\widgets\LanguageWidget;
use app\widgets\NewsletterWidget;
use yii\helpers\Html;
use app\helpers\T;
use yii\helpers\Url;

$type = $column['type'] ?? 'html';
$title = T::t($column['title']) ?? '';

?>

<?php if ($title): ?>
    <h5 class="footer-column-title"><?php echo Html::encode($title) ?></h5>
<?php endif; ?>

<?php
// Render based on column type
switch ($type) {
    case 'html':
        echo $this->render('footer-column-html', ['column' => $column]);
        break;

    case 'links':
        echo $this->render('footer-column-links', ['column' => $column]);
        break;

    case 'sitemap':
        echo $this->render('footer-column-sitemap', ['column' => $column]);
        break;

    case 'social':
        echo $this->render('footer-column-social', ['column' => $column]);
        break;

    case 'newsletter':
        echo $this->render('footer-column-newsletter', ['column' => $column]);
        break;

    case 'language':
        echo $this->render('footer-column-language', ['column' => $column]);
        break;

    case 'copyright':
        echo $this->render('footer-column-copyright', ['column' => $column]);
        break;

    default:
        // Unknown type, render as HTML
        echo $this->render('footer-column-html', ['column' => $column]);
        break;
}
?>
