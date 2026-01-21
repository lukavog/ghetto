<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\ActivityLog;
use app\models\search\ActivityLogSearch;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;

/**
 * ActivityLogController displays activity logs (view-only).
 */
class ActivityLogController extends Controller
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
                            if (!RbacHelper::checkAccess('viewActivityLogs')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to view activity logs.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'cleanup' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all ActivityLog models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ActivityLogSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Statistics
        $totalLogs = ActivityLog::find()->count();
        $todayLogs = ActivityLog::find()
            ->where(['>=', 'created_at', strtotime('today')])
            ->count();

        // Get unique actions for filter
        $actions = ActivityLog::find()
            ->select(['action'])
            ->distinct()
            ->orderBy(['action' => SORT_ASC])
            ->column();
        $actionsFilter = array_combine($actions, $actions);

        // Get unique entity types for filter
        $entityTypes = ActivityLog::find()
            ->select(['entity_type'])
            ->where(['not', ['entity_type' => null]])
            ->distinct()
            ->orderBy(['entity_type' => SORT_ASC])
            ->column();
        $entityTypesFilter = array_combine($entityTypes, $entityTypes);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalLogs' => $totalLogs,
            'todayLogs' => $todayLogs,
            'actionsFilter' => $actionsFilter,
            'entityTypesFilter' => $entityTypesFilter,
        ]);
    }

    /**
     * Displays a single ActivityLog model.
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
     * Exports activity logs to CSV.
     *
     * @return Response
     */
    public function actionExport()
    {
        $searchModel = new ActivityLogSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->pagination = false;

        $logs = $dataProvider->getModels();

        $csv = "ID,Time,User,Action,Entity Type,Entity ID,IP Address\n";
        foreach ($logs as $log) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%s,%s\n",
                $log->id,
                date('Y-m-d H:i:s', $log->created_at),
                $log->user ? $log->user->username : 'Guest',
                $log->action,
                $log->entity_type ?: '',
                $log->entity_id ?: '',
                $log->ip_address ?: ''
            );
        }

        return Yii::$app->response->sendContentAsFile(
            $csv,
            'activity_logs_' . date('Y-m-d') . '.csv',
            ['mimeType' => 'text/csv']
        );
    }

    /**
     * Cleans up old logs.
     *
     * @return Response
     */
    public function actionCleanup()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Check permission
        if (!RbacHelper::checkAccess('manageSettings')) {
            return [
                'success' => false,
                'message' => T::t('You do not have permission to cleanup logs.'),
            ];
        }

        $days = Yii::$app->request->post('days', 30);
        $cutoff = time() - ($days * 86400);

        $deleted = ActivityLog::deleteAll(['<', 'created_at', $cutoff]);

        ActivityLog::log('admin.activity-log.cleanup', [
            'new_value' => ['days' => $days, 'deleted' => $deleted],
        ]);

        return [
            'success' => true,
            'message' => strtr(T::t('{count} log entries deleted.'), ['{count}' => $deleted]),
        ];
    }

    /**
     * Finds the ActivityLog model based on its primary key value.
     *
     * @param int $id
     * @return ActivityLog
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ActivityLog::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested log entry does not exist.'));
    }
}
