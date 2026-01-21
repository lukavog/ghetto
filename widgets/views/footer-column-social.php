<?php

/** @var yii\web\View $this */
/** @var array $column */

use app\helpers\FooterHelper;

// Get social links from helper
$socialLinks = FooterHelper::getSocialLinks();
$socialConfig = FooterHelper::getSocialConfig();

?>

<?php echo $this->render('footer-social', [
    'socialLinks' => $socialLinks,
    'socialConfig' => $socialConfig,
]) ?>
