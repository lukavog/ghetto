<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\EmailCampaignList;
use app\models\search\EmailCampaignListSearch;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * CampaignListsController implements CRUD for EmailCampaignList model.
 */
class CampaignListsController extends Controller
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

                            if (!RbacHelper::checkAccess('manageCampaignLists') && !RbacHelper::checkAccess('manageCampaigns')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage campaign lists.'));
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
                    'sync' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all EmailCampaignList models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new EmailCampaignListSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single EmailCampaignList model.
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
     * Creates a new EmailCampaignList model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new EmailCampaignList();

        if ($model->load(Yii::$app->request->post())) {
            // Handle sources and filters from form
            $sources = Yii::$app->request->post('sources', []);
            $filters = Yii::$app->request->post('filters', []);

            $model->setCriteriaArray([
                'sources' => $sources,
                'filters' => $filters,
            ]);

            if ($model->save()) {
                // Sync recipient count
                $model->syncRecipientCount();

                FlashHelper::success(T::t('List created successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing EmailCampaignList model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post())) {
            // Handle sources and filters from form
            $sources = Yii::$app->request->post('sources', []);
            $filters = Yii::$app->request->post('filters', []);

            $model->setCriteriaArray([
                'sources' => $sources,
                'filters' => $filters,
            ]);

            if ($model->save()) {
                FlashHelper::success(T::t('List updated successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing EmailCampaignList model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->softDelete();

        FlashHelper::success(T::t('List deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Syncs the recipient count for a list.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionSync($id)
    {
        $model = $this->findModel($id);
        $count = $model->syncRecipientCount();

        FlashHelper::success(T::t('List synced. {count} recipients found.', ['count' => $count]));
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Preview recipients for a list.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionPreviewRecipients($id)
    {
        $model = $this->findModel($id);
        $recipients = $model->getRecipients();

        // Limit to first 100 for preview
        $recipients = array_slice($recipients, 0, 100);

        return $this->render('preview-recipients', [
            'model' => $model,
            'recipients' => $recipients,
        ]);
    }

    /**
     * Finds the EmailCampaignList model based on its primary key value.
     *
     * @param int $id
     * @return EmailCampaignList
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = EmailCampaignList::findActive()->andWhere(['id' => $id])->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('List not found.'));
        }

        return $model;
    }
}
