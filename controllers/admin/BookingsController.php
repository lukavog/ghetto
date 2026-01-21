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
use app\models\Booking;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\BookingHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * BookingsController implements CRUD for Booking model.
 */
class BookingsController extends Controller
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
                            if (!RbacHelper::checkAccess('viewBookings')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to view bookings.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'confirm' => ['post'],
                    'cancel' => ['post'],
                    'check-in' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Booking models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Booking::find()->orderBy(['date' => SORT_DESC, 'start_time' => SORT_ASC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalBookings = Booking::find()->count();
        $todayBookings = Booking::find()
            ->where(['date' => date('Y-m-d')])
            ->count();
        $pendingBookings = Booking::find()->where(['status' => Booking::STATUS_PENDING])->count();
        $confirmedBookings = Booking::find()->where(['status' => Booking::STATUS_CONFIRMED])->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalBookings' => $totalBookings,
            'todayBookings' => $todayBookings,
            'pendingBookings' => $pendingBookings,
            'confirmedBookings' => $confirmedBookings,
        ]);
    }

    /**
     * Displays a single Booking model.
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
     * Confirm booking.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionConfirm($id)
    {
        if (!RbacHelper::checkAccess('confirmBooking')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to confirm bookings.'));
        }

        $model = $this->findModel($id);
        $model->status = Booking::STATUS_CONFIRMED;
        $model->confirmed_at = time();

        if ($model->save(false)) {
            ActivityLog::log('admin.booking.confirm', [
                'entity_type' => 'Booking',
                'entity_id' => $model->id,
            ]);
            FlashHelper::success(T::t('Booking confirmed.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Cancel booking.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionCancel($id)
    {
        if (!RbacHelper::checkAccess('cancelBooking')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to cancel bookings.'));
        }

        $model = $this->findModel($id);
        $reason = Yii::$app->request->post('reason', 'Canceled by admin');

        if (BookingHelper::cancel($id, $reason)) {
            ActivityLog::log('admin.booking.cancel', [
                'entity_type' => 'Booking',
                'entity_id' => $model->id,
                'new_value' => ['reason' => $reason],
            ]);
            FlashHelper::success(T::t('Booking canceled.'));
        } else {
            FlashHelper::error(T::t('Failed to cancel booking.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Check-in attendee.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionCheckIn($id)
    {
        if (!RbacHelper::checkAccess('checkInBooking')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to check in bookings.'));
        }

        $model = $this->findModel($id);

        if (BookingHelper::checkIn($model->check_in_token)) {
            ActivityLog::log('admin.booking.check-in', [
                'entity_type' => 'Booking',
                'entity_id' => $model->id,
            ]);
            FlashHelper::success(T::t('Check-in successful.'));
        } else {
            FlashHelper::error(T::t('Failed to check in.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Finds the Booking model based on its primary key value.
     *
     * @param int $id
     * @return Booking
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Booking::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested booking does not exist.'));
    }
}
