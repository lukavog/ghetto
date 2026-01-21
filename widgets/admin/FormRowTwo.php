<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;

/**
 * FormRowTwo Widget
 *
 * Renders two form fields in a responsive two-column row.
 *
 * Usage:
 * ```php
 * // Using left/right content strings
 * echo FormRowTwo::widget([
 *     'left' => $form->field($model, 'first_name')->textInput(),
 *     'right' => $form->field($model, 'last_name')->textInput(),
 * ]);
 *
 * // Using closures
 * echo FormRowTwo::widget([
 *     'left' => function() use ($form, $model) {
 *         echo $form->field($model, 'start_date')->input('date');
 *     },
 *     'right' => function() use ($form, $model) {
 *         echo $form->field($model, 'end_date')->input('date');
 *     },
 * ]);
 *
 * // Custom column sizes
 * echo FormRowTwo::widget([
 *     'left' => $form->field($model, 'title')->textInput(),
 *     'right' => $form->field($model, 'status')->dropDownList([...]),
 *     'leftSize' => 'col-md-8',
 *     'rightSize' => 'col-md-4',
 * ]);
 *
 * // Three columns
 * echo FormRowTwo::widget([
 *     'columns' => [
 *         ['content' => $form->field($model, 'city')->textInput(), 'size' => 'col-md-5'],
 *         ['content' => $form->field($model, 'state')->textInput(), 'size' => 'col-md-3'],
 *         ['content' => $form->field($model, 'zip')->textInput(), 'size' => 'col-md-4'],
 *     ],
 * ]);
 * ```
 */
class FormRowTwo extends Widget
{
    /**
     * @var string|callable Left column content
     */
    public $left = '';

    /**
     * @var string|callable Right column content
     */
    public $right = '';

    /**
     * @var string Left column CSS class
     */
    public $leftSize = 'col-md-6';

    /**
     * @var string Right column CSS class
     */
    public $rightSize = 'col-md-6';

    /**
     * @var array|null Custom columns configuration for more than 2 columns
     * Each item: ['content' => string|callable, 'size' => string, 'options' => array]
     */
    public $columns = null;

    /**
     * @var array HTML options for the row container
     */
    public $options = ['class' => 'row'];

    /**
     * @var string Gutter class for spacing between columns
     */
    public $gutter = '';

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        // Build row class
        $rowOptions = $this->options;
        if ($this->gutter) {
            $rowOptions['class'] = ($rowOptions['class'] ?? 'row') . ' ' . $this->gutter;
        }

        $html .= Html::beginTag('div', $rowOptions);

            if ($this->columns !== null) {
                // Custom columns
                foreach ($this->columns as $column) {
                    $content = $column['content'] ?? '';
                    $size = $column['size'] ?? 'col';
                    $options = $column['options'] ?? [];

                    $colOptions = array_merge(['class' => $size], $options);
                    $html .= Html::beginTag('div', $colOptions);
                        $html .= $this->renderContent($content);
                    $html .= Html::endTag('div');
                }
            } else {
                // Two column layout
                $html .= Html::beginTag('div', ['class' => $this->leftSize]);
                    $html .= $this->renderContent($this->left);
                $html .= Html::endTag('div');

                $html .= Html::beginTag('div', ['class' => $this->rightSize]);
                    $html .= $this->renderContent($this->right);
                $html .= Html::endTag('div');
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders content (string or callable)
     * @param string|callable $content
     * @return string
     */
    protected function renderContent($content)
    {
        if (is_callable($content)) {
            ob_start();
            call_user_func($content);
            return ob_get_clean();
        }
        return $content;
    }

    /**
     * Static helper to quickly create a two-column row
     * @param string $left
     * @param string $right
     * @param string $leftSize
     * @param string $rightSize
     * @return string
     */
    public static function row($left, $right, $leftSize = 'col-md-6', $rightSize = 'col-md-6')
    {
        return static::widget([
            'left' => $left,
            'right' => $right,
            'leftSize' => $leftSize,
            'rightSize' => $rightSize,
        ]);
    }

    /**
     * Static helper to create a three-column row
     * @param string $col1
     * @param string $col2
     * @param string $col3
     * @param string $size1
     * @param string $size2
     * @param string $size3
     * @return string
     */
    public static function row3($col1, $col2, $col3, $size1 = 'col-md-4', $size2 = 'col-md-4', $size3 = 'col-md-4')
    {
        return static::widget([
            'columns' => [
                ['content' => $col1, 'size' => $size1],
                ['content' => $col2, 'size' => $size2],
                ['content' => $col3, 'size' => $size3],
            ],
        ]);
    }
}
