<?php

/** @var yii\web\View $this */
/** @var string $widgetId */
/** @var string $classes */
/** @var string $containerClass */
/** @var array $columns */
/** @var array $columnWidths */
/** @var bool $showCopyright */
/** @var string $copyrightText */
/** @var array $copyrightConfig */
/** @var bool $showSocial */
/** @var array $socialLinks */
/** @var array $socialConfig */
/** @var string $glassmorphismStyles */

use app\helpers\LanguageHelper;
use app\helpers\FooterHelper;
use app\widgets\LanguageWidget;
use yii\helpers\Html;
use yii\helpers\Url;

// Position configuration for social and copyright
$socialPosition = $socialConfig['position'] ?? 'bottom';
$copyrightPosition = $copyrightConfig['position'] ?? 'bottom';

// Check if position targets a specific column (column-1, column-2, etc.)
$socialInColumn = preg_match('/^column-(\d+)$/', $socialPosition, $matches) ? (int)$matches[1] : null;
$copyrightInColumn = preg_match('/^column-(\d+)$/', $copyrightPosition, $matches) ? (int)$matches[1] : null;

// Build footer attributes
$footerAttributes = [
    'id' => $widgetId,
    'class' => $classes . ' mt-auto py-3',
];

// Add inline styles for glassmorphism if configured
if (!empty($glassmorphismStyles)) {
    $footerAttributes['style'] = $glassmorphismStyles;
}

echo Html::beginTag('footer', $footerAttributes);
    echo Html::beginTag('div', ['class' => $containerClass]);

        // Render social links if enabled and position is 'top'
        if ($showSocial && $socialPosition === 'top') {
            echo $this->render('footer-social', [
                'socialLinks' => $socialLinks,
                'socialConfig' => $socialConfig,
            ]);
        }

        // Render copyright if enabled and position is 'top'
        if ($showCopyright && $copyrightPosition === 'top') {
            echo $this->render('footer-copyright', [
                'copyrightText' => $copyrightText,
                'copyrightConfig' => $copyrightConfig,
            ]);
        }

        if (!empty($columns)) {
            echo Html::beginTag('div', ['class' => 'row']);
                foreach ($columns as $index => $column) {
                    $width = $columnWidths[$index] ?? 12;
                    $customClass = $column['customClass'] ?? '';
                    $columnClass = "col-md-{$width}";
                    if ($customClass) {
                        $columnClass .= ' ' . $customClass;
                    }
                    $columnNumber = $index + 1; // Convert 0-based index to 1-based column number

                    echo Html::beginTag('div', ['class' => $columnClass]);
                        echo $this->render('footer-column', [
                            'column' => $column,
                            'index' => $index,
                        ]);

                        // Inject social into this column if position matches (column-1, column-2, etc.)
                        if ($showSocial && $socialInColumn === $columnNumber) {
                            echo $this->render('footer-social', [
                                'socialLinks' => $socialLinks,
                                'socialConfig' => $socialConfig,
                            ]);
                        }

                        // Inject copyright into this column if position matches (column-1, column-2, etc.)
                        if ($showCopyright && $copyrightInColumn === $columnNumber) {
                            echo $this->render('footer-copyright', [
                                'copyrightText' => $copyrightText,
                                'copyrightConfig' => $copyrightConfig,
                            ]);
                        }
                    echo Html::endTag('div');
                }
            echo Html::endTag('div');
        }

        // Render social links if enabled and position is 'bottom'
        if ($showSocial && $socialPosition === 'bottom') {
            echo $this->render('footer-social', [
                'socialLinks' => $socialLinks,
                'socialConfig' => $socialConfig,
            ]);
        }

        // Render copyright if enabled and position is 'bottom'
        if ($showCopyright && $copyrightPosition === 'bottom') {
            echo $this->render('footer-copyright', [
                'copyrightText' => $copyrightText,
                'copyrightConfig' => $copyrightConfig,
            ]);
        }

    echo Html::endTag('div');
echo Html::endTag('footer');
