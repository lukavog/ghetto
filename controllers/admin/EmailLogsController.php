<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\EmailLog;
use app\models\search\EmailLogSearch;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\EmailTrackingHelper;
use app\helpers\T;

/**
 * EmailLogsController displays email logs with tracking statistics.
 */
class EmailLogsController extends Controller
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
                            // Require admin role for email logs
                            if (!RbacHelper::checkAccess('viewAdminPanel')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to view email logs.'));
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
     * Lists all EmailLog models with statistics.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new EmailLogSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Get statistics
        $stats = EmailTrackingHelper::getStats(30); // Last 30 days
        $statsByTemplate = EmailTrackingHelper::getStatsByTemplate(30);

        // Get unique templates for filter dropdown
        $templates = EmailLog::find()
            ->select(['template_key'])
            ->where(['not', ['template_key' => null]])
            ->distinct()
            ->orderBy(['template_key' => SORT_ASC])
            ->column();
        $templatesFilter = [];
        foreach ($templates as $template) {
            $templatesFilter[$template] = (new EmailLog(['template_key' => $template]))->getTemplateLabel();
        }

        // Status filter options
        $statusFilter = [
            EmailLog::STATUS_QUEUED => T::t('Queued'),
            EmailLog::STATUS_SENT => T::t('Sent'),
            EmailLog::STATUS_FAILED => T::t('Failed'),
            EmailLog::STATUS_BOUNCED => T::t('Bounced'),
        ];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'stats' => $stats,
            'statsByTemplate' => $statsByTemplate,
            'templatesFilter' => $templatesFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * Displays a single EmailLog model.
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
     * Exports email logs to CSV.
     *
     * @return Response
     */
    public function actionExport()
    {
        $searchModel = new EmailLogSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->pagination = false;

        $logs = $dataProvider->getModels();

        $csv = "ID,Template,Recipient,Subject,Status,Sent At,Opened At,Open Count,Click Count\n";
        foreach ($logs as $log) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%s,%s,%d,%d\n",
                $log->id,
                $log->template_key ?: 'N/A',
                $log->recipient_email,
                str_replace('"', '""', $log->subject),
                $log->getStatusLabel(),
                date('Y-m-d H:i:s', $log->created_at),
                $log->opened_at ? date('Y-m-d H:i:s', $log->opened_at) : '',
                $log->open_count,
                $log->click_count
            );
        }

        return Yii::$app->response->sendContentAsFile(
            $csv,
            'email_logs_' . date('Y-m-d') . '.csv',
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

        $days = Yii::$app->request->post('days', 90);
        $deleted = EmailTrackingHelper::cleanup($days);

        return [
            'success' => true,
            'message' => T::t('{count} email log entries deleted.', ['count' => $deleted]),
        ];
    }

    /**
     * Finds the EmailLog model based on its primary key value.
     *
     * @param int $id
     * @return EmailLog
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = EmailLog::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested email log does not exist.'));
    }
}
