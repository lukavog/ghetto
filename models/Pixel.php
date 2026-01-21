<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use app\helpers\T;

/**
 * Pixel model for marketing pixel tracking
 *
 * @property int $id
 * @property string $name
 * @property string $provider
 * @property string|null $pixel_id
 * @property string $consent_category
 * @property string|null $script_head
 * @property string|null $script_body
 * @property array|null $config
 * @property int $is_active
 * @property string $environment
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 *
 * @property User $createdBy
 */
class Pixel extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_DRAFT = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Environment constants
     */
    const ENV_PRODUCTION = 'production';
    const ENV_STAGING = 'staging';
    const ENV_DEVELOPMENT = 'development';
    const ENV_ALL = 'all';

    /**
     * Provider constants - Core pixels
     */
    const PROVIDER_FACEBOOK = 'facebook';
    const PROVIDER_GA4 = 'ga4';
    const PROVIDER_GTM = 'gtm';
    const PROVIDER_TIKTOK = 'tiktok';
    const PROVIDER_LINKEDIN = 'linkedin';
    const PROVIDER_PINTEREST = 'pinterest';
    const PROVIDER_TWITTER = 'twitter';
    const PROVIDER_SNAPCHAT = 'snapchat';
    const PROVIDER_KLAVIYO = 'klaviyo';
    const PROVIDER_CRITEO = 'criteo';
    const PROVIDER_BING = 'bing';
    const PROVIDER_REDDIT = 'reddit';
    const PROVIDER_CUSTOM = 'custom';

    /**
     * Consent category constants
     */
    const CONSENT_ANALYTICS = 'analytics';
    const CONSENT_MARKETING = 'marketing';
    const CONSENT_NONE = 'none';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%pixel}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'provider'], 'required'],
            [['script_head', 'script_body'], 'string'],
            [['config'], 'safe'],
            [['is_active', 'sort_order', 'status', 'created_at', 'updated_at', 'created_by'], 'integer'],
            [['name'], 'string', 'max' => 100],
            [['provider', 'consent_category'], 'string', 'max' => 50],
            [['pixel_id'], 'string', 'max' => 255],
            [['environment'], 'string', 'max' => 20],

            // Defaults
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['is_active', 'default', 'value' => 1],
            ['sort_order', 'default', 'value' => 0],
            ['consent_category', 'default', 'value' => self::CONSENT_MARKETING],
            ['environment', 'default', 'value' => self::ENV_PRODUCTION],

            // Enums
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_DRAFT, self::STATUS_ACTIVE]],
            ['provider', 'in', 'range' => array_keys(self::getProviderLabels())],
            ['consent_category', 'in', 'range' => array_keys(self::getConsentCategoryLabels())],
            ['environment', 'in', 'range' => array_keys(self::getEnvironmentLabels())],

            // Conditional validation: pixel_id required for non-custom providers
            ['pixel_id', 'required', 'when' => function ($model) {
                return $model->provider !== self::PROVIDER_CUSTOM;
            }, 'whenClient' => "function(attribute, value) {
                return $('#pixel-provider').val() !== 'custom';
            }", 'message' => T::t('Pixel ID is required for this provider.')],

            // FK
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => T::t('Name'),
            'provider' => T::t('Provider'),
            'pixel_id' => T::t('Pixel ID'),
            'consent_category' => T::t('Consent Category'),
            'script_head' => T::t('Head Script'),
            'script_body' => T::t('Body Script'),
            'config' => T::t('Configuration'),
            'is_active' => T::t('Active'),
            'environment' => T::t('Environment'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
        ];
    }

    /**
     * Gets query for [[CreatedBy]].
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Find active pixels
     */
    public static function findActive()
    {
        return static::find()
            ->where(['status' => self::STATUS_ACTIVE])
            ->andWhere(['is_active' => 1]);
    }

    /**
     * Get all active pixels for current environment
     */
    public static function getActivePixels()
    {
        $env = YII_ENV_PROD ? self::ENV_PRODUCTION : (YII_ENV_DEV ? self::ENV_DEVELOPMENT : self::ENV_STAGING);

        return static::findActive()
            ->andWhere([
                'or',
                ['environment' => self::ENV_ALL],
                ['environment' => $env],
            ])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }

    /**
     * Get status label
     */
    public function getStatusLabel()
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     */
    public static function getStatusLabels()
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get provider label
     */
    public function getProviderLabel()
    {
        return self::getProviderLabels()[$this->provider] ?? T::t('Unknown');
    }

    /**
     * Get all provider labels
     */
    public static function getProviderLabels()
    {
        return [
            self::PROVIDER_FACEBOOK => 'Facebook Pixel',
            self::PROVIDER_GA4 => 'Google Analytics 4',
            self::PROVIDER_GTM => 'Google Tag Manager',
            self::PROVIDER_TIKTOK => 'TikTok Pixel',
            self::PROVIDER_LINKEDIN => 'LinkedIn Insight Tag',
            self::PROVIDER_PINTEREST => 'Pinterest Tag',
            self::PROVIDER_TWITTER => 'Twitter/X Pixel',
            self::PROVIDER_SNAPCHAT => 'Snapchat Pixel',
            self::PROVIDER_KLAVIYO => 'Klaviyo',
            self::PROVIDER_CRITEO => 'Criteo',
            self::PROVIDER_BING => 'Microsoft/Bing Ads',
            self::PROVIDER_REDDIT => 'Reddit Pixel',
            self::PROVIDER_CUSTOM => T::t('Custom Script'),
        ];
    }

    /**
     * Get providers grouped by category
     */
    public static function getProvidersByCategory()
    {
        return [
            T::t('Core') => [
                self::PROVIDER_FACEBOOK => 'Facebook Pixel',
                self::PROVIDER_GA4 => 'Google Analytics 4',
                self::PROVIDER_GTM => 'Google Tag Manager',
            ],
            T::t('Social') => [
                self::PROVIDER_TIKTOK => 'TikTok Pixel',
                self::PROVIDER_LINKEDIN => 'LinkedIn Insight Tag',
                self::PROVIDER_PINTEREST => 'Pinterest Tag',
                self::PROVIDER_TWITTER => 'Twitter/X Pixel',
                self::PROVIDER_SNAPCHAT => 'Snapchat Pixel',
            ],
            T::t('E-commerce') => [
                self::PROVIDER_KLAVIYO => 'Klaviyo',
                self::PROVIDER_CRITEO => 'Criteo',
                self::PROVIDER_BING => 'Microsoft/Bing Ads',
                self::PROVIDER_REDDIT => 'Reddit Pixel',
            ],
            T::t('Custom') => [
                self::PROVIDER_CUSTOM => T::t('Custom Script'),
            ],
        ];
    }

    /**
     * Get consent category label
     */
    public function getConsentCategoryLabel()
    {
        return self::getConsentCategoryLabels()[$this->consent_category] ?? T::t('Unknown');
    }

    /**
     * Get all consent category labels
     */
    public static function getConsentCategoryLabels()
    {
        return [
            self::CONSENT_ANALYTICS => T::t('Analytics'),
            self::CONSENT_MARKETING => T::t('Marketing'),
            self::CONSENT_NONE => T::t('None (Always Load)'),
        ];
    }

    /**
     * Get environment label
     */
    public function getEnvironmentLabel()
    {
        return self::getEnvironmentLabels()[$this->environment] ?? T::t('Unknown');
    }

    /**
     * Get all environment labels
     */
    public static function getEnvironmentLabels()
    {
        return [
            self::ENV_PRODUCTION => T::t('Production Only'),
            self::ENV_STAGING => T::t('Staging Only'),
            self::ENV_DEVELOPMENT => T::t('Development Only'),
            self::ENV_ALL => T::t('All Environments'),
        ];
    }

    /**
     * Check if this pixel requires consent
     */
    public function requiresConsent()
    {
        return $this->consent_category !== self::CONSENT_NONE;
    }

    /**
     * Get provider icon class
     */
    public function getProviderIcon()
    {
        $icons = [
            self::PROVIDER_FACEBOOK => 'fab fa-facebook',
            self::PROVIDER_GA4 => 'fab fa-google',
            self::PROVIDER_GTM => 'fab fa-google',
            self::PROVIDER_TIKTOK => 'fab fa-tiktok',
            self::PROVIDER_LINKEDIN => 'fab fa-linkedin',
            self::PROVIDER_PINTEREST => 'fab fa-pinterest',
            self::PROVIDER_TWITTER => 'fab fa-x-twitter',
            self::PROVIDER_SNAPCHAT => 'fab fa-snapchat',
            self::PROVIDER_KLAVIYO => 'fas fa-envelope',
            self::PROVIDER_CRITEO => 'fas fa-ad',
            self::PROVIDER_BING => 'fab fa-microsoft',
            self::PROVIDER_REDDIT => 'fab fa-reddit',
            self::PROVIDER_CUSTOM => 'fas fa-code',
        ];
        return $icons[$this->provider] ?? 'fas fa-chart-line';
    }

    /**
     * Get help text for pixel ID field based on provider
     */
    public static function getPixelIdHelp($provider)
    {
        $help = [
            self::PROVIDER_FACEBOOK => T::t('Your Facebook Pixel ID (e.g., 123456789012345)'),
            self::PROVIDER_GA4 => T::t('Your GA4 Measurement ID (e.g., G-XXXXXXXXXX)'),
            self::PROVIDER_GTM => T::t('Your GTM Container ID (e.g., GTM-XXXXXXX)'),
            self::PROVIDER_TIKTOK => T::t('Your TikTok Pixel ID'),
            self::PROVIDER_LINKEDIN => T::t('Your LinkedIn Partner ID'),
            self::PROVIDER_PINTEREST => T::t('Your Pinterest Tag ID'),
            self::PROVIDER_TWITTER => T::t('Your Twitter Pixel ID'),
            self::PROVIDER_SNAPCHAT => T::t('Your Snapchat Pixel ID'),
            self::PROVIDER_KLAVIYO => T::t('Your Klaviyo Company ID'),
            self::PROVIDER_CRITEO => T::t('Your Criteo Account ID'),
            self::PROVIDER_BING => T::t('Your Microsoft/Bing UET Tag ID'),
            self::PROVIDER_REDDIT => T::t('Your Reddit Pixel ID'),
        ];

        return $help[$provider] ?? '';
    }

    /**
     * Generate the script output for this pixel
     *
     * @param string $position 'head' or 'body'
     * @return string The script HTML
     */
    public function renderScript($position = 'head')
    {
        if ($this->provider === self::PROVIDER_CUSTOM) {
            return $position === 'head' ? ($this->script_head ?? '') : ($this->script_body ?? '');
        }

        // Use template for known providers
        return $this->getProviderScript($position);
    }

    /**
     * Get script template for known providers
     */
    protected function getProviderScript($position)
    {
        if ($position !== 'head') {
            // GTM needs body script
            if ($this->provider === self::PROVIDER_GTM) {
                return $this->getGtmNoScript();
            }
            return '';
        }

        $pixelId = htmlspecialchars($this->pixel_id, ENT_QUOTES, 'UTF-8');

        switch ($this->provider) {
            case self::PROVIDER_FACEBOOK:
                return <<<SCRIPT
<!-- Facebook Pixel -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{$pixelId}');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={$pixelId}&ev=PageView&noscript=1"/></noscript>
<!-- End Facebook Pixel -->
SCRIPT;

            case self::PROVIDER_GA4:
                return <<<SCRIPT
<!-- Google Analytics 4 -->
<script async src="https://www.googletagmanager.com/gtag/js?id={$pixelId}"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '{$pixelId}');
</script>
<!-- End Google Analytics 4 -->
SCRIPT;

            case self::PROVIDER_GTM:
                return <<<SCRIPT
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{$pixelId}');</script>
<!-- End Google Tag Manager -->
SCRIPT;

            case self::PROVIDER_TIKTOK:
                return <<<SCRIPT
<!-- TikTok Pixel -->
<script>
!function (w, d, t) {
w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
ttq.load('{$pixelId}');
ttq.page();
}(window, document, 'ttq');
</script>
<!-- End TikTok Pixel -->
SCRIPT;

            case self::PROVIDER_LINKEDIN:
                return <<<SCRIPT
<!-- LinkedIn Insight Tag -->
<script type="text/javascript">
_linkedin_partner_id = "{$pixelId}";
window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
window._linkedin_data_partner_ids.push(_linkedin_partner_id);
</script><script type="text/javascript">
(function(l) {
if (!l){window.lintrk = function(a,b){window.lintrk.q.push([a,b])};
window.lintrk.q=[]}
var s = document.getElementsByTagName("script")[0];
var b = document.createElement("script");
b.type = "text/javascript";b.async = true;
b.src = "https://snap.licdn.com/li.lms-analytics/insight.min.js";
s.parentNode.insertBefore(b, s);})(window.lintrk);
</script>
<noscript><img height="1" width="1" style="display:none;" alt="" src="https://px.ads.linkedin.com/collect/?pid={$pixelId}&fmt=gif" /></noscript>
<!-- End LinkedIn Insight Tag -->
SCRIPT;

            case self::PROVIDER_PINTEREST:
                return <<<SCRIPT
<!-- Pinterest Tag -->
<script>
!function(e){if(!window.pintrk){window.pintrk = function () {
window.pintrk.queue.push(Array.prototype.slice.call(arguments))};var
n=window.pintrk;n.queue=[],n.version="3.0";var
t=document.createElement("script");t.async=!0,t.src=e;var
r=document.getElementsByTagName("script")[0];
r.parentNode.insertBefore(t,r)}}("https://s.pinimg.com/ct/core.js");
pintrk('load', '{$pixelId}');
pintrk('page');
</script>
<noscript><img height="1" width="1" style="display:none;" alt="" src="https://ct.pinterest.com/v3/?event=init&tid={$pixelId}&noscript=1" /></noscript>
<!-- End Pinterest Tag -->
SCRIPT;

            case self::PROVIDER_TWITTER:
                return <<<SCRIPT
<!-- Twitter/X Pixel -->
<script>
!function(e,t,n,s,u,a){e.twq||(s=e.twq=function(){s.exe?s.exe.apply(s,arguments):s.queue.push(arguments);
},s.version='1.1',s.queue=[],u=t.createElement(n),u.async=!0,u.src='https://static.ads-twitter.com/uwt.js',
a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}(window,document,'script');
twq('config','{$pixelId}');
</script>
<!-- End Twitter/X Pixel -->
SCRIPT;

            case self::PROVIDER_SNAPCHAT:
                return <<<SCRIPT
<!-- Snapchat Pixel -->
<script type='text/javascript'>
(function(e,t,n){if(e.snaptr)return;var a=e.snaptr=function()
{a.handleRequest?a.handleRequest.apply(a,arguments):a.queue.push(arguments)};
a.queue=[];var s='script';r=t.createElement(s);r.async=!0;
r.src=n;var u=t.getElementsByTagName(s)[0];
u.parentNode.insertBefore(r,u);})(window,document,
'https://sc-static.net/scevent.min.js');
snaptr('init', '{$pixelId}');
snaptr('track', 'PAGE_VIEW');
</script>
<!-- End Snapchat Pixel -->
SCRIPT;

            case self::PROVIDER_KLAVIYO:
                return <<<SCRIPT
<!-- Klaviyo -->
<script async type="text/javascript" src="https://static.klaviyo.com/onsite/js/klaviyo.js?company_id={$pixelId}"></script>
<!-- End Klaviyo -->
SCRIPT;

            case self::PROVIDER_CRITEO:
                return <<<SCRIPT
<!-- Criteo -->
<script type="text/javascript" src="//static.criteo.net/js/ld/ld.js" async="true"></script>
<script type="text/javascript">
window.criteo_q = window.criteo_q || [];
window.criteo_q.push(
  { event: "setAccount", account: {$pixelId} },
  { event: "viewHome" }
);
</script>
<!-- End Criteo -->
SCRIPT;

            case self::PROVIDER_BING:
                return <<<SCRIPT
<!-- Microsoft/Bing UET Tag -->
<script>(function(w,d,t,r,u){var f,n,i;w[u]=w[u]||[],f=function(){var o={ti:"{$pixelId}"};o.q=w[u],w[u]=new UET(o),w[u].push("pageLoad")},n=d.createElement(t),n.src=r,n.async=1,n.onload=n.onreadystatechange=function(){var s=this.readyState;s&&s!=="loaded"&&s!=="complete"||(f(),n.onload=n.onreadystatechange=null)},i=d.getElementsByTagName(t)[0],i.parentNode.insertBefore(n,i)})(window,document,"script","//bat.bing.com/bat.js","uetq");</script>
<!-- End Microsoft/Bing UET Tag -->
SCRIPT;

            case self::PROVIDER_REDDIT:
                return <<<SCRIPT
<!-- Reddit Pixel -->
<script>
!function(w,d){if(!w.rdt){var p=w.rdt=function(){p.sendEvent?p.sendEvent.apply(p,arguments):p.callQueue.push(arguments)};p.callQueue=[];var t=d.createElement("script");t.src="https://www.redditstatic.com/ads/pixel.js",t.async=!0;var s=d.getElementsByTagName("script")[0];s.parentNode.insertBefore(t,s)}}(window,document);
rdt('init','{$pixelId}');
rdt('track', 'PageVisit');
</script>
<!-- End Reddit Pixel -->
SCRIPT;

            default:
                return '';
        }
    }

    /**
     * Get GTM noscript for body (special case)
     */
    public function getGtmNoScript()
    {
        if ($this->provider !== self::PROVIDER_GTM) {
            return '';
        }
        $pixelId = htmlspecialchars($this->pixel_id, ENT_QUOTES, 'UTF-8');
        return <<<SCRIPT
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$pixelId}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
SCRIPT;
    }
}
