<?php

/**
 * Unified header item renderer
 *
 * Renders different types of menu items based on their type:
 * - link: Regular navigation link
 * - dropdown: Dropdown menu with sub-items
 * - megamenu: Mega menu with sections
 * - language: Language switcher widget
 * - theme: Theme switcher widget
 * - notification: Notification bell widget
 * - user: User dropdown menu
 *
 * @var yii\web\View $this
 * @var array $item Menu item configuration
 */

use app\helpers\HeaderHelper;
use app\widgets\LanguageWidget;
use app\widgets\ThemeWidget;
use app\widgets\NotificationBellWidget;
use yii\bootstrap5\Html;

$itemType = HeaderHelper::getItemType($item);

switch ($itemType) {
    case 'language':
        // Language switcher widget (outputs nav-link + dropdown-menu directly)
        echo Html::beginTag('li', ['class' => 'nav-item dropdown']);
            echo LanguageWidget::widget(array_merge(
                ['location' => 'header', 'type' => 'dropdown'],
                $item['config'] ?? []
            ));
        echo Html::endTag('li');
        break;

    case 'theme':
        // Theme switcher widget (uses header location config)
        // Determine wrapper class based on type
        $themeType = $item['config']['type'] ?? \app\helpers\ThemeHelper::getLocationConfig('header', 'type', 'dropdown');
        $wrapperClass = 'nav-item';
        if (in_array($themeType, ['dropdown', 'floating'])) {
            $wrapperClass .= ' dropdown';
        }
        echo Html::beginTag('li', ['class' => $wrapperClass]);
            echo ThemeWidget::widget(array_merge(
                ['location' => 'header'],
                $item['config'] ?? []
            ));
        echo Html::endTag('li');
        break;

    case 'notification':
        // Notification bell widget - wrapped in dropdown li for unified manager
        echo Html::beginTag('li', ['class' => 'nav-item dropdown']);
            echo NotificationBellWidget::widget(['headerStyle' => true]);
        echo Html::endTag('li');
        break;

    case 'user':
        // User dropdown menu
        echo $this->render('_user-dropdown', ['item' => $item]);
        break;

    case 'megamenu':
        // Mega menu item
        echo $this->render('_megamenu-item', ['item' => $item]);
        break;

    case 'dropdown':
        // Regular dropdown with sub-items
        echo $this->render('_nav-dropdown', ['item' => $item]);
        break;

    case 'link':
    default:
        // Regular navigation link
        echo $this->render('_nav-link', ['item' => $item]);
        break;
}
