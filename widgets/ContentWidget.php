<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use app\models\Content;
use app\models\ContentType;
use app\models\ContentCategory;
use app\helpers\ContentHelper;
use app\helpers\T;

/**
 * ContentWidget
 *
 * Widget for displaying content items in various layouts.
 *
 * Usage examples:
 *
 * // Display latest blog posts (default)
 * <?php echo ContentWidget::widget() ?>
 *
 * // Display latest 5 blog posts
 * <?php echo ContentWidget::widget(['type' => 'blog', 'limit' => 5]) ?>
 *
 * // Display featured content in grid layout
 * <?php echo ContentWidget::widget(['featured' => true, 'layout' => 'grid', 'columns' => 3]) ?>
 *
 * // Display content from a specific category
 * <?php echo ContentWidget::widget(['category' => 'tutorials', 'limit' => 6]) ?>
 *
 * // Carousel layout with custom title
 * <?php echo ContentWidget::widget(['layout' => 'carousel', 'title' => 'Featured Posts']) ?>
 *
 * // Compact cards layout
 * <?php echo ContentWidget::widget(['layout' => 'cards', 'showExcerpt' => false]) ?>
 */
class ContentWidget extends Widget
{
    /**
     * @var string|null Content type slug filter (blog, news, article, page)
     */
    public $type;

    /**
     * @var string|int|null Category slug or ID filter
     */
    public $category;

    /**
     * @var string|null Tag slug filter
     */
    public $tag;

    /**
     * @var bool Show only featured items
     */
    public $featured = false;

    /**
     * @var int Number of items to display
     */
    public $limit;

    /**
     * @var string Layout type: list, grid, carousel, cards
     */
    public $layout;

    /**
     * @var int Grid columns (for grid layout)
     */
    public $columns;

    /**
     * @var bool Show featured image
     */
    public $showImage;

    /**
     * @var bool Show excerpt
     */
    public $showExcerpt;

    /**
     * @var bool Show publish date
     */
    public $showDate;

    /**
     * @var bool Show author name
     */
    public $showAuthor;

    /**
     * @var bool Show category badge
     */
    public $showCategory;

    /**
     * @var bool Show reading time
     */
    public $showReadingTime;

    /**
     * @var string|null Widget title
     */
    public $title;

    /**
     * @var bool Show "View all" link
     */
    public $moreLink;

    /**
     * @var string "View all" link text
     */
    public $moreLinkText;

    /**
     * @var string Additional CSS class
     */
    public $cssClass = '';

    /**
     * @var Content[] Cached content items
     */
    protected $items = [];

    /**
     * @var ContentType|null Resolved content type
     */
    protected $contentType;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // Check if content feature is enabled
        if (!ContentHelper::isEnabled()) {
            return;
        }

        // Load defaults from configuration
        $widgetConfig = ContentHelper::getConfig('widget', []);

        if ($this->limit === null) {
            $this->limit = $widgetConfig['defaultLimit'] ?? 5;
        }

        if ($this->layout === null) {
            $this->layout = $widgetConfig['defaultLayout'] ?? 'list';
        }

        if ($this->columns === null) {
            $this->columns = $widgetConfig['defaultColumns'] ?? 3;
        }

        if ($this->showImage === null) {
            $this->showImage = $widgetConfig['showImage'] ?? true;
        }

        if ($this->showExcerpt === null) {
            $this->showExcerpt = $widgetConfig['showExcerpt'] ?? true;
        }

        if ($this->showDate === null) {
            $this->showDate = $widgetConfig['showDate'] ?? true;
        }

        if ($this->showAuthor === null) {
            $this->showAuthor = $widgetConfig['showAuthor'] ?? false;
        }

        if ($this->showCategory === null) {
            $this->showCategory = $widgetConfig['showCategory'] ?? false;
        }

        if ($this->showReadingTime === null) {
            $this->showReadingTime = $widgetConfig['showReadingTime'] ?? false;
        }

        if ($this->moreLink === null) {
            $this->moreLink = $widgetConfig['moreLink'] ?? false;
        }

        if ($this->moreLinkText === null) {
            $this->moreLinkText = $widgetConfig['moreLinkText'] ?? T::t('View all');
        }

        // Resolve content type
        if ($this->type !== null) {
            $this->contentType = ContentType::findBySlug($this->type);
        }

        // Load content items
        $this->loadItems();
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        // Early exit if disabled or no items
        if (!ContentHelper::isEnabled() || empty($this->items)) {
            return '';
        }

        // Build CSS classes
        $classes = $this->buildCssClasses();

        // Render appropriate view based on layout
        return $this->render('content/' . $this->layout, [
            'items' => $this->items,
            'classes' => $classes,
            'title' => $this->title,
            'moreLink' => $this->moreLink,
            'moreLinkText' => $this->moreLinkText,
            'moreLinkUrl' => $this->getMoreLinkUrl(),
            'showImage' => $this->showImage,
            'showExcerpt' => $this->showExcerpt,
            'showDate' => $this->showDate,
            'showAuthor' => $this->showAuthor,
            'showCategory' => $this->showCategory,
            'showReadingTime' => $this->showReadingTime,
            'columns' => $this->columns,
            'contentType' => $this->contentType,
        ]);
    }

    /**
     * Load content items based on configuration
     */
    protected function loadItems()
    {
        $query = Content::published()
            ->orderBy(['published_at' => SORT_DESC])
            ->limit($this->limit);

        // Filter by content type
        if ($this->contentType) {
            $query->andWhere(['content_type_id' => $this->contentType->id]);
        }

        // Filter by category
        if ($this->category !== null) {
            if (is_numeric($this->category)) {
                $query->andWhere(['category_id' => $this->category]);
            } else {
                $category = ContentCategory::findBySlug($this->category);
                if ($category) {
                    $query->andWhere(['category_id' => $category->id]);
                }
            }
        }

        // Filter by tag
        if ($this->tag !== null) {
            $query->innerJoin('{{%content_tag_relation}}', '{{%content}}.id = {{%content_tag_relation}}.content_id')
                ->innerJoin('{{%content_tag}}', '{{%content_tag_relation}}.tag_id = {{%content_tag}}.id')
                ->andWhere(['{{%content_tag}}.slug' => $this->tag]);
        }

        // Filter featured only
        if ($this->featured) {
            $query->andWhere(['is_featured' => 1]);
        }

        $this->items = $query->all();
    }

    /**
     * Build CSS classes for the widget
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['content-widget'];

        // Layout
        $classes[] = 'content-widget-' . $this->layout;

        // Custom class
        if (!empty($this->cssClass)) {
            $classes[] = $this->cssClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Get "View all" link URL
     *
     * @return string|null
     */
    protected function getMoreLinkUrl()
    {
        if (!$this->moreLink) {
            return null;
        }

        if ($this->contentType) {
            if ($this->category) {
                $category = is_numeric($this->category)
                    ? ContentCategory::findOne($this->category)
                    : ContentCategory::findBySlug($this->category);

                if ($category) {
                    return ['/content/category', 'type' => $this->contentType->slug, 'category' => $category->slug];
                }
            }

            return ['/content/index', 'type' => $this->contentType->slug];
        }

        // Default to first enabled type
        $types = ContentHelper::getEnabledTypes();
        if (!empty($types)) {
            return ['/content/index', 'type' => $types[0]->slug];
        }

        return null;
    }
}
