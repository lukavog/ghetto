<?php

/**
 * ContentWidget Showcase Page
 *
 * Demonstrates all ContentWidget layouts and configurations
 *
 * @var yii\web\View $this
 */

use yii\bootstrap5\Html;
use app\widgets\ContentWidget;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('ContentWidget Showcase');
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Explore all the ways to display content using ContentWidget - lists, grids, cards, carousels, and more.'));

echo Html::beginTag('div', ['class' => 'content-showcase']);

    // Page Header
    echo Html::beginTag('div', ['class' => 'text-center mb-5']);
        echo Html::tag('h1', Html::encode($this->title), ['class' => 'display-4 mb-3']);
        echo Html::tag('p', T::t('Explore all the ways to display content using ContentWidget. Each section below demonstrates a different layout and configuration.'), ['class' => 'lead text-muted']);
    echo Html::endTag('div');

    // Section 1: Default List Layout
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-list me-2']) . T::t('Default List Layout'), ['class' => 'h3 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('The simplest way to display content - a vertical list with excerpts.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "ContentWidget::widget(['type' => 'blog', 'limit' => 3])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo ContentWidget::widget([
                    'type' => 'blog',
                    'limit' => 3,
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Section 2: Grid Layout
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-th me-2']) . T::t('Grid Layout'), ['class' => 'h3 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Display content in a responsive grid. Great for category pages and archives.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "ContentWidget::widget(['type' => 'blog', 'layout' => 'grid', 'columns' => 3, 'limit' => 3])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo ContentWidget::widget([
                    'type' => 'blog',
                    'layout' => 'grid',
                    'columns' => 3,
                    'limit' => 3,
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Section 3: Cards Layout
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-id-card me-2']) . T::t('Cards Layout'), ['class' => 'h3 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Bootstrap card components with featured images. Perfect for featured content.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "ContentWidget::widget(['type' => 'blog', 'layout' => 'cards', 'columns' => 2, 'limit' => 2, 'showExcerpt' => true])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo ContentWidget::widget([
                    'type' => 'blog',
                    'layout' => 'cards',
                    'columns' => 2,
                    'limit' => 2,
                    'showExcerpt' => true,
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Section 4: Featured Content
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-star me-2']) . T::t('Featured Content Only'), ['class' => 'h3 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Filter to show only items marked as featured. Great for homepage highlights.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "ContentWidget::widget(['featured' => true, 'layout' => 'cards', 'columns' => 3])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo ContentWidget::widget([
                    'featured' => true,
                    'layout' => 'cards',
                    'columns' => 3,
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Section 5: News Type
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-newspaper me-2']) . T::t('News Articles'), ['class' => 'h3 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Display a different content type. Each type can have its own styling.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "ContentWidget::widget(['type' => 'news', 'limit' => 2, 'title' => 'Latest News'])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo ContentWidget::widget([
                    'type' => 'news',
                    'limit' => 2,
                    'title' => T::t('Latest News'),
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Section 6: Compact Layout
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-compress-alt me-2']) . T::t('Compact Layout'), ['class' => 'h3 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Minimal layout for sidebars and tight spaces. Shows titles only.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'row']);
            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                        echo Html::tag('code', "ContentWidget::widget(['type' => 'blog', 'layout' => 'compact', 'limit' => 5])", ['class' => 'text-primary small']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo ContentWidget::widget([
                            'type' => 'blog',
                            'layout' => 'compact',
                            'limit' => 5,
                            'title' => T::t('Recent Blog Posts'),
                        ]);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                        echo Html::tag('code', "ContentWidget::widget(['type' => 'news', 'layout' => 'compact', 'limit' => 5])", ['class' => 'text-primary small']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo ContentWidget::widget([
                            'type' => 'news',
                            'layout' => 'compact',
                            'limit' => 5,
                            'title' => T::t('Recent News'),
                        ]);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Section 7: Custom CSS Class
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-palette me-2']) . T::t('With Custom Styling'), ['class' => 'h3 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Add custom CSS classes for unique styling. Great for themed sections.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "ContentWidget::widget(['type' => 'blog', 'layout' => 'grid', 'columns' => 2, 'limit' => 2, 'cssClass' => 'bg-light p-4 rounded'])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo ContentWidget::widget([
                    'type' => 'blog',
                    'layout' => 'grid',
                    'columns' => 2,
                    'limit' => 2,
                    'cssClass' => 'bg-light p-4 rounded',
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Configuration Reference
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-cog me-2']) . T::t('Configuration Reference'), ['class' => 'h3 mb-3 border-bottom pb-2']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo Html::beginTag('div', ['class' => 'table-responsive']);
                    echo Html::beginTag('table', ['class' => 'table table-striped']);
                        echo Html::beginTag('thead', ['class' => 'table-dark']);
                            echo Html::beginTag('tr');
                                echo Html::tag('th', T::t('Option'));
                                echo Html::tag('th', T::t('Type'));
                                echo Html::tag('th', T::t('Default'));
                                echo Html::tag('th', T::t('Description'));
                            echo Html::endTag('tr');
                        echo Html::endTag('thead');
                        echo Html::beginTag('tbody');
                            $options = [
                                ['type', 'string', 'null', T::t('Content type slug (blog, news, article, page)')],
                                ['layout', 'string', 'list', T::t('Layout: list, grid, cards, compact, carousel')],
                                ['limit', 'int', '5', T::t('Maximum number of items to display')],
                                ['columns', 'int', '3', T::t('Number of columns for grid/cards layouts')],
                                ['featured', 'bool', 'false', T::t('Show only featured items')],
                                ['category', 'string', 'null', T::t('Filter by category slug')],
                                ['title', 'string', 'null', T::t('Optional section title')],
                                ['showExcerpt', 'bool', 'true', T::t('Show excerpt text')],
                                ['showDate', 'bool', 'true', T::t('Show published date')],
                                ['showAuthor', 'bool', 'false', T::t('Show author name')],
                                ['showReadingTime', 'bool', 'false', T::t('Show reading time')],
                                ['cssClass', 'string', 'null', T::t('Additional CSS class for wrapper')],
                            ];
                            foreach ($options as $opt) {
                                echo Html::beginTag('tr');
                                    echo Html::tag('td', Html::tag('code', $opt[0]));
                                    echo Html::tag('td', Html::tag('span', $opt[1], ['class' => 'badge bg-secondary']));
                                    echo Html::tag('td', Html::tag('code', $opt[2], ['class' => 'text-muted']));
                                    echo Html::tag('td', $opt[3]);
                                echo Html::endTag('tr');
                            }
                        echo Html::endTag('tbody');
                    echo Html::endTag('table');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Usage in Views
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-code me-2']) . T::t('Usage Examples'), ['class' => 'h3 mb-3 border-bottom pb-2']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo Html::tag('pre', Html::tag('code', htmlspecialchars('<?php
// In any view file

use app\widgets\ContentWidget;

// Latest blog posts
echo ContentWidget::widget([\'type\' => \'blog\', \'limit\' => 5]);

// Featured content in grid
echo ContentWidget::widget([
    \'featured\' => true,
    \'layout\' => \'grid\',
    \'columns\' => 3,
]);

// News as cards with title
echo ContentWidget::widget([
    \'type\' => \'news\',
    \'layout\' => \'cards\',
    \'title\' => \'Latest News\',
    \'showAuthor\' => true,
]);

// Sidebar compact list
echo ContentWidget::widget([
    \'type\' => \'blog\',
    \'layout\' => \'compact\',
    \'limit\' => 10,
    \'title\' => \'Popular Posts\',
]);
?>')), ['class' => 'bg-dark text-light p-3 rounded']);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // ==========================================
    // EVENTS WIDGET SHOWCASE
    // ==========================================

    echo Html::tag('hr', '', ['class' => 'my-5']);
    echo Html::beginTag('div', ['class' => 'text-center mb-5']);
        echo Html::tag('h2', Html::tag('i', '', ['class' => 'fas fa-calendar-alt me-2 text-primary']) . T::t('EventWidget Showcase'), ['class' => 'display-5 mb-3']);
        echo Html::tag('p', T::t('Display events in various layouts using EventWidget. Perfect for event listings, sidebars, and homepage highlights.'), ['class' => 'lead text-muted']);
    echo Html::endTag('div');

    // Event List Layout
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h3', Html::tag('i', '', ['class' => 'fas fa-list me-2']) . T::t('Event List Layout'), ['class' => 'h4 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Display upcoming events in a clean list with dates, times, and locations.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "EventWidget::widget(['limit' => 3, 'title' => 'Upcoming Events'])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo \app\widgets\EventWidget::widget([
                    'limit' => 3,
                    'title' => T::t('Upcoming Events'),
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Event Cards Layout
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h3', Html::tag('i', '', ['class' => 'fas fa-id-card me-2']) . T::t('Event Cards Layout'), ['class' => 'h4 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Beautiful cards with images, dates, and registration info. Perfect for featured events.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "EventWidget::widget(['layout' => 'cards', 'columns' => 3, 'limit' => 3])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo \app\widgets\EventWidget::widget([
                    'layout' => 'cards',
                    'columns' => 3,
                    'limit' => 3,
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Featured Events
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h3', Html::tag('i', '', ['class' => 'fas fa-star me-2']) . T::t('Featured Events'), ['class' => 'h4 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Highlight featured events for special promotions and important gatherings.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                echo Html::tag('code', "EventWidget::widget(['featured' => true, 'layout' => 'cards', 'columns' => 2])", ['class' => 'text-primary']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo \app\widgets\EventWidget::widget([
                    'featured' => true,
                    'layout' => 'cards',
                    'columns' => 2,
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Compact Sidebar Layout
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h3', Html::tag('i', '', ['class' => 'fas fa-compress-alt me-2']) . T::t('Compact Sidebar Layout'), ['class' => 'h4 mb-3 border-bottom pb-2']);
        echo Html::tag('p', T::t('Minimal layout for sidebars showing event dates and titles.'), ['class' => 'text-muted mb-4']);

        echo Html::beginTag('div', ['class' => 'row']);
            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                        echo Html::tag('code', "EventWidget::widget(['layout' => 'compact', 'limit' => 5, 'title' => 'Upcoming'])", ['class' => 'text-primary small']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo \app\widgets\EventWidget::widget([
                            'layout' => 'compact',
                            'limit' => 5,
                            'title' => T::t('Upcoming'),
                        ]);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'col-md-6']);
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'card-header bg-light']);
                        echo Html::tag('code', "EventWidget::widget(['layout' => 'compact', 'online' => true, 'limit' => 5, 'title' => 'Online Events'])", ['class' => 'text-primary small']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo \app\widgets\EventWidget::widget([
                            'layout' => 'compact',
                            'online' => true,
                            'limit' => 5,
                            'title' => T::t('Online Events'),
                        ]);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Event Widget Configuration Reference
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h3', Html::tag('i', '', ['class' => 'fas fa-cog me-2']) . T::t('EventWidget Configuration'), ['class' => 'h4 mb-3 border-bottom pb-2']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo Html::beginTag('div', ['class' => 'table-responsive']);
                    echo Html::beginTag('table', ['class' => 'table table-striped']);
                        echo Html::beginTag('thead', ['class' => 'table-dark']);
                            echo Html::beginTag('tr');
                                echo Html::tag('th', T::t('Option'));
                                echo Html::tag('th', T::t('Type'));
                                echo Html::tag('th', T::t('Default'));
                                echo Html::tag('th', T::t('Description'));
                            echo Html::endTag('tr');
                        echo Html::endTag('thead');
                        echo Html::beginTag('tbody');
                            $eventOptions = [
                                ['layout', 'string', 'list', T::t('Layout: list, cards, grid, compact')],
                                ['limit', 'int', '5', T::t('Maximum number of events to display')],
                                ['columns', 'int', '3', T::t('Number of columns for cards/grid layouts')],
                                ['featured', 'bool', 'false', T::t('Show only featured events')],
                                ['online', 'bool', 'false', T::t('Show only online events')],
                                ['past', 'bool', 'false', T::t('Show past events instead of upcoming')],
                                ['city', 'string', 'null', T::t('Filter by city name')],
                                ['title', 'string', 'null', T::t('Optional section title')],
                                ['showExcerpt', 'bool', 'true', T::t('Show event description')],
                                ['showDate', 'bool', 'true', T::t('Show event date')],
                                ['showLocation', 'bool', 'true', T::t('Show event location')],
                                ['showRegisterButton', 'bool', 'true', T::t('Show registration button')],
                                ['showPrices', 'bool', 'true', T::t('Show ticket prices')],
                                ['moreLink', 'bool', 'false', T::t('Show "View all" link')],
                                ['cssClass', 'string', 'null', T::t('Additional CSS class for wrapper')],
                            ];
                            foreach ($eventOptions as $opt) {
                                echo Html::beginTag('tr');
                                    echo Html::tag('td', Html::tag('code', $opt[0]));
                                    echo Html::tag('td', Html::tag('span', $opt[1], ['class' => 'badge bg-secondary']));
                                    echo Html::tag('td', Html::tag('code', $opt[2], ['class' => 'text-muted']));
                                    echo Html::tag('td', $opt[3]);
                                echo Html::endTag('tr');
                            }
                        echo Html::endTag('tbody');
                    echo Html::endTag('table');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

    // Event Widget Usage Examples
    echo Html::beginTag('section', ['class' => 'mb-5']);
        echo Html::tag('h3', Html::tag('i', '', ['class' => 'fas fa-code me-2']) . T::t('EventWidget Usage Examples'), ['class' => 'h4 mb-3 border-bottom pb-2']);

        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo Html::tag('pre', Html::tag('code', htmlspecialchars('<?php
// In any view file

use app\widgets\EventWidget;

// Upcoming events (default)
echo EventWidget::widget([\'limit\' => 5]);

// Featured events in cards
echo EventWidget::widget([
    \'featured\' => true,
    \'layout\' => \'cards\',
    \'columns\' => 3,
]);

// Online events only
echo EventWidget::widget([
    \'online\' => true,
    \'layout\' => \'list\',
    \'title\' => \'Virtual Events\',
]);

// Sidebar compact list
echo EventWidget::widget([
    \'layout\' => \'compact\',
    \'limit\' => 10,
    \'title\' => \'Coming Up\',
    \'moreLink\' => true,
]);

// Past events archive
echo EventWidget::widget([
    \'past\' => true,
    \'layout\' => \'grid\',
    \'columns\' => 4,
]);
?>')), ['class' => 'bg-dark text-light p-3 rounded']);
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('section');

echo Html::endTag('div');
