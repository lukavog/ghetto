<?php

/**
 * Update Role View
 *
 * @var yii\web\View $this
 * @var yii\rbac\Role $role
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Role') . ': ' . $role->name;

echo Html::beginTag('div', ['class' => 'admin-roles-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Roles'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'name' => $role->name],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    // Form card
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-user-shield me-2']) . T::t('Edit Role'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo Html::beginForm(['update', 'name' => $role->name], 'post', ['class' => 'row g-3']);

                // Name (read-only)
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo Html::label(T::t('Role Name'), 'name', ['class' => 'form-label']);
                    echo Html::textInput('name', $role->name, [
                        'class' => 'form-control',
                        'id' => 'name',
                        'readonly' => true,
                        'disabled' => true,
                    ]);
                    echo Html::tag('div', T::t('Role name cannot be changed.'), ['class' => 'form-text']);
                echo Html::endTag('div');

                // Description
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo Html::label(T::t('Description'), 'description', ['class' => 'form-label']);
                    echo Html::textInput('description', $role->description, [
                        'class' => 'form-control',
                        'id' => 'description',
                        'placeholder' => T::t('Brief description of this role'),
                    ]);
                echo Html::endTag('div');

                // Buttons
                echo Html::beginTag('div', ['class' => 'col-12 mt-4']);
                    echo Html::submitButton(
                        Html::tag('i', '', ['class' => 'fas fa-save me-2']) . T::t('Update Role'),
                        ['class' => 'btn btn-primary']
                    );
                    echo ' ';
                    echo Html::a(T::t('Cancel'), ['index'], ['class' => 'btn btn-secondary']);
                echo Html::endTag('div');

            echo Html::endForm();

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
