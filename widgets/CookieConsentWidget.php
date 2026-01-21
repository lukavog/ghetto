<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;
use app\helpers\CookieConsentHelper;
use app\helpers\T;

/**
 * CookieConsentWidget
 *
 * GDPR-compliant cookie consent banner widget.
 *
 * Usage:
 *   // In layout file (typically before </body>)
 *   <?php echo CookieConsentWidget::widget() ?>
 *
 *   // With custom options
 *   <?php echo CookieConsentWidget::widget([
 *       'position' => 'bottom',
 *       'layout' => 'bar',
 *   ]) ?>
 */
class CookieConsentWidget extends Widget
{
    /**
     * @var string Banner position: 'bottom', 'top', 'floating'
     */
    public $position;

    /**
     * @var string Banner layout: 'bar', 'box', 'modal'
     */
    public $layout;

    /**
     * @var string Additional CSS classes
     */
    public $customClass = '';

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        // Load defaults from configuration
        if ($this->position === null) {
            $this->position = CookieConsentHelper::getPosition();
        }

        if ($this->layout === null) {
            $this->layout = CookieConsentHelper::getLayout();
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Check if feature is enabled and banner should be shown
        if (!CookieConsentHelper::shouldShowBanner()) {
            return '';
        }

        // Register CSS and JS
        $this->registerAssets();

        // Build banner
        return $this->renderBanner();
    }

    /**
     * Register CSS and JavaScript assets
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // Register CSS
        $css = $this->generateCss();
        $view->registerCss($css);

        // Register JavaScript
        $js = $this->generateJs();
        $view->registerJs($js, View::POS_END);
    }

    /**
     * Render the cookie consent banner
     *
     * @return string
     */
    protected function renderBanner()
    {
        $classes = $this->buildCssClasses();
        $categories = CookieConsentHelper::getCategories();

        $output = '';

        // Main banner container
        $output .= Html::beginTag('div', [
            'id' => 'cookie-consent-banner',
            'class' => $classes,
            'role' => 'dialog',
            'aria-label' => T::t('Cookie consent'),
            'aria-modal' => 'false',
        ]);

            // Banner content wrapper
            $output .= Html::beginTag('div', ['class' => 'cookie-consent-content']);

                // Icon
                $output .= Html::tag('div',
                    Html::tag('i', '', ['class' => 'fas fa-cookie-bite']),
                    ['class' => 'cookie-consent-icon']
                );

                // Text content
                $output .= Html::beginTag('div', ['class' => 'cookie-consent-text']);
                    $output .= Html::tag('p', CookieConsentHelper::getMessage(), ['class' => 'cookie-consent-message mb-0']);

                    // Policy link
                    if (CookieConsentHelper::showPolicyLink()) {
                        $output .= ' ';
                        $output .= Html::a(
                            T::t('Learn more'),
                            CookieConsentHelper::getPolicyUrl(),
                            ['class' => 'cookie-consent-policy-link', 'target' => '_blank']
                        );
                    }
                $output .= Html::endTag('div');

                // Buttons
                $output .= Html::beginTag('div', ['class' => 'cookie-consent-buttons']);

                    // Customize button
                    if (CookieConsentHelper::showCustomizeButton()) {
                        $output .= Html::button(
                            CookieConsentHelper::getCustomizeButtonText(),
                            [
                                'class' => 'btn btn-outline-secondary btn-sm cookie-consent-customize',
                                'type' => 'button',
                                'data-action' => 'customize',
                            ]
                        );
                    }

                    // Decline button
                    if (CookieConsentHelper::showDeclineButton()) {
                        $output .= Html::button(
                            CookieConsentHelper::getDeclineButtonText(),
                            [
                                'class' => 'btn btn-outline-secondary btn-sm cookie-consent-decline',
                                'type' => 'button',
                                'data-action' => 'decline',
                            ]
                        );
                    }

                    // Accept button
                    $output .= Html::button(
                        CookieConsentHelper::getAcceptButtonText(),
                        [
                            'class' => 'btn btn-primary btn-sm cookie-consent-accept',
                            'type' => 'button',
                            'data-action' => 'accept',
                        ]
                    );

                $output .= Html::endTag('div');

            $output .= Html::endTag('div');

            // Customize panel (hidden by default)
            if (CookieConsentHelper::showCustomizeButton()) {
                $output .= $this->renderCustomizePanel($categories);
            }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render the customize preferences panel
     *
     * @param array $categories
     * @return string
     */
    protected function renderCustomizePanel($categories)
    {
        $output = '';

        $output .= Html::beginTag('div', [
            'id' => 'cookie-consent-customize',
            'class' => 'cookie-consent-customize-panel',
            'style' => 'display: none;',
        ]);

            $output .= Html::tag('h5', T::t('Cookie Preferences'), ['class' => 'mb-3']);

            $output .= Html::beginTag('div', ['class' => 'cookie-consent-categories']);

                foreach ($categories as $name => $config) {
                    $label = T::t($config['label'] ?? ucfirst($name));
                    $description = T::t($config['description'] ?? '');
                    $required = !empty($config['required']);
                    $default = $config['default'] ?? false;

                    $output .= Html::beginTag('div', ['class' => 'cookie-consent-category mb-2']);

                        $output .= Html::beginTag('div', ['class' => 'form-check form-switch']);

                            $output .= Html::checkbox("cookie_category[{$name}]", $required || $default, [
                                'class' => 'form-check-input',
                                'id' => 'cookie-category-' . $name,
                                'data-category' => $name,
                                'disabled' => $required,
                            ]);

                            $output .= Html::tag('label', $label, [
                                'class' => 'form-check-label fw-bold',
                                'for' => 'cookie-category-' . $name,
                            ]);

                            if ($required) {
                                $output .= ' ';
                                $output .= Html::tag('span', T::t('(Required)'), ['class' => 'text-muted small']);
                            }

                        $output .= Html::endTag('div');

                        if (!empty($description)) {
                            $output .= Html::tag('small', $description, ['class' => 'text-muted d-block ms-4']);
                        }

                    $output .= Html::endTag('div');
                }

            $output .= Html::endTag('div');

            // Save preferences button
            $output .= Html::beginTag('div', ['class' => 'cookie-consent-customize-buttons mt-3']);
                $output .= Html::button(T::t('Save Preferences'), [
                    'class' => 'btn btn-primary btn-sm',
                    'type' => 'button',
                    'data-action' => 'save-preferences',
                ]);
                $output .= Html::button(T::t('Cancel'), [
                    'class' => 'btn btn-outline-secondary btn-sm ms-2',
                    'type' => 'button',
                    'data-action' => 'cancel-customize',
                ]);
            $output .= Html::endTag('div');

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Build CSS classes for the banner
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['cookie-consent-banner'];

        // Position
        $classes[] = 'cookie-consent-position-' . $this->position;

        // Layout
        $classes[] = 'cookie-consent-layout-' . $this->layout;

        // Custom class
        if (!empty($this->customClass)) {
            $classes[] = $this->customClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Generate CSS styles
     *
     * @return string
     */
    protected function generateCss()
    {
        return <<<CSS
/* Cookie Consent Banner */
.cookie-consent-banner {
    position: fixed;
    left: 0;
    right: 0;
    z-index: 9999;
    background: var(--bg-primary);
    border-top: 1px solid var(--border-default);
    box-shadow: var(--shadow-md);
    padding: 1rem;
    animation: cookieConsentSlideIn 0.3s ease-out;
}

.cookie-consent-position-bottom {
    bottom: 0;
}

.cookie-consent-position-top {
    top: 0;
    border-top: none;
    border-bottom: 1px solid var(--border-default);
    box-shadow: var(--shadow-md);
}

.cookie-consent-position-floating {
    bottom: 20px;
    left: 20px;
    right: auto;
    max-width: 400px;
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-default);
}

.cookie-consent-layout-box {
    max-width: 500px;
    margin: 0 auto;
    border-radius: 0.5rem;
}

.cookie-consent-content {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 1rem;
    max-width: 1200px;
    margin: 0 auto;
}

.cookie-consent-icon {
    font-size: 2rem;
    color: var(--color-warning-500);
}

.cookie-consent-text {
    flex: 1;
    min-width: 200px;
}

.cookie-consent-message {
    margin: 0;
    color: var(--text-primary);
}

.cookie-consent-policy-link {
    white-space: nowrap;
}

.cookie-consent-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

/* Override Bootstrap btn-primary to use design system orange */
.cookie-consent-banner .btn-primary {
    background-color: var(--color-primary-500);
    border-color: var(--color-primary-500);
}

.cookie-consent-banner .btn-primary:hover,
.cookie-consent-banner .btn-primary:focus {
    background-color: var(--color-primary-600);
    border-color: var(--color-primary-600);
}

.cookie-consent-banner .btn-primary:active {
    background-color: var(--color-primary-700);
    border-color: var(--color-primary-700);
}

.cookie-consent-customize-panel {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border-default);
}

.cookie-consent-category {
    padding: 0.5rem;
    background: var(--bg-tertiary);
    border-radius: var(--radius-md);
}

/* Animation */
@keyframes cookieConsentSlideIn {
    from {
        transform: translateY(100%);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.cookie-consent-position-top {
    animation-name: cookieConsentSlideInTop;
}

@keyframes cookieConsentSlideInTop {
    from {
        transform: translateY(-100%);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .cookie-consent-content {
        flex-direction: column;
        text-align: center;
    }

    .cookie-consent-buttons {
        justify-content: center;
        width: 100%;
    }

    .cookie-consent-position-floating {
        left: 10px;
        right: 10px;
        max-width: none;
    }
}

/* Dark mode support - handled automatically via design system tokens */
[data-theme="dark"] .cookie-consent-banner {
    background: var(--bg-primary);
    border-color: var(--border-default);
}

[data-theme="dark"] .cookie-consent-category {
    background: var(--bg-secondary);
}
CSS;
    }

    /**
     * Generate JavaScript code
     *
     * @return string
     */
    protected function generateJs()
    {
        $cookieName = CookieConsentHelper::getCookieName();
        $cookieExpiry = CookieConsentHelper::getCookieExpiry();

        return <<<JS
(function() {
    const banner = document.getElementById('cookie-consent-banner');
    const customizePanel = document.getElementById('cookie-consent-customize');

    if (!banner) return;

    // Cookie functions
    function setCookie(name, value, days) {
        const expires = new Date();
        expires.setTime(expires.getTime() + (days * 24 * 60 * 60 * 1000));
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + expires.toUTCString() + '; path=/; SameSite=Lax' + secure;
    }

    function hideBanner() {
        banner.style.animation = 'none';
        banner.style.transition = 'transform 0.3s ease-in, opacity 0.3s ease-in';
        banner.style.transform = 'translateY(100%)';
        banner.style.opacity = '0';
        setTimeout(() => banner.remove(), 300);
    }

    function getPreferences() {
        const prefs = {};
        const checkboxes = customizePanel.querySelectorAll('input[data-category]');
        checkboxes.forEach(cb => {
            prefs[cb.dataset.category] = cb.checked;
        });
        return prefs;
    }

    // Event handlers
    banner.addEventListener('click', function(e) {
        const action = e.target.dataset.action;

        switch (action) {
            case 'accept':
                // Accept all
                const allPrefs = {};
                const cats = customizePanel.querySelectorAll('input[data-category]');
                cats.forEach(cb => allPrefs[cb.dataset.category] = true);
                setCookie('{$cookieName}', JSON.stringify(allPrefs), {$cookieExpiry});
                hideBanner();
                break;

            case 'decline':
                // Necessary only
                const necessaryPrefs = {};
                const allCats = customizePanel.querySelectorAll('input[data-category]');
                allCats.forEach(cb => {
                    necessaryPrefs[cb.dataset.category] = cb.disabled; // Only required ones
                });
                setCookie('{$cookieName}', JSON.stringify(necessaryPrefs), {$cookieExpiry});
                hideBanner();
                break;

            case 'customize':
                customizePanel.style.display = customizePanel.style.display === 'none' ? 'block' : 'none';
                break;

            case 'cancel-customize':
                customizePanel.style.display = 'none';
                break;

            case 'save-preferences':
                const prefs = getPreferences();
                setCookie('{$cookieName}', JSON.stringify(prefs), {$cookieExpiry});
                hideBanner();
                break;
        }
    });
})();
JS;
    }
}
