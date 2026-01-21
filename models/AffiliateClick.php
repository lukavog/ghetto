<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use app\helpers\T;

/**
 * AffiliateClick model
 *
 * Tracks referral link clicks for attribution.
 *
 * @property int $id
 * @property int $affiliate_id
 * @property string|null $landing_page
 * @property string|null $referrer
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $country
 * @property int $converted
 * @property int|null $conversion_id
 * @property string|null $conversion_type
 * @property int|null $converted_at
 * @property int $created_at
 *
 * @property Affiliate $affiliate
 */
class AffiliateClick extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%affiliate_click}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['affiliate_id'], 'required'],
            [['affiliate_id', 'conversion_id', 'created_at', 'converted_at'], 'integer'],
            [['converted'], 'boolean'],
            [['converted'], 'default', 'value' => 0],
            [['landing_page', 'referrer'], 'string', 'max' => 500],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent'], 'string', 'max' => 255],
            [['country'], 'string', 'max' => 2],
            [['conversion_type'], 'string', 'max' => 50],
            [['affiliate_id'], 'exist', 'skipOnError' => true, 'targetClass' => Affiliate::class, 'targetAttribute' => ['affiliate_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'affiliate_id' => T::t('Affiliate'),
            'landing_page' => T::t('Landing Page'),
            'referrer' => T::t('Referrer'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
            'country' => T::t('Country'),
            'converted' => T::t('Converted'),
            'conversion_id' => T::t('Conversion ID'),
            'conversion_type' => T::t('Conversion Type'),
            'converted_at' => T::t('Converted At'),
            'created_at' => T::t('Clicked At'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if ($insert && !$this->created_at) {
            $this->created_at = time();
        }
        return parent::beforeSave($insert);
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAffiliate()
    {
        return $this->hasOne(Affiliate::class, ['id' => 'affiliate_id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find by affiliate
     *
     * @param int $affiliateId
     * @return \yii\db\ActiveQuery
     */
    public static function findByAffiliate($affiliateId)
    {
        return self::find()
            ->where(['affiliate_id' => $affiliateId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find converted clicks
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findConverted()
    {
        return self::find()->where(['converted' => 1]);
    }

    /**
     * Find unconverted clicks
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findUnconverted()
    {
        return self::find()->where(['converted' => 0]);
    }

    /**
     * Find recent clicks within attribution window
     *
     * @param int $affiliateId
     * @param int $days
     * @return \yii\db\ActiveQuery
     */
    public static function findRecent($affiliateId, $days = 30)
    {
        $since = time() - ($days * 86400);
        return self::findByAffiliate($affiliateId)
            ->andWhere(['>=', 'created_at', $since]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if click is converted
     *
     * @return bool
     */
    public function isConverted()
    {
        return (bool) $this->converted;
    }

    /**
     * Check if click is within attribution window
     *
     * @return bool
     */
    public function isWithinAttributionWindow()
    {
        $affiliate = $this->affiliate;
        if (!$affiliate) {
            return false;
        }

        $windowEnd = $this->created_at + ($affiliate->cookie_days * 86400);
        return time() <= $windowEnd;
    }

    /**
     * Mark as converted
     *
     * @param string $type
     * @param int $conversionId
     * @return bool
     */
    public function markConverted($type, $conversionId)
    {
        $this->converted = 1;
        $this->conversion_type = $type;
        $this->conversion_id = $conversionId;
        $this->converted_at = time();
        return $this->save(false);
    }
}
