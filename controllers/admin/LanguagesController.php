<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\Language;
use app\models\search\LanguageSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * LanguagesController implements CRUD for Language model.
 */
class LanguagesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageLanguages')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage languages.'));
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
                    'toggle-enabled' => ['post'],
                    'set-default' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Language models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new LanguageSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new Language model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Language();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.language.create', [
                'entity_type' => 'Language',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name, 'lang_code' => $model->lang_code],
            ]);

            Yii::$app->session->setFlash('success', T::t('Language created successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Language model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldData = $model->attributes;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.language.update', [
                'entity_type' => 'Language',
                'entity_id' => $model->id,
                'old_value' => ['name' => $oldData['name'], 'lang_code' => $oldData['lang_code']],
                'new_value' => ['name' => $model->name, 'lang_code' => $model->lang_code],
            ]);

            Yii::$app->session->setFlash('success', T::t('Language updated successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes (soft delete) an existing Language model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        // Cannot delete default language
        if ($model->is_default) {
            Yii::$app->session->setFlash('error', T::t('Cannot delete the default language.'));
            return $this->redirect(['index']);
        }

        $model->softDelete();

        ActivityLog::log('admin.language.delete', [
            'entity_type' => 'Language',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name, 'lang_code' => $model->lang_code],
        ]);

        Yii::$app->session->setFlash('success', T::t('Language deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggles language enabled status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleEnabled($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);

        // Cannot disable default language
        if ($model->is_default && $model->enabled) {
            return [
                'success' => false,
                'message' => T::t('Cannot disable the default language.'),
            ];
        }

        $oldEnabled = $model->enabled;
        $model->enabled = $model->enabled ? 0 : 1;
        $model->save(false);

        ActivityLog::log('admin.language.toggle-enabled', [
            'entity_type' => 'Language',
            'entity_id' => $model->id,
            'old_value' => ['enabled' => $oldEnabled],
            'new_value' => ['enabled' => $model->enabled],
        ]);

        return [
            'success' => true,
            'message' => $model->enabled ? T::t('Language enabled.') : T::t('Language disabled.'),
            'newStatus' => $model->enabled,
        ];
    }

    /**
     * Sets a language as default.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionSetDefault($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);

        if ($model->is_default) {
            return [
                'success' => false,
                'message' => T::t('This language is already the default.'),
            ];
        }

        // Must be enabled to be default
        if (!$model->enabled) {
            return [
                'success' => false,
                'message' => T::t('Enable the language first before setting it as default.'),
            ];
        }

        $model->setAsDefault();

        ActivityLog::log('admin.language.set-default', [
            'entity_type' => 'Language',
            'entity_id' => $model->id,
            'new_value' => ['lang_code' => $model->lang_code],
        ]);

        return [
            'success' => true,
            'message' => T::t('Default language changed.'),
        ];
    }

    /**
     * Finds the Language model based on its primary key value.
     *
     * @param int $id
     * @return Language
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Language::findOne(['id' => $id, 'deleted_at' => null])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested language does not exist.'));
    }
}
