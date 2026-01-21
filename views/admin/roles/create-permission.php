<?php

/**
 * Create Permission View
 *
 * @var yii\web\View $this
 * @var string|null $name
 * @var string|null $description
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Permission');

echo Html::beginTag('div', ['class' => 'admin-roles-create-permission']);

    // Back button
    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Roles'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    // Form card
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-key me-2']) . T::t('Create New Permission'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo Html::beginForm(['create-permission'], 'post', ['class' => 'row g-3']);

                // Name
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo Html::label(T::t('Permission Name'), 'name', ['class' => 'form-label']);
                    echo Html::textInput('name', $name ?? '', [
                        'class' => 'form-control',
                        'id' => 'name',
                        'required' => true,
                        'placeholder' => T::t('Enter permission name (e.g., manageArticles)'),
                        'pattern' => '[a-zA-Z][a-zA-Z0-9_]*',
                    ]);
                    echo Html::tag('div', T::t('Use camelCase (e.g., manageUsers, viewReports).'), ['class' => 'form-text']);
                echo Html::endTag('div');

                // Description
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo Html::label(T::t('Description'), 'description', ['class' => 'form-label']);
                    echo Html::textInput('description', $description ?? '', [
                        'class' => 'form-control',
                        'id' => 'description',
                        'placeholder' => T::t('Brief description of what this permission allows'),
                    ]);
                echo Html::endTag('div');

                // Buttons
                echo Html::beginTag('div', ['class' => 'col-12 mt-4']);
                    echo Html::submitButton(
                        Html::tag('i', '', ['class' => 'fas fa-save me-2']) . T::t('Create Permission'),
                        ['class' => 'btn btn-primary']
                    );
                    echo ' ';
                    echo Html::a(T::t('Cancel'), ['index'], ['class' => 'btn btn-secondary']);
                echo Html::endTag('div');

            echo Html::endForm();

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
