<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\web\View;
use app\helpers\TestimonialHelper;
use app\helpers\T;
use app\models\Testimonial;

/**
 * TestimonialWidget
 *
 * Displays customer testimonials in various layouts.
 *
 * Usage:
 *   // Default grid layout
 *   <?php echo TestimonialWidget::widget() ?>
 *
 *   // Carousel layout with custom limit
 *   <?php echo TestimonialWidget::widget(['layout' => 'carousel', 'limit' => 5]) ?>
 *
 *   // Featured only with title
 *   <?php echo TestimonialWidget::widget(['featured' => true, 'title' => 'What Our Clients Say']) ?>
 *
 *   // Cards layout with custom columns
 *   <?php echo TestimonialWidget::widget(['layout' => 'cards', 'columns' => 2]) ?>
 */
class TestimonialWidget extends Widget
{
    /**
     * @var string Layout type: 'grid', 'carousel', 'list', 'cards', 'masonry'
     */
    public $layout = 'cards';

    /**
     * @var int Number of testimonials to display
     */
    public $limit = 3;

    /**
     * @var int Number of columns for grid/cards layout
     */
    public $columns = 3;

    /**
     * @var bool Show only featured testimonials
     */
    public $featured = false;

    /**
     * @var bool Randomize testimonials
     */
    public $random = false;

    /**
     * @var string|null Section title
     */
    public $title;

    /**
     * @var string|null Section subtitle
     */
    public $subtitle;

    /**
     * @var bool Show rating stars
     */
    public $showRating;

    /**
     * @var bool Show author company
     */
    public $showCompany;

    /**
     * @var bool Show author image
     */
    public $showImage;

    /**
     * @var string Additional CSS class
     */
    public $customClass = '';

    /**
     * @var Testimonial[]|null Custom testimonials array (overrides query)
     */
    public $testimonials;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        // Load defaults from config
        if ($this->showRating === null) {
            $this->showRating = TestimonialHelper::showRating();
        }

        if ($this->showCompany === null) {
            $this->showCompany = TestimonialHelper::showCompany();
        }

        if ($this->showImage === null) {
            $this->showImage = TestimonialHelper::showAuthorImage();
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (!TestimonialHelper::isEnabled()) {
            return '';
        }

        // Get testimonials
        $testimonials = $this->getTestimonials();

        if (empty($testimonials)) {
            return '';
        }

        // Register CSS
        $this->registerCss();

        // Build HTML
        return $this->renderWidget($testimonials);
    }

    /**
     * Get testimonials based on configuration
     *
     * @return Testimonial[]
     */
    protected function getTestimonials()
    {
        // Use custom testimonials if provided
        if ($this->testimonials !== null) {
            return $this->testimonials;
        }

        if ($this->random) {
            return TestimonialHelper::getRandom($this->limit, $this->featured);
        }

        if ($this->featured) {
            return TestimonialHelper::getFeatured($this->limit);
        }

        return TestimonialHelper::getAll($this->limit);
    }

    /**
     * Render the widget
     *
     * @param Testimonial[] $testimonials
     * @return string
     */
    protected function renderWidget($testimonials)
    {
        $output = '';

        // Widget container
        $classes = ['testimonial-widget', 'testimonial-layout-' . $this->layout];
        if (!empty($this->customClass)) {
            $classes[] = $this->customClass;
        }

        $output .= Html::beginTag('div', ['class' => implode(' ', $classes)]);

            // Title section
            if (!empty($this->title) || !empty($this->subtitle)) {
                $output .= Html::beginTag('div', ['class' => 'testimonial-header text-center mb-4']);
                    if (!empty($this->title)) {
                        $output .= Html::tag('h2', Html::encode(T::t($this->title)), ['class' => 'testimonial-title']);
                    }
                    if (!empty($this->subtitle)) {
                        $output .= Html::tag('p', Html::encode(T::t($this->subtitle)), ['class' => 'testimonial-subtitle text-muted']);
                    }
                $output .= Html::endTag('div');
            }

            // Render based on layout
            switch ($this->layout) {
                case 'carousel':
                    $output .= $this->renderCarousel($testimonials);
                    break;
                case 'list':
                    $output .= $this->renderList($testimonials);
                    break;
                case 'masonry':
                    $output .= $this->renderMasonry($testimonials);
                    break;
                case 'grid':
                case 'cards':
                default:
                    $output .= $this->renderCards($testimonials);
                    break;
            }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render cards/grid layout
     *
     * @param Testimonial[] $testimonials
     * @return string
     */
    protected function renderCards($testimonials)
    {
        $colClass = $this->getColumnClass();
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'row g-4']);

        foreach ($testimonials as $testimonial) {
            $output .= Html::beginTag('div', ['class' => $colClass]);
                $output .= $this->renderTestimonialCard($testimonial);
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render carousel layout
     *
     * @param Testimonial[] $testimonials
     * @return string
     */
    protected function renderCarousel($testimonials)
    {
        $carouselId = 'testimonial-carousel-' . $this->getId();
        $output = '';

        $output .= Html::beginTag('div', [
            'id' => $carouselId,
            'class' => 'carousel slide',
            'data-bs-ride' => 'carousel',
        ]);

            // Indicators
            $output .= Html::beginTag('div', ['class' => 'carousel-indicators']);
            foreach ($testimonials as $index => $testimonial) {
                $output .= Html::tag('button', '', [
                    'type' => 'button',
                    'data-bs-target' => '#' . $carouselId,
                    'data-bs-slide-to' => $index,
                    'class' => $index === 0 ? 'active' : '',
                    'aria-current' => $index === 0 ? 'true' : null,
                ]);
            }
            $output .= Html::endTag('div');

            // Slides
            $output .= Html::beginTag('div', ['class' => 'carousel-inner']);
            foreach ($testimonials as $index => $testimonial) {
                $output .= Html::beginTag('div', ['class' => 'carousel-item' . ($index === 0 ? ' active' : '')]);
                    $output .= Html::beginTag('div', ['class' => 'testimonial-carousel-item text-center px-5 py-4']);
                        $output .= $this->renderTestimonialContent($testimonial);
                    $output .= Html::endTag('div');
                $output .= Html::endTag('div');
            }
            $output .= Html::endTag('div');

            // Controls
            $output .= Html::tag('button',
                Html::tag('span', '', ['class' => 'carousel-control-prev-icon']) .
                Html::tag('span', 'Previous', ['class' => 'visually-hidden']),
                ['class' => 'carousel-control-prev', 'type' => 'button', 'data-bs-target' => '#' . $carouselId, 'data-bs-slide' => 'prev']
            );
            $output .= Html::tag('button',
                Html::tag('span', '', ['class' => 'carousel-control-next-icon']) .
                Html::tag('span', 'Next', ['class' => 'visually-hidden']),
                ['class' => 'carousel-control-next', 'type' => 'button', 'data-bs-target' => '#' . $carouselId, 'data-bs-slide' => 'next']
            );

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render list layout
     *
     * @param Testimonial[] $testimonials
     * @return string
     */
    protected function renderList($testimonials)
    {
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'testimonial-list']);

        foreach ($testimonials as $testimonial) {
            $output .= Html::beginTag('div', ['class' => 'testimonial-list-item d-flex mb-4 pb-4 border-bottom']);
                // Author image
                if ($this->showImage) {
                    $output .= Html::beginTag('div', ['class' => 'testimonial-image me-3 flex-shrink-0']);
                        $output .= Html::img($testimonial->getAuthorImageUrl(), [
                            'class' => 'rounded-circle',
                            'width' => 64,
                            'height' => 64,
                            'alt' => Html::encode($testimonial->author_name),
                        ]);
                    $output .= Html::endTag('div');
                }

                // Content
                $output .= Html::beginTag('div', ['class' => 'testimonial-content flex-grow-1']);
                    // Rating
                    if ($this->showRating && $testimonial->rating) {
                        $output .= Html::tag('div', $testimonial->getRatingStars(), ['class' => 'testimonial-rating mb-2']);
                    }

                    // Quote
                    $output .= Html::tag('blockquote', Html::encode($testimonial->content), ['class' => 'testimonial-quote mb-2']);

                    // Author
                    $output .= Html::beginTag('div', ['class' => 'testimonial-author']);
                        $output .= Html::tag('strong', Html::encode($testimonial->author_name));
                        if ($this->showCompany && (!empty($testimonial->author_title) || !empty($testimonial->author_company))) {
                            $output .= Html::tag('span', ' - ' . Html::encode($testimonial->getAuthorDisplay()), ['class' => 'text-muted']);
                        }
                    $output .= Html::endTag('div');
                $output .= Html::endTag('div');
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render masonry layout
     *
     * @param Testimonial[] $testimonials
     * @return string
     */
    protected function renderMasonry($testimonials)
    {
        // For simplicity, use CSS columns
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'testimonial-masonry', 'style' => 'column-count: ' . $this->columns . '; column-gap: var(--space-6);']);

        foreach ($testimonials as $testimonial) {
            $output .= Html::beginTag('div', ['class' => 'testimonial-masonry-item mb-4', 'style' => 'break-inside: avoid;']);
                $output .= $this->renderTestimonialCard($testimonial);
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render a single testimonial card
     *
     * @param Testimonial $testimonial
     * @return string
     */
    protected function renderTestimonialCard($testimonial)
    {
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'card h-100 testimonial-card']);
            $output .= Html::beginTag('div', ['class' => 'card-body']);
                $output .= $this->renderTestimonialContent($testimonial);
            $output .= Html::endTag('div');
        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render testimonial content (shared between layouts)
     *
     * @param Testimonial $testimonial
     * @return string
     */
    protected function renderTestimonialContent($testimonial)
    {
        $output = '';

        // Quote icon
        $output .= Html::tag('div',
            Html::tag('i', '', ['class' => 'fas fa-quote-left fa-2x text-primary opacity-25']),
            ['class' => 'testimonial-quote-icon mb-3']
        );

        // Rating
        if ($this->showRating && $testimonial->rating) {
            $output .= Html::tag('div', $testimonial->getRatingStars(), ['class' => 'testimonial-rating mb-3']);
        }

        // Content
        $output .= Html::tag('p', Html::encode($testimonial->content), ['class' => 'testimonial-text mb-4']);

        // Author section
        $output .= Html::beginTag('div', ['class' => 'testimonial-author d-flex align-items-center']);
            // Image
            if ($this->showImage) {
                $output .= Html::img($testimonial->getAuthorImageUrl(), [
                    'class' => 'rounded-circle me-3',
                    'width' => 50,
                    'height' => 50,
                    'alt' => Html::encode($testimonial->author_name),
                ]);
            }

            // Name and title
            $output .= Html::beginTag('div');
                $output .= Html::tag('strong', Html::encode($testimonial->author_name), ['class' => 'd-block']);
                if ($this->showCompany) {
                    $titleParts = [];
                    if (!empty($testimonial->author_title)) {
                        $titleParts[] = $testimonial->author_title;
                    }
                    if (!empty($testimonial->author_company)) {
                        $titleParts[] = $testimonial->author_company;
                    }
                    if (!empty($titleParts)) {
                        $output .= Html::tag('small', Html::encode(implode(', ', $titleParts)), ['class' => 'text-muted']);
                    }
                }
            $output .= Html::endTag('div');
        $output .= Html::endTag('div');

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
            1 => 'col-12',
            2 => 'col-md-6',
            3 => 'col-md-6 col-lg-4',
            4 => 'col-md-6 col-lg-3',
            6 => 'col-md-4 col-lg-2',
        ];

        return $map[$this->columns] ?? 'col-md-6 col-lg-4';
    }

    /**
     * Register widget CSS
     */
    protected function registerCss()
    {
        $css = <<<CSS
/* Testimonial Widget */
.testimonial-widget {
    padding: 2rem 0;
}

.testimonial-card {
    border: none;
    box-shadow: var(--shadow-sm);
    transition: transform 0.2s, box-shadow 0.2s;
}

.testimonial-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.testimonial-text {
    font-style: italic;
    color: var(--text-secondary);
    line-height: 1.7;
}

.testimonial-rating .fa-star {
    font-size: 0.9rem;
}

.testimonial-carousel-item {
    max-width: 700px;
    margin: 0 auto;
}

.testimonial-layout-carousel .carousel-control-prev,
.testimonial-layout-carousel .carousel-control-next {
    width: 5%;
}

.testimonial-layout-carousel .carousel-control-prev-icon,
.testimonial-layout-carousel .carousel-control-next-icon {
    filter: invert(50%);
}

.testimonial-layout-carousel .carousel-indicators button {
    background-color: var(--color-primary-500);
}

/* Dark mode - shadows handled automatically via design system */
[data-theme="dark"] .testimonial-card {
    background: var(--bg-secondary);
    box-shadow: var(--shadow-md);
}

[data-theme="dark"] .testimonial-card:hover {
    box-shadow: var(--shadow-xl);
}

/* Masonry responsive */
@media (max-width: 768px) {
    .testimonial-masonry {
        column-count: 1 !important;
    }
}
CSS;

        $this->getView()->registerCss($css);
    }
}
