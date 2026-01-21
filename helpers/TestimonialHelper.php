<?php

namespace app\helpers;

use Yii;
use app\models\Testimonial;

/**
 * TestimonialHelper
 *
 * Helper class for testimonial functionality.
 *
 * Usage:
 *   // Check if feature is enabled
 *   if (TestimonialHelper::isEnabled()) { ... }
 *
 *   // Get testimonials
 *   $all = TestimonialHelper::getAll(6);
 *   $featured = TestimonialHelper::getFeatured(3);
 *
 *   // Get random testimonials
 *   $random = TestimonialHelper::getRandom(3);
 *
 * Configuration (params.php):
 *   'testimonials' => [
 *       'enabled' => true,
 *       'showRating' => true,
 *       'showCompany' => true,
 *       'showSource' => false,
 *       'defaultLimit' => 6,
 *   ]
 */
class TestimonialHelper
{
    /**
     * Check if testimonials feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['testimonials'] ?? false;
        $configEnabled = Yii::$app->params['testimonials']['enabled'] ?? true;

        return $featureEnabled && $configEnabled;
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
        $config = Yii::$app->params['testimonials'] ?? [];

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
     * Get all active testimonials
     *
     * @param int|null $limit
     * @return Testimonial[]
     */
    public static function getAll($limit = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        if ($limit === null) {
            $limit = self::getConfig('defaultLimit', 6);
        }

        return Testimonial::getAll($limit);
    }

    /**
     * Get featured testimonials
     *
     * @param int|null $limit
     * @return Testimonial[]
     */
    public static function getFeatured($limit = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        if ($limit === null) {
            $limit = self::getConfig('featuredLimit', 3);
        }

        return Testimonial::getFeatured($limit);
    }

    /**
     * Get random testimonials
     *
     * @param int $limit
     * @param bool $featuredOnly
     * @return Testimonial[]
     */
    public static function getRandom($limit = 3, $featuredOnly = false)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $query = Testimonial::findActive();

        if ($featuredOnly) {
            $query->andWhere(['is_featured' => 1]);
        }

        return $query->orderBy('RAND()')->limit($limit)->all();
    }

    /**
     * Get total count of active testimonials
     *
     * @return int
     */
    public static function getCount()
    {
        return Testimonial::findActive()->count();
    }

    /**
     * Get average rating
     *
     * @return float|null
     */
    public static function getAverageRating()
    {
        $avg = Testimonial::findActive()
            ->andWhere(['not', ['rating' => null]])
            ->average('rating');

        return $avg !== null ? round((float)$avg, 1) : null;
    }

    /**
     * Check if ratings should be shown
     *
     * @return bool
     */
    public static function showRating()
    {
        return self::getConfig('showRating', true);
    }

    /**
     * Check if company should be shown
     *
     * @return bool
     */
    public static function showCompany()
    {
        return self::getConfig('showCompany', true);
    }

    /**
     * Check if source should be shown
     *
     * @return bool
     */
    public static function showSource()
    {
        return self::getConfig('showSource', false);
    }

    /**
     * Check if author images should be shown
     *
     * @return bool
     */
    public static function showAuthorImage()
    {
        return self::getConfig('showAuthorImage', true);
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
            'carousel' => T::t('Carousel'),
            'list' => T::t('List'),
            'cards' => T::t('Cards'),
            'masonry' => T::t('Masonry'),
        ];
    }
}
