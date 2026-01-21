<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\bootstrap5\Html;
use yii\web\View;
use app\helpers\T;

/**
 * ShareButtonsWidget
 *
 * Renders social sharing buttons for content.
 *
 * Usage:
 * ```php
 * // Basic usage (auto-detects current URL and title)
 * echo ShareButtonsWidget::widget();
 *
 * // With specific URL and title
 * echo ShareButtonsWidget::widget([
 *     'url' => Yii::$app->request->absoluteUrl,
 *     'title' => $model->title,
 *     'description' => $model->excerpt,
 * ]);
 *
 * // Specific platforms only
 * echo ShareButtonsWidget::widget([
 *     'platforms' => ['facebook', 'twitter', 'linkedin'],
 * ]);
 *
 * // With copy link button
 * echo ShareButtonsWidget::widget([
 *     'showCopyLink' => true,
 * ]);
 *
 * // Icon-only buttons
 * echo ShareButtonsWidget::widget([
 *     'showLabels' => false,
 *     'size' => 'lg',
 * ]);
 *
 * // Vertical layout
 * echo ShareButtonsWidget::widget([
 *     'layout' => 'vertical',
 * ]);
 *
 * // With email sharing
 * echo ShareButtonsWidget::widget([
 *     'platforms' => ['facebook', 'twitter', 'email'],
 *     'emailSubject' => 'Check out this article!',
 * ]);
 *
 * // Custom colors
 * echo ShareButtonsWidget::widget([
 *     'useNativeColors' => true,  // Use platform brand colors
 * ]);
 * ```
 */
class ShareButtonsWidget extends Widget
{
    /**
     * @var string URL to share (defaults to current page)
     */
    public $url;

    /**
     * @var string Title/text to share
     */
    public $title;

    /**
     * @var string|null Description for platforms that support it
     */
    public $description = null;

    /**
     * @var string|null Image URL for platforms that support it
     */
    public $image = null;

    /**
     * @var array Platforms to show
     * Available: 'facebook', 'twitter', 'linkedin', 'pinterest', 'whatsapp', 'telegram', 'reddit', 'email'
     */
    public $platforms = ['facebook', 'twitter', 'linkedin', 'whatsapp'];

    /**
     * @var bool Whether to show the copy link button
     */
    public $showCopyLink = false;

    /**
     * @var bool Whether to show text labels
     */
    public $showLabels = true;

    /**
     * @var string Layout: 'horizontal', 'vertical'
     */
    public $layout = 'horizontal';

    /**
     * @var string Button size: 'sm', 'md', 'lg'
     */
    public $size = 'md';

    /**
     * @var bool Whether to use platform's native brand colors
     */
    public $useNativeColors = false;

    /**
     * @var string Default button class when not using native colors
     */
    public $buttonClass = 'btn-outline-secondary';

    /**
     * @var string|null Twitter handle for mentions (without @)
     */
    public $twitterVia = null;

    /**
     * @var string|null Email subject line
     */
    public $emailSubject = null;

    /**
     * @var bool Whether to open share dialogs in new tab
     */
    public $openInNewTab = true;

    /**
     * @var bool Whether to use popup windows for sharing
     */
    public $usePopup = true;

    /**
     * @var bool Whether to translate labels
     */
    public $translate = true;

    /**
     * @var array HTML options for the container
     */
    public $options = [];

    /**
     * @var string|null Label displayed before buttons
     */
    public $label = 'Share:';

    /**
     * Platform configurations
     */
    protected static $platformConfig = [
        'facebook' => [
            'name' => 'Facebook',
            'icon' => 'fab fa-facebook-f',
            'color' => '#1877f2',
            'url' => 'https://www.facebook.com/sharer/sharer.php?u={url}',
        ],
        'twitter' => [
            'name' => 'X (Twitter)',
            'icon' => 'fab fa-x-twitter',
            'color' => '#000000',
            'url' => 'https://twitter.com/intent/tweet?url={url}&text={title}',
        ],
        'linkedin' => [
            'name' => 'LinkedIn',
            'icon' => 'fab fa-linkedin-in',
            'color' => '#0a66c2',
            'url' => 'https://www.linkedin.com/shareArticle?mini=true&url={url}&title={title}',
        ],
        'pinterest' => [
            'name' => 'Pinterest',
            'icon' => 'fab fa-pinterest-p',
            'color' => '#bd081c',
            'url' => 'https://pinterest.com/pin/create/button/?url={url}&description={title}',
        ],
        'whatsapp' => [
            'name' => 'WhatsApp',
            'icon' => 'fab fa-whatsapp',
            'color' => '#25d366',
            'url' => 'https://api.whatsapp.com/send?text={title}%20{url}',
        ],
        'telegram' => [
            'name' => 'Telegram',
            'icon' => 'fab fa-telegram-plane',
            'color' => '#0088cc',
            'url' => 'https://t.me/share/url?url={url}&text={title}',
        ],
        'reddit' => [
            'name' => 'Reddit',
            'icon' => 'fab fa-reddit-alien',
            'color' => '#ff4500',
            'url' => 'https://reddit.com/submit?url={url}&title={title}',
        ],
        'email' => [
            'name' => 'Email',
            'icon' => 'fas fa-envelope',
            'color' => '#6c757d',
            'url' => 'mailto:?subject={subject}&body={title}%20{url}',
        ],
    ];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        // Default URL to current page
        if ($this->url === null) {
            $this->url = Yii::$app->request->absoluteUrl;
        }

        // Default title to page title
        if ($this->title === null) {
            $this->title = Yii::$app->view->title ?? '';
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (empty($this->platforms) && !$this->showCopyLink) {
            return '';
        }

        // Register copy link JavaScript if needed
        if ($this->showCopyLink) {
            $this->registerCopyLinkJs();
        }

        // Register popup JavaScript if needed
        if ($this->usePopup) {
            $this->registerPopupJs();
        }

        return $this->renderButtons();
    }

    /**
     * Renders the share buttons
     * @return string
     */
    protected function renderButtons()
    {
        $containerClass = 'share-buttons';
        if ($this->layout === 'vertical') {
            $containerClass .= ' d-flex flex-column gap-2';
        } else {
            $containerClass .= ' d-flex flex-wrap gap-2 align-items-center';
        }

        $containerOptions = array_merge(['class' => $containerClass], $this->options);

        $html = Html::beginTag('div', $containerOptions);

            // Label
            if ($this->label && $this->layout === 'horizontal') {
                $labelText = $this->translate ? T::t($this->label) : $this->label;
                $html .= Html::tag('span', $labelText, ['class' => 'share-label text-muted me-1']);
            }

            // Platform buttons
            foreach ($this->platforms as $platform) {
                if (isset(static::$platformConfig[$platform])) {
                    $html .= $this->renderPlatformButton($platform);
                }
            }

            // Copy link button
            if ($this->showCopyLink) {
                $html .= $this->renderCopyLinkButton();
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders a platform share button
     * @param string $platform
     * @return string
     */
    protected function renderPlatformButton($platform)
    {
        $config = static::$platformConfig[$platform];
        $shareUrl = $this->buildShareUrl($platform, $config);

        // Button class
        $btnClass = 'btn';
        $btnClass .= ' btn-' . $this->size;

        if ($this->useNativeColors) {
            $style = 'background-color: ' . $config['color'] . '; border-color: ' . $config['color'] . '; color: white;';
        } else {
            $btnClass .= ' ' . $this->buttonClass;
            $style = '';
        }

        // Button content
        $content = Html::tag('i', '', ['class' => $config['icon']]);
        if ($this->showLabels) {
            $name = $this->translate ? T::t($config['name']) : $config['name'];
            $content .= Html::tag('span', $name, ['class' => 'ms-2']);
        }

        // Button options
        $options = [
            'class' => $btnClass,
            'title' => $this->translate ? T::t('Share on {platform}', ['platform' => $config['name']]) : 'Share on ' . $config['name'],
            'aria-label' => $this->translate ? T::t('Share on {platform}', ['platform' => $config['name']]) : 'Share on ' . $config['name'],
        ];

        if ($style) {
            $options['style'] = $style;
        }

        if ($this->openInNewTab) {
            $options['target'] = '_blank';
            $options['rel'] = 'noopener noreferrer';
        }

        if ($this->usePopup && $platform !== 'email') {
            $options['data-share-popup'] = 'true';
        }

        return Html::a($content, $shareUrl, $options);
    }

    /**
     * Builds the share URL for a platform
     * @param string $platform
     * @param array $config
     * @return string
     */
    protected function buildShareUrl($platform, $config)
    {
        $url = $config['url'];

        $replacements = [
            '{url}' => urlencode($this->url),
            '{title}' => urlencode($this->title),
            '{description}' => urlencode($this->description ?? $this->title),
            '{subject}' => urlencode($this->emailSubject ?? $this->title),
        ];

        $shareUrl = str_replace(array_keys($replacements), array_values($replacements), $url);

        // Add Twitter via handle
        if ($platform === 'twitter' && $this->twitterVia) {
            $shareUrl .= '&via=' . urlencode($this->twitterVia);
        }

        // Add image for Pinterest
        if ($platform === 'pinterest' && $this->image) {
            $shareUrl .= '&media=' . urlencode($this->image);
        }

        return $shareUrl;
    }

    /**
     * Renders the copy link button
     * @return string
     */
    protected function renderCopyLinkButton()
    {
        $btnClass = 'btn btn-' . $this->size . ' ' . $this->buttonClass;

        $content = Html::tag('i', '', ['class' => 'fas fa-link']);
        if ($this->showLabels) {
            $content .= Html::tag('span', $this->translate ? T::t('Copy Link') : 'Copy Link', ['class' => 'ms-2']);
        }

        return Html::button($content, [
            'class' => $btnClass . ' btn-copy-link',
            'data-url' => $this->url,
            'title' => $this->translate ? T::t('Copy link to clipboard') : 'Copy link to clipboard',
        ]);
    }

    /**
     * Registers the copy link JavaScript
     */
    protected function registerCopyLinkJs()
    {
        $copiedText = $this->translate ? T::t('Link copied!') : 'Link copied!';

        $js = <<<JS
document.addEventListener('click', function(e) {
    var btn = e.target.closest('.btn-copy-link');
    if (!btn) return;

    var url = btn.dataset.url;
    navigator.clipboard.writeText(url).then(function() {
        var originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i><span class="ms-2">{$copiedText}</span>';
        btn.classList.add('btn-success');
        btn.classList.remove('btn-outline-secondary');

        setTimeout(function() {
            btn.innerHTML = originalHtml;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-secondary');
        }, 2000);
    });
});
JS;

        $this->view->registerJs($js, View::POS_END, 'share-copy-link');
    }

    /**
     * Registers the popup JavaScript for share dialogs
     */
    protected function registerPopupJs()
    {
        $js = <<<JS
document.addEventListener('click', function(e) {
    var link = e.target.closest('[data-share-popup]');
    if (!link) return;

    e.preventDefault();
    var url = link.href;
    var width = 600;
    var height = 400;
    var left = (screen.width - width) / 2;
    var top = (screen.height - height) / 2;

    window.open(url, 'share', 'width=' + width + ',height=' + height + ',left=' + left + ',top=' + top + ',toolbar=no,menubar=no,scrollbars=yes');
});
JS;

        $this->view->registerJs($js, View::POS_END, 'share-popup');
    }
}
