<?php
/**
 * Canvas animations / background widget view
 *
 * Renders background element based on type (animation, image, video)
 *
 * @var string $elementId Unique element ID
 * @var string $classes CSS classes
 * @var string $currentRoute Current page route
 * @var string $backgroundType Background type (animation, image, video)
 * @var string|null $config JSON-encoded configuration (animation type only)
 * @var array|null $imageConfig Image configuration (image type only)
 * @var array|null $videoConfig Video configuration (video type only)
 * @var string|null $overlay Overlay color (image/video types)
 * @var bool|null $mobileDisabled Whether video is disabled on mobile
 */

use yii\helpers\Html;
?>

<?php if ($backgroundType === 'animation'): ?>
    <?php // Three.js canvas animation ?>
    <?php
    echo Html::tag('canvas', '', [
        'id' => $elementId,
        'class' => $classes,
        'data-canvas-page' => $currentRoute,
        'data-config' => $config,
        'aria-hidden' => 'true',
    ]);
    ?>

<?php elseif ($backgroundType === 'image'): ?>
    <?php // Static image background ?>
    <?php
    $imageStyle = [];
    $imageAttrs = [
        'id' => $elementId,
        'class' => $classes,
        'aria-hidden' => 'true',
    ];

    // Check if theme-aware
    $isThemeAware = !empty($imageConfig['src_themeAware']);

    if ($isThemeAware) {
        // Add data attributes for theme switching
        $imageAttrs['data-theme-aware'] = 'true';
        if (!empty($imageConfig['src_light'])) {
            $imageAttrs['data-src-light'] = $imageConfig['src_light'];
        }
        if (!empty($imageConfig['src_dark'])) {
            $imageAttrs['data-src-dark'] = $imageConfig['src_dark'];
        }
    }

    if (!empty($imageConfig['src'])) {
        $imageStyle[] = 'background-image: url(' . Html::encode($imageConfig['src']) . ')';
    }
    if (!empty($imageConfig['position'])) {
        $imageStyle[] = 'background-position: ' . Html::encode($imageConfig['position']);
    }
    if (!empty($imageConfig['size'])) {
        $imageStyle[] = 'background-size: ' . Html::encode($imageConfig['size']);
    }
    if (!empty($imageConfig['repeat'])) {
        $imageStyle[] = 'background-repeat: ' . Html::encode($imageConfig['repeat']);
    }
    if (!empty($imageConfig['fixed']) && $imageConfig['fixed']) {
        $imageStyle[] = 'background-attachment: fixed';
    }

    $imageAttrs['style'] = implode('; ', $imageStyle);

    echo Html::tag('div', '', $imageAttrs);

    // Render overlay if specified
    if (!empty($overlay)) {
        echo Html::tag('div', '', [
            'class' => 'background-overlay',
            'style' => 'background-color: ' . Html::encode($overlay),
            'aria-hidden' => 'true',
        ]);
    }
    ?>

<?php elseif ($backgroundType === 'video'): ?>
    <?php // Video background ?>
    <?php
    $videoAttrs = [
        'id' => $elementId,
        'class' => $classes,
        'aria-hidden' => 'true',
    ];

    // Check if theme-aware
    $isSrcThemeAware = !empty($videoConfig['src_themeAware']);
    $isPosterThemeAware = !empty($videoConfig['poster_themeAware']);

    if ($isSrcThemeAware) {
        // Add data attributes for theme-aware video src
        $videoAttrs['data-src-theme-aware'] = 'true';
        if (!empty($videoConfig['src_light'])) {
            $videoAttrs['data-src-light'] = $videoConfig['src_light'];
        }
        if (!empty($videoConfig['src_dark'])) {
            $videoAttrs['data-src-dark'] = $videoConfig['src_dark'];
        }
    }

    if ($isPosterThemeAware) {
        // Add data attributes for theme-aware poster
        $videoAttrs['data-poster-theme-aware'] = 'true';
        if (!empty($videoConfig['poster_light'])) {
            $videoAttrs['data-poster-light'] = $videoConfig['poster_light'];
        }
        if (!empty($videoConfig['poster_dark'])) {
            $videoAttrs['data-poster-dark'] = $videoConfig['poster_dark'];
        }
    }

    // Add video attributes
    if (!empty($videoConfig['loop']) && $videoConfig['loop']) {
        $videoAttrs['loop'] = true;
    }
    if (!empty($videoConfig['muted']) && $videoConfig['muted']) {
        $videoAttrs['muted'] = true;
    }
    if (!empty($videoConfig['autoplay']) && $videoConfig['autoplay']) {
        $videoAttrs['autoplay'] = true;
    }
    if (!empty($videoConfig['playsinline']) && $videoConfig['playsinline']) {
        $videoAttrs['playsinline'] = true;
    }
    if (!empty($videoConfig['poster'])) {
        $videoAttrs['poster'] = $videoConfig['poster'];
    }

    // Mobile detection data attribute
    if (!empty($mobileDisabled) && $mobileDisabled) {
        $videoAttrs['data-mobile-disabled'] = 'true';
        $videoAttrs['data-poster'] = $videoConfig['poster'] ?? '';
    }
    ?>

    <?php echo Html::beginTag('video', $videoAttrs); ?>
        <?php if (!empty($videoConfig['src'])): ?>
            <?php
            // Determine video type from extension
            $videoSrc = $videoConfig['src'];
            $extension = strtolower(pathinfo($videoSrc, PATHINFO_EXTENSION));
            $mimeTypes = [
                'mp4' => 'video/mp4',
                'webm' => 'video/webm',
                'ogg' => 'video/ogg',
                'ogv' => 'video/ogg',
            ];
            $mimeType = $mimeTypes[$extension] ?? 'video/mp4';

            $sourceAttrs = [
                'src' => $videoSrc,
                'type' => $mimeType,
            ];

            // Add theme-aware data attributes to source as well
            if ($isSrcThemeAware) {
                if (!empty($videoConfig['src_light'])) {
                    $sourceAttrs['data-src-light'] = $videoConfig['src_light'];
                }
                if (!empty($videoConfig['src_dark'])) {
                    $sourceAttrs['data-src-dark'] = $videoConfig['src_dark'];
                }
            }

            echo Html::tag('source', '', $sourceAttrs);
            ?>
        <?php endif; ?>
    <?php echo Html::endTag('video'); ?>

    <?php // Render overlay if specified ?>
    <?php if (!empty($overlay)): ?>
        <?php
        echo Html::tag('div', '', [
            'class' => 'background-overlay',
            'style' => 'background-color: ' . Html::encode($overlay),
            'aria-hidden' => 'true',
        ]);
        ?>
    <?php endif; ?>

    <?php // JavaScript for mobile video handling ?>
    <?php if (!empty($mobileDisabled) && $mobileDisabled): ?>
        <?php
        $js = <<<JS
(function() {
    var video = document.getElementById('{$elementId}');
    if (video && video.dataset.mobileDisabled === 'true') {
        var isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)
            || window.innerWidth < 768;

        if (isMobile) {
            // Replace video with poster image on mobile
            var poster = video.dataset.poster;
            if (poster) {
                var div = document.createElement('div');
                div.id = video.id;
                div.className = 'background-image';
                div.style.backgroundImage = 'url(' + poster + ')';
                div.style.backgroundSize = 'cover';
                div.style.backgroundPosition = 'center center';
                div.style.backgroundAttachment = 'fixed';
                div.setAttribute('aria-hidden', 'true');
                video.parentNode.replaceChild(div, video);
            } else {
                video.style.display = 'none';
            }
        }
    }
})();
JS;
        $this->registerJs($js, \yii\web\View::POS_END);
        ?>
    <?php endif; ?>

<?php endif; ?>
