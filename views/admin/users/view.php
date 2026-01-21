<?php

/**
 * View User
 *
 * @var yii\web\View $this
 * @var app\models\User $model
 * @var array $roles
 * @var array $recentActivity
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\LoginSecurityHelper;
use app\helpers\AttachmentHelper;
use app\models\User;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

// Get lockout status
$lockoutStatus = LoginSecurityHelper::getLockoutStatus($model->username);

$this->title = T::t('User') . ': ' . $model->username;

echo Html::beginTag('div', ['class' => 'admin-users-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Users'),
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
                'visible' => $model->id != Yii::$app->user->id,
                'options' => [
                    'data-confirm' => T::t('Are you sure you want to delete this user?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row g-4']);

        // User Details Card
        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo AdminCard::widget([
                'title' => T::t('User Details'),
                'icon' => 'fas fa-user',
                'options' => ['class' => 'card h-100'],
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-bordered mb-0'],
                    'attributes' => [
                        'id',
                        'username',
                        'email:email',
                        [
                            'label' => T::t('Roles'),
                            'value' => !empty($roles) ? implode(', ', $roles) : Html::tag('em', T::t('No roles assigned'), ['class' => 'text-muted']),
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'status',
                            'value' => function ($model) {
                                $class = match ($model->status) {
                                    User::STATUS_ACTIVE => 'success',
                                    User::STATUS_INACTIVE => 'warning',
                                    User::STATUS_DELETED => 'danger',
                                    default => 'secondary',
                                };
                                return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                            },
                            'format' => 'raw',
                        ],
                        'created_at:datetime',
                        'updated_at:datetime',
                        [
                            'attribute' => 'last_login_at',
                            'value' => $model->last_login_at ? Yii::$app->formatter->asDatetime($model->last_login_at) : Html::tag('em', T::t('Never'), ['class' => 'text-muted']),
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'last_login_ip',
                            'value' => $model->last_login_ip ?: Html::tag('em', '-', ['class' => 'text-muted']),
                            'format' => 'raw',
                        ],
                    ],
                ]),
            ]);
        echo Html::endTag('div');

        // Login Security Card
        if (LoginSecurityHelper::isEnabled()) {
            $securityContent = '';

            if ($lockoutStatus['is_locked']) {
                $securityContent .= Html::beginTag('div', ['class' => 'alert alert-danger']);
                $securityContent .= Html::tag('i', '', ['class' => 'fas fa-lock me-2']);
                $securityContent .= Html::tag('strong', T::t('Account Locked'));
                $securityContent .= Html::tag('p', strtr(T::t('This account is locked for {time} due to too many failed login attempts.'), [
                    '{time}' => $lockoutStatus['remaining_formatted'],
                ]), ['class' => 'mb-2 mt-2']);
                $securityContent .= Html::a(
                    Html::tag('i', '', ['class' => 'fas fa-unlock me-2']) . T::t('Clear Lockout'),
                    ['clear-lockout', 'id' => $model->id],
                    ['class' => 'btn btn-warning btn-sm', 'data-method' => 'post']
                );
                $securityContent .= Html::endTag('div');
            } elseif ($lockoutStatus['attempts'] > 0) {
                $securityContent .= Html::beginTag('div', ['class' => 'alert alert-warning']);
                $securityContent .= Html::tag('i', '', ['class' => 'fas fa-exclamation-triangle me-2']);
                $securityContent .= strtr(T::t('{attempts} of {max} failed login attempts'), [
                    '{attempts}' => $lockoutStatus['attempts'],
                    '{max}' => $lockoutStatus['max_attempts'],
                ]);
                $securityContent .= Html::beginTag('div', ['class' => 'mt-2']);
                $securityContent .= Html::a(
                    Html::tag('i', '', ['class' => 'fas fa-eraser me-2']) . T::t('Clear Attempts'),
                    ['clear-lockout', 'id' => $model->id],
                    ['class' => 'btn btn-outline-secondary btn-sm', 'data-method' => 'post']
                );
                $securityContent .= Html::endTag('div');
                $securityContent .= Html::endTag('div');
            } else {
                $securityContent .= Html::beginTag('div', ['class' => 'alert alert-success mb-0']);
                $securityContent .= Html::tag('i', '', ['class' => 'fas fa-check-circle me-2']);
                $securityContent .= T::t('No failed login attempts.');
                $securityContent .= Html::endTag('div');
            }

            $securityContent .= Html::beginTag('dl', ['class' => 'row mb-0 mt-3']);
            $securityContent .= Html::tag('dt', T::t('Max Login Attempts'), ['class' => 'col-sm-6']);
            $securityContent .= Html::tag('dd', $lockoutStatus['max_attempts'], ['class' => 'col-sm-6']);
            $securityContent .= Html::tag('dt', T::t('Lockout Duration'), ['class' => 'col-sm-6']);
            $securityContent .= Html::tag('dd', $lockoutStatus['lockout_minutes'] . ' ' . T::t('minutes'), ['class' => 'col-sm-6']);
            $securityContent .= Html::endTag('dl');

            echo Html::beginTag('div', ['class' => 'col-lg-6']);
                echo AdminCard::widget([
                    'title' => T::t('Login Security'),
                    'icon' => 'fas fa-shield-alt',
                    'options' => ['class' => 'card h-100'],
                    'content' => $securityContent,
                ]);
            echo Html::endTag('div');
        }

        // Recent Activity Card
        $activityContent = '';
        if (!empty($recentActivity)) {
            $activityContent .= Html::beginTag('div', ['class' => 'table-responsive']);
            $activityContent .= Html::beginTag('table', ['class' => 'table table-sm mb-0']);
            $activityContent .= Html::beginTag('thead');
            $activityContent .= Html::beginTag('tr');
            $activityContent .= Html::tag('th', T::t('Time'));
            $activityContent .= Html::tag('th', T::t('Action'));
            $activityContent .= Html::tag('th', T::t('IP'));
            $activityContent .= Html::endTag('tr');
            $activityContent .= Html::endTag('thead');
            $activityContent .= Html::beginTag('tbody');
            foreach ($recentActivity as $log) {
                $activityContent .= Html::beginTag('tr');
                $activityContent .= Html::tag('td', Yii::$app->formatter->asRelativeTime($log->created_at), ['class' => 'text-nowrap']);
                $activityContent .= Html::tag('td', Html::tag('code', $log->action));
                $activityContent .= Html::tag('td', $log->ip_address ?: '-');
                $activityContent .= Html::endTag('tr');
            }
            $activityContent .= Html::endTag('tbody');
            $activityContent .= Html::endTag('table');
            $activityContent .= Html::endTag('div');
        } else {
            $activityContent .= Html::beginTag('div', ['class' => 'text-center text-muted py-4']);
            $activityContent .= Html::tag('i', '', ['class' => 'fas fa-inbox fa-2x mb-2']);
            $activityContent .= Html::tag('p', T::t('No activity recorded.'), ['class' => 'mb-0']);
            $activityContent .= Html::endTag('div');
        }

        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo AdminCard::widget([
                'title' => T::t('Recent Activity'),
                'icon' => 'fas fa-history',
                'options' => ['class' => 'card h-100'],
                'content' => $activityContent,
            ]);
        echo Html::endTag('div');

        // Attachments Card
        $attachments = AttachmentHelper::getAttachments('User', $model->id);
        if (!empty($attachments)) {
            $attachmentContent = Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
            foreach ($attachments as $attachment) {
                $icon = $attachment->getIconClass();
                $attachmentContent .= Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center']);
                    $attachmentContent .= Html::beginTag('div');
                        $attachmentContent .= Html::tag('i', '', ['class' => $icon . ' me-2']);
                        $attachmentContent .= Html::encode($attachment->getDisplayName());
                    $attachmentContent .= Html::endTag('div');
                    $attachmentContent .= Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-download']),
                        $attachment->getUrl(),
                        ['class' => 'btn btn-sm btn-outline-primary', 'target' => '_blank']
                    );
                $attachmentContent .= Html::endTag('li');
            }
            $attachmentContent .= Html::endTag('ul');

            echo Html::beginTag('div', ['class' => 'col-lg-6']);
                echo AdminCard::widget([
                    'title' => T::t('Attachments') . ' (' . count($attachments) . ')',
                    'icon' => 'fas fa-paperclip',
                    'options' => ['class' => 'card h-100'],
                    'content' => $attachmentContent,
                    'bodyOptions' => ['class' => 'card-body p-0'],
                ]);
            echo Html::endTag('div');
        }

    echo Html::endTag('div');

echo Html::endTag('div');
