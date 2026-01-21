<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use yii\grid\GridView;

/**
 * AdminGridCard Widget
 *
 * Renders a GridView wrapped in a Bootstrap card for consistent admin styling.
 *
 * Usage:
 * ```php
 * echo AdminGridCard::widget([
 *     'dataProvider' => $dataProvider,
 *     'filterModel' => $searchModel,
 *     'columns' => [
 *         'id',
 *         'username',
 *         'email:email',
 *         [
 *             'class' => 'yii\grid\ActionColumn',
 *             'template' => '{view} {update} {delete}',
 *         ],
 *     ],
 * ]);
 *
 * // With custom card options
 * echo AdminGridCard::widget([
 *     'dataProvider' => $dataProvider,
 *     'columns' => [...],
 *     'cardOptions' => ['class' => 'card shadow-sm'],
 *     'bodyOptions' => ['class' => 'card-body p-0'],  // For borderless table
 * ]);
 * ```
 */
class AdminGridCard extends Widget
{
    /**
     * @var \yii\data\DataProviderInterface The data provider for the GridView
     */
    public $dataProvider;

    /**
     * @var \yii\base\Model|null The model for the filter form
     */
    public $filterModel = null;

    /**
     * @var array The GridView columns configuration
     */
    public $columns = [];

    /**
     * @var array HTML options for the table
     */
    public $tableOptions = ['class' => 'table table-hover'];

    /**
     * @var array HTML options for the card container
     */
    public $cardOptions = ['class' => 'card'];

    /**
     * @var array HTML options for the card body
     */
    public $bodyOptions = ['class' => 'card-body'];

    /**
     * @var array Additional GridView options (any property supported by GridView)
     */
    public $gridOptions = [];

    /**
     * @var string|null Optional card header title
     */
    public $headerTitle = null;

    /**
     * @var string|null Optional card header icon
     */
    public $headerIcon = null;

    /**
     * @var string|null Optional header actions (HTML)
     */
    public $headerActions = null;

    /**
     * @var string|null Optional footer content
     */
    public $footer = null;

    /**
     * @var string The layout for the GridView
     */
    public $layout = "{items}\n{summary}\n{pager}";

    /**
     * @var array Summary options
     */
    public $summaryOptions = ['class' => 'text-muted small mt-2'];

    /**
     * @var array Pager configuration
     */
    public $pager = [];

    /**
     * @var string Empty text when no results
     */
    public $emptyText = '';

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        $html .= Html::beginTag('div', $this->cardOptions);

            // Optional header
            if ($this->headerTitle || $this->headerActions) {
                $headerClass = 'card-header';
                if ($this->headerActions) {
                    $headerClass .= ' d-flex justify-content-between align-items-center';
                }
                $html .= Html::beginTag('div', ['class' => $headerClass]);

                    if ($this->headerTitle) {
                        $titleContent = '';
                        if ($this->headerIcon) {
                            $titleContent .= Html::tag('i', '', ['class' => $this->headerIcon . ' me-2']);
                        }
                        $titleContent .= $this->headerTitle;
                        $html .= Html::tag('h5', $titleContent, ['class' => 'mb-0']);
                    }

                    if ($this->headerActions) {
                        $html .= $this->headerActions;
                    }

                $html .= Html::endTag('div');
            }

            // Card body with GridView
            $html .= Html::beginTag('div', $this->bodyOptions);

                $gridConfig = array_merge([
                    'dataProvider' => $this->dataProvider,
                    'filterModel' => $this->filterModel,
                    'tableOptions' => $this->tableOptions,
                    'columns' => $this->columns,
                    'layout' => $this->layout,
                    'summaryOptions' => $this->summaryOptions,
                ], $this->gridOptions);

                if (!empty($this->pager)) {
                    $gridConfig['pager'] = $this->pager;
                }

                if (!empty($this->emptyText)) {
                    $gridConfig['emptyText'] = $this->emptyText;
                }

                $html .= GridView::widget($gridConfig);

            $html .= Html::endTag('div');

            // Optional footer
            if ($this->footer !== null) {
                $html .= Html::beginTag('div', ['class' => 'card-footer text-muted']);
                    $html .= $this->footer;
                $html .= Html::endTag('div');
            }

        $html .= Html::endTag('div');

        return $html;
    }
}
