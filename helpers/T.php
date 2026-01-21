<?php

namespace app\helpers;

use Yii;
use app\models\Translation;
use yii\helpers\ArrayHelper;

/**
 * T (Translation Helper) provides database-backed translation functionality for the application
 *
 * This helper manages translations stored in the translation table and provides
 * methods for translating UI labels, content, and entity-specific text with support
 * for multiple AI translation providers (Google Translate, OpenAI, Anthropic Claude).
 *
 * Features:
 * - Bidirectional translation with source and target language tracking
 * - Multiple AI translation providers (Google, OpenAI, Anthropic)
 * - Automatic translation with configurable providers
 * - Caching for performance
 * - Entity-specific translations
 * - Batch operations
 *
 * Configuration (config/params.php):
 * 'translation' => [
 *     'enableAutoTranslate' => true,
 *     'defaultProvider' => 'google', // or 'openai', 'anthropic'
 * ],
 * 'openai' => [
 *     'apiKey' => env('OPENAI_API_KEY'),
 *     'model' => 'gpt-4o-mini',
 * ],
 * 'anthropic' => [
 *     'apiKey' => env('ANTHROPIC_API_KEY'),
 *     'defaultModel' => 'claude-haiku-3-5-20250219',
 * ],
 *
 * Usage examples:
 *
 * // Basic translation (uses current app language as target, sourceLanguage as source)
 * echo T::t('Welcome');
 *
 * // Translate to specific language
 * echo T::t('Welcome', 'de'); // German translation
 *
 * // Translate with fallback
 * echo T::t('Unknown Label', null, 'Default Value');
 *
 * // NEW: Translate with placeholders (placeholders preserved in translations)
 * echo T::t('Hello {name}!', ['name' => $user->username]);
 * echo T::t('You have {count} messages', ['count' => 5]);
 * echo T::t('Welcome to {site}!', ['site' => Yii::$app->name], 'de'); // With target language
 *
 * // Translate with explicit source and target languages
 * echo T::t('Welcome', 'de', null, T::TARGET_UI, null, null, 'en'); // EN -> DE
 *
 * // Entity-specific translation (item title field)
 * echo T::translate('item', $itemId, 'title', 'Original Title', 'sl', null, 'en');
 *
 * // Get translated field with auto-detect source language
 * echo T::getTranslatedField('item', 123, 'title', 'Original Title', 'sl');
 *
 * // Set/create translation manually
 * T::setTranslation('Hello World', 'Pozdravljen Svet', 'sl', 'en', T::TARGET_UI);
 *
 * // Set entity field translation
 * T::setFieldTranslation('item', 123, 'title', 'Original Title', 'Prevedeni Naslov', 'sl', 'en');
 *
 * // Auto-translate with default provider (from config)
 * T::autoTranslate('Hello World', 'de');
 *
 * // Auto-translate with specific provider
 * T::autoTranslate('Hello World', 'de', T::TARGET_UI, null, null, 'en', T::METHOD_OPENAI);
 * T::autoTranslate('Hello World', 'de', T::TARGET_UI, null, null, 'en', T::METHOD_ANTHROPIC);
 *
 * // Batch auto-translate
 * $result = T::batchAutoTranslate(['Hello', 'World', 'Welcome'], 'de', T::TARGET_UI, 'en', T::METHOD_GOOGLE);
 * echo "Translated {$result['success']} of {$result['total']}";
 *
 * // Get all translations for a text
 * $translations = T::getAllTranslations('Welcome', 'en'); // ['de' => 'Willkommen', 'sl' => 'Dobrodošli', ...]
 *
 * // Check if translation exists
 * if (T::hasTranslation('Welcome', 'de', 'en')) {
 *     echo "German translation exists";
 * }
 */
class T
{
    /**
     * @var array Cache for translations to avoid repeated DB queries
     */
    private static $_cache = [];

    /**
     * @var string|null Default language code (loaded from database)
     */
    private static $_defaultLang = null;

    /**
     * Translation targets
     */
    const TARGET_UI = 'ui';
    const TARGET_CONTENT = 'content';
    const TARGET_ITEM = 'item';
    const TARGET_ORGANIZATION = 'organization';
    const TARGET_EVENT = 'event';

    /**
     * Translation methods
     */
    const METHOD_MANUAL = 'manual';
    const METHOD_GOOGLE = 'google';
    const METHOD_OPENAI = 'openai';
    const METHOD_ANTHROPIC = 'anthropic';
    const METHOD_DEEPL = 'deepl';

    /**
     * Translate a label to the specified language
     *
     * Supports placeholders for dynamic values. Placeholders use {key} format and are
     * preserved in translations, replaced after translation lookup.
     *
     * @param string $label The original text to translate
     * @param array|string|null $paramsOrLangCode Placeholders array OR target language code (backward compatible)
     * @param string|null $langCodeOrDefault Target language code (if params provided) OR default value
     * @param string|null $default Default value if translation not found
     * @param string $target Target type (ui, content, item, organization, event)
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name (for entity field translations)
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @return string Translated label or default/original label if not found
     */
    public static function t($label, $paramsOrLangCode = null, $langCodeOrDefault = null, $default = null, $target = self::TARGET_UI, $targetId = null, $column = null, $originalLangCode = null)
    {
        if (empty($label)) {
            return $default ?? $label;
        }

        // Detect placeholder parameters vs language code (backward compatibility)
        $params = [];
        $targetLangCode = null;

        if (is_array($paramsOrLangCode)) {
            // New style: T::t('Hello {name}', ['name' => 'John'])
            // or: T::t('Hello {name}', ['name' => 'John'], 'de')
            $params = $paramsOrLangCode;
            $targetLangCode = is_string($langCodeOrDefault) ? $langCodeOrDefault : null;
            // $default stays as 4th param
        } else {
            // Old style: T::t('Hello', 'de', 'fallback')
            $targetLangCode = $paramsOrLangCode;
            $default = $langCodeOrDefault ?? $default;
        }

        // Use current app language if not specified
        if ($targetLangCode === null) {
            $targetLangCode = Yii::$app->language ?? self::getDefaultLanguage();
        }

        // Use source language if not specified
        if ($originalLangCode === null) {
            $originalLangCode = Yii::$app->sourceLanguage ?? 'en';
        }

        // Build cache key
        $cacheKey = self::buildCacheKey($targetLangCode, $label, $target, $targetId, $column, $originalLangCode);

        // Check cache first
        if (isset(self::$_cache[$cacheKey])) {
            $result = self::$_cache[$cacheKey];
            return self::replacePlaceholders($result, $params);
        }

        // Query database
        $query = Translation::find()
            ->where([
                'original_lang_code' => $originalLangCode,
                'target_lang_code' => $targetLangCode,
                'original_value' => $label,
                'target' => $target,
                'deleted_at' => null
            ]);

        if ($targetId !== null) {
            $query->andWhere(['target_id' => $targetId]);
        } else {
            $query->andWhere(['target_id' => null]);
        }

        if ($column !== null) {
            $query->andWhere(['column' => $column]);
        } else {
            $query->andWhere(['column' => null]);
        }

        $translation = $query->one();

        // If translation not found, try auto-translate if enabled
        if (!$translation) {
            // Check if auto-translation is enabled
            $enableAutoTranslate = Yii::$app->params['translations']['enableAutoTranslate'] ?? false;

            // Only auto-translate if enabled and target language is different from source
            if ($enableAutoTranslate && $targetLangCode !== $originalLangCode) {
                // Try to auto-translate
                $autoTranslated = self::autoTranslate($label, $targetLangCode, $target, $targetId, $column, $originalLangCode);

                if ($autoTranslated !== false) {
                    // Cache and return the auto-translated result
                    self::$_cache[$cacheKey] = $autoTranslated;
                    return self::replacePlaceholders($autoTranslated, $params);
                }
            }
        }

        // Store in cache and return
        $result = $translation ? $translation->translated_value : ($default ?? $label);
        self::$_cache[$cacheKey] = $result;

        return self::replacePlaceholders($result, $params);
    }

    /**
     * Replace placeholders in translated text
     *
     * @param string $text Text with {placeholder} markers
     * @param array $params Key-value pairs for replacement
     * @return string Text with placeholders replaced
     */
    private static function replacePlaceholders($text, $params)
    {
        if (empty($params)) {
            return $text;
        }

        $replacements = [];
        foreach ($params as $key => $value) {
            $replacements['{' . $key . '}'] = $value;
        }

        return strtr($text, $replacements);
    }

    /**
     * Translate entity-specific text (item, organization, event, etc.)
     *
     * @param string $target Target type (item, organization, event)
     * @param int $targetId Entity ID
     * @param string $column Column/field name to translate (e.g., 'title', 'description')
     * @param string $label Original value to translate
     * @param string|null $targetLangCode Target language code (null = current app language)
     * @param string|null $default Default value if translation not found
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @return string Translated text
     */
    public static function translate($target, $targetId, $column, $label, $targetLangCode = null, $default = null, $originalLangCode = null)
    {
        return self::t($label, $targetLangCode, $default, $target, $targetId, $column, $originalLangCode);
    }

    /**
     * Get translated field value for an entity
     * This is a convenience method for translating entity fields
     *
     * @param string $target Target table/entity name (e.g., 'item', 'organization')
     * @param int $targetId Entity ID
     * @param string $column Column name (e.g., 'title', 'description')
     * @param string $originalValue Original value in the source language
     * @param string|null $targetLangCode Target language code (null = current app language)
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @return string Translated value or original if translation not found
     */
    public static function getTranslatedField($target, $targetId, $column, $originalValue, $targetLangCode = null, $originalLangCode = null)
    {
        return self::translate($target, $targetId, $column, $originalValue, $targetLangCode, $originalValue, $originalLangCode);
    }

    /**
     * Set/create a translation
     *
     * @param string $originalValue Original text
     * @param string $translatedValue Translated text
     * @param string $targetLangCode Target language code
     * @param string $originalLangCode Original/source language code
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @param string $method Translation method (manual, google, openai, anthropic, deepl)
     * @return Translation|false The created/updated translation model or false on failure
     */
    public static function setTranslation($originalValue, $translatedValue, $targetLangCode, $originalLangCode = null, $target = self::TARGET_UI, $targetId = null, $column = null, $method = self::METHOD_MANUAL)
    {
        // Use source language if not specified
        if ($originalLangCode === null) {
            $originalLangCode = Yii::$app->sourceLanguage ?? 'en';
        }

        // Find existing translation
        $query = Translation::find()
            ->where([
                'original_lang_code' => $originalLangCode,
                'target_lang_code' => $targetLangCode,
                'original_value' => $originalValue,
                'target' => $target,
            ]);

        if ($targetId !== null) {
            $query->andWhere(['target_id' => $targetId]);
        } else {
            $query->andWhere(['target_id' => null]);
        }

        if ($column !== null) {
            $query->andWhere(['column' => $column]);
        } else {
            $query->andWhere(['column' => null]);
        }

        $translation = $query->one();

        // Create new if not found
        if (!$translation) {
            $translation = new Translation();
            $translation->original_lang_code = $originalLangCode;
            $translation->target_lang_code = $targetLangCode;
            $translation->original_value = $originalValue;
            $translation->target = $target;
            $translation->target_id = $targetId;
            $translation->column = $column;
        }

        // Update values
        $translation->translated_value = $translatedValue;
        $translation->method = $method;

        if ($translation->save()) {
            // Clear cache for this translation
            $cacheKey = self::buildCacheKey($targetLangCode, $originalValue, $target, $targetId, $column, $originalLangCode);
            unset(self::$_cache[$cacheKey]);

            return $translation;
        }

        return false;
    }

    /**
     * Set translation for an entity field
     * Convenience method for translating specific entity columns
     *
     * @param string $target Target table/entity name
     * @param int $targetId Entity ID
     * @param string $column Column name
     * @param string $originalValue Original value
     * @param string $translatedValue Translated value
     * @param string $targetLangCode Target language code
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @param string $method Translation method
     * @return Translation|false
     */
    public static function setFieldTranslation($target, $targetId, $column, $originalValue, $translatedValue, $targetLangCode, $originalLangCode = null, $method = self::METHOD_MANUAL)
    {
        return self::setTranslation($originalValue, $translatedValue, $targetLangCode, $originalLangCode, $target, $targetId, $column, $method);
    }

    /**
     * Automatically translate text using AI translation service
     *
     * @param string $text Text to translate
     * @param string $targetLangCode Target language code
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @param string|null $originalLangCode Source language code (null = app sourceLanguage)
     * @param string|null $method Translation method (google, openai, anthropic) - null = use default from config
     * @return string|false Translated text or false on failure
     */
    public static function autoTranslate($text, $targetLangCode, $target = self::TARGET_UI, $targetId = null, $column = null, $originalLangCode = null, $method = null)
    {
        if (empty($text)) {
            return false;
        }

        // Use source language if not specified
        if ($originalLangCode === null) {
            $originalLangCode = Yii::$app->sourceLanguage ?? 'en';
        }

        // Use default provider if not specified
        if ($method === null) {
            $method = Yii::$app->params['translations']['defaultProvider'] ?? self::METHOD_GOOGLE;
        }

        // Select translation service
        $translatedText = false;
        switch ($method) {
            case self::METHOD_OPENAI:
                $translatedText = self::translateWithOpenAI($text, $originalLangCode, $targetLangCode);
                break;
            case self::METHOD_ANTHROPIC:
                $translatedText = self::translateWithAnthropic($text, $originalLangCode, $targetLangCode);
                break;
            case self::METHOD_GOOGLE:
            default:
                $translatedText = self::translateWithGoogle($text, $originalLangCode, $targetLangCode);
                break;
        }

        if ($translatedText && $translatedText !== $text) {
            // Save translation to database
            self::setTranslation($text, $translatedText, $targetLangCode, $originalLangCode, $target, $targetId, $column, $method);
            return $translatedText;
        }

        return false;
    }

    /**
     * Get all translations for a specific text
     *
     * @param string $originalValue Original text to get translations for
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @return array Array of translations indexed by target language code
     */
    public static function getAllTranslations($originalValue, $originalLangCode = null, $target = self::TARGET_UI, $targetId = null, $column = null)
    {
        // Use source language if not specified
        if ($originalLangCode === null) {
            $originalLangCode = Yii::$app->sourceLanguage ?? 'en';
        }

        $query = Translation::find()
            ->where([
                'original_value' => $originalValue,
                'original_lang_code' => $originalLangCode,
                'target' => $target,
                'deleted_at' => null
            ]);

        if ($targetId !== null) {
            $query->andWhere(['target_id' => $targetId]);
        } else {
            $query->andWhere(['target_id' => null]);
        }

        if ($column !== null) {
            $query->andWhere(['column' => $column]);
        } else {
            $query->andWhere(['column' => null]);
        }

        $translations = $query->all();

        return ArrayHelper::map($translations, 'target_lang_code', 'translated_value');
    }

    /**
     * Delete a translation (soft delete)
     *
     * @param string $originalValue Original text
     * @param string $targetLangCode Target language code
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @return bool Success
     */
    public static function deleteTranslation($originalValue, $targetLangCode, $originalLangCode = null, $target = self::TARGET_UI, $targetId = null, $column = null)
    {
        // Use source language if not specified
        if ($originalLangCode === null) {
            $originalLangCode = Yii::$app->sourceLanguage ?? 'en';
        }

        $query = Translation::find()
            ->where([
                'original_lang_code' => $originalLangCode,
                'target_lang_code' => $targetLangCode,
                'original_value' => $originalValue,
                'target' => $target,
            ]);

        if ($targetId !== null) {
            $query->andWhere(['target_id' => $targetId]);
        } else {
            $query->andWhere(['target_id' => null]);
        }

        if ($column !== null) {
            $query->andWhere(['column' => $column]);
        } else {
            $query->andWhere(['column' => null]);
        }

        $translation = $query->one();

        if ($translation) {
            $translation->deleted_at = time();
            if ($translation->save(false)) {
                // Clear cache
                $cacheKey = self::buildCacheKey($targetLangCode, $originalValue, $target, $targetId, $column, $originalLangCode);
                unset(self::$_cache[$cacheKey]);
                return true;
            }
        }

        return false;
    }

    /**
     * Clear the translation cache
     *
     * @param string|null $targetLangCode Optional target language code to clear specific language cache
     */
    public static function clearCache($targetLangCode = null)
    {
        if ($targetLangCode === null) {
            self::$_cache = [];
        } else {
            foreach (array_keys(self::$_cache) as $key) {
                if (strpos($key, $targetLangCode . ':') === 0) {
                    unset(self::$_cache[$key]);
                }
            }
        }
    }

    /**
     * Get available language codes from the database
     *
     * @param string $type 'target' for target languages, 'source' for source languages, 'all' for both
     * @return array Array of unique language codes
     */
    public static function getAvailableLanguages($type = 'target')
    {
        $query = Translation::find()
            ->where(['deleted_at' => null]);

        if ($type === 'source') {
            return $query->select('original_lang_code')->distinct()->column();
        } elseif ($type === 'all') {
            $targetLangs = $query->select('target_lang_code')->distinct()->column();
            $sourceLangs = Translation::find()
                ->select('original_lang_code')
                ->distinct()
                ->where(['deleted_at' => null])
                ->column();
            return array_unique(array_merge($sourceLangs, $targetLangs));
        } else {
            // Default: target languages
            return $query->select('target_lang_code')->distinct()->column();
        }
    }

    /**
     * Check if translation exists
     *
     * @param string $originalValue Original text
     * @param string $targetLangCode Target language code
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @return bool True if translation exists
     */
    public static function hasTranslation($originalValue, $targetLangCode, $originalLangCode = null, $target = self::TARGET_UI, $targetId = null, $column = null)
    {
        // Use source language if not specified
        if ($originalLangCode === null) {
            $originalLangCode = Yii::$app->sourceLanguage ?? 'en';
        }

        $query = Translation::find()
            ->where([
                'original_lang_code' => $originalLangCode,
                'target_lang_code' => $targetLangCode,
                'original_value' => $originalValue,
                'target' => $target,
                'deleted_at' => null
            ]);

        if ($targetId !== null) {
            $query->andWhere(['target_id' => $targetId]);
        } else {
            $query->andWhere(['target_id' => null]);
        }

        if ($column !== null) {
            $query->andWhere(['column' => $column]);
        } else {
            $query->andWhere(['column' => null]);
        }

        return $query->exists();
    }

    /**
     * Batch set translations from array
     *
     * @param array $translations Array of translations: ['original_value' => 'translated_value', ...]
     * @param string $targetLangCode Target language code
     * @param string|null $originalLangCode Original/source language code (null = app sourceLanguage)
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @param string $method Translation method
     * @return int Number of successfully created/updated translations
     */
    public static function batchSetTranslations($translations, $targetLangCode, $originalLangCode = null, $target = self::TARGET_UI, $targetId = null, $column = null, $method = self::METHOD_MANUAL)
    {
        $count = 0;
        foreach ($translations as $originalValue => $translatedValue) {
            if (self::setTranslation($originalValue, $translatedValue, $targetLangCode, $originalLangCode, $target, $targetId, $column, $method)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Batch auto-translate multiple texts using AI translation service
     * Useful for translating UI elements in bulk
     *
     * @param array $texts Array of texts to translate
     * @param string $targetLangCode Target language code
     * @param string $target Target type
     * @param string|null $originalLangCode Source language code (null = app sourceLanguage)
     * @param string|null $method Translation method (google, openai, anthropic) - null = use default from config
     * @param int $delayMs Delay between translations in milliseconds (to avoid rate limiting)
     * @return array Array with 'success' count and 'failed' array of texts
     */
    public static function batchAutoTranslate($texts, $targetLangCode, $target = self::TARGET_UI, $originalLangCode = null, $method = null, $delayMs = 500)
    {
        $success = 0;
        $failed = [];

        foreach ($texts as $text) {
            $result = self::autoTranslate($text, $targetLangCode, $target, null, null, $originalLangCode, $method);

            if ($result !== false) {
                $success++;
            } else {
                $failed[] = $text;
            }

            // Add delay to avoid rate limiting (optional, adjust as needed)
            if ($delayMs > 0 && count($texts) > 1) {
                usleep($delayMs * 1000);
            }
        }

        return [
            'success' => $success,
            'failed' => $failed,
            'total' => count($texts),
        ];
    }

    /**
     * Build cache key for a translation
     *
     * @param string $targetLangCode Target language code
     * @param string $originalValue Original text
     * @param string $target Target type
     * @param int|null $targetId Optional target entity ID
     * @param string|null $column Optional column name
     * @param string|null $originalLangCode Original/source language code
     * @return string Cache key
     */
    private static function buildCacheKey($targetLangCode, $originalValue, $target, $targetId, $column = null, $originalLangCode = null)
    {
        // Convert arrays to strings to prevent "Array to string conversion" errors
        if (is_array($targetLangCode)) {
            $targetLangCode = json_encode($targetLangCode);
        }
        if (is_array($originalValue)) {
            $originalValue = json_encode($originalValue);
        }
        if (is_array($target)) {
            $target = json_encode($target);
        }
        if (is_array($originalLangCode)) {
            $originalLangCode = json_encode($originalLangCode);
        }

        $key = $targetLangCode . ':' . ($originalLangCode ?? 'en') . ':' . $target . ':' . $originalValue;
        if ($targetId !== null) {
            $key .= ':' . $targetId;
        }
        if ($column !== null) {
            $key .= ':' . $column;
        }
        return $key;
    }

    /**
     * Set default language
     *
     * @param string $langCode Language code
     */
    public static function setDefaultLanguage($langCode)
    {
        self::$_defaultLang = $langCode;
    }

    /**
     * Get default language
     * Loads from database on first call and caches the result
     *
     * @return string Language code
     */
    public static function getDefaultLanguage()
    {
        if (self::$_defaultLang === null) {
            self::$_defaultLang = self::loadDefaultLanguage();
        }
        return self::$_defaultLang;
    }

    /**
     * Load default language from database
     *
     * @return string Language code
     */
    private static function loadDefaultLanguage()
    {
        try {
            // Try to get from Language model if available
            if (class_exists('app\models\Language')) {
                $defaultCode = \app\models\Language::getDefaultCode();
                if ($defaultCode) {
                    return $defaultCode;
                }
            }
        } catch (\Exception $e) {
            // Database not available, use fallback
            Yii::warning('Could not load default language from database: ' . $e->getMessage(), __METHOD__);
        }

        // Fallback to 'en' if database is not available
        return 'en';
    }

    /**
     * Translate text using free Google Translate service
     * Uses the unofficial Google Translate API endpoint
     *
     * @param string $text Text to translate
     * @param string $sourceLang Source language code
     * @param string $targetLang Target language code
     * @return string|false Translated text or original text on error
     */
    private static function translateWithGoogle($text, $sourceLang = 'en', $targetLang = 'sl')
    {
        if (empty($text)) {
            return false;
        }

        // Check Yii cache first for performance
        $cacheKey = 'gtrans_' . md5($text . $sourceLang . $targetLang);
        $cache = Yii::$app->cache;

        if ($cache) {
            $cachedTranslation = $cache->get($cacheKey);
            if ($cachedTranslation !== false) {
                return $cachedTranslation;
            }
        }

        // Build Google Translate free API URL
        $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl='
            . urlencode($sourceLang)
            . '&tl=' . urlencode($targetLang)
            . '&dt=t&q=' . urlencode($text);

        // Initialize cURL
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Language: ' . $targetLang,
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($ch);

        curl_close($ch);

        // Handle errors - return original text
        if ($curlError || $httpCode !== 200) {
            return $text;
        }

        // Parse JSON response
        $result = json_decode($response, true);
        $translatedText = '';

        // Google Translate returns array structure: [[[translated_text, original_text], ...], ...]
        if (isset($result[0]) && is_array($result[0])) {
            foreach ($result[0] as $part) {
                if (isset($part[0])) {
                    $translatedText .= $part[0];
                }
            }
        }

        // Use original text if translation failed
        $translatedText = !empty($translatedText) ? $translatedText : $text;

        // Cache the result for 24 hours
        if ($cache) {
            $cache->set($cacheKey, $translatedText, 86400);
        }

        return $translatedText;
    }

    /**
     * Translate text using OpenAI GPT
     * Requires openai-php/client package: composer require openai-php/client
     *
     * @param string $text Text to translate
     * @param string $sourceLang Source language code
     * @param string $targetLang Target language code
     * @return string|false Translated text or original text on error
     */
    private static function translateWithOpenAI($text, $sourceLang = 'en', $targetLang = 'sl')
    {
        if (empty($text)) {
            return false;
        }

        // Check Yii cache first for performance
        $cacheKey = 'openai_trans_' . md5($text . $sourceLang . $targetLang);
        $cache = Yii::$app->cache;

        if ($cache) {
            $cachedTranslation = $cache->get($cacheKey);
            if ($cachedTranslation !== false) {
                return $cachedTranslation;
            }
        }

        try {
            // Check if OpenAI client is available
            if (!class_exists('\\OpenAI\\Client')) {
                Yii::error('OpenAI client not installed. Run: composer require openai-php/client', __METHOD__);
                return $text;
            }

            $apiKey = Yii::$app->params['openai']['apiKey'] ?? null;
            if (empty($apiKey)) {
                Yii::error('OpenAI API key not configured in params', __METHOD__);
                return $text;
            }

            $client = \OpenAI::client($apiKey);
            $model = Yii::$app->params['openai']['model'] ?? 'gpt-4o-mini';

            // Language names for better context
            $langNames = [
                'en' => 'English', 'sl' => 'Slovenian', 'de' => 'German',
                'it' => 'Italian', 'hr' => 'Croatian', 'sr' => 'Serbian',
                'es' => 'Spanish', 'fr' => 'French', 'pt' => 'Portuguese',
            ];
            $sourceLangName = $langNames[$sourceLang] ?? $sourceLang;
            $targetLangName = $langNames[$targetLang] ?? $targetLang;

            $response = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => "You are a professional translator. Translate the following text from {$sourceLangName} to {$targetLangName}. Return ONLY the translated text, no explanations or additional content."
                    ],
                    [
                        'role' => 'user',
                        'content' => $text
                    ]
                ],
                'temperature' => 0.3,
                'max_tokens' => min(strlen($text) * 4, 4096),
            ]);

            $translatedText = $response->choices[0]->message->content ?? $text;
            $translatedText = trim($translatedText);

            // Cache the result for 24 hours
            if ($cache && !empty($translatedText) && $translatedText !== $text) {
                $cache->set($cacheKey, $translatedText, 86400);
            }

            return $translatedText;

        } catch (\Exception $e) {
            Yii::error('OpenAI translation failed: ' . $e->getMessage(), __METHOD__);
            return $text;
        }
    }

    /**
     * Translate text using Anthropic Claude
     * Requires symfony/http-client package: composer require symfony/http-client
     *
     * @param string $text Text to translate
     * @param string $sourceLang Source language code
     * @param string $targetLang Target language code
     * @return string|false Translated text or original text on error
     */
    private static function translateWithAnthropic($text, $sourceLang = 'en', $targetLang = 'sl')
    {
        if (empty($text)) {
            return false;
        }

        // Check Yii cache first for performance
        $cacheKey = 'anthropic_trans_' . md5($text . $sourceLang . $targetLang);
        $cache = Yii::$app->cache;

        if ($cache) {
            $cachedTranslation = $cache->get($cacheKey);
            if ($cachedTranslation !== false) {
                return $cachedTranslation;
            }
        }

        try {
            // Check if HTTP client is available
            if (!class_exists('\\Symfony\\Component\\HttpClient\\HttpClient')) {
                Yii::error('Symfony HTTP Client not installed. Run: composer require symfony/http-client', __METHOD__);
                return $text;
            }

            $apiKey = Yii::$app->params['anthropic']['apiKey'] ?? null;
            if (empty($apiKey)) {
                Yii::error('Anthropic API key not configured in params', __METHOD__);
                return $text;
            }

            $model = Yii::$app->params['anthropic']['defaultModel'] ?? 'claude-haiku-3-5-20250219';

            // Language names for better context
            $langNames = [
                'en' => 'English', 'sl' => 'Slovenian', 'de' => 'German',
                'it' => 'Italian', 'hr' => 'Croatian', 'sr' => 'Serbian',
                'es' => 'Spanish', 'fr' => 'French', 'pt' => 'Portuguese',
            ];
            $sourceLangName = $langNames[$sourceLang] ?? $sourceLang;
            $targetLangName = $langNames[$targetLang] ?? $targetLang;

            $client = \Symfony\Component\HttpClient\HttpClient::create([
                'headers' => [
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ],
            ]);

            $response = $client->request('POST', 'https://api.anthropic.com/v1/messages', [
                'json' => [
                    'model' => $model,
                    'max_tokens' => min(strlen($text) * 4, 4096),
                    'system' => "You are a professional translator. Translate accurately while preserving tone and context.",
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => "Translate the following text from {$sourceLangName} to {$targetLangName}. Return ONLY the translated text:\n\n{$text}"
                        ]
                    ],
                ],
            ]);

            $result = json_decode($response->getContent(), true);
            $translatedText = $result['content'][0]['text'] ?? $text;
            $translatedText = trim($translatedText);

            // Cache the result for 24 hours
            if ($cache && !empty($translatedText) && $translatedText !== $text) {
                $cache->set($cacheKey, $translatedText, 86400);
            }

            return $translatedText;

        } catch (\Exception $e) {
            Yii::error('Anthropic translation failed: ' . $e->getMessage(), __METHOD__);
            return $text;
        }
    }
}
