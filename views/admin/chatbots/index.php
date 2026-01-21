<?php

/**
 * Admin chatbots index view
 *
 * @var \yii\web\View $this
 * @var \yii\data\ActiveDataProvider $dataProvider
 * @var int|null $statusFilter
 * @var string|null $providerFilter
 */

use yii\helpers\Html;
use yii\grid\GridView;
use app\models\ChatBot;
use app\helpers\T;
use app\helpers\RbacHelper;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('ChatBots');
$this->params['breadcrumbs'][] = ['label' => T::t('Admin'), 'url' => ['/admin']];
$this->params['breadcrumbs'][] = $this->title;

// Build actions array
$headerActions = [];
if (RbacHelper::checkAccess('viewChatBotAnalytics')) {
    $headerActions[] = ['label' => 'Analytics', 'url' => ['analytics'], 'icon' => 'fas fa-chart-line', 'class' => 'btn-outline-primary'];
}

echo Html::beginTag('div', ['class' => 'chatbots-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage AI chatbots for your application.',
        'createUrl' => ['create'],
        'createLabel' => 'Create ChatBot',
        'actions' => $headerActions,
    ]);

    // Filters
    echo Html::beginTag('div', ['class' => 'card mb-4']);
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo Html::beginForm(['index'], 'get', ['class' => 'row g-3']);
                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::label(T::t('Status'), 'status', ['class' => 'form-label']);
                    echo Html::dropDownList('status', $statusFilter, [
                        '' => T::t('All Statuses'),
                        ChatBot::STATUS_ACTIVE => T::t('Active'),
                        ChatBot::STATUS_INACTIVE => T::t('Inactive'),
                    ], ['class' => 'form-select']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::label(T::t('Provider'), 'provider', ['class' => 'form-label']);
                    echo Html::dropDownList('provider', $providerFilter, [
                        '' => T::t('All Providers'),
                    ] + ChatBot::getProviderOptions(), ['class' => 'form-select']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-md-4 d-flex align-items-end']);
                    echo Html::submitButton(T::t('Filter'), ['class' => 'btn btn-secondary me-2']);
                    echo Html::a(T::t('Reset'), ['index'], ['class' => 'btn btn-outline-secondary']);
                echo Html::endTag('div');
            echo Html::endForm();
        echo Html::endTag('div');
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body p-0']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover mb-0'],
                'layout' => "{items}\n{pager}",
                'columns' => [
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', Html::encode($model->name)) .
                                Html::tag('br') .
                                Html::tag('small', Html::encode($model->title), ['class' => 'text-muted']);
                        },
                    ],
                    [
                        'attribute' => 'display_type',
                        'value' => function ($model) {
                            return $model->getDisplayTypeLabel();
                        },
                    ],
                    [
                        'attribute' => 'provider',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $badge = $model->provider === 'openai' ? 'bg-success' : 'bg-primary';
                            return Html::tag('span', $model->getProviderLabel(), ['class' => 'badge ' . $badge]);
                        },
                    ],
                    [
                        'label' => T::t('URL Patterns'),
                        'format' => 'raw',
                        'value' => function ($model) {
                            $patterns = $model->getUrlPatternsArray();
                            if (empty($patterns)) {
                                return Html::tag('span', T::t('Default (all pages)'), ['class' => 'text-muted']);
                            }
                            $html = '';
                            foreach (array_slice($patterns, 0, 2) as $pattern) {
                                $html .= Html::tag('code', Html::encode($pattern), ['class' => 'me-1']);
                            }
                            if (count($patterns) > 2) {
                                $html .= Html::tag('span', '+' . (count($patterns) - 2) . ' more', ['class' => 'text-muted']);
                            }
                            return $html;
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('span', $model->getStatusLabel(), [
                                'class' => 'badge ' . $model->getStatusBadgeClass(),
                            ]);
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-status', 'id' => $model->id],
                                    $model->status == ChatBot::STATUS_ACTIVE
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this chatbot?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
