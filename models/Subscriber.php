<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * Subscriber model for newsletter subscriptions
 *
 * @property int $id
 * @property string $email
 * @property int|null $user_id
 * @property int $status
 * @property string|null $verification_token
 * @property int|null $verified_at
 * @property int|null $unsubscribed_at
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int $created_at
 * @property string|null $created_ip
 * @property int $updated_at
 * @property string|null $modified_ip
 * @property int|null $deleted_at
 *
 * @property User $user
 */
class Subscriber extends ActiveRecord
{
    // Status constants
    const STATUS_UNSUBSCRIBED = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_PENDING = 2;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%subscriber}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(), // Unix timestamp
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            // Required fields
            ['email', 'required'],

            // String lengths
            ['email', 'string', 'max' => 255],

            // Email validation
            ['email', 'email'],

            // Unique validation (only for non-deleted records)
            ['email', 'unique', 'targetClass' => self::class, 'filter' => ['deleted_at' => null], 'message' => T::t('This email address is already subscribed.')],

            // User ID validation
            ['user_id', 'integer'],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id', 'skipOnEmpty' => true],

            // Status validation
            ['status', 'in', 'range' => [self::STATUS_UNSUBSCRIBED, self::STATUS_ACTIVE, self::STATUS_PENDING]],
            ['status', 'default', 'value' => self::STATUS_PENDING],

            // Safe attributes
            [['verification_token', 'verified_at', 'unsubscribed_at', 'ip_address', 'user_agent', 'created_ip', 'modified_ip', 'deleted_at'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => T::t('ID'),
            'email' => T::t('Email'),
            'user_id' => T::t('User ID'),
            'status' => T::t('Status'),
            'verification_token' => T::t('Verification Token'),
            'verified_at' => T::t('Verified At'),
            'unsubscribed_at' => T::t('Unsubscribed At'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
            'created_at' => T::t('Created At'),
            'created_ip' => T::t('Created IP'),
            'updated_at' => T::t('Updated At'),
            'modified_ip' => T::t('Modified IP'),
            'deleted_at' => T::t('Deleted At'),
        ];
    }

    /**
     * Gets the related User model
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Finds subscriber by email (excluding deleted)
     *
     * @param string $email
     * @return static|null
     */
    public static function findByEmail($email)
    {
        return static::findOne([
            'email' => $email,
            'deleted_at' => null
        ]);
    }

    /**
     * Finds subscriber by verification token
     *
     * @param string $token
     * @return static|null
     */
    public static function findByVerificationToken($token)
    {
        return static::findOne([
            'verification_token' => $token,
            'deleted_at' => null
        ]);
    }

    /**
     * Generates unique verification token
     *
     * @return void
     * @throws \yii\base\Exception
     */
    public function generateVerificationToken()
    {
        $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Removes verification token
     *
     * @return void
     */
    public function removeVerificationToken()
    {
        $this->verification_token = null;
    }

    /**
     * Verifies the subscriber (activates subscription)
     * Note: We keep the verification_token for unsubscribe links
     *
     * @return bool
     */
    public function verify()
    {
        $this->status = self::STATUS_ACTIVE;
        $this->verified_at = time();
        // Don't clear verification_token - it's used for unsubscribe links

        return $this->save(false);
    }

    /**
     * Unsubscribes the subscriber
     *
     * @return bool
     */
    public function unsubscribe()
    {
        $this->status = self::STATUS_UNSUBSCRIBED;
        $this->unsubscribed_at = time();

        return $this->save(false);
    }

    /**
     * Re-subscribes a previously unsubscribed subscriber
     *
     * @return bool
     */
    public function resubscribe()
    {
        $this->status = self::STATUS_PENDING;
        $this->unsubscribed_at = null;
        $this->generateVerificationToken();

        return $this->save(false);
    }

    /**
     * Soft deletes the subscriber
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = time();
        return $this->save(false);
    }

    /**
     * Checks if subscriber is verified
     *
     * @return bool
     */
    public function isVerified()
    {
        return $this->status === self::STATUS_ACTIVE && $this->verified_at !== null;
    }

    /**
     * Checks if subscriber is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Checks if subscriber is pending verification
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Links subscriber to a user account
     *
     * @param int $userId
     * @return bool
     */
    public function linkToUser($userId)
    {
        $this->user_id = $userId;
        return $this->save(false);
    }

    /**
     * Checks if subscriber is linked to a user account
     *
     * @return bool
     */
    public function hasUser()
    {
        return $this->user_id !== null;
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        // Get IP address from request (handle both web and console contexts)
        $ip = null;
        if (Yii::$app instanceof \yii\web\Application && Yii::$app->has('request')) {
            $ip = Yii::$app->request->userIP ?? null;
        }

        if ($insert) {
            // Set creation IP and user agent
            $this->created_ip = $ip;
            $this->ip_address = $ip;

            if (Yii::$app instanceof \yii\web\Application && Yii::$app->has('request')) {
                $this->user_agent = Yii::$app->request->userAgent ?? null;
            }
        }

        // Always update modification IP
        $this->modified_ip = $ip;

        return true;
    }

    /**
     * Returns status name
     *
     * @return string
     */
    public function getStatusName()
    {
        $statuses = [
            self::STATUS_UNSUBSCRIBED => T::t('Unsubscribed'),
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_PENDING => T::t('Pending Verification'),
        ];

        return $statuses[$this->status] ?? T::t('Unknown');
    }

    /**
     * Gets all active subscribers (excluding deleted)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()
            ->where(['status' => self::STATUS_ACTIVE])
            ->andWhere(['deleted_at' => null]);
    }

    /**
     * Gets all pending subscribers (excluding deleted)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPending()
    {
        return static::find()
            ->where(['status' => self::STATUS_PENDING])
            ->andWhere(['deleted_at' => null]);
    }
}
