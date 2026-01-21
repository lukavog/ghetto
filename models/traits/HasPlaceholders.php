<?php

namespace app\models\traits;

use app\helpers\PlaceholderHelper;
use app\helpers\T;

/**
 * HasPlaceholders trait provides model-level placeholder definitions.
 *
 * Usage in model:
 * ```php
 * class Event extends ActiveRecord
 * {
 *     use HasPlaceholders;
 *
 *     public function attributePlaceholders()
 *     {
 *         return [
 *             'title' => 'Event title',
 *             'venue_name' => 'Venue name',
 *             'capacity' => 'Max attendees (0 = unlimited)',
 *             'timezone_prompt' => 'Select timezone...',  // _prompt suffix for dropdowns
 *         ];
 *     }
 * }
 * ```
 *
 * Usage in form view:
 * ```php
 * echo $form->field($model, 'title')->textInput([
 *     'placeholder' => $model->getPlaceholder('title'),
 * ]);
 *
 * echo $form->field($model, 'category_id')->dropDownList($categories, [
 *     'prompt' => $model->getDropdownPlaceholder('category_id'),
 * ]);
 * ```
 */
trait HasPlaceholders
{
    /**
     * Returns attribute placeholders for this model.
     * Override in model to define custom placeholders.
     *
     * @return array Attribute => placeholder mapping
     */
    public function attributePlaceholders()
    {
        return [];
    }

    /**
     * Get placeholder for a specific attribute.
     * Checks model definition first, then falls back to PlaceholderHelper.
     *
     * @param string $attribute Attribute name
     * @param string|null $type Input type (for fallback)
     * @return string Translated placeholder
     */
    public function getPlaceholder($attribute, $type = null)
    {
        $placeholders = $this->attributePlaceholders();

        if (isset($placeholders[$attribute])) {
            return T::t($placeholders[$attribute]);
        }

        return PlaceholderHelper::get($attribute, $type);
    }

    /**
     * Get dropdown prompt placeholder
     *
     * @param string $attribute Attribute name
     * @return string Translated prompt
     */
    public function getDropdownPlaceholder($attribute)
    {
        $placeholders = $this->attributePlaceholders();

        // Check for special dropdown key with _prompt suffix
        $dropdownKey = $attribute . '_prompt';
        if (isset($placeholders[$dropdownKey])) {
            return T::t($placeholders[$dropdownKey]);
        }

        // Check for regular attribute placeholder
        if (isset($placeholders[$attribute])) {
            return T::t($placeholders[$attribute]);
        }

        // Fall back to helper
        return PlaceholderHelper::forDropdown($attribute);
    }
}
