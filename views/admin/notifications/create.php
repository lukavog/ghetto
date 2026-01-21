<?php

/**
 * Send Notification
 *
 * @var yii\web\View $this
 * @var array $users
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\models\Notification;

$this->title = T::t('Send Notification');

echo Html::beginTag('div', ['class' => 'admin-notifications-create']);

    // Header
    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Notifications'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-8']);
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-paper-plane me-2']) . T::t('Send Notification'), ['class' => 'mb-0']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo Html::beginForm(['create'], 'post');

                        // Send to all checkbox
                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::beginTag('div', ['class' => 'form-check']);
                                echo Html::checkbox('send_to_all', false, [
                                    'class' => 'form-check-input',
                                    'id' => 'send_to_all',
                                ]);
                                echo Html::tag('label', T::t('Send to all users'), ['class' => 'form-check-label', 'for' => 'send_to_all']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // User selection
                        echo Html::beginTag('div', ['class' => 'mb-3', 'id' => 'user-selection']);
                            echo Html::tag('label', T::t('Select Users'), ['class' => 'form-label']);
                            $userOptions = [];
                            foreach ($users as $user) {
                                $userOptions[$user['id']] = $user['username'] . ' (' . $user['email'] . ')';
                            }
                            echo Html::listBox('user_ids', [], $userOptions, [
                                'class' => 'form-select',
                                'multiple' => true,
                                'size' => 6,
                            ]);
                            echo Html::tag('small', T::t('Hold Ctrl/Cmd to select multiple users.'), ['class' => 'form-text text-muted']);
                        echo Html::endTag('div');

                        // Notification type
                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::tag('label', T::t('Type'), ['class' => 'form-label', 'for' => 'type']);
                            echo Html::dropDownList('type', Notification::TYPE_INFO, Notification::getTypeOptions(), [
                                'class' => 'form-select',
                                'id' => 'type',
                            ]);
                        echo Html::endTag('div');

                        // Title
                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::tag('label', T::t('Title'), ['class' => 'form-label', 'for' => 'title']);
                            echo Html::textInput('title', '', [
                                'class' => 'form-control',
                                'id' => 'title',
                                'required' => true,
                                'maxlength' => 255,
                            ]);
                        echo Html::endTag('div');

                        // Message
                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::tag('label', T::t('Message (optional)'), ['class' => 'form-label', 'for' => 'message']);
                            echo Html::textarea('message', '', [
                                'class' => 'form-control',
                                'id' => 'message',
                                'rows' => 4,
                            ]);
                        echo Html::endTag('div');

                        // Submit
                        echo Html::submitButton(
                            Html::tag('i', '', ['class' => 'fas fa-paper-plane me-2']) . T::t('Send Notification'),
                            ['class' => 'btn btn-primary']
                        );

                    echo Html::endForm();

                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript to toggle user selection
$js = <<<JS
document.getElementById('send_to_all').addEventListener('change', function() {
    document.getElementById('user-selection').style.display = this.checked ? 'none' : 'block';
});
JS;
$this->registerJs($js);
