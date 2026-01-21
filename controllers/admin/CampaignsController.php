<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\EmailCampaign;
use app\models\EmailCampaignList;
use app\models\EmailCampaignRecipient;
use app\models\search\EmailCampaignSearch;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\CampaignHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * CampaignsController implements CRUD for EmailCampaign model.
 */
class CampaignsController extends Controller
{
    /**
     * @var string Admin layout
     */
    public $layout = 'admin';

    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        // Disable CSRF validation for AJAX upload endpoints
        if (in_array($action->id, ['upload-image'])) {
            $this->enableCsrfValidation = false;
        }

        return parent::beforeAction($action);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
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

                            if (!RbacHelper::checkAccess('viewCampaigns') && !RbacHelper::checkAccess('manageCampaigns')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage campaigns.'));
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
                    'send' => ['post'],
                    'schedule' => ['post'],
                    'pause' => ['post'],
                    'resume' => ['post'],
                    'cancel' => ['post'],
                    'build-audience' => ['post'],
                    'test-send' => ['post'],
                    'upload-image' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all EmailCampaign models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new EmailCampaignSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Get status filter from request
        $status = Yii::$app->request->get('status');

        // Apply status filter to data provider
        if ($status) {
            $dataProvider->query->andWhere(['status' => $status]);
        }

        // Statistics
        $stats = CampaignHelper::getStats();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'stats' => $stats,
            'status' => $status,
        ]);
    }

    /**
     * Displays a single EmailCampaign model.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new EmailCampaign model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        if (!RbacHelper::checkAccess('createCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to create campaigns.'));
        }

        $model = new EmailCampaign();

        // Check for entity linking (from event, product, content)
        $linkedType = Yii::$app->request->get('linked_type');
        $linkedId = Yii::$app->request->get('linked_id');

        if ($linkedType && $linkedId) {
            $populatedData = CampaignHelper::populateFromEntity($linkedType, $linkedId);
            $model->attributes = $populatedData;
            $model->linked_entity_type = $linkedType;
            $model->linked_entity_id = $linkedId;
        }

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                FlashHelper::success(T::t('Campaign created successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        // Get lists for selection
        $lists = EmailCampaignList::getDropdownList($model->organization_id);

        return $this->render('create', [
            'model' => $model,
            'lists' => $lists,
        ]);
    }

    /**
     * Updates an existing EmailCampaign model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionUpdate($id)
    {
        if (!RbacHelper::checkAccess('updateCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to update campaigns.'));
        }

        $model = $this->findModel($id);

        if (!$model->canEdit()) {
            FlashHelper::warning(T::t('This campaign cannot be edited in its current state.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->loadListIds();

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                FlashHelper::success(T::t('Campaign updated successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        $lists = EmailCampaignList::getDropdownList($model->organization_id);

        return $this->render('update', [
            'model' => $model,
            'lists' => $lists,
        ]);
    }

    /**
     * Deletes an existing EmailCampaign model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionDelete($id)
    {
        if (!RbacHelper::checkAccess('deleteCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to delete campaigns.'));
        }

        $model = $this->findModel($id);
        $model->softDelete();

        FlashHelper::success(T::t('Campaign deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Duplicates a campaign.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDuplicate($id)
    {
        if (!RbacHelper::checkAccess('createCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to create campaigns.'));
        }

        $model = $this->findModel($id);
        $copy = $model->duplicate();

        if ($copy) {
            FlashHelper::success(T::t('Campaign duplicated successfully.'));
            return $this->redirect(['update', 'id' => $copy->id]);
        }

        FlashHelper::error(T::t('Failed to duplicate campaign.'));
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Sends a campaign immediately.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionSend($id)
    {
        if (!RbacHelper::checkAccess('sendCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to send campaigns.'));
        }

        $model = $this->findModel($id);

        if (!$model->canSend()) {
            FlashHelper::error(T::t('This campaign cannot be sent. Ensure it has recipients.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        if (CampaignHelper::queueCampaign($id)) {
            FlashHelper::success(T::t('Campaign queued for sending.'));
        } else {
            FlashHelper::error(T::t('Failed to queue campaign for sending.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Schedules a campaign for future sending.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionSchedule($id)
    {
        if (!RbacHelper::checkAccess('sendCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to schedule campaigns.'));
        }

        $model = $this->findModel($id);
        $scheduledAt = Yii::$app->request->post('scheduled_at');

        if (!$scheduledAt) {
            FlashHelper::error(T::t('Please select a schedule date and time.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        $timestamp = strtotime($scheduledAt);
        if ($timestamp <= time()) {
            FlashHelper::error(T::t('Schedule time must be in the future.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        if ($model->schedule($timestamp)) {
            FlashHelper::success(T::t('Campaign scheduled for {date}.', [
                'date' => Yii::$app->formatter->asDatetime($timestamp),
            ]));
        } else {
            FlashHelper::error(T::t('Failed to schedule campaign.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Pauses a sending campaign.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionPause($id)
    {
        if (!RbacHelper::checkAccess('sendCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to pause campaigns.'));
        }

        $model = $this->findModel($id);

        if ($model->pause()) {
            FlashHelper::success(T::t('Campaign paused.'));
        } else {
            FlashHelper::error(T::t('Failed to pause campaign.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Resumes a paused campaign.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionResume($id)
    {
        if (!RbacHelper::checkAccess('sendCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to resume campaigns.'));
        }

        $model = $this->findModel($id);

        if ($model->resume()) {
            // Re-queue the campaign
            CampaignHelper::queueCampaign($id);
            FlashHelper::success(T::t('Campaign resumed.'));
        } else {
            FlashHelper::error(T::t('Failed to resume campaign.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Cancels a campaign.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionCancel($id)
    {
        if (!RbacHelper::checkAccess('sendCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to cancel campaigns.'));
        }

        $model = $this->findModel($id);

        if ($model->cancel()) {
            FlashHelper::success(T::t('Campaign cancelled.'));
        } else {
            FlashHelper::error(T::t('Failed to cancel campaign.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Builds the audience for a campaign from linked lists.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionBuildAudience($id)
    {
        if (!RbacHelper::checkAccess('updateCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to update campaigns.'));
        }

        $model = $this->findModel($id);

        if (!$model->canEdit()) {
            FlashHelper::warning(T::t('Cannot modify audience for this campaign.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        $count = CampaignHelper::buildAudience($id);

        FlashHelper::success(T::t('{count} recipients added to campaign.', ['count' => $count]));
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Sends a test email.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionTestSend($id)
    {
        if (!RbacHelper::checkAccess('sendCampaign') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to send test emails.'));
        }

        $model = $this->findModel($id);
        $testEmail = Yii::$app->request->post('test_email');

        if (!$testEmail || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            FlashHelper::error(T::t('Please provide a valid email address.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        // Create a temporary recipient for testing
        $recipient = new EmailCampaignRecipient();
        $recipient->campaign_id = $model->id;
        $recipient->email = $testEmail;
        $recipient->name = 'Test Recipient';
        $recipient->setMergeDataArray([
            'email' => $testEmail,
            'name' => 'Test Recipient',
            'first_name' => 'Test',
            'last_name' => 'Recipient',
        ]);

        if (CampaignHelper::sendToRecipient($model, $recipient)) {
            FlashHelper::success(T::t('Test email sent to {email}.', ['email' => $testEmail]));
        } else {
            FlashHelper::error(T::t('Failed to send test email.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Preview campaign content.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionPreview($id)
    {
        $model = $this->findModel($id);

        // Create a dummy recipient for preview
        $recipient = new EmailCampaignRecipient();
        $recipient->email = 'preview@example.com';
        $recipient->name = 'Preview Recipient';
        $recipient->setMergeDataArray([
            'email' => 'preview@example.com',
            'name' => 'Preview Recipient',
            'first_name' => 'Preview',
            'last_name' => 'Recipient',
        ]);

        $html = CampaignHelper::renderContent($model, $recipient);

        $this->layout = false;
        return $html;
    }

    /**
     * Campaign statistics.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionStats($id)
    {
        if (!RbacHelper::checkAccess('viewCampaignStats') && !RbacHelper::checkAccess('manageCampaigns')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to view campaign statistics.'));
        }

        $model = $this->findModel($id);
        $stats = $model->getStats();

        // Get recipient breakdown
        $recipientStats = EmailCampaignRecipient::find()
            ->select(['status', 'COUNT(*) as count'])
            ->where(['campaign_id' => $id])
            ->groupBy('status')
            ->asArray()
            ->all();

        return $this->render('stats', [
            'model' => $model,
            'stats' => $stats,
            'recipientStats' => $recipientStats,
        ]);
    }

    /**
     * View campaign recipients.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionRecipients($id)
    {
        $model = $this->findModel($id);

        $query = EmailCampaignRecipient::find()
            ->where(['campaign_id' => $id])
            ->orderBy(['id' => SORT_DESC]);

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('recipients', [
            'model' => $model,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * AJAX: Get recipient count preview.
     *
     * @return Response
     */
    public function actionGetRecipientCount()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $sources = Yii::$app->request->post('sources', []);
        $filters = Yii::$app->request->post('filters', []);
        $organizationId = Yii::$app->request->post('organization_id');

        $count = CampaignHelper::previewRecipientCount($sources, $filters, $organizationId);

        return ['count' => $count];
    }

    /**
     * Handle image upload from Editor.js.
     *
     * @return Response
     */
    public function actionUploadImage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $file = \yii\web\UploadedFile::getInstanceByName('image');
        if (!$file) {
            return ['success' => 0, 'message' => T::t('No file uploaded')];
        }

        $allowedExtensions = CampaignHelper::getConfig('editor.allowedImageExtensions', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
        $maxSize = CampaignHelper::getConfig('editor.maxImageSize', 5 * 1024 * 1024);

        if (!in_array(strtolower($file->extension), $allowedExtensions)) {
            return ['success' => 0, 'message' => T::t('Invalid file type')];
        }

        if ($file->size > $maxSize) {
            return ['success' => 0, 'message' => T::t('File too large')];
        }

        $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        $uploadedFile = \app\helpers\FileHelper::upload($file, 'image', $userId, [
            'entityType' => 'Campaign',
            'isPublic' => true,
        ]);

        if ($uploadedFile) {
            return [
                'success' => 1,
                'file' => [
                    'url' => $uploadedFile->getUrl(),
                ],
            ];
        }

        return ['success' => 0, 'message' => T::t('Upload failed')];
    }

    /**
     * Finds the EmailCampaign model based on its primary key value.
     *
     * @param int $id
     * @return EmailCampaign
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = EmailCampaign::findActive()->andWhere(['id' => $id])->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('Campaign not found.'));
        }

        return $model;
    }
}
