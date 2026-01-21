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
use app\models\EventSeatLayout;
use app\models\EventSeatCategory;
use app\models\EventSeat;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\EventHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * SeatLayoutsController implements CRUD for Event Seat Layouts.
 */
class SeatLayoutsController extends Controller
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

                            if (!EventHelper::isEnabled()) {
                                throw new ForbiddenHttpException(T::t('Events feature is not enabled.'));
                            }

                            if (!RbacHelper::checkAccess('manageEvents')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage seat layouts.'));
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
                    'save-seats' => ['post'],
                    'save-categories' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all seat layouts
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = EventSeatLayout::find()
            ->where(['!=', 'status', EventSeatLayout::STATUS_DELETED])
            ->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $stats = [
            'total' => EventSeatLayout::find()->where(['!=', 'status', EventSeatLayout::STATUS_DELETED])->count(),
            'templates' => EventSeatLayout::find()->where(['is_template' => 1, 'status' => EventSeatLayout::STATUS_ACTIVE])->count(),
            'total_seats' => EventSeat::find()->where(['is_blocked' => false, 'status' => EventSeat::STATUS_ACTIVE])->count(),
        ];

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'stats' => $stats,
        ]);
    }

    /**
     * Displays a single layout
     *
     * @param int $id
     * @return string
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        // Get seat statistics
        $totalSeats = EventSeat::find()->where(['layout_id' => $id])->count();
        $blockedSeats = EventSeat::find()->where(['layout_id' => $id, 'is_blocked' => true])->count();
        $accessibleSeats = EventSeat::find()->where(['layout_id' => $id, 'is_accessible' => true])->count();
        $uncategorizedSeats = EventSeat::find()->where(['layout_id' => $id, 'category_id' => null, 'is_blocked' => false])->count();

        $seatStats = [
            'total' => $totalSeats,
            'available' => EventSeat::find()->where(['layout_id' => $id, 'is_blocked' => false, 'status' => EventSeat::STATUS_ACTIVE])->count(),
            'blocked' => $blockedSeats,
            'accessible' => $accessibleSeats,
            'uncategorized' => $uncategorizedSeats,
        ];

        // Category stats
        $categoryStats = [];
        foreach ($model->categories as $category) {
            $categoryStats[] = [
                'name' => $category->name,
                'color' => $category->color,
                'count' => $category->getSeatCount(),
            ];
        }

        return $this->render('view', [
            'model' => $model,
            'seatStats' => $seatStats,
            'categoryStats' => $categoryStats,
        ]);
    }

    /**
     * Creates a new layout
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new EventSeatLayout();
        $model->created_by = Yii::$app->user->id;
        $model->is_template = true;

        if ($model->load(Yii::$app->request->post())) {
            // Handle layout data from form
            $layoutData = [];

            if ($model->layout_type === EventSeatLayout::TYPE_GRID) {
                $layoutData = [
                    'rows' => $model->rows,
                    'seatsPerRow' => $model->columns,
                    'rowLabelType' => Yii::$app->request->post('row_label_type', EventSeatLayout::ROW_LABEL_LETTERS),
                    'rowLabelPrefix' => Yii::$app->request->post('row_label_prefix', ''),
                    'rowLabelStart' => (int) Yii::$app->request->post('row_label_start', 1),
                    'seatLabelFormat' => Yii::$app->request->post('seat_label_format', EventSeatLayout::SEAT_FORMAT_CONCAT),
                    'seatLabelTemplate' => Yii::$app->request->post('seat_label_template', '{row}{seat}'),
                    'seatNumberStart' => (int) Yii::$app->request->post('seat_number_start', 1),
                ];
            } elseif ($model->layout_type === EventSeatLayout::TYPE_TABLES) {
                $layoutData = [
                    'tables' => Yii::$app->request->post('tables', 10),
                    'seatsPerTable' => Yii::$app->request->post('seats_per_table', 8),
                ];
            }

            $model->setLayoutDataArray($layoutData);

            if ($model->save()) {
                // Generate seats based on template
                $this->generateSeatsForLayout($model);

                // Create default categories
                EventSeatCategory::createDefaultCategories($model->id);

                ActivityLog::log('admin.seat-layout.create', [
                    'entity_type' => 'EventSeatLayout',
                    'entity_id' => $model->id,
                    'new_value' => [
                        'name' => $model->name,
                        'type' => $model->layout_type,
                        'total_seats' => $model->total_seats,
                    ],
                ]);

                FlashHelper::success(T::t('Seat layout created successfully. You can now customize the seats.'));
                return $this->redirect(['update', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing layout
     *
     * @param int $id
     * @return string|Response
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.seat-layout.update', [
                'entity_type' => 'EventSeatLayout',
                'entity_id' => $model->id,
            ]);

            FlashHelper::success(T::t('Seat layout updated.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        // Get seats for the editor
        $seats = [];
        foreach ($model->seats as $seat) {
            $seats[] = $seat->toSeatArray();
        }

        // Get categories
        $categories = [];
        foreach ($model->categories as $category) {
            $categories[] = [
                'id' => $category->id,
                'name' => $category->name,
                'color' => $category->color,
            ];
        }

        return $this->render('update', [
            'model' => $model,
            'seats' => $seats,
            'categories' => $categories,
        ]);
    }

    /**
     * Deletes a layout (soft delete)
     *
     * @param int $id
     * @return Response
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = EventSeatLayout::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.seat-layout.delete', [
            'entity_type' => 'EventSeatLayout',
            'entity_id' => $model->id,
        ]);

        FlashHelper::success(T::t('Seat layout deleted.'));
        return $this->redirect(['index']);
    }

    /**
     * Save seat changes (AJAX)
     *
     * @param int $id Layout ID
     * @return array
     */
    public function actionSaveSeats($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);
        $seatsData = Yii::$app->request->post('seats', []);

        if (is_string($seatsData)) {
            $seatsData = Json::decode($seatsData);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            foreach ($seatsData as $seatData) {
                $seat = EventSeat::findOne([
                    'layout_id' => $id,
                    'label' => $seatData['label']
                ]);

                if ($seat) {
                    $seat->is_blocked = $seatData['is_blocked'] ?? false;
                    $seat->category_id = !empty($seatData['category_id']) ? $seatData['category_id'] : null;
                    $seat->is_accessible = $seatData['is_accessible'] ?? false;
                    $seat->save(false);
                }
            }

            // Update total seat count
            $model->total_seats = EventSeat::find()
                ->where(['layout_id' => $id, 'is_blocked' => false, 'status' => EventSeat::STATUS_ACTIVE])
                ->count();
            $model->save(false);

            $transaction->commit();

            return [
                'success' => true,
                'message' => T::t('Seats saved successfully.'),
                'total_seats' => $model->total_seats,
            ];
        } catch (\Exception $e) {
            $transaction->rollBack();
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Save category changes (AJAX)
     *
     * @param int $id Layout ID
     * @return array
     */
    public function actionSaveCategories($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);

        // Parse JSON body manually (Yii2 doesn't auto-parse without JsonParser config)
        $rawBody = Yii::$app->request->getRawBody();
        $params = Json::decode($rawBody);
        $categoriesData = $params['categories'] ?? [];

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Collect IDs of categories being kept/updated
            $submittedIds = [];
            foreach ($categoriesData as $catData) {
                if (!empty($catData['id'])) {
                    $submittedIds[] = $catData['id'];
                }
            }

            // Delete categories not in submitted list (set their seats to null category)
            $existingCategories = EventSeatCategory::find()
                ->where(['layout_id' => $id])
                ->andWhere(['!=', 'status', EventSeatCategory::STATUS_DELETED])
                ->all();

            foreach ($existingCategories as $existing) {
                if (!in_array($existing->id, $submittedIds)) {
                    // Unassign seats from this category
                    EventSeat::updateAll(['category_id' => null], ['category_id' => $existing->id]);
                    // Soft delete the category
                    $existing->status = EventSeatCategory::STATUS_DELETED;
                    $existing->save(false);
                }
            }

            // Update/create categories
            foreach ($categoriesData as $catData) {
                if (!empty($catData['id'])) {
                    // Update existing
                    $category = EventSeatCategory::findOne($catData['id']);
                    if ($category && $category->layout_id == $id) {
                        $category->name = $catData['name'];
                        $category->color = $catData['color'];
                        $category->save(false);
                    }
                } else {
                    // Create new
                    $category = new EventSeatCategory();
                    $category->layout_id = $id;
                    $category->name = $catData['name'];
                    $category->color = $catData['color'];
                    $category->sort_order = EventSeatCategory::find()->where(['layout_id' => $id])->max('sort_order') + 1;
                    $category->save(false);
                }
            }

            $transaction->commit();

            // Return updated categories
            $categories = [];
            foreach ($model->getCategories()->all() as $cat) {
                $categories[] = [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'color' => $cat->color,
                ];
            }

            return [
                'success' => true,
                'message' => T::t('Categories saved successfully.'),
                'categories' => $categories,
            ];
        } catch (\Exception $e) {
            $transaction->rollBack();
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Regenerate seats for a layout
     *
     * @param int $id Layout ID
     * @return Response
     */
    public function actionRegenerateSeats($id)
    {
        $model = $this->findModel($id);

        // Delete existing seats
        EventSeat::deleteAll(['layout_id' => $id]);

        // Regenerate
        $this->generateSeatsForLayout($model);

        FlashHelper::success(T::t('Seats regenerated successfully. All seat assignments have been cleared.'));
        return $this->redirect(['update', 'id' => $id]);
    }

    /**
     * Generate seats for a layout from its template configuration
     *
     * @param EventSeatLayout $model
     */
    protected function generateSeatsForLayout($model)
    {
        $seatsData = $model->generateSeats();
        $model->total_seats = EventSeat::bulkCreate($model->id, $seatsData);
        $model->save(false);
    }

    /**
     * Finds the EventSeatLayout model
     *
     * @param int $id
     * @return EventSeatLayout
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = EventSeatLayout::findOne($id);

        if ($model === null || $model->status === EventSeatLayout::STATUS_DELETED) {
            throw new NotFoundHttpException(T::t('Seat layout not found.'));
        }

        return $model;
    }
}
