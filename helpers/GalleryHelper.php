<?php

namespace app\helpers;

use Yii;
use app\models\Gallery;
use app\models\GalleryItem;
use app\models\File;
use app\models\EntityAttachment;

/**
 * GalleryHelper
 *
 * Helper class for gallery functionality including config access,
 * image fetching, and video URL parsing.
 *
 * Usage:
 *   // Check if feature is enabled
 *   if (GalleryHelper::isEnabled()) { ... }
 *
 *   // Get images from various sources
 *   $images = GalleryHelper::getImagesFromIds([1, 2, 3]);
 *   $images = GalleryHelper::getImagesFromEntity('Product', $productId);
 *   $images = GalleryHelper::getImagesFromGallery($galleryId);
 *
 *   // Parse video URLs
 *   $videoInfo = GalleryHelper::parseVideoUrl('https://youtube.com/watch?v=abc123');
 *
 * Configuration (params.php):
 *   'gallery' => [
 *       'enabled' => true,
 *       'albums' => ['enabled' => false],
 *       'defaultLayout' => 'grid',
 *       'showCaptions' => true,
 *   ]
 */
class GalleryHelper
{
    /**
     * Check if gallery feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['gallery'] ?? false;
        $configEnabled = Yii::$app->params['gallery']['enabled'] ?? true;

        return $featureEnabled && $configEnabled;
    }

    /**
     * Check if albums feature is enabled
     *
     * @return bool
     */
    public static function albumsEnabled()
    {
        if (!self::isEnabled()) {
            return false;
        }

        return Yii::$app->params['gallery']['albums']['enabled'] ?? false;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['gallery'] ?? [];

        if ($key === null) {
            return $config;
        }

        // Support dot notation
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
     * Get images from File IDs
     *
     * @param array $fileIds
     * @return array Normalized items array
     */
    public static function getImagesFromIds(array $fileIds)
    {
        if (empty($fileIds)) {
            return [];
        }

        $files = File::find()
            ->where(['id' => $fileIds])
            ->andWhere(['deleted_at' => null])
            ->orderBy([new \yii\db\Expression('FIELD(id, ' . implode(',', array_map('intval', $fileIds)) . ')')])
            ->all();

        return array_map([self::class, 'normalizeFile'], $files);
    }

    /**
     * Get images from entity attachments
     *
     * @param string $entityType
     * @param int $entityId
     * @return array Normalized items array
     */
    public static function getImagesFromEntity($entityType, $entityId)
    {
        $attachments = EntityAttachment::find()
            ->where([
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'is_public' => 1,
            ])
            ->with('file')
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $items = [];
        foreach ($attachments as $attachment) {
            if ($attachment->file && $attachment->file->isImage()) {
                $items[] = self::normalizeAttachment($attachment);
            }
        }

        return $items;
    }

    /**
     * Get images from gallery by ID
     *
     * @param int $galleryId
     * @return array Normalized items array
     */
    public static function getImagesFromGallery($galleryId)
    {
        $gallery = Gallery::findOne(['id' => $galleryId, 'status' => Gallery::STATUS_ACTIVE]);

        if (!$gallery) {
            return [];
        }

        return array_map([self::class, 'normalizeGalleryItem'], $gallery->getPublicItems()->all());
    }

    /**
     * Get images from gallery by slug
     *
     * @param string $slug
     * @return array Normalized items array
     */
    public static function getImagesFromSlug($slug)
    {
        $gallery = Gallery::findBySlug($slug);

        if (!$gallery) {
            return [];
        }

        return array_map([self::class, 'normalizeGalleryItem'], $gallery->getPublicItems()->all());
    }

    /**
     * Parse video URL and extract provider info
     *
     * @param string $url
     * @return array|null [provider, videoId, thumbnailUrl] or null if not a video
     */
    public static function parseVideoUrl($url)
    {
        if (empty($url)) {
            return null;
        }

        // YouTube patterns
        $youtubePatterns = [
            '/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/watch\?.*v=([a-zA-Z0-9_-]{11})/',
        ];

        foreach ($youtubePatterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                $videoId = $matches[1];
                return [
                    'provider' => GalleryItem::PROVIDER_YOUTUBE,
                    'videoId' => $videoId,
                    'thumbnailUrl' => self::getVideoThumbnail(GalleryItem::PROVIDER_YOUTUBE, $videoId),
                    'embedUrl' => self::getVideoEmbedUrl(GalleryItem::PROVIDER_YOUTUBE, $videoId),
                ];
            }
        }

        // Vimeo patterns
        $vimeoPatterns = [
            '/vimeo\.com\/(\d+)/',
            '/player\.vimeo\.com\/video\/(\d+)/',
        ];

        foreach ($vimeoPatterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                $videoId = $matches[1];
                return [
                    'provider' => GalleryItem::PROVIDER_VIMEO,
                    'videoId' => $videoId,
                    'thumbnailUrl' => self::getVideoThumbnail(GalleryItem::PROVIDER_VIMEO, $videoId),
                    'embedUrl' => self::getVideoEmbedUrl(GalleryItem::PROVIDER_VIMEO, $videoId),
                ];
            }
        }

        return null;
    }

    /**
     * Get video thumbnail URL
     *
     * @param string $provider
     * @param string $videoId
     * @return string
     */
    public static function getVideoThumbnail($provider, $videoId)
    {
        switch ($provider) {
            case GalleryItem::PROVIDER_YOUTUBE:
                return "https://img.youtube.com/vi/{$videoId}/maxresdefault.jpg";
            case GalleryItem::PROVIDER_VIMEO:
                return "https://vumbnail.com/{$videoId}.jpg";
            default:
                return '';
        }
    }

    /**
     * Get video embed URL
     *
     * @param string $provider
     * @param string $videoId
     * @return string
     */
    public static function getVideoEmbedUrl($provider, $videoId)
    {
        switch ($provider) {
            case GalleryItem::PROVIDER_YOUTUBE:
                return "https://www.youtube.com/embed/{$videoId}";
            case GalleryItem::PROVIDER_VIMEO:
                return "https://player.vimeo.com/video/{$videoId}";
            default:
                return '';
        }
    }

    /**
     * Normalize a File object to standard item format
     *
     * @param File $file
     * @return array
     */
    public static function normalizeFile(File $file)
    {
        return [
            'type' => 'image',
            'url' => $file->getUrl(),
            'thumbnail' => $file->getUrl(),
            'caption' => null,
            'alt' => pathinfo($file->original_name, PATHINFO_FILENAME),
            'video_provider' => null,
            'video_id' => null,
            'video_embed' => null,
            'file_id' => $file->id,
        ];
    }

    /**
     * Normalize an EntityAttachment to standard item format
     *
     * @param EntityAttachment $attachment
     * @return array
     */
    public static function normalizeAttachment(EntityAttachment $attachment)
    {
        $file = $attachment->file;

        return [
            'type' => 'image',
            'url' => $file ? $file->getUrl() : null,
            'thumbnail' => $file ? $file->getUrl() : null,
            'caption' => $attachment->caption,
            'alt' => $attachment->description ?: ($file ? pathinfo($file->original_name, PATHINFO_FILENAME) : ''),
            'video_provider' => null,
            'video_id' => null,
            'video_embed' => null,
            'file_id' => $file ? $file->id : null,
        ];
    }

    /**
     * Normalize a GalleryItem to standard item format
     *
     * @param GalleryItem $item
     * @return array
     */
    public static function normalizeGalleryItem(GalleryItem $item)
    {
        return $item->toArray();
    }

    /**
     * Normalize any source item to standard format
     *
     * @param mixed $source Can be:
     *   - string: URL to image or video
     *   - array: ['url' => '...', 'caption' => '...', ...]
     *   - File model
     *   - GalleryItem model
     * @return array
     */
    public static function normalizeItem($source)
    {
        // Already normalized array
        if (is_array($source) && isset($source['url'])) {
            return array_merge([
                'type' => 'image',
                'thumbnail' => $source['url'],
                'caption' => null,
                'alt' => '',
                'video_provider' => null,
                'video_id' => null,
                'video_embed' => null,
            ], $source);
        }

        // String URL
        if (is_string($source)) {
            // Check if it's a video URL
            $videoInfo = self::parseVideoUrl($source);

            if ($videoInfo) {
                return [
                    'type' => 'video',
                    'url' => $source,
                    'thumbnail' => $videoInfo['thumbnailUrl'],
                    'caption' => null,
                    'alt' => '',
                    'video_provider' => $videoInfo['provider'],
                    'video_id' => $videoInfo['videoId'],
                    'video_embed' => $videoInfo['embedUrl'],
                ];
            }

            // Regular image URL
            return [
                'type' => 'image',
                'url' => $source,
                'thumbnail' => $source,
                'caption' => null,
                'alt' => '',
                'video_provider' => null,
                'video_id' => null,
                'video_embed' => null,
            ];
        }

        // File model
        if ($source instanceof File) {
            return self::normalizeFile($source);
        }

        // GalleryItem model
        if ($source instanceof GalleryItem) {
            return self::normalizeGalleryItem($source);
        }

        // EntityAttachment model
        if ($source instanceof EntityAttachment) {
            return self::normalizeAttachment($source);
        }

        return [
            'type' => 'image',
            'url' => null,
            'thumbnail' => null,
            'caption' => null,
            'alt' => '',
            'video_provider' => null,
            'video_id' => null,
            'video_embed' => null,
        ];
    }

    /**
     * Get available layouts
     *
     * @return array
     */
    public static function getLayouts()
    {
        return [
            'grid' => T::t('Grid'),
            'masonry' => T::t('Masonry'),
            'carousel' => T::t('Carousel'),
            'lightbox' => T::t('Lightbox Only'),
        ];
    }

    /**
     * Get aspect ratio options
     *
     * @return array
     */
    public static function getAspectRatios()
    {
        return [
            '1:1' => T::t('Square (1:1)'),
            '4:3' => T::t('Standard (4:3)'),
            '16:9' => T::t('Widescreen (16:9)'),
            '3:2' => T::t('Photo (3:2)'),
            'auto' => T::t('Auto'),
        ];
    }

    /**
     * Check if captions should be shown by default
     *
     * @return bool
     */
    public static function showCaptions()
    {
        return self::getConfig('showCaptions', true);
    }

    /**
     * Check if lazy loading is enabled by default
     *
     * @return bool
     */
    public static function lazyLoadEnabled()
    {
        return self::getConfig('lazyLoad', true);
    }

    /**
     * Check if download is enabled by default
     *
     * @return bool
     */
    public static function showDownload()
    {
        return self::getConfig('showDownload', false);
    }

    /**
     * Check if lightbox is enabled by default
     *
     * @return bool
     */
    public static function lightboxEnabled()
    {
        return self::getConfig('lightbox.enabled', true);
    }

    /**
     * Check if video support is enabled
     *
     * @return bool
     */
    public static function videoEnabled()
    {
        return self::getConfig('video.enabled', true);
    }

    /**
     * Get enabled video providers
     *
     * @return array
     */
    public static function getVideoProviders()
    {
        return self::getConfig('video.providers', ['youtube', 'vimeo', 'upload']);
    }
}
