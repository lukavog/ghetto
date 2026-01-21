<?php

namespace app\components;

use Yii;
use yii\base\Behavior;
use yii\db\ActiveRecord;
use app\helpers\ActivityLogHelper;

/**
 * ActivityLogBehavior
 *
 * Automatically logs INSERT, UPDATE, DELETE events for models.
 * Tracks old vs new values using getDirtyAttributes().
 *
 * Usage in model:
 * ```php
 * public function behaviors()
 * {
 *     return [
 *         'activityLog' => [
 *             'class' => ActivityLogBehavior::class,
 *             'actions' => ['insert', 'update', 'delete'], // Optional: specify which actions to log
 *             'ignoreAttributes' => ['updated_at'], // Optional: attributes to ignore
 *         ],
 *     ];
 * }
 * ```
 */
class ActivityLogBehavior extends Behavior
{
    /**
     * @var array Actions to log (insert, update, delete)
     * If empty, all actions are logged
     */
    public $actions = [];

    /**
     * @var array Attributes to ignore when logging changes
     */
    public $ignoreAttributes = [];

    /**
     * @var bool Whether to log the action
     */
    public $enabled = true;

    /**
     * @var array Old attribute values (before update)
     */
    private $_oldAttributes = [];

    /**
     * {@inheritdoc}
     */
    public function events()
    {
        return [
            ActiveRecord::EVENT_BEFORE_UPDATE => 'beforeUpdate',
            ActiveRecord::EVENT_AFTER_INSERT => 'afterInsert',
            ActiveRecord::EVENT_AFTER_UPDATE => 'afterUpdate',
            ActiveRecord::EVENT_AFTER_DELETE => 'afterDelete',
        ];
    }

    /**
     * Before update event - capture old values
     *
     * @param \yii\base\Event $event
     */
    public function beforeUpdate($event)
    {
        if (!$this->shouldLog('update')) {
            return;
        }

        // Store old attribute values
        $this->_oldAttributes = $this->owner->oldAttributes;
    }

    /**
     * After insert event
     *
     * @param \yii\base\Event $event
     */
    public function afterInsert($event)
    {
        if (!$this->shouldLog('insert')) {
            return;
        }

        $this->logAction('create', null, $this->getFilteredAttributes($this->owner->attributes));
    }

    /**
     * After update event
     *
     * @param \yii\base\Event $event
     */
    public function afterUpdate($event)
    {
        if (!$this->shouldLog('update')) {
            return;
        }

        // Get only changed attributes
        $changedAttributes = $this->owner->getDirtyAttributes();

        // Filter out ignored attributes
        $changedAttributes = $this->filterAttributes($changedAttributes);

        // Only log if there are actual changes
        if (empty($changedAttributes)) {
            return;
        }

        // Build old and new values
        $oldData = [];
        $newData = [];

        foreach ($changedAttributes as $attribute => $newValue) {
            $oldData[$attribute] = $this->_oldAttributes[$attribute] ?? null;
            $newData[$attribute] = $newValue;
        }

        $this->logAction('update', $oldData, $newData);
    }

    /**
     * After delete event
     *
     * @param \yii\base\Event $event
     */
    public function afterDelete($event)
    {
        if (!$this->shouldLog('delete')) {
            return;
        }

        $this->logAction('delete', $this->getFilteredAttributes($this->owner->oldAttributes), null);
    }

    /**
     * Log the action using ActivityLogHelper
     *
     * @param string $action Action type (create, update, delete)
     * @param array|null $oldData Old values
     * @param array|null $newData New values
     */
    protected function logAction($action, $oldData = null, $newData = null)
    {
        ActivityLogHelper::logModelChange($this->owner, $action, $oldData);
    }

    /**
     * Check if this action should be logged
     *
     * @param string $action Action name (insert, update, delete)
     * @return bool
     */
    protected function shouldLog($action)
    {
        // Check if logging is enabled globally
        if (!ActivityLogHelper::isEnabled()) {
            return false;
        }

        // Check if logging is enabled for this behavior
        if (!$this->enabled) {
            return false;
        }

        // Check if this action should be logged
        if (!empty($this->actions) && !in_array($action, $this->actions)) {
            return false;
        }

        return true;
    }

    /**
     * Filter attributes (remove ignored ones)
     *
     * @param array $attributes
     * @return array
     */
    protected function filterAttributes($attributes)
    {
        if (empty($this->ignoreAttributes)) {
            return $attributes;
        }

        foreach ($this->ignoreAttributes as $attr) {
            unset($attributes[$attr]);
        }

        return $attributes;
    }

    /**
     * Get filtered attributes from the model
     *
     * @param array $attributes
     * @return array
     */
    protected function getFilteredAttributes($attributes)
    {
        return $this->filterAttributes($attributes);
    }
}
