<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\Translation;
use app\models\Language;
use app\models\search\TranslationSearch;
use app\models\ActivityLog;
use app\models\Content;
use app\models\ContentEvent;
use app\models\Organization;
use yii\helpers\ArrayHelper;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * TranslationsController implements CRUD for Translation model.
 */
class TranslationsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageTranslations')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage translations.'));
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
                    'auto-translate' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Translation models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new TranslationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Get languages for filter dropdowns
        $languages = Language::getEnabledList();

        // Get methods for filter
        $methods = [
            Translation::METHOD_MANUAL => T::t('Manual'),
            Translation::METHOD_GOOGLE => T::t('Google'),
            Translation::METHOD_OPENAI => T::t('OpenAI'),
            Translation::METHOD_ANTHROPIC => T::t('Anthropic'),
            Translation::METHOD_DEEPL => T::t('DeepL'),
        ];

        // Get targets for filter
        $targets = [
            Translation::TARGET_UI => T::t('UI'),
            Translation::TARGET_CONTENT => T::t('Content'),
            Translation::TARGET_ITEM => T::t('Item'),
        ];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'languages' => $languages,
            'methods' => $methods,
            'targets' => $targets,
        ]);
    }

    /**
     * Creates a new Translation model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Translation();

        // Get languages for dropdowns
        $languages = Language::getEnabledList();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.translation.create', [
                'entity_type' => 'Translation',
                'entity_id' => $model->id,
                'new_value' => [
                    'original' => mb_substr($model->original_value, 0, 50),
                    'target_lang' => $model->target_lang_code,
                ],
            ]);

            Yii::$app->session->setFlash('success', T::t('Translation created successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
            'languages' => $languages,
        ]);
    }

    /**
     * Updates an existing Translation model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldTranslation = $model->translated_value;

        // Get languages for dropdowns
        $languages = Language::getEnabledList();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.translation.update', [
                'entity_type' => 'Translation',
                'entity_id' => $model->id,
                'old_value' => ['translated_value' => mb_substr($oldTranslation, 0, 50)],
                'new_value' => ['translated_value' => mb_substr($model->translated_value, 0, 50)],
            ]);

            Yii::$app->session->setFlash('success', T::t('Translation updated successfully.'));
            return $this->redirect(['index']);
        }

        // Pre-load entities for current target type
        $entities = [];
        if ($model->target && $model->target !== Translation::TARGET_UI) {
            $response = $this->actionGetEntities($model->target);
            if (isset($response['entities'])) {
                $entities = $response['entities'];
            }
        }

        return $this->render('update', [
            'model' => $model,
            'languages' => $languages,
            'entities' => $entities,
        ]);
    }

    /**
     * Deletes (soft delete) an existing Translation model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->softDelete();

        ActivityLog::log('admin.translation.delete', [
            'entity_type' => 'Translation',
            'entity_id' => $model->id,
            'old_value' => [
                'original' => mb_substr($model->original_value, 0, 50),
                'target_lang' => $model->target_lang_code,
            ],
        ]);

        Yii::$app->session->setFlash('success', T::t('Translation deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Get entities for target type dropdown (AJAX).
     *
     * @param string $type Target type (content, event, organization)
     * @return Response
     */
    public function actionGetEntities($type)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $entities = [];

        switch ($type) {
            case Translation::TARGET_CONTENT:
                $entities = ArrayHelper::map(
                    Content::find()
                        ->select(['id', 'title'])
                        ->where(['deleted_at' => null])
                        ->orderBy(['title' => SORT_ASC])
                        ->asArray()
                        ->all(),
                    'id',
                    'title'
                );
                break;

            case Translation::TARGET_EVENT:
                $entities = ArrayHelper::map(
                    ContentEvent::find()
                        ->alias('e')
                        ->select(['e.id', 'c.title'])
                        ->joinWith(['content c'], false)
                        ->where(['c.deleted_at' => null])
                        ->orderBy(['c.title' => SORT_ASC])
                        ->asArray()
                        ->all(),
                    'id',
                    'title'
                );
                break;

            case Translation::TARGET_ORGANIZATION:
                $entities = ArrayHelper::map(
                    Organization::find()
                        ->select(['id', 'name'])
                        ->where(['deleted_at' => null])
                        ->orderBy(['name' => SORT_ASC])
                        ->asArray()
                        ->all(),
                    'id',
                    'name'
                );
                break;
        }

        return [
            'success' => true,
            'entities' => $entities,
        ];
    }

    /**
     * Auto-translate a translation using the default provider (AJAX).
     *
     * @param int $id Translation ID
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionAutoTranslate($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);
        $oldValue = $model->translated_value;

        // Use T helper's autoTranslate with default provider from config
        $result = T::autoTranslate(
            $model->original_value,
            $model->target_lang_code,
            $model->target,
            $model->target_id,
            $model->column,
            $model->original_lang_code
        );

        if ($result !== false) {
            // Reload to get the updated model (autoTranslate saves to DB)
            $model->refresh();

            ActivityLog::log('admin.translation.auto-translate', [
                'entity_type' => 'Translation',
                'entity_id' => $model->id,
                'old_value' => ['translated_value' => mb_substr($oldValue, 0, 50)],
                'new_value' => [
                    'translated_value' => mb_substr($model->translated_value, 0, 50),
                    'method' => $model->method,
                ],
            ]);

            return [
                'success' => true,
                'message' => T::t('Translation completed successfully.'),
                'translated_value' => $model->translated_value,
                'method' => $model->method,
                'methodLabel' => $model->getMethodLabel(),
            ];
        }

        return [
            'success' => false,
            'message' => T::t('Auto-translation failed. Please try again or translate manually.'),
        ];
    }

    /**
     * Finds the Translation model based on its primary key value.
     *
     * @param int $id
     * @return Translation
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Translation::findOne(['id' => $id, 'deleted_at' => null])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested translation does not exist.'));
    }
}
