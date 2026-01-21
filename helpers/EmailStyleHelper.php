<?php

namespace app\helpers;

use yii\helpers\Html;

/**
 * EmailStyleHelper provides inline-styled HTML elements for email templates.
 *
 * Since email clients strip <style> tags, all CSS must be inline.
 * This helper generates common email elements with proper inline styling
 * using colors from variables.css.
 *
 * Usage:
 * ```php
 * echo EmailStyleHelper::button('Click Here', $url);
 * echo EmailStyleHelper::button('Secondary', $url, 'secondary');
 * echo EmailStyleHelper::alert('Warning message', 'warning');
 * echo EmailStyleHelper::heading('Title', 1);
 * ```
 *
 * @package app\helpers
 */
class EmailStyleHelper
{
    /**
     * @var array|null Cached colors from CSS variables
     */
    private static $colors = null;

    /**
     * @var string|null Cached font family
     */
    private static $fontFamily = null;

    /**
     * Get email colors.
     *
     * @return array
     */
    private static function getColors()
    {
        if (self::$colors === null) {
            self::$colors = CssVariablesHelper::getEmailColors();
        }
        return self::$colors;
    }

    /**
     * Get font family.
     *
     * @return string
     */
    private static function getFontFamily()
    {
        if (self::$fontFamily === null) {
            self::$fontFamily = CssVariablesHelper::getEmailFontFamily();
        }
        return self::$fontFamily;
    }

    /**
     * Render a styled button link.
     *
     * @param string $text Button text
     * @param string $url Button URL
     * @param string $variant Button variant: 'primary', 'secondary', 'outline', 'success', 'danger'
     * @param array $options Additional HTML options
     * @return string HTML button link
     */
    public static function button($text, $url, $variant = 'primary', $options = [])
    {
        $colors = self::getColors();
        $fontFamily = self::getFontFamily();

        // Base button styles (work in most email clients)
        $baseStyle = [
            'display' => 'inline-block',
            'padding' => '14px 32px',
            'text-decoration' => 'none',
            'border-radius' => '6px',
            'font-weight' => '600',
            'font-size' => '16px',
            'text-align' => 'center',
            'font-family' => $fontFamily,
            'mso-padding-alt' => '0',
        ];

        // Variant-specific styles
        $variantStyles = [
            'primary' => [
                'background-color' => $colors['primary'],
                'color' => '#ffffff',
                'border' => '2px solid ' . $colors['primary'],
            ],
            'secondary' => [
                'background-color' => $colors['secondary'],
                'color' => '#ffffff',
                'border' => '2px solid ' . $colors['secondary'],
            ],
            'outline' => [
                'background-color' => 'transparent',
                'color' => $colors['primary'],
                'border' => '2px solid ' . $colors['primary'],
            ],
            'success' => [
                'background-color' => $colors['success'],
                'color' => '#ffffff',
                'border' => '2px solid ' . $colors['success'],
            ],
            'danger' => [
                'background-color' => $colors['error'],
                'color' => '#ffffff',
                'border' => '2px solid ' . $colors['error'],
            ],
        ];

        $styles = array_merge($baseStyle, $variantStyles[$variant] ?? $variantStyles['primary']);

        // Convert to CSS string
        $styleString = self::arrayToStyle($styles);

        $options['style'] = isset($options['style'])
            ? $options['style'] . '; ' . $styleString
            : $styleString;

        return Html::a(Html::encode($text), $url, $options);
    }

    /**
     * Render a button wrapped in a centered paragraph.
     *
     * @param string $text Button text
     * @param string $url Button URL
     * @param string $variant Button variant
     * @param array $options Additional button options
     * @return string HTML
     */
    public static function centeredButton($text, $url, $variant = 'primary', $options = [])
    {
        $button = self::button($text, $url, $variant, $options);
        return Html::tag('p', $button, ['style' => 'text-align: center; margin: 30px 0;']);
    }

    /**
     * Render an alert box.
     *
     * @param string $message Alert message
     * @param string $type Alert type: 'info', 'success', 'warning', 'danger'
     * @return string HTML alert box
     */
    public static function alert($message, $type = 'info')
    {
        $colors = self::getColors();
        $fontFamily = self::getFontFamily();

        $alertColors = [
            'info' => [
                'background' => $colors['infoLight'],
                'border' => $colors['info'],
                'text' => '#0c4a6e',
            ],
            'success' => [
                'background' => $colors['successLight'],
                'border' => $colors['success'],
                'text' => '#14532d',
            ],
            'warning' => [
                'background' => $colors['warningLight'],
                'border' => $colors['warning'],
                'text' => '#78350f',
            ],
            'danger' => [
                'background' => $colors['errorLight'],
                'border' => $colors['error'],
                'text' => '#7f1d1d',
            ],
        ];

        $alertStyle = $alertColors[$type] ?? $alertColors['info'];

        $styles = [
            'padding' => '16px 20px',
            'border-radius' => '6px',
            'margin' => '20px 0',
            'background-color' => $alertStyle['background'],
            'border-left' => '4px solid ' . $alertStyle['border'],
            'color' => $alertStyle['text'],
            'font-family' => $fontFamily,
            'font-size' => '14px',
            'line-height' => '1.5',
        ];

        return Html::tag('div', Html::encode($message), ['style' => self::arrayToStyle($styles)]);
    }

    /**
     * Render a styled heading.
     *
     * @param string $text Heading text
     * @param int $level Heading level (1-6)
     * @param array $options Additional HTML options
     * @return string HTML heading
     */
    public static function heading($text, $level = 2, $options = [])
    {
        $colors = self::getColors();
        $fontFamily = self::getFontFamily();

        $sizes = [
            1 => '28px',
            2 => '24px',
            3 => '20px',
            4 => '18px',
            5 => '16px',
            6 => '14px',
        ];

        $styles = [
            'margin' => '0 0 20px 0',
            'color' => $colors['text'],
            'font-family' => $fontFamily,
            'font-weight' => '600',
            'font-size' => $sizes[$level] ?? '24px',
            'line-height' => '1.3',
        ];

        $options['style'] = isset($options['style'])
            ? self::arrayToStyle($styles) . '; ' . $options['style']
            : self::arrayToStyle($styles);

        return Html::tag('h' . $level, Html::encode($text), $options);
    }

    /**
     * Render a styled paragraph.
     *
     * @param string $text Paragraph text (can contain HTML)
     * @param array $options Additional HTML options
     * @return string HTML paragraph
     */
    public static function paragraph($text, $options = [])
    {
        $colors = self::getColors();

        $styles = [
            'margin' => '0 0 15px 0',
            'color' => $colors['text'],
            'font-size' => '16px',
            'line-height' => '1.6',
        ];

        $options['style'] = isset($options['style'])
            ? self::arrayToStyle($styles) . '; ' . $options['style']
            : self::arrayToStyle($styles);

        return Html::tag('p', $text, $options);
    }

    /**
     * Render a styled text paragraph (auto-encodes content).
     *
     * @param string $text Paragraph text (will be HTML encoded)
     * @param array $options Additional HTML options
     * @return string HTML paragraph
     */
    public static function text($text, $options = [])
    {
        return self::paragraph(Html::encode($text), $options);
    }

    /**
     * Render muted/small text.
     *
     * @param string $text Text content
     * @param array $options Additional HTML options
     * @return string HTML paragraph
     */
    public static function muted($text, $options = [])
    {
        $colors = self::getColors();

        $styles = [
            'margin' => '20px 0 0 0',
            'color' => $colors['textSecondary'],
            'font-size' => '14px',
            'line-height' => '1.5',
        ];

        $options['style'] = isset($options['style'])
            ? self::arrayToStyle($styles) . '; ' . $options['style']
            : self::arrayToStyle($styles);

        return Html::tag('p', Html::encode($text), $options);
    }

    /**
     * Render a styled link.
     *
     * @param string $text Link text
     * @param string $url Link URL
     * @param array $options Additional HTML options
     * @return string HTML link
     */
    public static function link($text, $url, $options = [])
    {
        $colors = self::getColors();

        $styles = [
            'color' => $colors['primary'],
            'text-decoration' => 'underline',
        ];

        $options['style'] = isset($options['style'])
            ? self::arrayToStyle($styles) . '; ' . $options['style']
            : self::arrayToStyle($styles);

        return Html::a(Html::encode($text), $url, $options);
    }

    /**
     * Render a horizontal divider.
     *
     * @return string HTML divider
     */
    public static function divider()
    {
        $colors = self::getColors();

        return Html::tag('hr', '', [
            'style' => 'border: none; border-top: 1px solid ' . $colors['border'] . '; margin: 25px 0;',
        ]);
    }

    /**
     * Render a code block or inline code.
     *
     * @param string $code The code to display
     * @param bool $block Whether to render as block (true) or inline (false)
     * @return string HTML code element
     */
    public static function code($code, $block = false)
    {
        $colors = self::getColors();

        if ($block) {
            $styles = [
                'background-color' => $colors['backgroundAlt'],
                'padding' => '16px',
                'border-radius' => '6px',
                'font-family' => 'Consolas, Monaco, monospace',
                'font-size' => '14px',
                'color' => $colors['text'],
                'white-space' => 'pre-wrap',
                'word-break' => 'break-all',
                'margin' => '15px 0',
                'display' => 'block',
            ];
            return Html::tag('pre', Html::tag('code', Html::encode($code)), ['style' => self::arrayToStyle($styles)]);
        }

        $styles = [
            'background-color' => $colors['backgroundAlt'],
            'padding' => '2px 6px',
            'border-radius' => '4px',
            'font-family' => 'Consolas, Monaco, monospace',
            'font-size' => '14px',
            'color' => $colors['text'],
        ];

        return Html::tag('code', Html::encode($code), ['style' => self::arrayToStyle($styles)]);
    }

    /**
     * Render a key-value pair row (like for order details).
     *
     * @param string $label The label
     * @param string $value The value
     * @return string HTML table row
     */
    public static function detailRow($label, $value)
    {
        $colors = self::getColors();

        return Html::tag('tr',
            Html::tag('td', Html::encode($label), [
                'style' => 'padding: 8px 0; color: ' . $colors['textSecondary'] . '; font-size: 14px; vertical-align: top;'
            ]) .
            Html::tag('td', Html::encode($value), [
                'style' => 'padding: 8px 0; color: ' . $colors['text'] . '; font-size: 14px; text-align: right; vertical-align: top;'
            ])
        );
    }

    /**
     * Start a details table.
     *
     * @return string HTML table open tag
     */
    public static function beginDetails()
    {
        $colors = self::getColors();
        return Html::beginTag('table', [
            'role' => 'presentation',
            'width' => '100%',
            'cellpadding' => '0',
            'cellspacing' => '0',
            'border' => '0',
            'style' => 'margin: 20px 0; border-top: 1px solid ' . $colors['border'] . '; border-bottom: 1px solid ' . $colors['border'] . ';',
        ]);
    }

    /**
     * End a details table.
     *
     * @return string HTML table close tag
     */
    public static function endDetails()
    {
        return Html::endTag('table');
    }

    /**
     * Render a bulleted list.
     *
     * @param array $items List items
     * @return string HTML list
     */
    public static function bulletList(array $items)
    {
        $colors = self::getColors();

        $listStyle = 'margin: 15px 0; padding-left: 20px; color: ' . $colors['text'] . ';';
        $itemStyle = 'margin: 8px 0; font-size: 16px; line-height: 1.5;';

        $html = Html::beginTag('ul', ['style' => $listStyle]);
        foreach ($items as $item) {
            $html .= Html::tag('li', Html::encode($item), ['style' => $itemStyle]);
        }
        $html .= Html::endTag('ul');

        return $html;
    }

    /**
     * Convert styles array to CSS string.
     *
     * @param array $styles Key-value pairs of CSS properties
     * @return string CSS string
     */
    private static function arrayToStyle(array $styles)
    {
        $parts = [];
        foreach ($styles as $property => $value) {
            $parts[] = $property . ': ' . $value;
        }
        return implode('; ', $parts);
    }
}
