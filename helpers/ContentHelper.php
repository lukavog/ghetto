<?php

namespace app\helpers;

use Yii;
use yii\helpers\Html;
use yii\helpers\Json;
use app\models\Content;
use app\models\ContentType;
use app\models\ContentCategory;
use app\models\ContentTag;
use app\models\ContentComment;

/**
 * ContentHelper
 *
 * Helper class for managing content, rendering blocks, and providing convenience methods.
 *
 * Usage:
 *   ContentHelper::isEnabled();
 *   ContentHelper::getConfig('comments.moderation', 'all');
 *   ContentHelper::getLatest(5, 'blog');
 *   ContentHelper::getFeatured(3);
 *   ContentHelper::renderBlock($block);
 *   ContentHelper::incrementViewCount($content);
 */
class ContentHelper
{
    /**
     * Check if content feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['content'] ?? false;
        $contentEnabled = Yii::$app->params['content']['enabled'] ?? false;

        return $featuresEnabled && $contentEnabled;
    }

    /**
     * Get content configuration
     *
     * @param string|null $key Dot notation key (e.g., 'comments.moderation')
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['content'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            // Map camelCase to snake_case for DB key
            $dbKey = 'content_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private static function camelToSnake($input)
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    /**
     * Check if a content type is enabled
     *
     * @param string $typeSlug
     * @return bool
     */
    public static function isTypeEnabled($typeSlug)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $enabledTypes = self::getConfig('enabledTypes', []);

        // Empty means all are enabled
        if (empty($enabledTypes)) {
            return true;
        }

        return in_array($typeSlug, $enabledTypes);
    }

    /**
     * Get all enabled content types
     *
     * @return ContentType[]
     */
    public static function getEnabledTypes()
    {
        if (!self::isEnabled()) {
            return [];
        }

        $enabledTypes = self::getConfig('enabledTypes', []);
        $query = ContentType::ordered();

        if (!empty($enabledTypes)) {
            $query->andWhere(['slug' => $enabledTypes]);
        }

        return $query->all();
    }

    /**
     * Get content type by slug
     *
     * @param string $slug
     * @return ContentType|null
     */
    public static function getTypeBySlug($slug)
    {
        if (!self::isTypeEnabled($slug)) {
            return null;
        }

        return ContentType::findBySlug($slug);
    }

    /**
     * Get latest content
     *
     * @param int $limit
     * @param string|null $typeSlug Filter by content type
     * @return Content[]
     */
    public static function getLatest($limit = 10, $typeSlug = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        if ($typeSlug !== null) {
            return Content::byType($typeSlug)
                ->orderBy(['published_at' => SORT_DESC])
                ->limit($limit)
                ->all();
        }

        return Content::recent($limit)->all();
    }

    /**
     * Get featured content
     *
     * @param int $limit
     * @param string|null $typeSlug Filter by content type
     * @return Content[]
     */
    public static function getFeatured($limit = 5, $typeSlug = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $query = Content::featured()->limit($limit);

        if ($typeSlug !== null) {
            $type = ContentType::findBySlug($typeSlug);
            if ($type) {
                $query->andWhere(['content_type_id' => $type->id]);
            }
        }

        return $query->orderBy(['published_at' => SORT_DESC])->all();
    }

    /**
     * Get content by category
     *
     * @param int|string $category Category ID or slug
     * @param int $limit
     * @return Content[]
     */
    public static function getByCategory($category, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        if (!is_numeric($category)) {
            $categoryModel = ContentCategory::findBySlug($category);
            if (!$categoryModel) {
                return [];
            }
            $category = $categoryModel->id;
        }

        return Content::byCategory($category)
            ->orderBy(['published_at' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get content by tag
     *
     * @param int|string $tag Tag ID or slug
     * @param int $limit
     * @return Content[]
     */
    public static function getByTag($tag, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        if (!is_numeric($tag)) {
            $tagModel = ContentTag::findBySlug($tag);
            if (!$tagModel) {
                return [];
            }
            $tag = $tagModel->id;
        }

        return Content::published()
            ->innerJoin('{{%content_tag_relation}}', '{{%content}}.id = {{%content_tag_relation}}.content_id')
            ->andWhere(['{{%content_tag_relation}}.tag_id' => $tag])
            ->orderBy(['published_at' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get related content
     *
     * @param Content $content
     * @param int $limit
     * @return Content[]
     */
    public static function getRelated(Content $content, $limit = 5)
    {
        if (!self::isEnabled()) {
            return [];
        }

        // First try to get content with same tags
        $tagIds = $content->getTags()->select('id')->column();

        if (!empty($tagIds)) {
            $related = Content::published()
                ->innerJoin('{{%content_tag_relation}}', '{{%content}}.id = {{%content_tag_relation}}.content_id')
                ->andWhere(['{{%content_tag_relation}}.tag_id' => $tagIds])
                ->andWhere(['!=', '{{%content}}.id', $content->id])
                ->andWhere(['content_type_id' => $content->content_type_id])
                ->groupBy('{{%content}}.id')
                ->orderBy(['COUNT(*)' => SORT_DESC, 'published_at' => SORT_DESC])
                ->limit($limit)
                ->all();

            if (count($related) >= $limit) {
                return $related;
            }
        }

        // Fall back to same category
        if ($content->category_id) {
            return Content::published()
                ->andWhere(['category_id' => $content->category_id])
                ->andWhere(['!=', 'id', $content->id])
                ->orderBy(['published_at' => SORT_DESC])
                ->limit($limit)
                ->all();
        }

        // Fall back to same type
        return Content::published()
            ->andWhere(['content_type_id' => $content->content_type_id])
            ->andWhere(['!=', 'id', $content->id])
            ->orderBy(['published_at' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Render a single block
     *
     * @param array $block
     * @return string
     */
    public static function renderBlock($block)
    {
        if (!isset($block['type']) || !isset($block['data'])) {
            return '';
        }

        $type = $block['type'];
        $data = $block['data'];

        switch ($type) {
            case 'heading':
                return self::renderHeadingBlock($data);
            case 'paragraph':
                return self::renderParagraphBlock($data);
            case 'quote':
                return self::renderQuoteBlock($data);
            case 'list':
                return self::renderListBlock($data);
            case 'callout':
                return self::renderCalloutBlock($data);
            case 'image':
                return self::renderImageBlock($data);
            case 'gallery':
                return self::renderGalleryBlock($data);
            case 'slider':
                return self::renderSliderBlock($data);
            case 'divider':
                return self::renderDividerBlock($data);
            case 'spacer':
                return self::renderSpacerBlock($data);
            default:
                return '';
        }
    }

    /**
     * Render all blocks from content
     *
     * @param Content $content
     * @return string
     */
    public static function renderBlocks(Content $content)
    {
        $blocks = $content->getBlocksArray();
        $html = '';

        foreach ($blocks as $block) {
            $html .= self::renderBlock($block);
        }

        return $html;
    }

    /**
     * Render heading block
     *
     * @param array $data
     * @return string
     */
    protected static function renderHeadingBlock($data)
    {
        $level = $data['level'] ?? 2;
        $text = $data['text'] ?? '';

        if (empty($text)) {
            return '';
        }

        $tag = 'h' . min(max($level, 2), 4);
        return Html::tag($tag, Html::encode($text), ['class' => 'content-heading']) . "\n";
    }

    /**
     * Render paragraph block
     *
     * @param array $data
     * @return string
     */
    protected static function renderParagraphBlock($data)
    {
        $text = $data['text'] ?? '';

        if (empty($text)) {
            return '';
        }

        // Allow safe HTML (bold, italic, links)
        $text = \yii\helpers\HtmlPurifier::process($text, [
            'HTML.Allowed' => 'strong,em,b,i,a[href|target],br,span[class]',
        ]);

        return Html::tag('p', $text, ['class' => 'content-paragraph']) . "\n";
    }

    /**
     * Render quote block
     *
     * @param array $data
     * @return string
     */
    protected static function renderQuoteBlock($data)
    {
        $text = $data['text'] ?? '';
        $citation = $data['citation'] ?? '';

        if (empty($text)) {
            return '';
        }

        $output = Html::beginTag('blockquote', ['class' => 'content-quote']);
        $output .= Html::tag('p', Html::encode($text));

        if (!empty($citation)) {
            $output .= Html::tag('footer', Html::encode($citation));
        }

        $output .= Html::endTag('blockquote');

        return $output . "\n";
    }

    /**
     * Render list block
     *
     * @param array $data
     * @return string
     */
    protected static function renderListBlock($data)
    {
        $items = $data['items'] ?? [];
        $ordered = $data['ordered'] ?? false;

        if (empty($items)) {
            return '';
        }

        $tag = $ordered ? 'ol' : 'ul';
        $output = Html::beginTag($tag, ['class' => 'content-list']);

        foreach ($items as $item) {
            $output .= Html::tag('li', Html::encode($item));
        }

        $output .= Html::endTag($tag);

        return $output . "\n";
    }

    /**
     * Render callout block
     *
     * @param array $data
     * @return string
     */
    protected static function renderCalloutBlock($data)
    {
        $text = $data['text'] ?? '';
        $type = $data['type'] ?? 'info';
        $title = $data['title'] ?? '';

        if (empty($text)) {
            return '';
        }

        $typeClass = [
            'info' => 'callout-info',
            'warning' => 'callout-warning',
            'tip' => 'callout-tip',
            'danger' => 'callout-danger',
        ][$type] ?? 'callout-info';

        $output = Html::beginTag('div', ['class' => 'content-callout ' . $typeClass]);

        if (!empty($title)) {
            $output .= Html::tag('strong', Html::encode($title));
        }

        $output .= Html::tag('p', Html::encode($text));
        $output .= Html::endTag('div');

        return $output . "\n";
    }

    /**
     * Render image block
     *
     * @param array $data
     * @return string
     */
    protected static function renderImageBlock($data)
    {
        $url = $data['url'] ?? '';
        $caption = $data['caption'] ?? '';
        $alt = $data['alt'] ?? $caption;
        $link = $data['link'] ?? '';

        if (empty($url)) {
            return '';
        }

        $imgUrl = strpos($url, 'http') === 0 ? $url : Yii::getAlias('@web') . '/uploads/' . ltrim($url, '/');

        $output = Html::beginTag('figure', ['class' => 'content-image']);

        $img = Html::img($imgUrl, ['alt' => Html::encode($alt), 'class' => 'img-fluid']);

        if (!empty($link)) {
            $output .= Html::a($img, $link, ['target' => '_blank']);
        } else {
            $output .= $img;
        }

        if (!empty($caption)) {
            $output .= Html::tag('figcaption', Html::encode($caption));
        }

        $output .= Html::endTag('figure');

        return $output . "\n";
    }

    /**
     * Render gallery block
     *
     * @param array $data
     * @return string
     */
    protected static function renderGalleryBlock($data)
    {
        $images = $data['images'] ?? [];
        $columns = $data['columns'] ?? 3;

        if (empty($images)) {
            return '';
        }

        $output = Html::beginTag('div', ['class' => 'content-gallery row']);

        $colClass = 'col-md-' . (12 / min(max($columns, 2), 4));

        foreach ($images as $image) {
            $url = $image['url'] ?? '';
            $caption = $image['caption'] ?? '';

            if (empty($url)) {
                continue;
            }

            $imgUrl = strpos($url, 'http') === 0 ? $url : Yii::getAlias('@web') . '/uploads/' . ltrim($url, '/');

            $output .= Html::beginTag('div', ['class' => $colClass . ' mb-3']);
            $output .= Html::beginTag('figure', ['class' => 'gallery-item']);
            $output .= Html::img($imgUrl, ['alt' => Html::encode($caption), 'class' => 'img-fluid']);

            if (!empty($caption)) {
                $output .= Html::tag('figcaption', Html::encode($caption));
            }

            $output .= Html::endTag('figure');
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output . "\n";
    }

    /**
     * Render slider block
     *
     * @param array $data
     * @return string
     */
    protected static function renderSliderBlock($data)
    {
        $images = $data['images'] ?? [];
        $autoplay = $data['autoplay'] ?? false;
        $interval = $data['interval'] ?? 5000;

        if (empty($images)) {
            return '';
        }

        $sliderId = 'slider-' . uniqid();

        $output = Html::beginTag('div', [
            'id' => $sliderId,
            'class' => 'carousel slide content-slider',
            'data-bs-ride' => $autoplay ? 'carousel' : 'false',
            'data-bs-interval' => $interval,
        ]);

        // Indicators
        $output .= Html::beginTag('div', ['class' => 'carousel-indicators']);
        foreach ($images as $index => $image) {
            $output .= Html::tag('button', '', [
                'type' => 'button',
                'data-bs-target' => '#' . $sliderId,
                'data-bs-slide-to' => $index,
                'class' => $index === 0 ? 'active' : '',
            ]);
        }
        $output .= Html::endTag('div');

        // Slides
        $output .= Html::beginTag('div', ['class' => 'carousel-inner']);
        foreach ($images as $index => $image) {
            $url = $image['url'] ?? '';
            $caption = $image['caption'] ?? '';

            if (empty($url)) {
                continue;
            }

            $imgUrl = strpos($url, 'http') === 0 ? $url : Yii::getAlias('@web') . '/uploads/' . ltrim($url, '/');

            $output .= Html::beginTag('div', ['class' => 'carousel-item' . ($index === 0 ? ' active' : '')]);
            $output .= Html::img($imgUrl, ['alt' => Html::encode($caption), 'class' => 'd-block w-100']);

            if (!empty($caption)) {
                $output .= Html::beginTag('div', ['class' => 'carousel-caption']);
                $output .= Html::tag('p', Html::encode($caption));
                $output .= Html::endTag('div');
            }

            $output .= Html::endTag('div');
        }
        $output .= Html::endTag('div');

        // Controls
        $output .= Html::a(Html::tag('span', '', ['class' => 'carousel-control-prev-icon']), '#' . $sliderId, [
            'class' => 'carousel-control-prev',
            'role' => 'button',
            'data-bs-slide' => 'prev',
        ]);
        $output .= Html::a(Html::tag('span', '', ['class' => 'carousel-control-next-icon']), '#' . $sliderId, [
            'class' => 'carousel-control-next',
            'role' => 'button',
            'data-bs-slide' => 'next',
        ]);

        $output .= Html::endTag('div');

        return $output . "\n";
    }

    /**
     * Render divider block
     *
     * @param array $data
     * @return string
     */
    protected static function renderDividerBlock($data)
    {
        $style = $data['style'] ?? 'solid';
        $class = 'content-divider divider-' . $style;

        return Html::tag('hr', '', ['class' => $class]) . "\n";
    }

    /**
     * Render spacer block
     *
     * @param array $data
     * @return string
     */
    protected static function renderSpacerBlock($data)
    {
        $height = $data['height'] ?? 30;

        return Html::tag('div', '', ['class' => 'content-spacer', 'style' => 'height: ' . (int)$height . 'px']) . "\n";
    }

    /**
     * Get block type label
     *
     * @param string $type
     * @return string
     */
    public static function getBlockTypeLabel($type)
    {
        return ContentType::getBlockTypeOptions()[$type] ?? $type;
    }

    /**
     * Get available block types for a content type
     *
     * @param ContentType|null $contentType
     * @return array
     */
    public static function getAvailableBlockTypes($contentType = null)
    {
        $allBlocks = ContentType::getBlockTypeOptions();

        if ($contentType === null) {
            return $allBlocks;
        }

        $allowedBlocks = $contentType->getAllowedBlocksArray();
        $available = [];

        foreach ($allBlocks as $type => $label) {
            if (empty($allowedBlocks) || ($allowedBlocks[$type]['enabled'] ?? false)) {
                $available[$type] = $label;
            }
        }

        return $available;
    }

    /**
     * Get content URL
     *
     * @param Content $content
     * @param bool $absolute
     * @return string
     */
    public static function getContentUrl(Content $content, $absolute = false)
    {
        return $content->getUrl($absolute);
    }

    /**
     * Get category URL
     *
     * @param ContentCategory $category
     * @return string
     */
    public static function getCategoryUrl(ContentCategory $category)
    {
        $type = $category->contentType;
        $typeSlug = $type ? $type->slug : 'content';

        return Yii::$app->urlManager->createUrl(['/' . $typeSlug . '/category', 'category' => $category->slug]);
    }

    /**
     * Check if comment moderation is enabled
     *
     * @return bool
     */
    public static function isCommentModerationEnabled()
    {
        $moderation = self::getConfig('comments.moderation', 'all');
        return $moderation !== 'none';
    }

    /**
     * Should moderate this comment?
     *
     * @param bool $isGuest
     * @return bool
     */
    public static function shouldModerateComment($isGuest)
    {
        $moderation = self::getConfig('comments.moderation', 'all');

        if ($moderation === 'none') {
            return false;
        }

        if ($moderation === 'guests' && !$isGuest) {
            return false;
        }

        return true;
    }

    /**
     * Check if current user can post comments
     * Combines guest comment permission check with authentication status
     *
     * @return bool True if user can comment, false otherwise
     */
    public static function canUserComment()
    {
        // If user is logged in, they can always comment
        if (!Yii::$app->user->isGuest) {
            return true;
        }

        // For guests, check if guest comments are allowed
        return self::getConfig('comments.allowGuests', false);
    }

    /**
     * Get pending comments count
     *
     * @return int
     */
    public static function getPendingCommentsCount()
    {
        return ContentComment::getPendingCount();
    }

    /**
     * Increment view count for content
     *
     * @param Content $content
     */
    public static function incrementViewCount(Content $content)
    {
        // Use session to prevent counting same user multiple times
        $sessionKey = 'content_viewed_' . $content->id;

        if (!Yii::$app->session->has($sessionKey)) {
            $content->incrementViewCount();
            Yii::$app->session->set($sessionKey, true);
        }
    }

    /**
     * Get content statistics
     *
     * @return array
     */
    public static function getStats()
    {
        return [
            'total' => Content::active()->count(),
            'published' => Content::published()->count(),
            'draft' => Content::active()->andWhere(['status' => Content::STATUS_DRAFT])->count(),
            'pending' => Content::active()->andWhere(['status' => Content::STATUS_PENDING])->count(),
            'pendingComments' => ContentComment::getPendingCount(),
            'types' => ContentType::active()->count(),
            'categories' => ContentCategory::active()->count(),
            'tags' => ContentTag::find()->count(),
        ];
    }

    /**
     * Validate URL for link fetching (SSRF prevention)
     *
     * @param string $url
     * @return bool
     */
    public static function isUrlAllowedForFetch($url)
    {
        // Parse URL
        $parsed = parse_url($url);

        if (!$parsed || !isset($parsed['host'])) {
            return false;
        }

        $host = strtolower($parsed['host']);

        // Block localhost and private IPs (SSRF prevention)
        $blockedHosts = [
            'localhost',
            '127.0.0.1',
            '0.0.0.0',
            '::1',
        ];

        if (in_array($host, $blockedHosts)) {
            return false;
        }

        // Block private IP ranges
        if (preg_match('/^10\./', $host) ||
            preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./', $host) ||
            preg_match('/^192\.168\./', $host) ||
            preg_match('/^169\.254\./', $host)) {
            return false;
        }

        // Check if domain whitelist is configured
        $whitelist = self::getConfig('linkFetch.allowedDomains', []);
        if (!empty($whitelist) && is_array($whitelist)) {
            // If whitelist exists, domain must be in it
            foreach ($whitelist as $allowedDomain) {
                if ($host === $allowedDomain || str_ends_with($host, '.' . $allowedDomain)) {
                    return true;
                }
            }
            return false;
        }

        // Check if domain blacklist is configured
        $blacklist = self::getConfig('linkFetch.blockedDomains', []);
        if (!empty($blacklist) && is_array($blacklist)) {
            foreach ($blacklist as $blockedDomain) {
                if ($host === $blockedDomain || str_ends_with($host, '.' . $blockedDomain)) {
                    return false;
                }
            }
        }

        // If no whitelist, allow by default (but block private IPs above)
        return true;
    }

    /**
     * Check if user can create content
     *
     * @return bool
     */
    public static function canCreate()
    {
        return Yii::$app->user->can('createContent');
    }

    /**
     * Check if user can publish content
     *
     * @return bool
     */
    public static function canPublish()
    {
        return Yii::$app->user->can('publishContent');
    }

    /**
     * Check if user can moderate comments
     *
     * @return bool
     */
    public static function canModerateComments()
    {
        return Yii::$app->user->can('manageContentComments');
    }
}
