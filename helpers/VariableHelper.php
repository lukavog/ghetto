<?php

namespace app\helpers;

use Yii;
use app\models\Variable;
use app\models\VariableValue;
use yii\helpers\Json;

/**
 * VariableHelper - Entity-scoped custom fields/metadata
 *
 * This helper provides efficient access to entity-scoped variables with multi-tier caching.
 * Unlike ConfigHelper (global settings), variables are per-entity-instance.
 *
 * Usage:
 *   VariableHelper::get('newsletter_frequency', 'user', $userId);
 *   VariableHelper::set('newsletter_frequency', 'user', $userId, 'weekly');
 *   VariableHelper::getUserVariables($userId);
 *   VariableHelper::getForEntity('organization', $orgId);
 *   VariableHelper::getEditableVariables('user');
 */
class VariableHelper
{
    /**
     * Cache duration in seconds (5 minutes)
     */
    const CACHE_DURATION = 300;

    /**
     * Cache key prefix
     */
    const CACHE_PREFIX = 'var_';

    /**
     * In-memory cache for values
     * @var array
     */
    private static $memoryCache = [];

    /**
     * Variable definitions cache (per entity type)
     * @var array
     */
    private static $definitionsCache = [];

    // =========================================================================
    // Core Get/Set Methods
    // =========================================================================

    /**
     * Get a variable value for an entity
     *
     * @param string $key Variable key
     * @param string $entityType Entity type (user, organization, community)
     * @param int $entityId Entity ID
     * @param mixed $default Default value if not set
     * @return mixed Typed value
     */
    public static function get($key, $entityType, $entityId, $default = null)
    {
        if (!self::isEnabled()) {
            return $default;
        }

        $cacheKey = self::buildCacheKey($key, $entityType, $entityId);

        // Check memory cache first (fastest)
        if (array_key_exists($cacheKey, self::$memoryCache)) {
            return self::$memoryCache[$cacheKey];
        }

        // Get variable definition
        $variable = self::getDefinition($key, $entityType);
        if (!$variable) {
            return $default;
        }

        // Check app cache
        $cache = self::getCache();
        if ($cache) {
            $cached = $cache->get($cacheKey);
            if ($cached !== false) {
                self::$memoryCache[$cacheKey] = $cached;
                return $cached;
            }
        }

        // Get from database
        $valueRecord = VariableValue::getValue($variable->id, $entityType, $entityId);

        if ($valueRecord) {
            $value = $valueRecord->getTypedValue();
        } else {
            $value = $variable->getTypedDefault();
        }

        // Use provided default if still null
        if ($value === null) {
            $value = $default;
        }

        // Cache the result
        self::$memoryCache[$cacheKey] = $value;
        if ($cache && $value !== null) {
            $cache->set($cacheKey, $value, self::CACHE_DURATION);
        }

        return $value;
    }

    /**
     * Set a variable value for an entity
     *
     * @param string $key Variable key
     * @param string $entityType Entity type
     * @param int $entityId Entity ID
     * @param mixed $value Value to set
     * @return bool Success
     */
    public static function set($key, $entityType, $entityId, $value)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $variable = self::getDefinition($key, $entityType);
        if (!$variable) {
            Yii::warning("Variable not found: {$key} for {$entityType}");
            return false;
        }

        // Find or create value record
        $valueRecord = VariableValue::getValue($variable->id, $entityType, $entityId);

        if (!$valueRecord) {
            $valueRecord = new VariableValue([
                'variable_id' => $variable->id,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ]);
        }

        $valueRecord->setTypedValue($value);

        if ($valueRecord->save()) {
            self::invalidate($key, $entityType, $entityId);
            return true;
        }

        Yii::error("Failed to save variable value: " . Json::encode($valueRecord->errors));
        return false;
    }

    /**
     * Delete a variable value for an entity (resets to default)
     *
     * @param string $key Variable key
     * @param string $entityType Entity type
     * @param int $entityId Entity ID
     * @return bool Success
     */
    public static function delete($key, $entityType, $entityId)
    {
        $variable = self::getDefinition($key, $entityType);
        if (!$variable) {
            return false;
        }

        $valueRecord = VariableValue::getValue($variable->id, $entityType, $entityId);
        if ($valueRecord) {
            self::invalidate($key, $entityType, $entityId);
            return $valueRecord->delete() !== false;
        }

        return true;
    }

    // =========================================================================
    // Bulk Operations
    // =========================================================================

    /**
     * Get all variable values for an entity
     *
     * @param string $entityType Entity type
     * @param int $entityId Entity ID
     * @return array ['variable_key' => typed_value, ...]
     */
    public static function getForEntity($entityType, $entityId)
    {
        if (!self::isEnabled()) {
            return [];
        }

        // Get all definitions for this entity type
        $definitions = self::getDefinitionsForEntity($entityType);

        // Get all stored values
        $storedValues = VariableValue::getForEntity($entityType, $entityId);

        $result = [];
        foreach ($definitions as $variable) {
            $valueRecord = $storedValues[$variable->id] ?? null;

            if ($valueRecord) {
                $result[$variable->variable_key] = $valueRecord->getTypedValue();
            } else {
                $result[$variable->variable_key] = $variable->getTypedDefault();
            }
        }

        return $result;
    }

    /**
     * Set multiple variables at once
     *
     * @param string $entityType Entity type
     * @param int $entityId Entity ID
     * @param array $values ['key' => value, ...]
     * @return int Number of successfully saved values
     */
    public static function setMultiple($entityType, $entityId, array $values)
    {
        $count = 0;
        foreach ($values as $key => $value) {
            if (self::set($key, $entityType, $entityId, $value)) {
                $count++;
            }
        }
        return $count;
    }

    // =========================================================================
    // User Convenience Methods
    // =========================================================================

    /**
     * Get a user variable value
     *
     * @param string $key Variable key
     * @param int|null $userId User ID (defaults to current user)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getUser($key, $userId = null, $default = null)
    {
        if ($userId === null) {
            $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }

        if ($userId === null) {
            return $default;
        }

        return self::get($key, Variable::ENTITY_USER, $userId, $default);
    }

    /**
     * Set a user variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int|null $userId User ID (defaults to current user)
     * @return bool
     */
    public static function setUser($key, $value, $userId = null)
    {
        if ($userId === null) {
            $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }

        if ($userId === null) {
            return false;
        }

        return self::set($key, Variable::ENTITY_USER, $userId, $value);
    }

    /**
     * Get all variables for a user
     *
     * @param int|null $userId User ID (defaults to current user)
     * @return array
     */
    public static function getUserVariables($userId = null)
    {
        if ($userId === null) {
            $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }

        if ($userId === null) {
            return [];
        }

        return self::getForEntity(Variable::ENTITY_USER, $userId);
    }

    // =========================================================================
    // Organization Convenience Methods
    // =========================================================================

    /**
     * Get an organization variable value
     *
     * @param string $key Variable key
     * @param int $orgId Organization ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getOrganization($key, $orgId, $default = null)
    {
        return self::get($key, Variable::ENTITY_ORGANIZATION, $orgId, $default);
    }

    /**
     * Set an organization variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $orgId Organization ID
     * @return bool
     */
    public static function setOrganization($key, $value, $orgId)
    {
        return self::set($key, Variable::ENTITY_ORGANIZATION, $orgId, $value);
    }

    /**
     * Get all variables for an organization
     *
     * @param int $orgId Organization ID
     * @return array
     */
    public static function getOrganizationVariables($orgId)
    {
        return self::getForEntity(Variable::ENTITY_ORGANIZATION, $orgId);
    }

    // =========================================================================
    // Community Convenience Methods
    // =========================================================================

    /**
     * Get a community variable value
     *
     * @param string $key Variable key
     * @param int $communityId Community ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getCommunity($key, $communityId, $default = null)
    {
        return self::get($key, Variable::ENTITY_COMMUNITY, $communityId, $default);
    }

    /**
     * Set a community variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $communityId Community ID
     * @return bool
     */
    public static function setCommunity($key, $value, $communityId)
    {
        return self::set($key, Variable::ENTITY_COMMUNITY, $communityId, $value);
    }

    /**
     * Get all variables for a community
     *
     * @param int $communityId Community ID
     * @return array
     */
    public static function getCommunityVariables($communityId)
    {
        return self::getForEntity(Variable::ENTITY_COMMUNITY, $communityId);
    }

    // =========================================================================
    // Product Convenience Methods
    // =========================================================================

    /**
     * Get a product variable value
     *
     * @param string $key Variable key
     * @param int $productId Product ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getProduct($key, $productId, $default = null)
    {
        return self::get($key, Variable::ENTITY_PRODUCT, $productId, $default);
    }

    /**
     * Set a product variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $productId Product ID
     * @return bool
     */
    public static function setProduct($key, $value, $productId)
    {
        return self::set($key, Variable::ENTITY_PRODUCT, $productId, $value);
    }

    /**
     * Get all variables for a product
     *
     * @param int $productId Product ID
     * @return array
     */
    public static function getProductVariables($productId)
    {
        return self::getForEntity(Variable::ENTITY_PRODUCT, $productId);
    }

    // =========================================================================
    // Contact (CRM) Convenience Methods
    // =========================================================================

    /**
     * Get a contact variable value
     *
     * @param string $key Variable key
     * @param int $contactId Contact ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getContact($key, $contactId, $default = null)
    {
        return self::get($key, Variable::ENTITY_CONTACT, $contactId, $default);
    }

    /**
     * Set a contact variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $contactId Contact ID
     * @return bool
     */
    public static function setContact($key, $value, $contactId)
    {
        return self::set($key, Variable::ENTITY_CONTACT, $contactId, $value);
    }

    /**
     * Get all variables for a contact
     *
     * @param int $contactId Contact ID
     * @return array
     */
    public static function getContactVariables($contactId)
    {
        return self::getForEntity(Variable::ENTITY_CONTACT, $contactId);
    }

    // =========================================================================
    // Content Convenience Methods
    // =========================================================================

    /**
     * Get a content variable value
     *
     * @param string $key Variable key
     * @param int $contentId Content ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getContent($key, $contentId, $default = null)
    {
        return self::get($key, Variable::ENTITY_CONTENT, $contentId, $default);
    }

    /**
     * Set a content variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $contentId Content ID
     * @return bool
     */
    public static function setContent($key, $value, $contentId)
    {
        return self::set($key, Variable::ENTITY_CONTENT, $contentId, $value);
    }

    /**
     * Get all variables for a content item
     *
     * @param int $contentId Content ID
     * @return array
     */
    public static function getContentVariables($contentId)
    {
        return self::getForEntity(Variable::ENTITY_CONTENT, $contentId);
    }

    // =========================================================================
    // Event Convenience Methods
    // =========================================================================

    /**
     * Get an event variable value
     *
     * @param string $key Variable key
     * @param int $eventId Event ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getEvent($key, $eventId, $default = null)
    {
        return self::get($key, Variable::ENTITY_EVENT, $eventId, $default);
    }

    /**
     * Set an event variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $eventId Event ID
     * @return bool
     */
    public static function setEvent($key, $value, $eventId)
    {
        return self::set($key, Variable::ENTITY_EVENT, $eventId, $value);
    }

    /**
     * Get all variables for an event
     *
     * @param int $eventId Event ID
     * @return array
     */
    public static function getEventVariables($eventId)
    {
        return self::getForEntity(Variable::ENTITY_EVENT, $eventId);
    }

    // =========================================================================
    // Booking Convenience Methods
    // =========================================================================

    /**
     * Get a booking variable value
     *
     * @param string $key Variable key
     * @param int $bookingId Booking ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getBooking($key, $bookingId, $default = null)
    {
        return self::get($key, Variable::ENTITY_BOOKING, $bookingId, $default);
    }

    /**
     * Set a booking variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $bookingId Booking ID
     * @return bool
     */
    public static function setBooking($key, $value, $bookingId)
    {
        return self::set($key, Variable::ENTITY_BOOKING, $bookingId, $value);
    }

    /**
     * Get all variables for a booking
     *
     * @param int $bookingId Booking ID
     * @return array
     */
    public static function getBookingVariables($bookingId)
    {
        return self::getForEntity(Variable::ENTITY_BOOKING, $bookingId);
    }

    // =========================================================================
    // Order Convenience Methods
    // =========================================================================

    /**
     * Get an order variable value
     *
     * @param string $key Variable key
     * @param int $orderId Order ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getOrder($key, $orderId, $default = null)
    {
        return self::get($key, Variable::ENTITY_ORDER, $orderId, $default);
    }

    /**
     * Set an order variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $orderId Order ID
     * @return bool
     */
    public static function setOrder($key, $value, $orderId)
    {
        return self::set($key, Variable::ENTITY_ORDER, $orderId, $value);
    }

    /**
     * Get all variables for an order
     *
     * @param int $orderId Order ID
     * @return array
     */
    public static function getOrderVariables($orderId)
    {
        return self::getForEntity(Variable::ENTITY_ORDER, $orderId);
    }

    // =========================================================================
    // Deal (CRM) Convenience Methods
    // =========================================================================

    /**
     * Get a deal variable value
     *
     * @param string $key Variable key
     * @param int $dealId Deal ID
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getDeal($key, $dealId, $default = null)
    {
        return self::get($key, Variable::ENTITY_DEAL, $dealId, $default);
    }

    /**
     * Set a deal variable value
     *
     * @param string $key Variable key
     * @param mixed $value Value
     * @param int $dealId Deal ID
     * @return bool
     */
    public static function setDeal($key, $value, $dealId)
    {
        return self::set($key, Variable::ENTITY_DEAL, $dealId, $value);
    }

    /**
     * Get all variables for a deal
     *
     * @param int $dealId Deal ID
     * @return array
     */
    public static function getDealVariables($dealId)
    {
        return self::getForEntity(Variable::ENTITY_DEAL, $dealId);
    }

    // =========================================================================
    // Definition Access
    // =========================================================================

    /**
     * Get variable definition by key and entity type
     *
     * @param string $key Variable key
     * @param string $entityType Entity type
     * @return Variable|null
     */
    public static function getDefinition($key, $entityType)
    {
        $definitions = self::getDefinitionsForEntity($entityType);

        foreach ($definitions as $variable) {
            if ($variable->variable_key === $key) {
                return $variable;
            }
        }

        return null;
    }

    /**
     * Get all variable definitions for an entity type
     *
     * @param string $entityType Entity type
     * @return Variable[]
     */
    public static function getDefinitionsForEntity($entityType)
    {
        if (isset(self::$definitionsCache[$entityType])) {
            return self::$definitionsCache[$entityType];
        }

        $cache = self::getCache();
        $cacheKey = self::CACHE_PREFIX . 'defs_' . $entityType;

        if ($cache) {
            $cached = $cache->get($cacheKey);
            if ($cached !== false) {
                self::$definitionsCache[$entityType] = $cached;
                return $cached;
            }
        }

        $definitions = Variable::findForEntity($entityType)
            ->orderBy(['variable_group' => SORT_ASC, 'sort_order' => SORT_ASC])
            ->all();

        self::$definitionsCache[$entityType] = $definitions;

        if ($cache) {
            $cache->set($cacheKey, $definitions, self::CACHE_DURATION);
        }

        return $definitions;
    }

    /**
     * Get variables that should appear in settings UI
     *
     * @param string $entityType Entity type
     * @param string|null $role Current user role (for filtering by view/edit permissions)
     * @return Variable[]
     */
    public static function getSettingsVariables($entityType, $role = null)
    {
        $definitions = self::getDefinitionsForEntity($entityType);

        return array_filter($definitions, function ($variable) use ($role) {
            return $variable->show_in_settings && $variable->canView($role);
        });
    }

    /**
     * Get variables that the user can edit
     *
     * @param string $entityType Entity type
     * @param string|null $role Current user role
     * @param bool $isOwner Whether user owns the entity
     * @return Variable[]
     */
    public static function getEditableVariables($entityType, $role = null, $isOwner = true)
    {
        $definitions = self::getSettingsVariables($entityType, $role);

        return array_filter($definitions, function ($variable) use ($role, $isOwner) {
            return $variable->canEdit($role, $isOwner);
        });
    }

    /**
     * Get variables grouped by group name
     *
     * @param string $entityType Entity type
     * @param string|null $role Current user role
     * @return array ['group_name' => [Variable, ...], ...]
     */
    public static function getGroupedVariables($entityType, $role = null)
    {
        $definitions = self::getSettingsVariables($entityType, $role);

        $grouped = [];
        foreach ($definitions as $variable) {
            $group = $variable->variable_group;
            if (!isset($grouped[$group])) {
                $grouped[$group] = [];
            }
            $grouped[$group][] = $variable;
        }

        return $grouped;
    }

    // =========================================================================
    // Cache Management
    // =========================================================================

    /**
     * Invalidate cache for a specific variable value
     *
     * @param string $key Variable key
     * @param string $entityType Entity type
     * @param int $entityId Entity ID
     */
    public static function invalidate($key, $entityType, $entityId)
    {
        $cacheKey = self::buildCacheKey($key, $entityType, $entityId);

        unset(self::$memoryCache[$cacheKey]);

        $cache = self::getCache();
        if ($cache) {
            $cache->delete($cacheKey);
        }
    }

    /**
     * Invalidate all cache for an entity
     *
     * @param string $entityType Entity type
     * @param int $entityId Entity ID
     */
    public static function invalidateEntity($entityType, $entityId)
    {
        // Clear memory cache entries for this entity
        $pattern = "_{$entityType}_{$entityId}";
        foreach (array_keys(self::$memoryCache) as $key) {
            if (strpos($key, $pattern) !== false) {
                unset(self::$memoryCache[$key]);
            }
        }

        // For app cache, we need to clear by pattern - clear definitions too
        self::invalidateDefinitions($entityType);
    }

    /**
     * Invalidate definition cache (call after admin CRUD)
     *
     * @param string|null $entityType Entity type (null = all)
     */
    public static function invalidateDefinitions($entityType = null)
    {
        if ($entityType) {
            unset(self::$definitionsCache[$entityType]);

            $cache = self::getCache();
            if ($cache) {
                $cache->delete(self::CACHE_PREFIX . 'defs_' . $entityType);
            }
        } else {
            self::$definitionsCache = [];

            $cache = self::getCache();
            if ($cache) {
                foreach (Variable::getEntityTypeOptions() as $type => $label) {
                    $cache->delete(self::CACHE_PREFIX . 'defs_' . $type);
                }
            }
        }
    }

    /**
     * Clear all variable caches
     */
    public static function clearCache()
    {
        self::$memoryCache = [];
        self::$definitionsCache = [];
        // Note: Clearing individual value caches would require tracking all keys
    }

    /**
     * Build cache key for a variable value
     *
     * @param string $key Variable key
     * @param string $entityType Entity type
     * @param int $entityId Entity ID
     * @return string
     */
    protected static function buildCacheKey($key, $entityType, $entityId)
    {
        return self::CACHE_PREFIX . "{$key}_{$entityType}_{$entityId}";
    }

    /**
     * Get cache component
     *
     * @return \yii\caching\CacheInterface|null
     */
    protected static function getCache()
    {
        if (Yii::$app && Yii::$app->has('cache')) {
            return Yii::$app->cache;
        }
        return null;
    }

    // =========================================================================
    // Feature Check & Configuration
    // =========================================================================

    /**
     * Check if variables feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['variables'] ?? true;
        $variablesEnabled = Yii::$app->params['variables']['enabled'] ?? true;

        return $featuresEnabled && $variablesEnabled;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key Config key (null = return all config)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['variables'] ?? [];

        if ($key === null) {
            return $config;
        }

        // Check DB override via ConfigHelper
        $dbKey = 'variables_' . strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
        $dbValue = ConfigHelper::get($dbKey);
        if ($dbValue !== null) {
            return $dbValue;
        }

        return $config[$key] ?? $default;
    }

    // =========================================================================
    // UI Rendering Helpers
    // =========================================================================

    /**
     * Render appropriate input field for a variable
     *
     * @param Variable $variable Variable definition
     * @param mixed $currentValue Current value
     * @param array $options HTML options
     * @return string HTML
     */
    public static function renderInput($variable, $currentValue = null, $options = [])
    {
        $name = $options['name'] ?? 'var_' . $variable->variable_key;
        $id = $options['id'] ?? 'var-' . $variable->variable_key;
        $class = $options['class'] ?? 'form-control';

        $html = '';

        switch ($variable->data_type) {
            case Variable::TYPE_BOOLEAN:
                $checked = $currentValue ? 'checked' : '';
                $html = '<div class="form-check">';
                $html .= "<input type=\"checkbox\" class=\"form-check-input\" name=\"{$name}\" id=\"{$id}\" value=\"1\" {$checked}>";
                $html .= "<label class=\"form-check-label\" for=\"{$id}\">" . T::t('Yes') . "</label>";
                $html .= '</div>';
                break;

            case Variable::TYPE_SELECT:
                $selectOptions = $variable->getOptionsArray();
                $html = "<select name=\"{$name}\" id=\"{$id}\" class=\"form-select\">";
                $html .= '<option value="">' . T::t('-- Select --') . '</option>';
                foreach ($selectOptions as $value => $label) {
                    $selected = ($currentValue == $value) ? 'selected' : '';
                    $html .= "<option value=\"{$value}\" {$selected}>" . htmlspecialchars($label) . "</option>";
                }
                $html .= '</select>';
                break;

            case Variable::TYPE_MULTISELECT:
                $selectOptions = $variable->getOptionsArray();
                $currentArray = is_array($currentValue) ? $currentValue : [];
                $html = '<div class="form-check-group">';
                foreach ($selectOptions as $value => $label) {
                    $checked = in_array($value, $currentArray) ? 'checked' : '';
                    $optId = $id . '_' . $value;
                    $html .= '<div class="form-check">';
                    $html .= "<input type=\"checkbox\" class=\"form-check-input\" name=\"{$name}[]\" id=\"{$optId}\" value=\"{$value}\" {$checked}>";
                    $html .= "<label class=\"form-check-label\" for=\"{$optId}\">" . htmlspecialchars($label) . "</label>";
                    $html .= '</div>';
                }
                $html .= '</div>';
                break;

            case Variable::TYPE_TEXT:
                $placeholder = $variable->placeholder ? "placeholder=\"" . htmlspecialchars($variable->placeholder) . "\"" : '';
                $value = htmlspecialchars($currentValue ?? '');
                $uiConfig = $variable->getUiConfigArray();
                $rows = $uiConfig['rows'] ?? 4;
                $html = "<textarea name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" rows=\"{$rows}\" {$placeholder}>{$value}</textarea>";
                break;

            case Variable::TYPE_DATE:
                $value = htmlspecialchars($currentValue ?? '');
                $html = "<input type=\"date\" name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" value=\"{$value}\">";
                break;

            case Variable::TYPE_DATETIME:
                $value = htmlspecialchars($currentValue ?? '');
                $html = "<input type=\"datetime-local\" name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" value=\"{$value}\">";
                break;

            case Variable::TYPE_INTEGER:
                $value = htmlspecialchars($currentValue ?? '');
                $placeholder = $variable->placeholder ? "placeholder=\"" . htmlspecialchars($variable->placeholder) . "\"" : '';
                $html = "<input type=\"number\" name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" value=\"{$value}\" step=\"1\" {$placeholder}>";
                break;

            case Variable::TYPE_FLOAT:
                $value = htmlspecialchars($currentValue ?? '');
                $placeholder = $variable->placeholder ? "placeholder=\"" . htmlspecialchars($variable->placeholder) . "\"" : '';
                $html = "<input type=\"number\" name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" value=\"{$value}\" step=\"0.01\" {$placeholder}>";
                break;

            case Variable::TYPE_COLOR:
                $value = htmlspecialchars($currentValue ?? '#000000');
                $html = "<input type=\"color\" name=\"{$name}\" id=\"{$id}\" class=\"form-control form-control-color\" value=\"{$value}\">";
                break;

            case Variable::TYPE_URL:
                $value = htmlspecialchars($currentValue ?? '');
                $placeholder = $variable->placeholder ? "placeholder=\"" . htmlspecialchars($variable->placeholder) . "\"" : 'placeholder="https://example.com"';
                $html = "<input type=\"url\" name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" value=\"{$value}\" {$placeholder}>";
                break;

            case Variable::TYPE_EMAIL:
                $value = htmlspecialchars($currentValue ?? '');
                $placeholder = $variable->placeholder ? "placeholder=\"" . htmlspecialchars($variable->placeholder) . "\"" : 'placeholder="email@example.com"';
                $html = "<input type=\"email\" name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" value=\"{$value}\" {$placeholder}>";
                break;

            case Variable::TYPE_JSON:
                $value = is_array($currentValue) ? Json::encode($currentValue, JSON_PRETTY_PRINT) : ($currentValue ?? '');
                $value = htmlspecialchars($value);
                $uiConfig = $variable->getUiConfigArray();
                $rows = $uiConfig['rows'] ?? 6;
                $html = "<textarea name=\"{$name}\" id=\"{$id}\" class=\"{$class} font-monospace\" rows=\"{$rows}\">{$value}</textarea>";
                break;

            case Variable::TYPE_STRING:
            default:
                $value = htmlspecialchars($currentValue ?? '');
                $placeholder = $variable->placeholder ? "placeholder=\"" . htmlspecialchars($variable->placeholder) . "\"" : '';
                $html = "<input type=\"text\" name=\"{$name}\" id=\"{$id}\" class=\"{$class}\" value=\"{$value}\" {$placeholder}>";
                break;
        }

        return $html;
    }
}
