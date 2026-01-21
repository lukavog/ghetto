<?php

namespace app\widgets;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * HeroSectionWidget
 *
 * Renders a configurable hero section for landing pages.
 *
 * Usage:
 * ```php
 * // Basic hero
 * echo HeroSectionWidget::widget([
 *     'title' => 'Welcome to Our Platform',
 *     'subtitle' => 'The best solution for your needs.',
 *     'primaryButton' => ['label' => 'Get Started', 'url' => ['/signup']],
 * ]);
 *
 * // With badge and secondary button
 * echo HeroSectionWidget::widget([
 *     'badge' => 'New Release',
 *     'title' => 'Build Production-Ready Apps',
 *     'subtitle' => 'A battle-tested Yii2 template with all the features you need.',
 *     'primaryButton' => ['label' => 'Explore Features', 'url' => ['/features']],
 *     'secondaryButton' => ['label' => 'View Documentation', 'url' => ['/docs']],
 * ]);
 *
 * // With background image
 * echo HeroSectionWidget::widget([
 *     'title' => 'Amazing Product',
 *     'subtitle' => 'Transform your workflow today.',
 *     'backgroundImage' => '@web/images/hero-bg.jpg',
 *     'overlay' => true,
 *     'overlayOpacity' => 0.6,
 * ]);
 *
 * // Dark variant
 * echo HeroSectionWidget::widget([
 *     'title' => 'Dark Mode Hero',
 *     'variant' => 'dark',
 * ]);
 *
 * // Full height hero
 * echo HeroSectionWidget::widget([
 *     'title' => 'Full Screen Hero',
 *     'fullHeight' => true,
 *     'centered' => true,
 * ]);
 *
 * // With custom content below buttons
 * echo HeroSectionWidget::widget([
 *     'title' => 'Our Platform',
 *     'primaryButton' => [...],
 *     'extraContent' => '<p class="small text-muted mt-3">No credit card required</p>',
 * ]);
 * ```
 */
class HeroSectionWidget extends Widget
{
    /**
     * @var string|null Badge text displayed above title
     */
    public $badge = null;

    /**
     * @var string|null Badge CSS class
     */
    public $badgeClass = 'badge badge-accent mb-3 px-3 py-2';

    /**
     * @var string Main title
     */
    public $title = '';

    /**
     * @var string Title CSS class
     */
    public $titleClass = 'display-3 fw-bold mb-4';

    /**
     * @var string|null Subtitle/description text
     */
    public $subtitle = null;

    /**
     * @var string Subtitle CSS class
     */
    public $subtitleClass = 'lead text-muted mb-4';

    /**
     * @var int|null Max width for subtitle in pixels
     */
    public $subtitleMaxWidth = 700;

    /**
     * @var array|null Primary button configuration ['label' => string, 'url' => array|string, 'class' => string, 'options' => array]
     */
    public $primaryButton = null;

    /**
     * @var array|null Secondary button configuration
     */
    public $secondaryButton = null;

    /**
     * @var array Additional buttons
     */
    public $buttons = [];

    /**
     * @var string Primary button default class
     */
    public $primaryButtonClass = 'btn btn-brand-primary btn-lg px-4';

    /**
     * @var string Secondary button default class
     */
    public $secondaryButtonClass = 'btn btn-outline-secondary btn-lg px-4';

    /**
     * @var string|null Background image URL
     */
    public $backgroundImage = null;

    /**
     * @var string|null Background color
     */
    public $backgroundColor = null;

    /**
     * @var bool Whether to add a dark overlay on background image
     */
    public $overlay = false;

    /**
     * @var float Overlay opacity (0-1)
     */
    public $overlayOpacity = 0.5;

    /**
     * @var string Hero variant: 'light', 'dark', 'primary', 'gradient'
     */
    public $variant = 'light';

    /**
     * @var bool Whether to make hero full viewport height
     */
    public $fullHeight = false;

    /**
     * @var bool Whether to vertically center content
     */
    public $centered = true;

    /**
     * @var string Padding class
     */
    public $padding = 'py-5';

    /**
     * @var string|null Extra content HTML displayed after buttons
     */
    public $extraContent = null;

    /**
     * @var string|null Section data attribute for scroll tracking
     */
    public $sectionName = 'Hero';

    /**
     * @var bool Whether to translate text content
     */
    public $translate = true;

    /**
     * @var array HTML options for the container
     */
    public $options = [];

    /**
     * @var bool Whether to use a container wrapper
     */
    public $useContainer = true;

    /**
     * @var string Container class
     */
    public $containerClass = 'container';

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        // Build outer container options
        $outerOptions = $this->buildOuterOptions();

        $html .= Html::beginTag('div', $outerOptions);

            // Overlay for background images
            if ($this->overlay && $this->backgroundImage) {
                $html .= Html::tag('div', '', [
                    'class' => 'position-absolute top-0 start-0 w-100 h-100',
                    'style' => 'background: rgba(0,0,0,' . $this->overlayOpacity . '); z-index: 1;',
                ]);
            }

            // Content wrapper
            $contentClass = 'position-relative';
            if ($this->overlay) {
                $contentClass .= ' z-index: 2;';
            }

            if ($this->useContainer) {
                $html .= Html::beginTag('div', ['class' => $this->containerClass, 'style' => $this->overlay ? 'position: relative; z-index: 2;' : '']);
            }

                // Badge
                if ($this->badge) {
                    $badgeText = $this->translate ? T::t($this->badge) : $this->badge;
                    $html .= Html::tag('span', $badgeText, ['class' => $this->badgeClass]);
                }

                // Title
                if ($this->title) {
                    $titleText = $this->translate ? T::t($this->title) : $this->title;
                    $html .= Html::tag('h1', $titleText, ['class' => $this->titleClass]);
                }

                // Subtitle
                if ($this->subtitle) {
                    $subtitleText = $this->translate ? T::t($this->subtitle) : $this->subtitle;
                    $subtitleOptions = ['class' => $this->subtitleClass];
                    if ($this->subtitleMaxWidth && $this->centered) {
                        $subtitleOptions['class'] .= ' mx-auto';
                        $subtitleOptions['style'] = 'max-width: ' . $this->subtitleMaxWidth . 'px;';
                    }
                    $html .= Html::tag('p', $subtitleText, $subtitleOptions);
                }

                // Buttons
                $html .= $this->renderButtons();

                // Extra content
                if ($this->extraContent) {
                    $html .= $this->extraContent;
                }

            if ($this->useContainer) {
                $html .= Html::endTag('div');
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Builds the outer container options
     * @return array
     */
    protected function buildOuterOptions()
    {
        $options = array_merge([
            'class' => $this->buildOuterClass(),
        ], $this->options);

        // Section name for tracking
        if ($this->sectionName) {
            $options['data-section'] = $this->translate ? T::t($this->sectionName) : $this->sectionName;
        }

        // Build style
        $style = [];

        if ($this->backgroundImage) {
            $style[] = 'background-image: url(' . $this->backgroundImage . ')';
            $style[] = 'background-size: cover';
            $style[] = 'background-position: center';
            $options['class'] .= ' position-relative';
        }

        if ($this->backgroundColor) {
            $style[] = 'background-color: ' . $this->backgroundColor;
        }

        if ($this->fullHeight) {
            $style[] = 'min-height: 100vh';
        }

        if (!empty($style)) {
            $options['style'] = implode('; ', $style);
        }

        return $options;
    }

    /**
     * Builds the outer container CSS class
     * @return string
     */
    protected function buildOuterClass()
    {
        $class = 'hero-section';

        // Padding
        $class .= ' ' . $this->padding;

        // Alignment
        if ($this->centered) {
            $class .= ' text-center';
        }

        // Vertical centering for full height
        if ($this->fullHeight) {
            $class .= ' d-flex align-items-center';
        }

        // Variant
        switch ($this->variant) {
            case 'dark':
                $class .= ' bg-dark text-light';
                break;
            case 'primary':
                $class .= ' bg-primary text-white';
                break;
            case 'gradient':
                $class .= ' bg-gradient';
                break;
        }

        return $class;
    }

    /**
     * Renders the button group
     * @return string
     */
    protected function renderButtons()
    {
        $allButtons = [];

        // Primary button
        if ($this->primaryButton) {
            $allButtons[] = array_merge([
                'class' => $this->primaryButtonClass,
            ], $this->primaryButton);
        }

        // Secondary button
        if ($this->secondaryButton) {
            $allButtons[] = array_merge([
                'class' => $this->secondaryButtonClass,
            ], $this->secondaryButton);
        }

        // Additional buttons
        $allButtons = array_merge($allButtons, $this->buttons);

        if (empty($allButtons)) {
            return '';
        }

        $html = Html::beginTag('div', ['class' => 'd-flex gap-3 justify-content-center flex-wrap']);

        foreach ($allButtons as $button) {
            $label = $button['label'] ?? '';
            $url = $button['url'] ?? '#';
            $class = $button['class'] ?? 'btn btn-secondary btn-lg px-4';
            $icon = $button['icon'] ?? null;
            $options = $button['options'] ?? [];

            $buttonOptions = array_merge(['class' => $class], $options);

            $content = '';
            if ($icon) {
                $content .= Html::tag('i', '', ['class' => $icon . ' me-2']);
            }
            $content .= $this->translate ? T::t($label) : $label;

            $html .= Html::a($content, $url, $buttonOptions);
        }

        $html .= Html::endTag('div');

        return $html;
    }
}
