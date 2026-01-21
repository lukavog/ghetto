<?php

namespace app\helpers;

use Yii;

/**
 * PlaceholderHelper provides centralized placeholder management for forms.
 *
 * Fallback chain: Form override → Model → Config → Helper defaults → Auto-generated
 *
 * Usage:
 * ```php
 * // Basic usage
 * PlaceholderHelper::get('email');  // "your@email.com"
 *
 * // With type hint
 * PlaceholderHelper::get('content', 'textarea');  // "Enter text..."
 *
 * // Context-specific
 * PlaceholderHelper::get('password', null, 'login');  // "Your password"
 *
 * // Dropdown prompts
 * PlaceholderHelper::forDropdown('category_id');  // "Select category..."
 *
 * // Editor placeholder
 * PlaceholderHelper::forEditor();  // "Start writing..."
 *
 * // Search placeholder
 * PlaceholderHelper::forSearch('admin');  // "Search records..."
 * ```
 */
class PlaceholderHelper
{
    /**
     * Default placeholders by attribute name (lowercased for matching)
     */
    private static $attributeDefaults = [
        // Common fields
        'email' => 'your@email.com',
        'username' => 'Enter username',
        'password' => 'Enter password',
        'password_repeat' => 'Confirm password',
        'name' => 'Enter name',
        'title' => 'Enter title',
        'label' => 'Enter label',
        'slug' => 'url-friendly-slug',
        'description' => 'Enter description...',
        'phone' => '+1 (555) 123-4567',
        'address' => 'Enter address',
        'city' => 'Enter city',
        'country' => 'Enter country',
        'url' => 'https://example.com',
        'website' => 'https://example.com',
        'icon' => 'fas fa-icon',
        'code' => 'CODE123',
        'sku' => 'SKU-001',
        'tag' => 'Enter tag name',

        // Name fields
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'company' => 'Company name',
        'job_title' => 'Job title',
        'author_name' => 'Author name',
        'author_title' => 'Author title',
        'author_company' => 'Company name',

        // Location fields
        'location_name' => 'Venue name',
        'online_platform' => 'Zoom, Google Meet, etc.',

        // Content fields
        'excerpt' => 'Short summary for listings...',
        'short_description' => 'Brief description for listings...',
        'content' => 'Enter content...',
        'body' => 'Enter content...',
        'message' => 'Enter message...',
        'comment' => 'Enter comment...',
        'notes' => 'Add notes...',
        'original_value' => 'Enter the original text',
        'translated_value' => 'Enter the translated text',
        'column' => 'e.g., title, description',
        'subject' => 'Enter subject',
        'preview_text' => 'Preview text',
        'content_text' => 'Plain text version...',

        // Meta fields
        'meta_title' => 'SEO title',
        'meta_description' => 'SEO description...',
        'meta_keywords' => 'keyword1, keyword2',

        // Numeric fields
        'price' => '0.00',
        'quantity' => '0',
        'amount' => '0.00',
        'sort_order' => '0',
        'capacity' => '0 (unlimited)',
        'probability' => '0-100',
        'contact_id' => 'Contact ID',

        // Language/Code fields
        'lang_code' => 'e.g., en, de, sl',
        'variable_key' => 'example_key',

        // Chatbot fields
        'system_prompt' => 'You are a helpful assistant...',
        'welcome_message' => 'Hello! How can I help you today?',
        'model' => 'Leave empty for default',

        // Attendee/Event fields
        'attendee_instructions' => 'Instructions sent to attendees after registration...',

        // Date/time fields
        'date' => 'YYYY-MM-DD',
        'time' => 'HH:MM',
        'datetime' => 'YYYY-MM-DD HH:MM',

        // Limit fields
        'usage_limit' => '0 (unlimited)',
        'usage_limit_per_user' => '0 (unlimited)',

        // Technical fields
        'script_head' => '<!-- Paste your tracking script here -->',
        'script_body' => '<!-- Optional: Script for before </body> -->',
        'default_value' => 'Default value...',
        'placeholder' => 'Placeholder text...',
        'options' => '[{"value": "opt1", "label": "Option 1"}]',
        'validation_rules' => '[["string", {"max": 255}]]',
        'ui_config' => '{"widget": "textarea", "rows": 5}',
        'view_roles' => '["admin", "moderator"]',
        'edit_roles' => '["admin"]',
        'default_blocks' => 'Default blocks JSON',
        'allowed_blocks' => 'Allowed blocks JSON',
        'settings' => 'Settings JSON',
        'features_list' => "Feature 1\nFeature 2\nFeature 3",
        'cta_text' => 'Get Started',
    ];

    /**
     * Placeholders by input type
     */
    private static $typeDefaults = [
        'dropdown' => 'Select...',
        'select' => 'Select...',
        'editor' => 'Start writing...',
        'textarea' => 'Enter text...',
        'search' => 'Search...',
        'password' => 'Enter password',
        'email' => 'your@email.com',
        'url' => 'https://example.com',
        'number' => '0',
        'tel' => '+1 (555) 123-4567',
    ];

    /**
     * Get placeholder for an attribute
     *
     * @param string $attribute Attribute name
     * @param string|null $type Input type (dropdown, editor, textarea, etc.)
     * @param string|null $context Context for context-specific overrides
     * @return string Translated placeholder
     */
    public static function get($attribute, $type = null, $context = null)
    {
        // 1. Check context-specific config override
        if ($context !== null) {
            $contextPlaceholder = self::getContextPlaceholder($attribute, $context);
            if ($contextPlaceholder !== null) {
                return T::t($contextPlaceholder);
            }
        }

        // 2. Check config override for attribute
        $configPlaceholder = self::getConfigPlaceholder($attribute);
        if ($configPlaceholder !== null) {
            return T::t($configPlaceholder);
        }

        // 3. Check hardcoded attribute defaults
        $normalizedAttr = strtolower($attribute);
        if (isset(self::$attributeDefaults[$normalizedAttr])) {
            return T::t(self::$attributeDefaults[$normalizedAttr]);
        }

        // 4. Check type defaults
        if ($type !== null && isset(self::$typeDefaults[$type])) {
            return T::t(self::$typeDefaults[$type]);
        }

        // 5. Auto-generate from attribute name
        return T::t(self::generateFromAttribute($attribute));
    }

    /**
     * Get placeholder for dropdown/select prompt
     *
     * @param string|null $attribute Attribute name
     * @param string|null $entityName Entity name for generated prompts
     * @return string Translated placeholder
     */
    public static function forDropdown($attribute = null, $entityName = null)
    {
        // Check entity-specific config
        if ($attribute !== null) {
            $configPrompt = self::getDropdownPrompt($attribute);
            if ($configPrompt !== null) {
                return T::t($configPrompt);
            }
        }

        // Generate entity-specific prompt
        if ($entityName !== null) {
            return T::t('Select {entity}...', ['entity' => strtolower($entityName)]);
        }

        // Default dropdown prompt
        return T::t(self::getConfig('dropdowns.default', 'Select...'));
    }

    /**
     * Get placeholder for editor (block editor, rich text)
     *
     * @param string|null $context Context for context-specific overrides
     * @return string Translated placeholder
     */
    public static function forEditor($context = null)
    {
        if ($context !== null) {
            $contextPlaceholder = self::getContextPlaceholder('editor', $context);
            if ($contextPlaceholder !== null) {
                return T::t($contextPlaceholder);
            }
        }

        return T::t(self::getConfig('types.editor', 'Start writing...'));
    }

    /**
     * Get placeholder for search inputs
     *
     * @param string|null $context Context for context-specific overrides
     * @return string Translated placeholder
     */
    public static function forSearch($context = null)
    {
        if ($context !== null) {
            $contextPlaceholder = self::getContextPlaceholder('search', $context);
            if ($contextPlaceholder !== null) {
                return T::t($contextPlaceholder);
            }
        }

        return T::t(self::getConfig('types.search', 'Search...'));
    }

    /**
     * Get full config array or specific key
     *
     * @param string|null $key Config key (supports dot notation)
     * @param mixed $default Default value if key not found
     * @return mixed Config value
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['placeholders'] ?? [];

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
     * Get attribute placeholder from config
     *
     * @param string $attribute Attribute name
     * @return string|null Placeholder or null if not found
     */
    private static function getConfigPlaceholder($attribute)
    {
        $attributes = self::getConfig('attributes', []);
        return $attributes[$attribute] ?? $attributes[strtolower($attribute)] ?? null;
    }

    /**
     * Get context-specific placeholder from config
     *
     * @param string $attribute Attribute name
     * @param string $context Context name
     * @return string|null Placeholder or null if not found
     */
    private static function getContextPlaceholder($attribute, $context)
    {
        $contexts = self::getConfig('contexts', []);
        return $contexts[$context][$attribute] ?? null;
    }

    /**
     * Get dropdown prompt from config
     *
     * @param string $attribute Attribute name
     * @return string|null Prompt or null if not found
     */
    private static function getDropdownPrompt($attribute)
    {
        $dropdowns = self::getConfig('dropdowns', []);
        return $dropdowns[$attribute] ?? $dropdowns[strtolower($attribute)] ?? null;
    }

    /**
     * Auto-generate placeholder from attribute name
     * Converts snake_case/camelCase to readable text
     *
     * @param string $attribute Attribute name
     * @return string Generated placeholder
     */
    private static function generateFromAttribute($attribute)
    {
        // Convert camelCase to spaces
        $text = preg_replace('/([a-z])([A-Z])/', '$1 $2', $attribute);
        // Convert snake_case to spaces
        $text = str_replace('_', ' ', $text);
        // Capitalize first letter, lowercase rest
        return 'Enter ' . strtolower($text) . '...';
    }

    /**
     * Get all available default placeholders (for documentation/admin)
     *
     * @return array Default placeholders by category
     */
    public static function getDefaults()
    {
        return [
            'attributes' => self::$attributeDefaults,
            'types' => self::$typeDefaults,
        ];
    }
}
