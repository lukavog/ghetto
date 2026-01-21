<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;
use app\helpers\GalleryHelper;
use app\helpers\AnimationHelper;
use app\helpers\T;

/**
 * GalleryWidget
 *
 * Displays images and videos in various layouts with lightbox support.
 *
 * Usage:
 *   // Simple URL array
 *   <?php echo GalleryWidget::widget(['images' => ['/img/1.jpg', '/img/2.jpg']]) ?>
 *
 *   // From File IDs
 *   <?php echo GalleryWidget::widget(['fileIds' => [1, 2, 3], 'layout' => 'masonry']) ?>
 *
 *   // From entity attachments
 *   <?php echo GalleryWidget::widget(['entityType' => 'Product', 'entityId' => $product->id]) ?>
 *
 *   // From gallery album
 *   <?php echo GalleryWidget::widget(['gallerySlug' => 'portfolio-2024', 'layout' => 'carousel']) ?>
 *
 *   // Mixed media with videos
 *   <?php echo GalleryWidget::widget([
 *       'images' => ['/img/photo.jpg', 'https://youtube.com/watch?v=abc'],
 *       'layout' => 'grid',
 *   ]) ?>
 */
class GalleryWidget extends Widget
{
    // ============================================================
    // Image Sources (use one)
    // ============================================================

    /**
     * @var array|null Array of image URLs, data arrays, or mixed content
     */
    public $images;

    /**
     * @var array|null Array of File model IDs
     */
    public $fileIds;

    /**
     * @var string|null Entity type for EntityAttachment lookup
     */
    public $entityType;

    /**
     * @var int|null Entity ID for EntityAttachment lookup
     */
    public $entityId;

    /**
     * @var int|null Gallery album ID
     */
    public $galleryId;

    /**
     * @var string|null Gallery album slug
     */
    public $gallerySlug;

    // ============================================================
    // Layout Options
    // ============================================================

    /**
     * @var string Layout type: 'grid', 'masonry', 'carousel', 'lightbox'
     */
    public $layout = 'grid';

    /**
     * @var int Number of columns for grid/masonry layout (2-6)
     */
    public $columns = 4;

    /**
     * @var int Maximum number of items to display
     */
    public $limit = 20;

    /**
     * @var string Aspect ratio for thumbnails: '1:1', '4:3', '16:9', '3:2', 'auto'
     */
    public $aspectRatio = '4:3';

    // ============================================================
    // Display Options
    // ============================================================

    /**
     * @var bool Show image captions
     */
    public $showCaptions;

    /**
     * @var bool Enable lazy loading
     */
    public $lazyLoad;

    /**
     * @var bool Show download button in lightbox
     */
    public $showDownload;

    /**
     * @var int Thumbnail size in pixels
     */
    public $thumbnailSize = 400;

    // ============================================================
    // Lightbox Options
    // ============================================================

    /**
     * @var bool Enable lightbox on click
     */
    public $lightboxEnabled;

    // ============================================================
    // Carousel Options
    // ============================================================

    /**
     * @var bool Auto-advance slides
     */
    public $autoplay = true;

    /**
     * @var int Slide interval in milliseconds
     */
    public $interval = 5000;

    /**
     * @var bool Show slide indicators
     */
    public $showIndicators = true;

    /**
     * @var bool Show prev/next controls
     */
    public $showControls = true;

    /**
     * @var bool Use fade transition
     */
    public $fade = false;

    // ============================================================
    // Animation Options
    // ============================================================

    /**
     * @var string|null AOS animation name
     */
    public $animation;

    /**
     * @var int Animation delay between items (ms)
     */
    public $animationDelay = 100;

    // ============================================================
    // Styling Options
    // ============================================================

    /**
     * @var string|null Section title
     */
    public $title;

    /**
     * @var string|null Section subtitle
     */
    public $subtitle;

    /**
     * @var string Additional CSS class
     */
    public $customClass = '';

    /**
     * @var string Gap between items (CSS value)
     */
    public $gap = 'var(--space-4)';

    // ============================================================
    // Internal Properties
    // ============================================================

    /**
     * @var array Normalized items for rendering
     */
    protected $items = [];

    /**
     * @var string Unique ID for this widget instance
     */
    protected $uniqueId;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        $this->uniqueId = 'gallery-' . $this->getId();

        // Load defaults from config
        if ($this->showCaptions === null) {
            $this->showCaptions = GalleryHelper::showCaptions();
        }

        if ($this->lazyLoad === null) {
            $this->lazyLoad = GalleryHelper::lazyLoadEnabled();
        }

        if ($this->showDownload === null) {
            $this->showDownload = GalleryHelper::showDownload();
        }

        if ($this->lightboxEnabled === null) {
            $this->lightboxEnabled = GalleryHelper::lightboxEnabled();
        }

        if ($this->animation === null && GalleryHelper::getConfig('animation.enabled', true)) {
            $this->animation = GalleryHelper::getConfig('animation.default', 'fade-up');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        if (!GalleryHelper::isEnabled()) {
            return '';
        }

        // Load images from configured source
        $this->loadImages();

        if (empty($this->items)) {
            return '';
        }

        // Apply limit
        if ($this->limit > 0 && count($this->items) > $this->limit) {
            $this->items = array_slice($this->items, 0, $this->limit);
        }

        // Register assets
        $this->registerAssets();

        // Render widget
        return $this->renderWidget();
    }

    /**
     * Load images from the configured source
     */
    protected function loadImages()
    {
        // From direct images array
        if (!empty($this->images)) {
            $this->items = array_map([GalleryHelper::class, 'normalizeItem'], $this->images);
            return;
        }

        // From File IDs
        if (!empty($this->fileIds)) {
            $this->items = GalleryHelper::getImagesFromIds($this->fileIds);
            return;
        }

        // From entity attachments
        if (!empty($this->entityType) && !empty($this->entityId)) {
            $this->items = GalleryHelper::getImagesFromEntity($this->entityType, $this->entityId);
            return;
        }

        // From gallery by ID
        if (!empty($this->galleryId)) {
            $this->items = GalleryHelper::getImagesFromGallery($this->galleryId);
            return;
        }

        // From gallery by slug
        if (!empty($this->gallerySlug)) {
            $this->items = GalleryHelper::getImagesFromSlug($this->gallerySlug);
            return;
        }
    }

    /**
     * Render the widget
     *
     * @return string
     */
    protected function renderWidget()
    {
        $output = '';

        // Widget container
        $classes = [
            'gallery-widget',
            'gallery-layout-' . $this->layout,
        ];
        if (!empty($this->customClass)) {
            $classes[] = $this->customClass;
        }

        $output .= Html::beginTag('div', ['class' => implode(' ', $classes), 'id' => $this->uniqueId]);

            // Title section
            if (!empty($this->title) || !empty($this->subtitle)) {
                $output .= Html::beginTag('div', ['class' => 'gallery-header text-center mb-4']);
                    if (!empty($this->title)) {
                        $output .= Html::tag('h2', Html::encode(T::t($this->title)), ['class' => 'gallery-title']);
                    }
                    if (!empty($this->subtitle)) {
                        $output .= Html::tag('p', Html::encode(T::t($this->subtitle)), ['class' => 'gallery-subtitle text-muted']);
                    }
                $output .= Html::endTag('div');
            }

            // Render based on layout
            switch ($this->layout) {
                case 'masonry':
                    $output .= $this->renderMasonry();
                    break;
                case 'carousel':
                    $output .= $this->renderCarousel();
                    break;
                case 'lightbox':
                    $output .= $this->renderLightboxOnly();
                    break;
                case 'grid':
                default:
                    $output .= $this->renderGrid();
                    break;
            }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render grid layout
     *
     * @return string
     */
    protected function renderGrid()
    {
        $colClass = $this->getColumnClass();
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'row', 'style' => '--bs-gutter-x: ' . $this->gap . '; --bs-gutter-y: ' . $this->gap]);

        foreach ($this->items as $index => $item) {
            $animationAttrs = $this->getAnimationAttrs($index);
            $output .= Html::beginTag('div', array_merge(['class' => $colClass], $animationAttrs));
                $output .= $this->renderItem($item, $index);
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render masonry layout
     *
     * @return string
     */
    protected function renderMasonry()
    {
        $output = '';

        $output .= Html::beginTag('div', [
            'class' => 'gallery-masonry',
            'style' => "column-count: {$this->columns}; column-gap: {$this->gap};",
        ]);

        foreach ($this->items as $index => $item) {
            $animationAttrs = $this->getAnimationAttrs($index);
            $output .= Html::beginTag('div', array_merge([
                'class' => 'gallery-masonry-item',
                'style' => 'break-inside: avoid; margin-bottom: ' . $this->gap . ';',
            ], $animationAttrs));
                $output .= $this->renderItem($item, $index, false); // No aspect ratio for masonry
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render carousel layout
     *
     * @return string
     */
    protected function renderCarousel()
    {
        $carouselId = $this->uniqueId . '-carousel';
        $output = '';

        $carouselClass = 'carousel slide';
        if ($this->fade) {
            $carouselClass .= ' carousel-fade';
        }

        $carouselOptions = [
            'id' => $carouselId,
            'class' => $carouselClass,
        ];

        if ($this->autoplay) {
            $carouselOptions['data-bs-ride'] = 'carousel';
            $carouselOptions['data-bs-interval'] = $this->interval;
        }

        $output .= Html::beginTag('div', $carouselOptions);

            // Indicators
            if ($this->showIndicators && count($this->items) > 1) {
                $output .= Html::beginTag('div', ['class' => 'carousel-indicators']);
                foreach ($this->items as $index => $item) {
                    $output .= Html::tag('button', '', [
                        'type' => 'button',
                        'data-bs-target' => '#' . $carouselId,
                        'data-bs-slide-to' => $index,
                        'class' => $index === 0 ? 'active' : '',
                        'aria-current' => $index === 0 ? 'true' : null,
                        'aria-label' => 'Slide ' . ($index + 1),
                    ]);
                }
                $output .= Html::endTag('div');
            }

            // Slides
            $output .= Html::beginTag('div', ['class' => 'carousel-inner']);
            foreach ($this->items as $index => $item) {
                $output .= Html::beginTag('div', ['class' => 'carousel-item' . ($index === 0 ? ' active' : '')]);
                    $output .= $this->renderCarouselItem($item, $index);
                $output .= Html::endTag('div');
            }
            $output .= Html::endTag('div');

            // Controls
            if ($this->showControls && count($this->items) > 1) {
                $output .= Html::tag('button',
                    Html::tag('span', '', ['class' => 'carousel-control-prev-icon', 'aria-hidden' => 'true']) .
                    Html::tag('span', T::t('Previous'), ['class' => 'visually-hidden']),
                    ['class' => 'carousel-control-prev', 'type' => 'button', 'data-bs-target' => '#' . $carouselId, 'data-bs-slide' => 'prev']
                );
                $output .= Html::tag('button',
                    Html::tag('span', '', ['class' => 'carousel-control-next-icon', 'aria-hidden' => 'true']) .
                    Html::tag('span', T::t('Next'), ['class' => 'visually-hidden']),
                    ['class' => 'carousel-control-next', 'type' => 'button', 'data-bs-target' => '#' . $carouselId, 'data-bs-slide' => 'next']
                );
            }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render lightbox-only layout (thumbnails in a row)
     *
     * @return string
     */
    protected function renderLightboxOnly()
    {
        $output = '';

        $output .= Html::beginTag('div', [
            'class' => 'gallery-lightbox-grid d-flex flex-wrap',
            'style' => 'gap: ' . $this->gap . ';',
        ]);

        foreach ($this->items as $index => $item) {
            $animationAttrs = $this->getAnimationAttrs($index);
            $output .= Html::beginTag('div', array_merge([
                'class' => 'gallery-lightbox-thumb',
                'style' => 'width: ' . $this->thumbnailSize . 'px;',
            ], $animationAttrs));
                $output .= $this->renderItem($item, $index);
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render a single gallery item
     *
     * @param array $item Normalized item data
     * @param int $index Item index
     * @param bool $useAspectRatio Whether to apply aspect ratio
     * @return string
     */
    protected function renderItem($item, $index, $useAspectRatio = true)
    {
        $output = '';
        $isVideo = ($item['type'] ?? 'image') === 'video';

        // Wrapper with aspect ratio
        $wrapperClass = 'gallery-item position-relative overflow-hidden';
        $wrapperStyle = '';

        if ($useAspectRatio && $this->aspectRatio !== 'auto') {
            $wrapperClass .= ' gallery-aspect-ratio';
            $wrapperStyle = '--gallery-aspect-ratio: ' . $this->getAspectRatioValue() . ';';
        }

        // Link for lightbox
        $linkAttrs = [
            'class' => 'gallery-link d-block h-100 glightbox',
            'data-gallery' => $this->uniqueId,
        ];

        if ($isVideo && !empty($item['video_embed'])) {
            $linkAttrs['href'] = $item['video_embed'];
            $linkAttrs['data-type'] = 'video';
        } else {
            $linkAttrs['href'] = $item['url'] ?? '';
            $linkAttrs['data-type'] = 'image';
        }

        if (!empty($item['caption'])) {
            $linkAttrs['data-title'] = $item['caption'];
        }

        if (!$this->lightboxEnabled) {
            unset($linkAttrs['class']);
            $linkAttrs['class'] = 'gallery-link d-block h-100';
        }

        $output .= Html::beginTag('div', ['class' => $wrapperClass, 'style' => $wrapperStyle]);

            if ($this->lightboxEnabled) {
                $output .= Html::beginTag('a', $linkAttrs);
            } else {
                $output .= Html::beginTag('div', ['class' => 'gallery-link d-block h-100']);
            }

                // Image
                $imgAttrs = [
                    'class' => 'gallery-image w-100 h-100 object-fit-cover',
                    'alt' => $item['alt'] ?? '',
                ];

                if ($this->lazyLoad) {
                    $imgAttrs['loading'] = 'lazy';
                }

                $output .= Html::img($item['thumbnail'] ?? $item['url'], $imgAttrs);

                // Video play icon overlay
                if ($isVideo) {
                    $output .= Html::beginTag('div', ['class' => 'gallery-video-overlay position-absolute top-50 start-50 translate-middle']);
                        $output .= Html::tag('i', '', ['class' => 'fas fa-play-circle fa-3x text-white']);
                    $output .= Html::endTag('div');
                }

                // Caption overlay
                if ($this->showCaptions && !empty($item['caption'])) {
                    $output .= Html::beginTag('div', ['class' => 'gallery-caption position-absolute bottom-0 start-0 end-0 p-2 bg-dark bg-opacity-75']);
                        $output .= Html::tag('span', Html::encode($item['caption']), ['class' => 'text-white small']);
                    $output .= Html::endTag('div');
                }

            if ($this->lightboxEnabled) {
                $output .= Html::endTag('a');
            } else {
                $output .= Html::endTag('div');
            }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render a carousel item
     *
     * @param array $item
     * @param int $index
     * @return string
     */
    protected function renderCarouselItem($item, $index)
    {
        $output = '';
        $isVideo = ($item['type'] ?? 'image') === 'video';

        // For lightbox, wrap in link
        if ($this->lightboxEnabled) {
            $linkAttrs = [
                'class' => 'glightbox d-block',
                'data-gallery' => $this->uniqueId,
            ];

            if ($isVideo && !empty($item['video_embed'])) {
                $linkAttrs['href'] = $item['video_embed'];
                $linkAttrs['data-type'] = 'video';
            } else {
                $linkAttrs['href'] = $item['url'] ?? '';
                $linkAttrs['data-type'] = 'image';
            }

            if (!empty($item['caption'])) {
                $linkAttrs['data-title'] = $item['caption'];
            }

            $output .= Html::beginTag('a', $linkAttrs);
        }

        // Image
        $imgAttrs = [
            'class' => 'd-block w-100',
            'alt' => $item['alt'] ?? '',
            'style' => 'max-height: 600px; object-fit: contain;',
        ];

        if ($this->lazyLoad && $index > 0) {
            $imgAttrs['loading'] = 'lazy';
        }

        $output .= Html::img($item['thumbnail'] ?? $item['url'], $imgAttrs);

        // Video play icon
        if ($isVideo) {
            $output .= Html::beginTag('div', ['class' => 'position-absolute top-50 start-50 translate-middle']);
                $output .= Html::tag('i', '', ['class' => 'fas fa-play-circle fa-5x text-white opacity-75']);
            $output .= Html::endTag('div');
        }

        if ($this->lightboxEnabled) {
            $output .= Html::endTag('a');
        }

        // Caption
        if ($this->showCaptions && !empty($item['caption'])) {
            $output .= Html::beginTag('div', ['class' => 'carousel-caption d-none d-md-block']);
                $output .= Html::tag('p', Html::encode($item['caption']), ['class' => 'mb-0']);
            $output .= Html::endTag('div');
        }

        return $output;
    }

    /**
     * Get Bootstrap column class based on columns setting
     *
     * @return string
     */
    protected function getColumnClass()
    {
        $map = [
            2 => 'col-6',
            3 => 'col-6 col-md-4',
            4 => 'col-6 col-md-4 col-lg-3',
            5 => 'col-6 col-md-4 col-lg-2-4',
            6 => 'col-6 col-md-4 col-lg-2',
        ];

        return $map[$this->columns] ?? 'col-6 col-md-4 col-lg-3';
    }

    /**
     * Get aspect ratio CSS value
     *
     * @return string
     */
    protected function getAspectRatioValue()
    {
        $map = [
            '1:1' => '1 / 1',
            '4:3' => '4 / 3',
            '16:9' => '16 / 9',
            '3:2' => '3 / 2',
        ];

        return $map[$this->aspectRatio] ?? '4 / 3';
    }

    /**
     * Get animation attributes for an item
     *
     * @param int $index
     * @return array
     */
    protected function getAnimationAttrs($index)
    {
        if (empty($this->animation)) {
            return [];
        }

        return [
            'data-aos' => $this->animation,
            'data-aos-delay' => $index * $this->animationDelay,
            'data-aos-duration' => GalleryHelper::getConfig('animation.duration', 600),
        ];
    }

    /**
     * Register CSS and JS assets
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // Register GLightbox if lightbox is enabled
        if ($this->lightboxEnabled) {
            $view->registerCssFile('@web/vendor/glightbox/glightbox.min.css');
            $view->registerJsFile('@web/vendor/glightbox/glightbox.min.js', ['position' => View::POS_END]);

            // Initialize GLightbox
            $lightboxConfig = [
                'selector' => '.glightbox[data-gallery="' . $this->uniqueId . '"]',
                'touchNavigation' => true,
                'loop' => GalleryHelper::getConfig('lightbox.loop', true),
                'zoomable' => GalleryHelper::getConfig('lightbox.zoomable', true),
                'draggable' => GalleryHelper::getConfig('lightbox.draggable', true),
                'slideEffect' => GalleryHelper::getConfig('lightbox.slideEffect', 'fade'),
                'closeOnOutsideClick' => GalleryHelper::getConfig('lightbox.closeOnOutsideClick', true),
            ];

            if ($this->showDownload) {
                $lightboxConfig['svg'] = [
                    'download' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21 15-9 9-9-9"/><path d="M12 24V0"/></svg>',
                ];
            }

            $configJson = Json::encode($lightboxConfig);

            $view->registerJs("
                if (typeof GLightbox !== 'undefined') {
                    GLightbox({$configJson});
                }
            ", View::POS_READY);
        }

        // Register CSS
        $this->registerCss();
    }

    /**
     * Register widget CSS
     */
    protected function registerCss()
    {
        $css = <<<CSS
/* Gallery Widget */
.gallery-widget {
    padding: 1rem 0;
}

.gallery-header {
    margin-bottom: 2rem;
}

.gallery-title {
    margin-bottom: 0.5rem;
}

/* Aspect ratio container */
.gallery-aspect-ratio {
    aspect-ratio: var(--gallery-aspect-ratio, 4 / 3);
}

/* Gallery item */
.gallery-item {
    border-radius: var(--radius-md);
    background: var(--bg-secondary);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.gallery-item:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}

.gallery-link {
    text-decoration: none;
    cursor: pointer;
}

.gallery-image {
    border-radius: var(--radius-md);
    transition: opacity 0.2s ease;
}

.gallery-item:hover .gallery-image {
    opacity: 0.9;
}

/* Video overlay */
.gallery-video-overlay {
    pointer-events: none;
    opacity: 0.8;
    transition: opacity 0.2s ease;
}

.gallery-item:hover .gallery-video-overlay {
    opacity: 1;
}

/* Caption overlay */
.gallery-caption {
    opacity: 0;
    transition: opacity 0.2s ease;
    border-radius: 0 0 var(--radius-md) var(--radius-md);
}

.gallery-item:hover .gallery-caption {
    opacity: 1;
}

/* Masonry responsive */
@media (max-width: 992px) {
    .gallery-masonry {
        column-count: 3 !important;
    }
}

@media (max-width: 768px) {
    .gallery-masonry {
        column-count: 2 !important;
    }
}

@media (max-width: 576px) {
    .gallery-masonry {
        column-count: 1 !important;
    }
}

/* Carousel adjustments */
.gallery-layout-carousel .carousel {
    background: var(--bg-secondary);
    border-radius: var(--radius-lg);
    overflow: hidden;
}

.gallery-layout-carousel .carousel-indicators {
    margin-bottom: 0.5rem;
}

.gallery-layout-carousel .carousel-indicators button {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background-color: var(--color-primary-500);
    opacity: 0.5;
}

.gallery-layout-carousel .carousel-indicators button.active {
    opacity: 1;
}

/* Lightbox grid */
.gallery-lightbox-thumb {
    flex-shrink: 0;
}

/* 5-column grid fix */
.col-lg-2-4 {
    flex: 0 0 auto;
    width: 20%;
}

@media (max-width: 992px) {
    .col-lg-2-4 {
        width: 33.333333%;
    }
}

@media (max-width: 768px) {
    .col-lg-2-4 {
        width: 50%;
    }
}

/* Dark mode */
[data-theme="dark"] .gallery-item {
    background: var(--bg-tertiary);
}

[data-theme="dark"] .gallery-layout-carousel .carousel {
    background: var(--bg-tertiary);
}

/* GLightbox customization */
.gslide-description {
    background: var(--bg-secondary) !important;
}

.gslide-title {
    color: var(--text-primary) !important;
}
CSS;

        $this->getView()->registerCss($css);
    }
}
