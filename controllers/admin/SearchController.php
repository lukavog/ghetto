<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\helpers\AdminHelper;
use app\helpers\AdminSearchHelper;
use app\helpers\RbacHelper;
use app\helpers\T;

/**
 * SearchController handles global admin search AJAX requests
 */
class SearchController extends Controller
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
                            if (!RbacHelper::checkAccess('viewAdminPanel')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to access the admin panel.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'query' => ['get'],
                ],
            ],
        ];
    }

    /**
     * AJAX search endpoint
     *
     * GET /admin/search/query?q=search+term
     *
     * @return array JSON response with search results
     */
    public function actionQuery()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!AdminSearchHelper::isEnabled()) {
            return [
                'success' => false,
                'message' => T::t('Search is disabled.'),
                'results' => [],
            ];
        }

        $query = Yii::$app->request->get('q', '');

        try {
            $results = AdminSearchHelper::search($query);

            $totalCount = 0;
            foreach ($results as $category) {
                $totalCount += count($category['items']);
            }

            return [
                'success' => true,
                'query' => $query,
                'results' => $results,
                'totalCount' => $totalCount,
            ];
        } catch (\Exception $e) {
            Yii::error('Admin search error: ' . $e->getMessage(), __METHOD__);

            return [
                'success' => false,
                'message' => T::t('Search error. Please try again.'),
                'results' => [],
            ];
        }
    }
}
