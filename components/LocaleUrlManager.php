<?php

namespace app\components;

use codemix\localeurls\UrlManager;
use app\models\Language;

/**
 * LocaleUrlManager
 *
 * Custom URL Manager that extends codemix/yii2-localeurls UrlManager
 * to load languages dynamically from the database.
 *
 * This is needed because config files are parsed before Yii autoloading
 * is fully initialized, so we can't call models directly in config.
 *
 * The default language is determined from the database (is_default=1) and is
 * placed first in the languages array, which is how localeurls determines
 * the fallback language.
 */
class LocaleUrlManager extends UrlManager
{
    /**
     * @var bool Whether languages have been loaded from database
     */
    private $_languagesLoaded = false;

    /**
     * @var string|null The default language code from database
     */
    private $_dbDefaultLanguage = null;

    /**
     * @inheritdoc
     */
    public function init()
    {
        // Load languages from database before parent init
        if (!$this->_languagesLoaded) {
            $this->loadLanguagesFromDatabase();
        }

        parent::init();
    }

    /**
     * Load enabled languages from the database
     * Places the default language first in the array (localeurls convention)
     */
    protected function loadLanguagesFromDatabase()
    {
        try {
            // Get enabled language codes from database
            $codes = Language::getEnabledCodes();
            $defaultCode = Language::getDefaultCode();

            if (!empty($codes)) {
                // Ensure default language is first in the array
                // This is how localeurls determines the fallback language
                if ($defaultCode && in_array($defaultCode, $codes)) {
                    $codes = array_diff($codes, [$defaultCode]);
                    array_unshift($codes, $defaultCode);
                }
                $this->languages = array_values($codes);
                $this->_dbDefaultLanguage = $defaultCode;

                // Update Yii app language to match database default
                // This ensures the app starts with the correct default
                if ($defaultCode && \Yii::$app) {
                    \Yii::$app->language = $defaultCode;
                }
            } else {
                // Fallback to app's configured language if no languages in DB
                $fallback = \Yii::$app->language ?? 'en';
                $this->languages = [$fallback];
                $this->_dbDefaultLanguage = $fallback;
            }
        } catch (\Exception $e) {
            // If database is not available, use app's configured language as fallback
            \Yii::warning('Could not load languages from database: ' . $e->getMessage(), __METHOD__);
            $fallback = \Yii::$app->language ?? 'en';
            $this->languages = [$fallback];
            $this->_dbDefaultLanguage = $fallback;
        }

        $this->_languagesLoaded = true;
    }

    /**
     * Get the default language code (from database)
     *
     * @return string
     */
    public function getDbDefaultLanguage()
    {
        if (!$this->_languagesLoaded) {
            $this->loadLanguagesFromDatabase();
        }
        return $this->_dbDefaultLanguage ?? \Yii::$app->language ?? 'en';
    }
}
