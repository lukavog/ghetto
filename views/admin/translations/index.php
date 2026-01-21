<?php

/**
 * Translations Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\TranslationSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $languages
 * @var array $methods
 * @var array $targets
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Translations');

echo Html::beginTag('div', ['class' => 'admin-translations-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage database translations for your application.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Translation',
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover'],
                'rowOptions' => function ($model) {
                    return ['data-id' => $model->id];
                },
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    [
                        'attribute' => 'original_lang_code',
                        'label' => T::t('From'),
                        'filter' => $languages,
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->original_lang_code));
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'target_lang_code',
                        'label' => T::t('To'),
                        'filter' => $languages,
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->target_lang_code));
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'original_value',
                        'value' => function ($model) {
                            $text = mb_strlen($model->original_value) > 50
                                ? mb_substr($model->original_value, 0, 50) . '...'
                                : $model->original_value;
                            return Html::encode($text);
                        },
                    ],
                    [
                        'attribute' => 'translated_value',
                        'value' => function ($model) {
                            $text = mb_strlen($model->translated_value) > 50
                                ? mb_substr($model->translated_value, 0, 50) . '...'
                                : $model->translated_value;
                            return Html::tag('span', Html::encode($text), [
                                'class' => 'translated-value',
                                'data-id' => $model->id,
                            ]);
                        },
                        'format' => 'raw',
                    ],
                    [
                        'attribute' => 'method',
                        'filter' => $methods,
                        'value' => function ($model) use ($methods) {
                            $label = $methods[$model->method] ?? $model->method;
                            $class = match ($model->method) {
                                'manual' => 'primary',
                                'google' => 'info',
                                'openai' => 'success',
                                'anthropic' => 'warning',
                                'deepl' => 'secondary',
                                default => 'secondary',
                            };
                            return Html::tag('span', $label, [
                                'class' => 'badge bg-' . $class . ' method-badge',
                                'data-id' => $model->id,
                            ]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'target',
                        'filter' => $targets,
                        'value' => function ($model) use ($targets) {
                            return $targets[$model->target] ?? $model->target;
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::item(
                                    'Auto Translate',
                                    ['auto-translate', 'id' => $model->id],
                                    'fas fa-magic',
                                    ['type' => 'ajax', 'class' => 'text-info btn-auto-translate']
                                ),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this translation?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript for auto-translate AJAX
$autoTranslateUrl = Url::to(['auto-translate']);
$csrfToken = Yii::$app->request->csrfToken;
$translatingText = T::t('Translating...');
$successText = T::t('Translation completed!');
$errorText = T::t('Translation failed. Please try again.');

// Method badge classes mapping
$methodClasses = [
    'manual' => 'primary',
    'google' => 'info',
    'openai' => 'success',
    'anthropic' => 'warning',
    'deepl' => 'secondary',
];
$methodClassesJson = json_encode($methodClasses);

$js = <<<JS
(function() {
    var methodClasses = {$methodClassesJson};

    $(document).on('click', '.btn-auto-translate', function(e) {
        e.preventDefault();

        var btn = $(this);
        var id = btn.data('id');
        var url = btn.attr('href');
        var originalHtml = btn.html();
        var row = btn.closest('tr');

        // Set loading state
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: url,
            type: 'POST',
            headers: {
                'X-CSRF-Token': '{$csrfToken}'
            },
            success: function(response) {
                if (response.success) {
                    // Update translated value cell
                    var translatedSpan = row.find('.translated-value[data-id="' + id + '"]');
                    if (translatedSpan.length) {
                        var text = response.translated_value;
                        if (text.length > 50) {
                            text = text.substring(0, 50) + '...';
                        }
                        translatedSpan.text(text);
                    }

                    // Update method badge
                    var methodBadge = row.find('.method-badge[data-id="' + id + '"]');
                    if (methodBadge.length && response.method) {
                        // Remove old badge classes
                        methodBadge.removeClass('bg-primary bg-info bg-success bg-warning bg-secondary');
                        // Add new badge class
                        var badgeClass = methodClasses[response.method] || 'secondary';
                        methodBadge.addClass('bg-' + badgeClass);
                        methodBadge.text(response.methodLabel || response.method);
                    }

                    // Show success feedback
                    btn.removeClass('btn-outline-info').addClass('btn-success');
                    btn.html('<i class="fas fa-check"></i>');

                    // Reset after 2 seconds
                    setTimeout(function() {
                        btn.removeClass('btn-success').addClass('btn-outline-info');
                        btn.html(originalHtml);
                    }, 2000);
                } else {
                    // Show error
                    alert(response.message || '{$errorText}');
                    btn.html(originalHtml);
                }
            },
            error: function(xhr) {
                var message = '{$errorText}';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                alert(message);
                btn.html(originalHtml);
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
})();
JS;
$this->registerJs($js);
