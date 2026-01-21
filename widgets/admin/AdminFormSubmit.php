<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AdminFormSubmit Widget
 *
 * Renders a standardized submit button section for admin forms.
 * Matches the events form pattern: Card with full-width btn-lg submit button.
 *
 * Usage:
 * ```php
 * echo AdminFormSubmit::widget([
 *     'isNewRecord' => $model->isNewRecord,
 *     'entityName' => 'Event',  // Renders "Create Event" or "Update Event"
 * ]);
 * ```
 *
 * Advanced usage:
 * ```php
 * echo AdminFormSubmit::widget([
 *     'isNewRecord' => $model->isNewRecord,
 *     'createLabel' => 'Create Product',
 *     'updateLabel' => 'Save Changes',
 *     'showCancel' => true,
 *     'cancelUrl' => ['index'],
 * ]);
 * ```
 */
class AdminFormSubmit extends Widget
{
    /**
     * @var bool Whether this is a new record (determines Create vs Update label)
     */
    public $isNewRecord = true;

    /**
     * @var string|null Entity name for auto-generated labels (e.g., 'Event' -> 'Create Event')
     */
    public $entityName = null;

    /**
     * @var string|null Custom label for create action (overrides entityName)
     */
    public $createLabel = null;

    /**
     * @var string|null Custom label for update action (overrides entityName)
     */
    public $updateLabel = null;

    /**
     * @var string Button class (default: btn-primary)
     */
    public $buttonClass = 'btn-primary';

    /**
     * @var bool Use btn-lg for larger button (default: true)
     */
    public $useLargeButton = true;

    /**
     * @var bool Show cancel button (default: false)
     */
    public $showCancel = false;

    /**
     * @var array|string Cancel button URL (default: ['index'])
     */
    public $cancelUrl = ['index'];

    /**
     * @var string Cancel button label
     */
    public $cancelLabel = 'Cancel';

    /**
     * @var array HTML options for the container card
     */
    public $options = [];

    /**
     * @inheritdoc
     */
    public function run()
    {
        $label = $this->getButtonLabel();
        $buttonClasses = 'btn ' . $this->buttonClass;
        if ($this->useLargeButton) {
            $buttonClasses .= ' btn-lg';
        }

        $html = '';

        // Card wrapper
        $cardOptions = array_merge(['class' => 'card'], $this->options);
        $html .= Html::beginTag('div', $cardOptions);
            $html .= Html::beginTag('div', ['class' => 'card-body']);

                if ($this->showCancel) {
                    // Two buttons: Cancel and Submit
                    $html .= Html::beginTag('div', ['class' => 'd-grid gap-2']);
                        $html .= Html::submitButton(T::t($label), ['class' => $buttonClasses]);
                        $html .= Html::a(
                            T::t($this->cancelLabel),
                            $this->cancelUrl,
                            ['class' => 'btn btn-outline-danger' . ($this->useLargeButton ? ' btn-lg' : '')]
                        );
                    $html .= Html::endTag('div');
                } else {
                    // Single submit button
                    $html .= Html::beginTag('div', ['class' => 'd-grid']);
                        $html .= Html::submitButton(T::t($label), ['class' => $buttonClasses]);
                    $html .= Html::endTag('div');
                }

            $html .= Html::endTag('div');
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Get the button label based on configuration
     *
     * @return string
     */
    protected function getButtonLabel()
    {
        if ($this->isNewRecord) {
            if ($this->createLabel !== null) {
                return $this->createLabel;
            }
            if ($this->entityName !== null) {
                return 'Create ' . $this->entityName;
            }
            return 'Create';
        } else {
            if ($this->updateLabel !== null) {
                return $this->updateLabel;
            }
            if ($this->entityName !== null) {
                return 'Update ' . $this->entityName;
            }
            return 'Update';
        }
    }
}
