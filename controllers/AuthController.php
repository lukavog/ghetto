<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\authclient\ClientInterface;
use app\models\UserOauth;
use app\helpers\OAuthHelper;
use app\helpers\ActivityLogHelper;
use app\helpers\ConfigHelper;
use app\helpers\FlashHelper;
use app\helpers\T;

/**
 * Auth controller handles OAuth authentication
 */
class AuthController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'auth' => [
                'class' => 'yii\authclient\AuthAction',
                'successCallback' => [$this, 'onAuthSuccess'],
            ],
        ];
    }

    /**
     * OAuth success callback
     * This method is called when OAuth authentication is successful
     *
     * @param ClientInterface $client
     */
    public function onAuthSuccess($client)
    {
        // Get provider name (google, github, etc.)
        $provider = $client->getId();

        // Check if provider is enabled
        if (!OAuthHelper::isProviderEnabled($provider)) {
            Yii::$app->session->setFlash('error', T::t('OAuth provider is not enabled.'));
            return $this->redirect(['site/login']);
        }

        // Get user attributes from OAuth provider
        $attributes = $client->getUserAttributes();

        // Add OAuth tokens to attributes
        $attributes['accessToken'] = $client->getAccessToken()->getToken();
        if ($refreshToken = $client->getAccessToken()->getParam('refresh_token')) {
            $attributes['refreshToken'] = $refreshToken;
        }
        if ($expiresIn = $client->getAccessToken()->getParam('expires_in')) {
            $attributes['tokenExpires'] = time() + $expiresIn;
        }

        // Normalize attributes based on provider
        $attributes = $this->normalizeAttributes($provider, $attributes);

        // Handle OAuth login (auto-register or link account)
        $user = UserOauth::handleOAuthLogin($provider, $attributes);

        if ($user) {
            // Login the user
            if (Yii::$app->user->login($user, ConfigHelper::getRememberMeDuration())) {
                // Update last login
                $user->updateLastLogin();

                // Log OAuth login
                ActivityLogHelper::logOAuthLogin($user->id, $provider);

                Yii::$app->session->setFlash('success', T::t('Successfully logged in with {provider}!', ['provider' => $provider]));
                Yii::info("User logged in via OAuth ({$provider}): {$user->username}", __METHOD__);

                // Redirect users with admin panel access to admin panel
                if (Yii::$app->user->can('viewAdminPanel')) {
                    return $this->redirect(['/admin/index']);
                }
                return $this->goHome();
            }
        } else {
            // Check if we need to prompt for account linking
            if (Yii::$app->session->hasFlash('oauth_link_prompt')) {
                return $this->redirect(['site/link-oauth']);
            }

            Yii::$app->session->setFlash('error', T::t('Failed to authenticate with OAuth provider. Please try again.'));
        }

        return $this->redirect(['site/login']);
    }

    /**
     * Normalize OAuth attributes from different providers
     *
     * @param string $provider Provider name
     * @param array $attributes Raw attributes from provider
     * @return array Normalized attributes
     */
    protected function normalizeAttributes($provider, $attributes)
    {
        $normalized = $attributes;

        switch ($provider) {
            case 'google':
                // Google uses 'sub' for user ID
                if (isset($attributes['sub'])) {
                    $normalized['id'] = $attributes['sub'];
                }
                // Ensure email is set
                if (isset($attributes['email'])) {
                    $normalized['email'] = $attributes['email'];
                }
                // Use name as username fallback
                if (isset($attributes['name'])) {
                    $normalized['name'] = $attributes['name'];
                }
                break;

            case 'github':
                // GitHub already uses 'id' and 'email'
                // Add login as username
                if (isset($attributes['login'])) {
                    $normalized['login'] = $attributes['login'];
                }
                break;

            case 'linkedin':
                // LinkedIn uses different field names
                if (isset($attributes['sub'])) {
                    $normalized['id'] = $attributes['sub'];
                }
                if (isset($attributes['email'])) {
                    $normalized['email'] = $attributes['email'];
                }
                break;

            case 'discord':
                // Discord uses 'id' directly
                break;

            case 'twitter':
                // Twitter uses 'id'
                break;
        }

        return $normalized;
    }
}
