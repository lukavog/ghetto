<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\ContentComment;
use app\models\search\ContentCommentSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ContentCommentsController implements moderation for ContentComment model.
 */
class ContentCommentsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageContentComments')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to moderate comments.'));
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
                    'approve' => ['post'],
                    'spam' => ['post'],
                    'trash' => ['post'],
                    'bulk-action' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all ContentComment models.
     *
     * @param string|null $status Filter by status
     * @return string
     */
    public function actionIndex($status = null)
    {
        $searchModel = new ContentCommentSearch();
        $params = Yii::$app->request->queryParams;

        // Apply status filter
        if ($status) {
            $params['ContentCommentSearch']['status'] = $status;
        }

        $dataProvider = $searchModel->search($params);

        // Statistics
        $pendingCount = ContentComment::pending()->count();
        $approvedCount = ContentComment::approved()->count();
        $spamCount = ContentComment::spam()->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'spamCount' => $spamCount,
            'currentStatus' => $status,
        ]);
    }

    /**
     * Displays a single ContentComment model.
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
     * Approves a comment.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionApprove($id)
    {
        $model = $this->findModel($id);
        $model->approve();

        ActivityLog::log('admin.content-comment.approve', [
            'entity_type' => 'ContentComment',
            'entity_id' => $model->id,
            'new_value' => ['status' => 'approved'],
        ]);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['success' => true, 'message' => T::t('Comment approved.')];
        }

        Yii::$app->session->setFlash('success', T::t('Comment approved.'));
        return $this->redirect(['index', 'status' => 'pending']);
    }

    /**
     * Marks a comment as spam.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionSpam($id)
    {
        $model = $this->findModel($id);
        $model->markAsSpam();

        ActivityLog::log('admin.content-comment.spam', [
            'entity_type' => 'ContentComment',
            'entity_id' => $model->id,
            'new_value' => ['status' => 'spam'],
        ]);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['success' => true, 'message' => T::t('Comment marked as spam.')];
        }

        Yii::$app->session->setFlash('success', T::t('Comment marked as spam.'));
        return $this->redirect(['index']);
    }

    /**
     * Moves a comment to trash.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionTrash($id)
    {
        $model = $this->findModel($id);
        $model->trash();

        ActivityLog::log('admin.content-comment.trash', [
            'entity_type' => 'ContentComment',
            'entity_id' => $model->id,
            'new_value' => ['status' => 'trash'],
        ]);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['success' => true, 'message' => T::t('Comment moved to trash.')];
        }

        Yii::$app->session->setFlash('success', T::t('Comment moved to trash.'));
        return $this->redirect(['index']);
    }

    /**
     * Permanently deletes a comment.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->softDelete();

        ActivityLog::log('admin.content-comment.delete', [
            'entity_type' => 'ContentComment',
            'entity_id' => $model->id,
        ]);

        Yii::$app->session->setFlash('success', T::t('Comment deleted.'));
        return $this->redirect(['index']);
    }

    /**
     * Bulk action on comments.
     *
     * @return Response
     */
    public function actionBulkAction()
    {
        $action = Yii::$app->request->post('action');
        $ids = Yii::$app->request->post('ids', []);

        if (empty($ids)) {
            Yii::$app->session->setFlash('error', T::t('No comments selected.'));
            return $this->redirect(['index']);
        }

        $count = 0;
        foreach ($ids as $id) {
            try {
                $model = $this->findModel($id);

                switch ($action) {
                    case 'approve':
                        $model->approve();
                        break;
                    case 'spam':
                        $model->markAsSpam();
                        break;
                    case 'trash':
                        $model->trash();
                        break;
                    case 'delete':
                        $model->softDelete();
                        break;
                }

                $count++;
            } catch (\Exception $e) {
                continue;
            }
        }

        ActivityLog::log('admin.content-comment.bulk-' . $action, [
            'entity_type' => 'ContentComment',
            'new_value' => ['count' => $count, 'action' => $action],
        ]);

        Yii::$app->session->setFlash('success', strtr(T::t('{count} comments updated.'), ['{count}' => $count]));
        return $this->redirect(['index']);
    }

    /**
     * Finds the ContentComment model based on its primary key value.
     *
     * @param int $id
     * @return ContentComment
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ContentComment::findOne(['id' => $id, 'deleted_at' => null])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested comment does not exist.'));
    }
}
