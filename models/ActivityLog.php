<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ActivityLog model
 *
 * Audit trail for user actions and system events.
 * Logs authentication, user changes, settings changes, and admin actions.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property string|null $old_value
 * @property string|null $new_value
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $referrer
 * @property string|null $metadata
 * @property int $created_at
 *
 * @property User $user
 */
class ActivityLog extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%activity_log}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['action', 'created_at'], 'required'],
            [['user_id', 'entity_id', 'created_at'], 'integer'],
            [['old_value', 'new_value', 'metadata'], 'string'],
            [['action'], 'string', 'max' => 100],
            [['entity_type'], 'string', 'max' => 50],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent', 'referrer'], 'string', 'max' => 255],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => T::t('ID'),
            'user_id' => T::t('User'),
            'action' => T::t('Action'),
            'entity_type' => T::t('Entity Type'),
            'entity_id' => T::t('Entity ID'),
            'old_value' => T::t('Old Value'),
            'new_value' => T::t('New Value'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
            'referrer' => T::t('Referrer'),
            'metadata' => T::t('Metadata'),
            'created_at' => T::t('Created At'),
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Log an activity
     *
     * @param string $action Action type (e.g., 'login', 'user.create', 'setting.update')
     * @param array $data Additional data
     *   - user_id: User ID (optional, defaults to current user)
     *   - entity_type: Entity class name (optional)
     *   - entity_id: Entity ID (optional)
     *   - old_value: Previous value (optional, will be JSON encoded)
     *   - new_value: New value (optional, will be JSON encoded)
     *   - ip_address: IP address (optional, auto-detected if not provided)
     *   - user_agent: User agent (optional, auto-detected if not provided)
     *   - referrer: HTTP referrer (optional, auto-detected if not provided)
     *   - metadata: Additional metadata (optional, will be JSON encoded)
     * @return bool Whether the log was saved successfully
     */
    public static function log($action, $data = [])
    {
        $log = new static();
        $log->action = $action;
        $log->created_at = time();

        // User ID - use provided value, or current user, or null
        $log->user_id = $data['user_id'] ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->id);

        // Entity information
        $log->entity_type = $data['entity_type'] ?? null;
        $log->entity_id = $data['entity_id'] ?? null;

        // Old and new values (JSON encode if array)
        if (isset($data['old_value'])) {
            $log->old_value = is_array($data['old_value']) ? Json::encode($data['old_value']) : $data['old_value'];
        }
        if (isset($data['new_value'])) {
            $log->new_value = is_array($data['new_value']) ? Json::encode($data['new_value']) : $data['new_value'];
        }

        // Request information - auto-detect if not provided
        $log->ip_address = $data['ip_address'] ?? self::getClientIp();
        $log->user_agent = $data['user_agent'] ?? self::getUserAgent();
        $log->referrer = $data['referrer'] ?? self::getReferrer();

        // Metadata (JSON encode if array)
        if (isset($data['metadata'])) {
            $log->metadata = is_array($data['metadata']) ? Json::encode($data['metadata']) : $data['metadata'];
        }

        try {
            return $log->save(false); // Skip validation for performance
        } catch (\Exception $e) {
            Yii::error('Failed to save activity log: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Get old value as array (decode JSON if needed)
     *
     * @return mixed
     */
    public function getOldValueFormatted()
    {
        if (empty($this->old_value)) {
            return null;
        }

        try {
            return Json::decode($this->old_value);
        } catch (\Exception $e) {
            return $this->old_value;
        }
    }

    /**
     * Get new value as array (decode JSON if needed)
     *
     * @return mixed
     */
    public function getNewValueFormatted()
    {
        if (empty($this->new_value)) {
            return null;
        }

        try {
            return Json::decode($this->new_value);
        } catch (\Exception $e) {
            return $this->new_value;
        }
    }

    /**
     * Get metadata as array (decode JSON if needed)
     *
     * @return mixed
     */
    public function getMetadataFormatted()
    {
        if (empty($this->metadata)) {
            return null;
        }

        try {
            return Json::decode($this->metadata);
        } catch (\Exception $e) {
            return $this->metadata;
        }
    }

    /**
     * Scope: Filter by user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function byUser($userId)
    {
        return static::find()->where(['user_id' => $userId]);
    }

    /**
     * Scope: Filter by action
     *
     * @param string $action
     * @return \yii\db\ActiveQuery
     */
    public static function byAction($action)
    {
        return static::find()->where(['action' => $action]);
    }

    /**
     * Scope: Filter by entity
     *
     * @param string $entityType
     * @param int|null $entityId
     * @return \yii\db\ActiveQuery
     */
    public static function byEntity($entityType, $entityId = null)
    {
        $query = static::find()->where(['entity_type' => $entityType]);
        if ($entityId !== null) {
            $query->andWhere(['entity_id' => $entityId]);
        }
        return $query;
    }

    /**
     * Scope: Recent logs (last N days)
     *
     * @param int $days Number of days (default: 30)
     * @return \yii\db\ActiveQuery
     */
    public static function recent($days = 30)
    {
        $timestamp = time() - ($days * 24 * 60 * 60);
        return static::find()->where(['>=', 'created_at', $timestamp])->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Get client IP address
     *
     * @return string|null
     */
    protected static function getClientIp()
    {
        if (Yii::$app->has('request')) {
            return Yii::$app->request->userIP;
        }
        return null;
    }

    /**
     * Get user agent string
     *
     * @return string|null
     */
    protected static function getUserAgent()
    {
        if (Yii::$app->has('request')) {
            $userAgent = Yii::$app->request->userAgent;
            return $userAgent ? substr($userAgent, 0, 255) : null; // Truncate to 255 chars
        }
        return null;
    }

    /**
     * Get HTTP referrer
     *
     * @return string|null
     */
    protected static function getReferrer()
    {
        if (Yii::$app->has('request')) {
            $referrer = Yii::$app->request->referrer;
            return $referrer ? substr($referrer, 0, 255) : null; // Truncate to 255 chars
        }
        return null;
    }

    /**
     * Delete old logs (for cleanup command)
     *
     * @param int $days Delete logs older than this many days
     * @return int Number of deleted records
     */
    public static function deleteOldLogs($days)
    {
        $timestamp = time() - ($days * 24 * 60 * 60);
        return static::deleteAll(['<', 'created_at', $timestamp]);
    }

    /**
     * Get action label (human-readable)
     *
     * @return string
     */
    public function getActionLabel()
    {
        $labels = [
            'login' => 'User Login',
            'login.failed' => 'Failed Login Attempt',
            'logout' => 'User Logout',
            'oauth.login' => 'OAuth Login',
            'anonymous.visit' => 'Anonymous Visit',
            'user.create' => 'User Created',
            'user.update' => 'User Updated',
            'user.delete' => 'User Deleted',
            'user.password_change' => 'Password Changed',
            'user.email_change' => 'Email Changed',
            'setting.update' => 'Setting Updated',
            'setting.create' => 'Setting Created',
            'setting.delete' => 'Setting Deleted',
            'template.create' => 'Email Template Created',
            'template.update' => 'Email Template Updated',
            'template.delete' => 'Email Template Deleted',
            'maintenance.enable' => 'Maintenance Mode Enabled',
            'maintenance.disable' => 'Maintenance Mode Disabled',
        ];

        return $labels[$this->action] ?? $this->action;
    }

    /**
     * Get entity label (human-readable)
     *
     * @return string|null
     */
    public function getEntityLabel()
    {
        if (empty($this->entity_type)) {
            return null;
        }

        $labels = [
            'User' => T::t('User'),
            'SystemSetting' => T::t('System Setting'),
            'EmailTemplate' => T::t('Email Template'),
            'Subscriber' => T::t('Newsletter Subscriber'),
        ];

        $label = $labels[$this->entity_type] ?? $this->entity_type;

        if ($this->entity_id) {
            return $label . ' #' . $this->entity_id;
        }

        return $label;
    }
}
