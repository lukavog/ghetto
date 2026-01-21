<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Json;
use app\helpers\PixelHelper;
use app\helpers\CookieConsentHelper;
use app\models\Pixel;

/**
 * PixelWidget
 *
 * Renders marketing/analytics pixels with GDPR-compliant cookie consent integration.
 * Supports immediate loading for essential pixels and deferred loading based on user consent.
 *
 * Usage:
 * ```php
 * // In layout head section (views/layouts/main.php)
 * <?php $this->head() ?>
 * echo PixelWidget::widget(['position' => 'head']);
 * </head>
 *
 * // In layout body section (before </body>)
 * echo PixelWidget::widget(['position' => 'body']);
 * <?php $this->endBody() ?>
 * </body>
 * ```
 *
 * Supported Pixel Providers (13 built-in):
 * - Facebook Pixel (Meta)
 * - Google Analytics 4 (GA4)
 * - Google Tag Manager (GTM)
 * - TikTok Pixel
 * - LinkedIn Insight Tag
 * - Pinterest Tag
 * - Twitter/X Pixel
 * - Snapchat Pixel
 * - Klaviyo
 * - Criteo
 * - Bing UET
 * - Reddit Pixel
 * - Custom scripts
 *
 * Cookie Consent Integration:
 * ```php
 * // Pixels are categorized by consent requirement:
 * // - 'none': Load immediately (essential pixels)
 * // - 'analytics': Load only with analytics consent
 * // - 'marketing': Load only with marketing consent
 *
 * // When CookieConsentWidget is enabled, pixels auto-load
 * // when user grants the appropriate consent category.
 * ```
 *
 * Configuration via params.php 'pixels' section:
 * ```php
 * 'pixels' => [
 *     'enabled' => true,
 *     'respectCookieConsent' => true,  // Integrate with cookie consent
 *     'productionOnly' => true,        // Only load in production
 * ],
 * ```
 *
 * Admin Management:
 * - Manage pixels at /admin/pixels
 * - Enable/disable individual pixels
 * - Set consent categories per pixel
 * - Add custom head/body scripts
 *
 * Debugging:
 * - Check browser DevTools Network tab for pixel requests
 * - Verify consent cookie contains expected categories
 * - Pixels only load in production unless productionOnly=false
 *
 * Related:
 * - PixelHelper - for checking pixel status
 * - CookieConsentWidget - for GDPR consent management
 * - Pixel model - database model for pixel configuration
 *
 * @see \app\helpers\PixelHelper
 * @see \app\helpers\CookieConsentHelper
 * @see \app\models\Pixel
 */
class PixelWidget extends Widget
{
    /**
     * @var string Position: 'head' or 'body'
     */
    public $position = 'head';

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (!PixelHelper::shouldRender()) {
            return '';
        }

        $output = '';

        // Get pixels based on consent preference
        $respectConsent = PixelHelper::getConfig('respectCookieConsent', true);

        if ($respectConsent && CookieConsentHelper::isEnabled()) {
            // Render with consent-aware loading
            $output .= $this->renderWithConsent();
        } else {
            // Render all pixels directly
            $output .= $this->renderDirect();
        }

        return $output;
    }

    /**
     * Render pixels with consent-aware loading
     */
    protected function renderWithConsent()
    {
        $output = '';

        // Get all pixels (unfiltered)
        $allPixels = PixelHelper::getActivePixels(false);

        // Group pixels by consent category
        $pixelsByConsent = [
            Pixel::CONSENT_NONE => [],
            Pixel::CONSENT_ANALYTICS => [],
            Pixel::CONSENT_MARKETING => [],
        ];

        foreach ($allPixels as $pixel) {
            $pixelsByConsent[$pixel->consent_category][] = $pixel;
        }

        // Render "no consent required" pixels immediately
        foreach ($pixelsByConsent[Pixel::CONSENT_NONE] as $pixel) {
            $output .= $this->renderPixel($pixel);
        }

        // For consent-required pixels, use JavaScript to check consent
        if ($this->position === 'head') {
            $output .= $this->renderConsentAwareScript($pixelsByConsent);
        }

        // Body scripts for GTM noscript
        if ($this->position === 'body') {
            foreach ($pixelsByConsent[Pixel::CONSENT_NONE] as $pixel) {
                if ($pixel->provider === Pixel::PROVIDER_GTM) {
                    $output .= $pixel->getGtmNoScript();
                }
            }
        }

        return $output;
    }

    /**
     * Render all pixels directly (no consent check)
     */
    protected function renderDirect()
    {
        $output = '';
        $pixels = PixelHelper::getActivePixels(false);

        foreach ($pixels as $pixel) {
            $output .= $this->renderPixel($pixel);
        }

        return $output;
    }

    /**
     * Render a single pixel
     */
    protected function renderPixel(Pixel $pixel)
    {
        return $pixel->renderScript($this->position);
    }

    /**
     * Render consent-aware JavaScript that loads pixels based on cookie consent
     */
    protected function renderConsentAwareScript($pixelsByConsent)
    {
        // Prepare pixel scripts as JSON for JavaScript injection
        $analyticsScripts = [];
        $marketingScripts = [];

        foreach ($pixelsByConsent[Pixel::CONSENT_ANALYTICS] as $pixel) {
            $script = $pixel->renderScript('head');
            if (!empty($script)) {
                $analyticsScripts[] = [
                    'id' => $pixel->id,
                    'name' => $pixel->name,
                    'provider' => $pixel->provider,
                    'script' => $script,
                ];
            }
        }

        foreach ($pixelsByConsent[Pixel::CONSENT_MARKETING] as $pixel) {
            $script = $pixel->renderScript('head');
            if (!empty($script)) {
                $marketingScripts[] = [
                    'id' => $pixel->id,
                    'name' => $pixel->name,
                    'provider' => $pixel->provider,
                    'script' => $script,
                ];
            }
        }

        // If no consent-required pixels, return empty
        if (empty($analyticsScripts) && empty($marketingScripts)) {
            return '';
        }

        $analyticsJson = Json::encode($analyticsScripts);
        $marketingJson = Json::encode($marketingScripts);
        $cookieName = CookieConsentHelper::getCookieName();

        $js = <<<JS
<!-- Marketing Pixels (Consent-Aware) -->
<script>
(function() {
    var COOKIE_NAME = '{$cookieName}';
    var analyticsPixels = {$analyticsJson};
    var marketingPixels = {$marketingJson};
    var loadedPixels = {};

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        if (match) return decodeURIComponent(match[2]);
        return null;
    }

    function getConsent() {
        var cookie = getCookie(COOKIE_NAME);
        if (!cookie) return null;
        try { return JSON.parse(cookie); } catch(e) { return null; }
    }

    function hasConsent(category) {
        var consent = getConsent();
        return consent && consent[category] === true;
    }

    function loadPixels(pixels) {
        pixels.forEach(function(pixel) {
            if (loadedPixels[pixel.id]) return;
            loadedPixels[pixel.id] = true;

            var div = document.createElement('div');
            div.innerHTML = pixel.script;

            // Process script tags
            var scripts = div.querySelectorAll('script');
            scripts.forEach(function(oldScript) {
                var newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach(function(attr) {
                    newScript.setAttribute(attr.name, attr.value);
                });
                if (oldScript.src) {
                    newScript.src = oldScript.src;
                } else {
                    newScript.textContent = oldScript.textContent;
                }
                document.head.appendChild(newScript);
            });

            // Process noscript/img tags (append to body)
            var noscripts = div.querySelectorAll('noscript');
            noscripts.forEach(function(noscript) {
                document.body.insertAdjacentHTML('beforeend', noscript.innerHTML);
            });
        });
    }

    function checkAndLoadPixels() {
        if (hasConsent('analytics')) loadPixels(analyticsPixels);
        if (hasConsent('marketing')) loadPixels(marketingPixels);
    }

    // Check immediately
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', checkAndLoadPixels);
    } else {
        checkAndLoadPixels();
    }

    // Also check periodically for consent changes
    var lastCookie = getCookie(COOKIE_NAME);
    setInterval(function() {
        var currentCookie = getCookie(COOKIE_NAME);
        if (currentCookie !== lastCookie) {
            lastCookie = currentCookie;
            checkAndLoadPixels();
        }
    }, 1000);
})();
</script>
<!-- End Marketing Pixels -->
JS;

        return $js;
    }
}
