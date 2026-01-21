<?php

/**
 * View CRM Contact
 *
 * @var yii\web\View $this
 * @var app\models\CrmContact $model
 * @var yii\data\ActiveDataProvider $activitiesProvider
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\RbacHelper;
use app\models\CrmContact;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = $model->first_name . ' ' . $model->last_name;

echo Html::beginTag('div', ['class' => 'admin-crm-contacts-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Contacts'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure?'),
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Contact Details card
            echo AdminCard::widget([
                'title' => T::t('Contact Details'),
                'icon' => 'fas fa-user',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped'],
                    'attributes' => [
                        'id',
                        ['attribute' => 'first_name', 'value' => $model->first_name . ' ' . $model->last_name],
                        'email:email',
                        'phone',
                        'company',
                        'job_title',
                        ['attribute' => 'type', 'value' => $model->getTypeLabel()],
                        'lead_score',
                        'lifetime_value',
                        'created_at:datetime',
                    ],
                ]),
            ]);

            // Activity Timeline card
            echo AdminCard::widget([
                'title' => T::t('Activity Timeline'),
                'icon' => 'fas fa-history',
                'content' => GridView::widget([
                    'dataProvider' => $activitiesProvider,
                    'tableOptions' => ['class' => 'table table-sm'],
                    'layout' => '{items}',
                    'columns' => [
                        'type',
                        'subject',
                        'created_at:datetime',
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => 'Convert to Customer',
                        'url' => ['convert', 'id' => $model->id],
                        'icon' => 'fas fa-user-check',
                        'class' => 'btn-success',
                        'visible' => $model->type === CrmContact::TYPE_LEAD && RbacHelper::checkAccess('manageContacts'),
                        'options' => ['data-method' => 'post'],
                    ],
                ],
            ]);

            // Notes card
            echo AdminCard::widget([
                'title' => T::t('Notes'),
                'icon' => 'fas fa-sticky-note',
                'content' => $model->notes ?: Html::tag('span', T::t('No notes'), ['class' => 'text-muted']),
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
