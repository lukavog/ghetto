<?php

namespace app\helpers;

use Yii;
use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use app\helpers\ConfigHelper;

/**
 * SeoHelper
 *
 * Centralized SEO management for page titles, meta descriptions, keywords, and Open Graph tags.
 *
 * Features:
 * - Formatted page titles: "Page Title | Site Name"
 * - Homepage special format: "Site Name - Tagline"
 * - Automatic title truncation for SEO (50-60 characters)
 * - Database-first configuration with params.php fallback
 * - Request-level memory caching
 * - Open Graph and social media meta tags
 *
 * Configuration priority: Database (system_setting) > params.php > hardcoded defaults
 *
 * Usage:
 *   // In view file (replaces $this->title = ...)
 *   SeoHelper::setTitle('About Us');
 *
 *   // Get formatted title for <title> tag
 *   SeoHelper::getFormattedTitle();
 *
 *   // Set meta description
 *   SeoHelper::setDescription('Our company description...');
 *
 *   // Set keywords (array or comma-separated string)
 *   SeoHelper::setKeywords(['yii2', 'php', 'framework']);
 *   SeoHelper::setKeywords('yii2, php, framework');
 *
 *   // Set Open Graph image
 *   SeoHelper::setOgImage('@web/images/og-image.jpg');
 *
 *   // Render all meta tags in layout <head>
 *   SeoHelper::render($this);
 *
 *   // Check if SEO feature is enabled
 *   if (SeoHelper::isEnabled()) { ... }
 */
class SeoHelper
{
    /**
     * In-memory storage for current request SEO data
     * @var array
     */
    private static $_data = [
        'title' => null,
        'description' => null,
        'keywords' => null,
        'ogImage' => null,
        'ogType' => null,
        'canonical' => null,
        'robots' => null,
        'articlePublishedTime' => null,
        'articleModifiedTime' => null,
        'articleAuthor' => null,
        'articleSection' => null,
        'articleTags' => null,
    ];

    /**
     * Config cache to avoid repeated params lookups
     * @var array|null
     */
    private static $_configCache = null;

    // =========================================================================
    // Feature Check
    // =========================================================================

    /**
     * Check if SEO feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['seo'] ?? true;
    }

    // =========================================================================
    // Configuration Methods
    // =========================================================================

    /**
     * Get SEO configuration value with database-first, params fallback
     *
     * Database keys are prefixed with 'seo_' (e.g., seo_title_separator)
     * Params keys use dot notation (e.g., title.separator)
     *
     * @param string $key Configuration key (dot notation: 'title.separator')
     * @param mixed $default Default value if not found
     * @return mixed
     */
    public static function getConfig($key, $default = null)
    {
        // Build database key: 'title.separator' -> 'seo_title_separator'
        $dbKey = 'seo_' . str_replace('.', '_', $key);

        // Try database first (via ConfigHelper for caching)
        $dbValue = ConfigHelper::get($dbKey);
        if ($dbValue !== null && $dbValue !== '') {
            return $dbValue;
        }

        // Fall back to params.php
        if (self::$_configCache === null) {
            self::$_configCache = Yii::$app->params['seo'] ?? [];
        }

        return ArrayHelper::getValue(self::$_configCache, $key, $default);
    }

    /**
     * Get typed integer configuration value
     *
     * @param string $key Configuration key
     * @param int $default Default value
     * @return int
     */
    public static function getConfigInt($key, $default = 0)
    {
        $value = self::getConfig($key, $default);
        return is_numeric($value) ? (int)$value : $default;
    }

    /**
     * Get typed string configuration value
     *
     * @param string $key Configuration key
     * @param string $default Default value
     * @return string
     */
    public static function getConfigString($key, $default = '')
    {
        $value = self::getConfig($key, $default);
        return $value !== null ? (string)$value : $default;
    }

    // =========================================================================
    // Title Methods
    // =========================================================================

    /**
     * Set page title
     *
     * @param string $title The page title (without site name)
     * @return void
     */
    public static function setTitle($title)
    {
        self::$_data['title'] = $title;
    }

    /**
     * Get the raw page title (without site name)
     *
     * @return string|null
     */
    public static function getTitle()
    {
        return self::$_data['title'];
    }

    /**
     * Get formatted title for <title> tag
     *
     * Format: "Page Title | Site Name" (configurable separator and position)
     * Homepage: "Site Name - Tagline" (configurable format)
     * Fallback: "Site Name" if no page title set
     *
     * @return string
     */
    public static function getFormattedTitle()
    {
        $siteName = ConfigHelper::getSiteName();
        $pageTitle = self::$_data['title'];

        // Detect homepage (no page title or title equals site name)
        if (self::isHomepage() || empty($pageTitle) || $pageTitle === $siteName) {
            return self::formatHomepageTitle($siteName);
        }

        // Format regular page title
        return self::formatPageTitle($pageTitle, $siteName);
    }

    /**
     * Check if current page is homepage
     *
     * @return bool
     */
    protected static function isHomepage()
    {
        if (!Yii::$app->controller) {
            return false;
        }

        $route = Yii::$app->controller->getRoute();
        return $route === 'site/index';
    }

    /**
     * Format homepage title
     *
     * @param string $siteName Site name
     * @return string
     */
    protected static function formatHomepageTitle($siteName)
    {
        $format = self::getConfigString('homepage.format', '{site_name} - {tagline}');
        $tagline = ConfigHelper::getSiteTagline();

        // If no tagline, just return site name
        if (empty($tagline)) {
            return self::truncateTitle($siteName);
        }

        $title = strtr($format, [
            '{site_name}' => $siteName,
            '{tagline}' => $tagline,
        ]);

        return self::truncateTitle($title);
    }

    /**
     * Format regular page title with site name
     *
     * @param string $pageTitle Page title
     * @param string $siteName Site name
     * @return string
     */
    protected static function formatPageTitle($pageTitle, $siteName)
    {
        $separator = self::getConfigString('title.separator', '|');
        $position = self::getConfigString('title.position', 'end');

        // Build title based on position
        if ($position === 'start') {
            $title = $siteName . ' ' . $separator . ' ' . $pageTitle;
        } else {
            // Default: end position
            $title = $pageTitle . ' ' . $separator . ' ' . $siteName;
        }

        return self::truncateTitle($title);
    }

    /**
     * Truncate title to SEO-recommended length
     *
     * @param string $title Full title
     * @return string Truncated title with ellipsis if needed
     */
    protected static function truncateTitle($title)
    {
        $maxLength = self::getConfigInt('title.maxLength', 60);

        if (mb_strlen($title) <= $maxLength) {
            return $title;
        }

        // Truncate and add ellipsis
        return mb_substr($title, 0, $maxLength - 3) . '...';
    }

    // =========================================================================
    // Meta Description Methods
    // =========================================================================

    /**
     * Set meta description
     *
     * @param string $description Description text
     * @return void
     */
    public static function setDescription($description)
    {
        self::$_data['description'] = $description;
    }

    /**
     * Get meta description
     *
     * @return string
     */
    public static function getDescription()
    {
        // Return set description or fall back to default
        if (!empty(self::$_data['description'])) {
            return self::truncateDescription(self::$_data['description']);
        }

        // Fall back to default description from config
        $default = self::getConfigString('defaultDescription', '');
        return self::truncateDescription($default);
    }

    /**
     * Truncate description to SEO-recommended length
     *
     * @param string $description Full description
     * @return string Truncated description
     */
    protected static function truncateDescription($description)
    {
        $maxLength = self::getConfigInt('description.maxLength', 160);

        if (mb_strlen($description) <= $maxLength) {
            return $description;
        }

        return mb_substr($description, 0, $maxLength - 3) . '...';
    }

    // =========================================================================
    // Keywords Methods
    // =========================================================================

    /**
     * Set meta keywords
     *
     * @param string|array $keywords Keywords as array or comma-separated string
     * @return void
     */
    public static function setKeywords($keywords)
    {
        if (is_array($keywords)) {
            $keywords = implode(', ', $keywords);
        }
        self::$_data['keywords'] = $keywords;
    }

    /**
     * Get meta keywords
     *
     * @return string
     */
    public static function getKeywords()
    {
        if (!empty(self::$_data['keywords'])) {
            return self::$_data['keywords'];
        }

        return self::getConfigString('defaultKeywords', '');
    }

    // =========================================================================
    // Open Graph Methods
    // =========================================================================

    /**
     * Set Open Graph image
     *
     * @param string $url Image URL (can use Yii aliases like @web)
     * @return void
     */
    public static function setOgImage($url)
    {
        // Resolve Yii aliases
        if (strpos($url, '@') === 0) {
            $url = Yii::getAlias($url);
        }

        self::$_data['ogImage'] = $url;
    }

    /**
     * Get Open Graph image URL
     *
     * @return string
     */
    public static function getOgImage()
    {
        if (!empty(self::$_data['ogImage'])) {
            return self::makeAbsoluteUrl(self::$_data['ogImage']);
        }

        $default = self::getConfigString('defaultOgImage', '');
        return $default ? self::makeAbsoluteUrl($default) : '';
    }

    /**
     * Set Open Graph type
     *
     * @param string $type Type (website, article, product, etc.)
     * @return void
     */
    public static function setOgType($type)
    {
        self::$_data['ogType'] = $type;
    }

    /**
     * Get Open Graph type
     *
     * @return string
     */
    public static function getOgType()
    {
        return self::$_data['ogType'] ?? 'website';
    }

    // =========================================================================
    // Article Meta Methods (for og:type = article)
    // =========================================================================

    /**
     * Set article published time
     *
     * @param int|string $time Unix timestamp or ISO 8601 date string
     * @return void
     */
    public static function setArticlePublishedTime($time)
    {
        self::$_data['articlePublishedTime'] = is_numeric($time) ? date('c', $time) : $time;
    }

    /**
     * Set article modified time
     *
     * @param int|string $time Unix timestamp or ISO 8601 date string
     * @return void
     */
    public static function setArticleModifiedTime($time)
    {
        self::$_data['articleModifiedTime'] = is_numeric($time) ? date('c', $time) : $time;
    }

    /**
     * Set article author
     *
     * @param string $author Author name or URL
     * @return void
     */
    public static function setArticleAuthor($author)
    {
        self::$_data['articleAuthor'] = $author;
    }

    /**
     * Set article section/category
     *
     * @param string $section Section name
     * @return void
     */
    public static function setArticleSection($section)
    {
        self::$_data['articleSection'] = $section;
    }

    /**
     * Set article tags
     *
     * @param array $tags Array of tag names
     * @return void
     */
    public static function setArticleTags(array $tags)
    {
        self::$_data['articleTags'] = $tags;
    }

    // =========================================================================
    // Canonical & Robots Methods
    // =========================================================================

    /**
     * Set canonical URL
     *
     * @param string $url Canonical URL
     * @return void
     */
    public static function setCanonical($url)
    {
        self::$_data['canonical'] = $url;
    }

    /**
     * Get canonical URL
     *
     * @return string
     */
    public static function getCanonical()
    {
        return self::$_data['canonical'] ?? '';
    }

    /**
     * Set robots meta directive
     *
     * @param string $robots Robots directive (index,follow / noindex,nofollow / etc.)
     * @return void
     */
    public static function setRobots($robots)
    {
        self::$_data['robots'] = $robots;
    }

    /**
     * Get robots directive
     *
     * @return string
     */
    public static function getRobots()
    {
        return self::$_data['robots'] ?? '';
    }

    // =========================================================================
    // Rendering Methods
    // =========================================================================

    /**
     * Render all SEO meta tags and register them with the view
     *
     * Call this in the layout after setting SEO data in views.
     *
     * @param \yii\web\View $view The view object
     * @return void
     */
    public static function render($view)
    {
        if (!self::isEnabled()) {
            return;
        }

        // Register meta description
        $description = self::getDescription();
        if (!empty($description)) {
            $view->registerMetaTag([
                'name' => 'description',
                'content' => $description,
            ], 'description');
        }

        // Register meta keywords
        $keywords = self::getKeywords();
        if (!empty($keywords)) {
            $view->registerMetaTag([
                'name' => 'keywords',
                'content' => $keywords,
            ], 'keywords');
        }

        // Register robots if set
        $robots = self::getRobots();
        if (!empty($robots)) {
            $view->registerMetaTag([
                'name' => 'robots',
                'content' => $robots,
            ], 'robots');
        }

        // Register canonical if set
        $canonical = self::getCanonical();
        if (!empty($canonical)) {
            $view->registerLinkTag([
                'rel' => 'canonical',
                'href' => $canonical,
            ], 'canonical');
        }

        // Register Open Graph tags
        self::renderOpenGraphTags($view);
    }

    /**
     * Render Open Graph meta tags
     *
     * @param \yii\web\View $view The view object
     * @return void
     */
    protected static function renderOpenGraphTags($view)
    {
        // og:title
        $view->registerMetaTag([
            'property' => 'og:title',
            'content' => self::getFormattedTitle(),
        ], 'og:title');

        // og:description
        $description = self::getDescription();
        if (!empty($description)) {
            $view->registerMetaTag([
                'property' => 'og:description',
                'content' => $description,
            ], 'og:description');
        }

        // og:type
        $view->registerMetaTag([
            'property' => 'og:type',
            'content' => self::getOgType(),
        ], 'og:type');

        // og:url
        $view->registerMetaTag([
            'property' => 'og:url',
            'content' => Yii::$app->request->absoluteUrl,
        ], 'og:url');

        // og:image
        $ogImage = self::getOgImage();
        if (!empty($ogImage)) {
            $view->registerMetaTag([
                'property' => 'og:image',
                'content' => $ogImage,
            ], 'og:image');
        }

        // og:site_name
        $view->registerMetaTag([
            'property' => 'og:site_name',
            'content' => ConfigHelper::getSiteName(),
        ], 'og:site_name');

        // og:locale
        $view->registerMetaTag([
            'property' => 'og:locale',
            'content' => str_replace('-', '_', Yii::$app->language),
        ], 'og:locale');

        // Article-specific tags (when og:type is article)
        if (self::getOgType() === 'article') {
            if (!empty(self::$_data['articlePublishedTime'])) {
                $view->registerMetaTag([
                    'property' => 'article:published_time',
                    'content' => self::$_data['articlePublishedTime'],
                ], 'article:published_time');
            }

            if (!empty(self::$_data['articleModifiedTime'])) {
                $view->registerMetaTag([
                    'property' => 'article:modified_time',
                    'content' => self::$_data['articleModifiedTime'],
                ], 'article:modified_time');
            }

            if (!empty(self::$_data['articleAuthor'])) {
                $view->registerMetaTag([
                    'property' => 'article:author',
                    'content' => self::$_data['articleAuthor'],
                ], 'article:author');
            }

            if (!empty(self::$_data['articleSection'])) {
                $view->registerMetaTag([
                    'property' => 'article:section',
                    'content' => self::$_data['articleSection'],
                ], 'article:section');
            }

            if (!empty(self::$_data['articleTags'])) {
                foreach (self::$_data['articleTags'] as $index => $tag) {
                    $view->registerMetaTag([
                        'property' => 'article:tag',
                        'content' => $tag,
                    ], 'article:tag:' . $index);
                }
            }
        }
    }

    // =========================================================================
    // Utility Methods
    // =========================================================================

    /**
     * Make URL absolute
     *
     * @param string $url URL to make absolute
     * @return string Absolute URL
     */
    protected static function makeAbsoluteUrl($url)
    {
        // Already absolute
        if (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) {
            return $url;
        }

        // Get host URL
        $hostInfo = Yii::$app->request->hostInfo;

        // Handle relative URLs
        if (strpos($url, '/') === 0) {
            return $hostInfo . $url;
        }

        return $hostInfo . '/' . $url;
    }

    /**
     * Reset all SEO data (useful for testing)
     *
     * @return void
     */
    public static function reset()
    {
        self::$_data = [
            'title' => null,
            'description' => null,
            'keywords' => null,
            'ogImage' => null,
            'ogType' => null,
            'canonical' => null,
            'robots' => null,
            'articlePublishedTime' => null,
            'articleModifiedTime' => null,
            'articleAuthor' => null,
            'articleSection' => null,
            'articleTags' => null,
        ];
        self::$_configCache = null;
    }

    /**
     * Clear config cache
     *
     * @return void
     */
    public static function clearCache()
    {
        self::$_configCache = null;
    }

    // =========================================================================
    // AI-Powered SEO Generation
    // =========================================================================

    /**
     * Get auto-generate SEO configuration
     *
     * @param string|null $key Specific key or null for all config
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getAutoGenerateConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['content']['seo']['autoGenerate'] ?? [
            'enabled' => false,
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'temperature' => 0.7,
            'maxContentChars' => 1500,
        ];

        // Check database overrides
        if ($key === 'enabled') {
            return ConfigHelper::get('content_seo_auto_generate', $config['enabled'] ?? false);
        }
        if ($key === 'provider') {
            return ConfigHelper::get('content_seo_provider', $config['provider'] ?? 'openai');
        }
        if ($key === 'model') {
            return ConfigHelper::get('content_seo_model', $config['model'] ?? 'gpt-4o-mini');
        }
        if ($key === 'temperature') {
            return (float) ConfigHelper::get('content_seo_temperature', $config['temperature'] ?? 0.7);
        }

        if ($key !== null) {
            return $config[$key] ?? $default;
        }

        return $config;
    }

    /**
     * Check if AI SEO generation is enabled
     *
     * @return bool
     */
    public static function isAutoGenerateEnabled()
    {
        return (bool) self::getAutoGenerateConfig('enabled', false);
    }

    /**
     * Generate SEO metadata from content using AI
     *
     * @param string $title Content title
     * @param string $content Content body (HTML or plain text)
     * @param string|null $category Category name
     * @param array $tags Tag names
     * @return array ['meta_title' => '', 'meta_description' => '', 'meta_keywords' => ''] or ['error' => 'message']
     */
    public static function generateFromContent($title, $content, $category = null, $tags = [])
    {
        if (!self::isAutoGenerateEnabled()) {
            return ['error' => T::t('Auto-generate SEO is not enabled.')];
        }

        $provider = self::getAutoGenerateConfig('provider', 'openai');
        $model = self::getAutoGenerateConfig('model', 'gpt-4o-mini');
        $temperature = self::getAutoGenerateConfig('temperature', 0.7);
        $maxChars = self::getAutoGenerateConfig('maxContentChars', 1500);

        // Strip HTML and limit content length
        $plainContent = strip_tags($content);
        $plainContent = preg_replace('/\s+/', ' ', $plainContent); // Normalize whitespace
        $plainContent = trim($plainContent);
        if (mb_strlen($plainContent) > $maxChars) {
            $plainContent = mb_substr($plainContent, 0, $maxChars) . '...';
        }

        // Build prompt
        $prompt = self::buildSeoPrompt($title, $plainContent, $category, $tags);

        // Call appropriate provider
        if ($provider === 'anthropic') {
            return self::callAnthropic($prompt, $model, $temperature);
        } else {
            return self::callOpenAI($prompt, $model, $temperature);
        }
    }

    /**
     * Build the SEO generation prompt
     *
     * @param string $title Content title
     * @param string $content Content text
     * @param string|null $category Category name
     * @param array $tags Tag names
     * @return string
     */
    protected static function buildSeoPrompt($title, $content, $category, $tags)
    {
        $tagList = !empty($tags) ? implode(', ', $tags) : 'none';
        $categoryText = $category ?: 'none';

        return <<<PROMPT
Generate SEO metadata for the following content. Return ONLY a valid JSON object with no additional text.

Title: {$title}
Category: {$categoryText}
Tags: {$tagList}
Content excerpt:
{$content}

Generate:
1. meta_title: A compelling SEO title (max 60 characters). Include the main keyword naturally.
2. meta_description: A compelling meta description (max 155 characters). Should entice clicks from search results.
3. meta_keywords: 5-8 relevant keywords, comma-separated.

Return ONLY valid JSON in this exact format:
{"meta_title": "...", "meta_description": "...", "meta_keywords": "..."}
PROMPT;
    }

    /**
     * Call OpenAI API for SEO generation
     *
     * @param string $prompt The prompt
     * @param string $model Model to use
     * @param float $temperature Temperature setting
     * @return array
     */
    protected static function callOpenAI($prompt, $model, $temperature)
    {
        $apiKey = Yii::$app->params['openai']['apiKey'] ?? null;
        if (empty($apiKey)) {
            return ['error' => T::t('OpenAI API key not configured.')];
        }

        if (!class_exists('\\OpenAI\\Client')) {
            return ['error' => T::t('OpenAI client not installed. Run: composer require openai-php/client')];
        }

        try {
            $client = \OpenAI::client($apiKey);

            $response = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are an SEO expert. Generate SEO metadata in JSON format only.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => $temperature,
                'max_tokens' => 500,
            ]);

            $content = $response->choices[0]->message->content ?? '';
            return self::parseSeoResponse($content);
        } catch (\Exception $e) {
            Yii::error('SeoHelper OpenAI error: ' . $e->getMessage(), __METHOD__);
            return ['error' => T::t('Failed to generate SEO: {error}', ['error' => $e->getMessage()])];
        }
    }

    /**
     * Call Anthropic API for SEO generation
     *
     * @param string $prompt The prompt
     * @param string $model Model to use
     * @param float $temperature Temperature setting
     * @return array
     */
    protected static function callAnthropic($prompt, $model, $temperature)
    {
        $apiKey = Yii::$app->params['anthropic']['apiKey'] ?? null;
        if (empty($apiKey)) {
            return ['error' => T::t('Anthropic API key not configured.')];
        }

        try {
            $client = \Symfony\Component\HttpClient\HttpClient::create([
                'headers' => [
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ],
            ]);

            $response = $client->request('POST', 'https://api.anthropic.com/v1/messages', [
                'json' => [
                    'model' => $model ?: 'claude-3-haiku-20240307',
                    'max_tokens' => 500,
                    'temperature' => $temperature,
                    'system' => 'You are an SEO expert. Generate SEO metadata in JSON format only.',
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ],
            ]);

            $data = $response->toArray();
            $content = $data['content'][0]['text'] ?? '';
            return self::parseSeoResponse($content);
        } catch (\Exception $e) {
            Yii::error('SeoHelper Anthropic error: ' . $e->getMessage(), __METHOD__);
            return ['error' => T::t('Failed to generate SEO: {error}', ['error' => $e->getMessage()])];
        }
    }

    /**
     * Parse SEO response from AI
     *
     * @param string $content AI response content
     * @return array
     */
    protected static function parseSeoResponse($content)
    {
        // Try to extract JSON from the response
        $content = trim($content);

        // Remove markdown code blocks if present
        $content = preg_replace('/^```json?\s*/i', '', $content);
        $content = preg_replace('/\s*```$/i', '', $content);

        try {
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                // Try to find JSON object in the response
                if (preg_match('/\{[^{}]*"meta_title"[^{}]*\}/s', $content, $matches)) {
                    $data = json_decode($matches[0], true);
                }
            }

            if (!is_array($data)) {
                return ['error' => T::t('Invalid response format from AI.')];
            }

            // Ensure all required fields are present
            return [
                'meta_title' => $data['meta_title'] ?? '',
                'meta_description' => $data['meta_description'] ?? '',
                'meta_keywords' => $data['meta_keywords'] ?? '',
            ];
        } catch (\Exception $e) {
            return ['error' => T::t('Failed to parse AI response.')];
        }
    }
}
