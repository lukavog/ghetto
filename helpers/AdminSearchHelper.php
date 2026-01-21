<?php

namespace app\helpers;

use Yii;
use yii\db\Query;
use yii\helpers\Url;

/**
 * AdminSearchHelper
 *
 * Helper for global admin search functionality.
 *
 * Features:
 * - Get configuration for searchable entities
 * - Filter entities by user permissions and feature flags
 * - Perform fuzzy search across multiple tables
 * - Build categorized search results
 *
 * Usage:
 * // Check if search is enabled
 * if (AdminSearchHelper::isEnabled()) { ... }
 *
 * // Get searchable entities for current user
 * $entities = AdminSearchHelper::getSearchableEntities();
 *
 * // Perform search
 * $results = AdminSearchHelper::search('john doe');
 */
class AdminSearchHelper
{
    /**
     * Check if admin search feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        // Requires admin to be enabled
        if (!AdminHelper::isEnabled()) {
            return false;
        }

        return Yii::$app->params['adminSearch']['enabled'] ?? true;
    }

    /**
     * Get admin search configuration
     *
     * @param string|null $key Specific key (supports dot notation)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['adminSearch'] ?? [];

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
     * Get UI configuration
     *
     * @param string|null $key Specific UI key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getUiConfig($key = null, $default = null)
    {
        $ui = self::getConfig('ui', []);

        if ($key === null) {
            return $ui;
        }

        return $ui[$key] ?? $default;
    }

    /**
     * Get searchable entities filtered by user permissions and feature flags
     *
     * @return array
     */
    public static function getSearchableEntities()
    {
        $allEntities = self::getConfig('entities', []);
        $filtered = [];

        foreach ($allEntities as $key => $entity) {
            // Skip if disabled
            if (!($entity['enabled'] ?? true)) {
                continue;
            }

            // Check feature flag
            $feature = $entity['feature'] ?? null;
            if ($feature !== null && !AdminHelper::isFeatureEnabled($feature)) {
                continue;
            }

            // Check permission
            $permission = $entity['permission'] ?? null;
            if ($permission !== null && !RbacHelper::checkAccess($permission)) {
                continue;
            }

            $filtered[$key] = $entity;
        }

        // Sort by priority
        uasort($filtered, function ($a, $b) {
            return ($a['priority'] ?? 999) <=> ($b['priority'] ?? 999);
        });

        return $filtered;
    }

    /**
     * Perform global search across all permitted entities
     *
     * @param string $query Search query
     * @param int|null $maxPerCategory Max results per category (null = use config)
     * @return array Categorized search results
     */
    public static function search($query, $maxPerCategory = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $query = trim($query);
        $minLength = self::getUiConfig('minQueryLength', 2);

        if (mb_strlen($query) < $minLength) {
            return [];
        }

        $entities = self::getSearchableEntities();
        $maxPerCategory = $maxPerCategory ?? self::getUiConfig('maxResultsPerCategory', 5);
        $maxTotal = self::getUiConfig('maxTotalResults', 25);
        $fuzzyEnabled = self::getConfig('fuzzy.enabled', true);

        $results = [];
        $totalCount = 0;

        foreach ($entities as $key => $entity) {
            if ($totalCount >= $maxTotal) {
                break;
            }

            $remaining = min($maxPerCategory, $maxTotal - $totalCount);
            $entityResults = self::searchEntity($query, $entity, $remaining, $fuzzyEnabled);

            if (!empty($entityResults)) {
                $results[$key] = [
                    'label' => T::t($entity['label']),
                    'icon' => $entity['icon'] ?? 'fas fa-circle',
                    'items' => $entityResults,
                ];
                $totalCount += count($entityResults);
            }
        }

        return $results;
    }

    /**
     * Search a single entity
     *
     * @param string $query Search query
     * @param array $entity Entity configuration
     * @param int $limit Max results
     * @param bool $fuzzy Enable fuzzy matching
     * @return array
     */
    protected static function searchEntity($query, $entity, $limit, $fuzzy = true)
    {
        $tableName = '{{%' . $entity['table'] . '}}';
        $columns = $entity['columns'];

        // Build query
        $dbQuery = (new Query())
            ->from($tableName)
            ->limit($limit);

        // Select ID
        $dbQuery->select(['id']);

        // Add display column
        if (!empty($entity['displayExpression'])) {
            // Use SQL expression for display (e.g., CONCAT)
            $dbQuery->addSelect([new \yii\db\Expression($entity['displayExpression'] . ' AS display_value')]);
        } else {
            $dbQuery->addSelect([$entity['displayColumn'] . ' AS display_value']);
        }

        // Add description column if present
        if (!empty($entity['descriptionColumn'])) {
            $dbQuery->addSelect([$entity['descriptionColumn'] . ' AS description_value']);
        }

        // Build search conditions
        $conditions = self::buildSearchConditions($query, $columns, $fuzzy);
        $dbQuery->andWhere($conditions);

        // Execute query
        try {
            $rows = $dbQuery->all();
        } catch (\Exception $e) {
            Yii::error('Admin search query error: ' . $e->getMessage(), __METHOD__);
            return [];
        }

        // Format results
        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['id'],
                'title' => $row['display_value'] ?? '',
                'description' => $row['description_value'] ?? null,
                'url' => Url::to([$entity['urlRoute'], $entity['urlParam'] => $row['id']]),
            ];
        }

        return $results;
    }

    /**
     * Build SQL search conditions with fuzzy matching support
     *
     * Handles:
     * - Multi-word queries (each word searched separately)
     * - Flexible word order ("john smith" matches "Smith, John")
     * - Partial matches (built into LIKE with wildcards)
     * - Full phrase match
     *
     * @param string $query Search query
     * @param array $columns Columns to search
     * @param bool $fuzzy Enable fuzzy matching
     * @return array Yii2 query condition
     */
    protected static function buildSearchConditions($query, $columns, $fuzzy = true)
    {
        $conditions = ['or'];

        if ($fuzzy) {
            // Split query into words for flexible matching
            $words = preg_split('/\s+/', mb_strtolower(trim($query)));
            $words = array_filter($words, function ($word) {
                return mb_strlen($word) >= 2;
            });

            if (empty($words)) {
                // Fallback to full query if no valid words
                $words = [trim($query)];
            }

            foreach ($columns as $column) {
                // Match each word in any column
                foreach ($words as $word) {
                    $conditions[] = ['like', $column, $word];
                }

                // Also try full query as phrase
                $conditions[] = ['like', $column, trim($query)];
            }
        } else {
            // Simple exact phrase search
            foreach ($columns as $column) {
                $conditions[] = ['like', $column, trim($query)];
            }
        }

        return $conditions;
    }

    /**
     * Get keyboard shortcut for search
     *
     * @return string
     */
    public static function getKeyboardShortcut()
    {
        return self::getUiConfig('keyboardShortcut', 'Ctrl+/');
    }

    /**
     * Get debounce milliseconds
     *
     * @return int
     */
    public static function getDebounceMs()
    {
        return self::getUiConfig('debounceMs', 300);
    }

    /**
     * Get minimum query length
     *
     * @return int
     */
    public static function getMinQueryLength()
    {
        return self::getUiConfig('minQueryLength', 2);
    }

    /**
     * Get search placeholder text
     *
     * @return string
     */
    public static function getPlaceholder()
    {
        return T::t(self::getUiConfig('placeholder', 'Search...'));
    }

    /**
     * Get search URL for AJAX requests
     *
     * @return string
     */
    public static function getSearchUrl()
    {
        return Url::to(['/admin/search/query']);
    }

    /**
     * Get JavaScript configuration for frontend
     *
     * @return array
     */
    public static function getJsConfig()
    {
        return [
            'enabled' => self::isEnabled(),
            'url' => self::getSearchUrl(),
            'debounceMs' => self::getDebounceMs(),
            'minQueryLength' => self::getMinQueryLength(),
            'placeholder' => self::getPlaceholder(),
            'keyboardShortcut' => self::getKeyboardShortcut(),
        ];
    }
}
