<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use app\models\ContentEvent;
use app\helpers\EventHelper;
use app\helpers\T;

/**
 * EventWidget
 *
 * Widget for displaying events in various layouts.
 *
 * Usage examples:
 *
 * // Display upcoming events (default)
 * <?php echo EventWidget::widget() ?>
 *
 * // Display upcoming 5 events
 * <?php echo EventWidget::widget(['limit' => 5]) ?>
 *
 * // Display featured events in grid layout
 * <?php echo EventWidget::widget(['featured' => true, 'layout' => 'grid', 'columns' => 3]) ?>
 *
 * // Display online events only
 * <?php echo EventWidget::widget(['online' => true, 'limit' => 6]) ?>
 *
 * // Display past events
 * <?php echo EventWidget::widget(['past' => true, 'layout' => 'list']) ?>
 *
 * // Cards layout with custom title
 * <?php echo EventWidget::widget(['layout' => 'cards', 'title' => 'Upcoming Events']) ?>
 */
class EventWidget extends Widget
{
    /**
     * @var bool Show only featured events
     */
    public $featured = false;

    /**
     * @var bool Show only online events
     */
    public $online = false;

    /**
     * @var bool Show past events instead of upcoming
     */
    public $past = false;

    /**
     * @var string|null Filter by city
     */
    public $city;

    /**
     * @var int Number of events to display
     */
    public $limit = 5;

    /**
     * @var string Layout type: list, grid, cards, compact, calendar
     */
    public $layout = 'list';

    /**
     * @var int Grid columns (for grid/cards layout)
     */
    public $columns = 3;

    /**
     * @var bool Show event image
     */
    public $showImage = true;

    /**
     * @var bool Show event description/excerpt
     */
    public $showExcerpt = true;

    /**
     * @var bool Show event date
     */
    public $showDate = true;

    /**
     * @var bool Show event location
     */
    public $showLocation = true;

    /**
     * @var bool Show registration button
     */
    public $showRegisterButton = true;

    /**
     * @var bool Show ticket prices
     */
    public $showPrices = true;

    /**
     * @var bool Show remaining spots
     */
    public $showAvailability = false;

    /**
     * @var string|null Widget title
     */
    public $title;

    /**
     * @var bool Show "View all" link
     */
    public $moreLink = false;

    /**
     * @var string "View all" link text
     */
    public $moreLinkText;

    /**
     * @var string Additional CSS class
     */
    public $cssClass = '';

    /**
     * @var ContentEvent[] Cached event items
     */
    protected $items = [];

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // Check if events feature is enabled
        if (!EventHelper::isEnabled()) {
            return;
        }

        // Load defaults from configuration
        $widgetConfig = EventHelper::getConfig('widget', []);

        if (!isset($this->moreLinkText)) {
            $this->moreLinkText = $widgetConfig['moreLinkText'] ?? T::t('View all events');
        }

        // Load event items
        $this->loadItems();
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        // Early exit if disabled or no items
        if (!EventHelper::isEnabled() || empty($this->items)) {
            return '';
        }

        // Build CSS classes
        $classes = $this->buildCssClasses();

        // Render appropriate view based on layout
        return $this->render('event/' . $this->layout, [
            'items' => $this->items,
            'classes' => $classes,
            'title' => $this->title,
            'moreLink' => $this->moreLink,
            'moreLinkText' => $this->moreLinkText,
            'moreLinkUrl' => $this->getMoreLinkUrl(),
            'showImage' => $this->showImage,
            'showExcerpt' => $this->showExcerpt,
            'showDate' => $this->showDate,
            'showLocation' => $this->showLocation,
            'showRegisterButton' => $this->showRegisterButton,
            'showPrices' => $this->showPrices,
            'showAvailability' => $this->showAvailability,
            'columns' => $this->columns,
        ]);
    }

    /**
     * Load event items based on configuration
     */
    protected function loadItems()
    {
        if ($this->featured) {
            $this->items = EventHelper::getFeatured($this->limit);
        } elseif ($this->past) {
            $this->items = EventHelper::getPast($this->limit);
        } elseif ($this->online) {
            $this->items = EventHelper::getOnlineEvents($this->limit);
        } elseif ($this->city) {
            $this->items = EventHelper::getByCity($this->city, $this->limit);
        } else {
            $this->items = EventHelper::getUpcoming($this->limit);
        }
    }

    /**
     * Build CSS classes for the widget
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['event-widget'];

        // Layout
        $classes[] = 'event-widget-' . $this->layout;

        // Custom class
        if (!empty($this->cssClass)) {
            $classes[] = $this->cssClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Get "View all" link URL
     *
     * @return array
     */
    protected function getMoreLinkUrl()
    {
        if ($this->past) {
            return ['/events', 'filter' => 'past'];
        }

        return ['/events'];
    }
}
