<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use yii\helpers\Json;
use app\models\ChatBot;
use app\models\ChatBotAnalytics;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\ChatBotHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ChatbotsController for managing AI chatbots in admin panel.
 */
class ChatbotsController extends Controller
{
    /**
     * @var string Admin layout
     */
    public $layout = 'admin';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            // Feature access check - blocks if feature is disabled
            'featureAccess' => [
                'class' => FeatureAccessBehavior::class,
            ],
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (!AdminHelper::isEnabled()) {
                                throw new ForbiddenHttpException(T::t('Admin panel is currently disabled.'));
                            }
                            if (!RbacHelper::checkAccess('viewAdminPanel')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to access the admin panel.'));
                            }
                            // Analytics can be viewed with viewChatBotAnalytics permission
                            if ($action->id === 'analytics') {
                                if (!RbacHelper::checkAccess('viewChatBotAnalytics')) {
                                    throw new ForbiddenHttpException(T::t('You do not have permission to view chatbot analytics.'));
                                }
                                return true;
                            }
                            // Other actions require manageChatBots permission
                            if (!RbacHelper::checkAccess('manageChatBots')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage chatbots.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all chatbots.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = ChatBot::find()
            ->where(['deleted_at' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);

        // Status filter
        $status = Yii::$app->request->get('status');
        if ($status !== null && $status !== '') {
            $query->andWhere(['status' => $status]);
        }

        // Provider filter
        $provider = Yii::$app->request->get('provider');
        if ($provider) {
            $query->andWhere(['provider' => $provider]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'statusFilter' => $status,
            'providerFilter' => $provider,
        ]);
    }

    /**
     * Creates a new chatbot.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new ChatBot();

        // Set defaults from config
        $defaults = ChatBotHelper::getConfig('defaults', []);
        $model->provider = $defaults['provider'] ?? ChatBot::PROVIDER_OPENAI;
        $model->temperature = $defaults['temperature'] ?? 0.7;
        $model->max_tokens_response = $defaults['maxTokensResponse'] ?? 500;
        $model->max_tokens_conversation = $defaults['maxTokensConversation'] ?? 4000;

        $rateLimits = ChatBotHelper::getConfig('rateLimits', []);
        $model->rate_limit_hour = $rateLimits['messagesPerHour'] ?? 30;
        $model->rate_limit_day = $rateLimits['messagesPerDay'] ?? 100;

        if ($this->loadAndSave($model)) {
            ActivityLog::log('admin.chatbot.create', [
                'entity_type' => 'ChatBot',
                'entity_id' => $model->id,
                'new_value' => [
                    'name' => $model->name,
                    'title' => $model->title,
                    'provider' => $model->provider,
                ],
            ]);

            Yii::$app->session->setFlash('success', T::t('Chatbot created successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing chatbot.
     *
     * @param int $id
     * @return string|Response
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldAttributes = $model->attributes;

        if ($this->loadAndSave($model)) {
            ActivityLog::log('admin.chatbot.update', [
                'entity_type' => 'ChatBot',
                'entity_id' => $model->id,
                'old_value' => [
                    'name' => $oldAttributes['name'],
                    'title' => $oldAttributes['title'],
                    'status' => $oldAttributes['status'],
                ],
                'new_value' => [
                    'name' => $model->name,
                    'title' => $model->title,
                    'status' => $model->status,
                ],
            ]);

            Yii::$app->session->setFlash('success', T::t('Chatbot updated successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes a chatbot (soft delete).
     *
     * @param int $id
     * @return Response
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->softDelete();

        ActivityLog::log('admin.chatbot.delete', [
            'entity_type' => 'ChatBot',
            'entity_id' => $model->id,
            'old_value' => [
                'name' => $model->name,
                'title' => $model->title,
            ],
        ]);

        Yii::$app->session->setFlash('success', T::t('Chatbot deleted.'));
        return $this->redirect(['index']);
    }

    /**
     * View chatbot analytics.
     *
     * @param int|null $id Chatbot ID (null for all)
     * @return string
     */
    public function actionAnalytics($id = null)
    {
        $days = (int)Yii::$app->request->get('days', 30);
        if ($days < 1) {
            $days = 30;
        }
        if ($days > 365) {
            $days = 365;
        }

        $chatbots = ChatBot::find()
            ->where(['deleted_at' => null])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        $selectedChatbot = null;
        if ($id) {
            $selectedChatbot = ChatBot::findOne(['id' => $id, 'deleted_at' => null]);
        }

        // Get summary stats
        $summary = ChatBotAnalytics::getSummary($id, $days);

        // Get daily breakdown for chart
        $dailyStats = ChatBotAnalytics::getDailyBreakdown($id, $days);

        // Get top chatbots (if viewing all)
        $topChatbots = [];
        if (!$id) {
            $topChatbots = ChatBotAnalytics::getTopChatbots($days, 5);
        }

        return $this->render('analytics', [
            'chatbots' => $chatbots,
            'selectedChatbot' => $selectedChatbot,
            'selectedId' => $id,
            'summary' => $summary,
            'dailyStats' => $dailyStats,
            'topChatbots' => $topChatbots,
            'days' => $days,
        ]);
    }

    /**
     * Load POST data and save model with JSON field handling.
     *
     * @param ChatBot $model
     * @return bool
     */
    protected function loadAndSave($model)
    {
        if (!Yii::$app->request->isPost) {
            return false;
        }

        if (!$model->load(Yii::$app->request->post())) {
            return false;
        }

        // Handle JSON fields from form
        $post = Yii::$app->request->post('ChatBot', []);

        // URL patterns (textarea, one per line)
        if (isset($post['url_patterns_text'])) {
            $patterns = array_filter(array_map('trim', explode("\n", $post['url_patterns_text'])));
            $model->url_patterns = !empty($patterns) ? Json::encode($patterns) : null;
        }

        // Allowed roles (checkboxes)
        if (isset($post['allowed_roles_array'])) {
            $roles = array_filter((array)$post['allowed_roles_array']);
            $model->allowed_roles = !empty($roles) ? Json::encode($roles) : null;
        } else {
            $model->allowed_roles = null;
        }

        // Content awareness (checkboxes)
        if (isset($post['content_awareness_array'])) {
            $awareness = [];
            foreach ((array)$post['content_awareness_array'] as $type) {
                $awareness[$type] = true;
            }
            $model->content_awareness = !empty($awareness) ? Json::encode($awareness) : null;
        } else {
            $model->content_awareness = null;
        }

        // Position (JSON object from hidden field or individual fields)
        if (isset($post['position_json'])) {
            $model->position = $post['position_json'];
        } elseif (isset($post['widget_position'])) {
            $model->position = Json::encode(['position' => $post['widget_position']]);
        }

        return $model->save();
    }

    /**
     * Finds the ChatBot model based on its primary key value.
     *
     * @param int $id
     * @return ChatBot
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = ChatBot::findOne(['id' => $id, 'deleted_at' => null]);
        if ($model === null) {
            throw new NotFoundHttpException(T::t('Chatbot not found.'));
        }
        return $model;
    }
}
