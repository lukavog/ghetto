<?php
/**
 * Welcome Email - Plain Text Version
 */

use app\helpers\T;

/** @var app\models\User $user */

$loginUrl = Yii::$app->urlManager->createAbsoluteUrl(['site/login']);
?>
<?php echo T::t('Welcome to {siteName}!', ['siteName' => Yii::$app->name]); ?>

============================================================

<?php echo T::t('Hello {username}!', ['username' => $user->username]); ?>


<?php echo T::t('Thank you for creating an account with us. We are excited to have you on board!'); ?>


<?php echo T::t('Your account has been successfully created and you can now login to access all features.'); ?>


<?php echo T::t('Login to your account:'); ?>

<?php echo $loginUrl; ?>


------------------------------------------------------------
<?php echo T::t('If you have any questions or need assistance, please do not hesitate to contact us.'); ?>

