<?php

/**
 * Animation Libraries Demo
 *
 * Demonstrates all 5 CSS animation libraries:
 * - Animate.css - Entrance/exit/attention effects
 * - Hover.css - Hover effects for buttons/links
 * - Magic.css - Unique special effects
 * - AOS - Scroll-triggered animations
 * - CSShake - Shake/wiggle effects
 */

use yii\helpers\Html;
use app\helpers\AnimationHelper;
use app\helpers\T;

$this->title = T::t('Animation Libraries Demo');

// Register all animation assets
AnimationHelper::registerAssets(['animate', 'hover', 'magic', 'aos', 'shake']);

// Custom styles for demo
$this->registerCss('
    .demo-section {
        margin-bottom: 3rem;
        padding: 2rem;
        background: var(--color-bg-secondary);
        border-radius: var(--border-radius-lg);
    }
    .demo-section h2 {
        margin-bottom: 1.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--color-border);
    }
    .demo-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 1rem;
    }
    .demo-card {
        padding: 1.5rem;
        text-align: center;
        background: var(--color-bg-primary);
        border-radius: var(--border-radius-md);
        border: 1px solid var(--color-border);
    }
    .demo-button {
        display: inline-block;
        padding: 0.75rem 1.5rem;
        background: var(--color-primary-500);
        color: white;
        border-radius: var(--border-radius-md);
        text-decoration: none;
        margin: 0.25rem;
    }
    .demo-box {
        width: 100px;
        height: 100px;
        background: var(--color-primary-500);
        border-radius: var(--border-radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        margin: 0 auto;
    }
    .shake-demo {
        display: inline-block;
        padding: 1rem 2rem;
        background: var(--color-danger-500);
        color: white;
        border-radius: var(--border-radius-md);
        cursor: pointer;
    }
    .code-example {
        background: var(--color-bg-tertiary);
        padding: 1rem;
        border-radius: var(--border-radius-md);
        font-family: monospace;
        font-size: 0.875rem;
        overflow-x: auto;
        margin-top: 1rem;
    }
');

?>

<?php echo Html::beginTag('div', ['class' => 'container py-5']); ?>

    <?php echo Html::tag('h1', $this->title, ['class' => 'mb-4']); ?>

    <?php echo Html::tag('p', T::t('This page demonstrates the AnimationHelper with all 5 supported CSS animation libraries.'), ['class' => 'lead mb-5']); ?>

    <!-- Animate.css Section -->
    <?php echo Html::beginTag('section', ['class' => 'demo-section']); ?>
        <?php echo Html::tag('h2', 'Animate.css - Entrance/Exit Animations'); ?>
        <?php echo Html::tag('p', T::t('Click boxes to replay animations. Uses class-based triggers.')); ?>

        <?php echo Html::beginTag('div', ['class' => 'demo-grid']); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Fade In', [
                    'class' => 'demo-box ' . AnimationHelper::animate('fadeIn'),
                ]); ?>
                <?php echo Html::tag('small', 'fadeIn', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Bounce', [
                    'class' => 'demo-box ' . AnimationHelper::animate('bounceIn'),
                ]); ?>
                <?php echo Html::tag('small', 'bounceIn', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Slide', [
                    'class' => 'demo-box ' . AnimationHelper::animate('slideInLeft'),
                ]); ?>
                <?php echo Html::tag('small', 'slideInLeft', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Zoom', [
                    'class' => 'demo-box ' . AnimationHelper::animate('zoomIn', ['duration' => 'slow']),
                ]); ?>
                <?php echo Html::tag('small', 'zoomIn (slow)', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Tada!', [
                    'class' => 'demo-box ' . AnimationHelper::animate('tada', ['delay' => '1s']),
                ]); ?>
                <?php echo Html::tag('small', 'tada (delay 1s)', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Pulse', [
                    'class' => 'demo-box ' . AnimationHelper::animate('pulse', ['repeat' => 'infinite']),
                ]); ?>
                <?php echo Html::tag('small', 'pulse (infinite)', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

        <?php echo Html::endTag('div'); ?>

        <?php echo Html::beginTag('div', ['class' => 'code-example']); ?>
            <?php echo "AnimationHelper::animate('fadeIn')\n"; ?>
            <?php echo "AnimationHelper::animate('bounceIn', ['duration' => 'slow'])\n"; ?>
            <?php echo "AnimationHelper::animate('tada', ['delay' => '1s', 'repeat' => 2])"; ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('section'); ?>


    <!-- Hover.css Section -->
    <?php echo Html::beginTag('section', ['class' => 'demo-section']); ?>
        <?php echo Html::tag('h2', 'Hover.css - Hover Effects'); ?>
        <?php echo Html::tag('p', T::t('Hover over buttons to see effects. Perfect for CTAs and navigation.')); ?>

        <?php echo Html::beginTag('div', ['class' => 'mb-4']); ?>
            <?php
            $hoverEffects = ['grow', 'shrink', 'pulse', 'push', 'pop', 'float', 'sink', 'bob', 'rotate'];
            foreach ($hoverEffects as $effect) {
                echo Html::a(ucfirst($effect), '#', [
                    'class' => 'demo-button ' . AnimationHelper::hover($effect),
                ]);
            }
            ?>
        <?php echo Html::endTag('div'); ?>

        <?php echo Html::tag('h4', T::t('Background Transitions'), ['class' => 'mt-4 mb-3']); ?>
        <?php echo Html::beginTag('div', ['class' => 'mb-4']); ?>
            <?php
            $bgEffects = ['sweep-to-right', 'sweep-to-bottom', 'radial-out', 'shutter-in-horizontal'];
            foreach ($bgEffects as $effect) {
                echo Html::a(str_replace('-', ' ', ucfirst($effect)), '#', [
                    'class' => 'demo-button ' . AnimationHelper::hover($effect),
                ]);
            }
            ?>
        <?php echo Html::endTag('div'); ?>

        <?php echo Html::tag('h4', T::t('Border & Underline Effects'), ['class' => 'mt-4 mb-3']); ?>
        <?php echo Html::beginTag('div', ['class' => 'mb-4']); ?>
            <?php
            $borderEffects = ['underline-from-left', 'underline-from-center', 'overline-reveal', 'ripple-out'];
            foreach ($borderEffects as $effect) {
                echo Html::a(str_replace('-', ' ', ucfirst($effect)), '#', [
                    'class' => 'demo-button ' . AnimationHelper::hover($effect),
                    'style' => 'background: transparent; color: var(--color-primary-500); border: 2px solid var(--color-primary-500);',
                ]);
            }
            ?>
        <?php echo Html::endTag('div'); ?>

        <?php echo Html::beginTag('div', ['class' => 'code-example']); ?>
            <?php echo "AnimationHelper::hover('grow')\n"; ?>
            <?php echo "AnimationHelper::hover('sweep-to-right')\n"; ?>
            <?php echo "AnimationHelper::hover('icon-forward', ['icon' => 'forward'])"; ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('section'); ?>


    <!-- Magic.css Section -->
    <?php echo Html::beginTag('section', ['class' => 'demo-section']); ?>
        <?php echo Html::tag('h2', 'Magic.css - Special Effects'); ?>
        <?php echo Html::tag('p', T::t('Unique and quirky animations for special moments.')); ?>

        <?php echo Html::beginTag('div', ['class' => 'demo-grid']); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Puff In', [
                    'class' => 'demo-box ' . AnimationHelper::magic('puffIn'),
                ]); ?>
                <?php echo Html::tag('small', 'puffIn', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Magic', [
                    'class' => 'demo-box ' . AnimationHelper::magic('magic'),
                ]); ?>
                <?php echo Html::tag('small', 'magic', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Twister', [
                    'class' => 'demo-box ' . AnimationHelper::magic('twisterInUp'),
                ]); ?>
                <?php echo Html::tag('small', 'twisterInUp', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Space', [
                    'class' => 'demo-box ' . AnimationHelper::magic('spaceInUp'),
                ]); ?>
                <?php echo Html::tag('small', 'spaceInUp', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Boing', [
                    'class' => 'demo-box ' . AnimationHelper::magic('boingInUp'),
                ]); ?>
                <?php echo Html::tag('small', 'boingInUp', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Tin', [
                    'class' => 'demo-box ' . AnimationHelper::magic('tinRightIn'),
                ]); ?>
                <?php echo Html::tag('small', 'tinRightIn', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

        <?php echo Html::endTag('div'); ?>

        <?php echo Html::beginTag('div', ['class' => 'code-example']); ?>
            <?php echo "AnimationHelper::magic('puffIn')\n"; ?>
            <?php echo "AnimationHelper::magic('twisterInUp')\n"; ?>
            <?php echo "AnimationHelper::magic('spaceInUp')"; ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('section'); ?>


    <!-- AOS Section -->
    <?php echo Html::beginTag('section', ['class' => 'demo-section']); ?>
        <?php echo Html::tag('h2', 'AOS - Animate on Scroll'); ?>
        <?php echo Html::tag('p', T::t('Scroll down to see elements animate into view.')); ?>

        <?php echo Html::beginTag('div', ['class' => 'demo-grid']); ?>

            <?php echo Html::tag('div', Html::tag('div', 'Fade Up', ['class' => 'demo-box']), array_merge(
                ['class' => 'demo-card'],
                AnimationHelper::aos('fade-up')
            )); ?>

            <?php echo Html::tag('div', Html::tag('div', 'Fade Right', ['class' => 'demo-box']), array_merge(
                ['class' => 'demo-card'],
                AnimationHelper::aos('fade-right', ['delay' => 200])
            )); ?>

            <?php echo Html::tag('div', Html::tag('div', 'Zoom In', ['class' => 'demo-box']), array_merge(
                ['class' => 'demo-card'],
                AnimationHelper::aos('zoom-in', ['duration' => 800])
            )); ?>

            <?php echo Html::tag('div', Html::tag('div', 'Flip Up', ['class' => 'demo-box']), array_merge(
                ['class' => 'demo-card'],
                AnimationHelper::aos('flip-up', ['delay' => 400])
            )); ?>

            <?php echo Html::tag('div', Html::tag('div', 'Slide Up', ['class' => 'demo-box']), array_merge(
                ['class' => 'demo-card'],
                AnimationHelper::aos('slide-up', ['once' => true])
            )); ?>

            <?php echo Html::tag('div', Html::tag('div', 'Zoom Out', ['class' => 'demo-box']), array_merge(
                ['class' => 'demo-card'],
                AnimationHelper::aos('zoom-out-up', ['easing' => 'ease-out-back'])
            )); ?>

        <?php echo Html::endTag('div'); ?>

        <?php echo Html::beginTag('div', ['class' => 'code-example']); ?>
            <?php echo "Html::tag('div', \$content, array_merge(\n"; ?>
            <?php echo "    ['class' => 'card'],\n"; ?>
            <?php echo "    AnimationHelper::aos('fade-up', ['delay' => 200, 'once' => true])\n"; ?>
            <?php echo "))"; ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('section'); ?>


    <!-- CSShake Section -->
    <?php echo Html::beginTag('section', ['class' => 'demo-section']); ?>
        <?php echo Html::tag('h2', 'CSShake - Shake Effects'); ?>
        <?php echo Html::tag('p', T::t('Hover to trigger shakes. Great for error states or attention.')); ?>

        <?php echo Html::beginTag('div', ['class' => 'demo-grid']); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Hover me!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake(''),
                ]); ?>
                <?php echo Html::tag('small', 'shake (default)', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Hover me!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake('hard'),
                ]); ?>
                <?php echo Html::tag('small', 'shake-hard', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Hover me!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake('slow'),
                ]); ?>
                <?php echo Html::tag('small', 'shake-slow', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Hover me!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake('horizontal'),
                ]); ?>
                <?php echo Html::tag('small', 'shake-horizontal', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Hover me!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake('vertical'),
                ]); ?>
                <?php echo Html::tag('small', 'shake-vertical', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Hover me!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake('rotate'),
                ]); ?>
                <?php echo Html::tag('small', 'shake-rotate', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Hover me!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake('crazy'),
                ]); ?>
                <?php echo Html::tag('small', 'shake-crazy', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('span', T::t('Always shaking!'), [
                    'class' => 'shake-demo ' . AnimationHelper::shake('little', ['constant' => true]),
                ]); ?>
                <?php echo Html::tag('small', 'shake-little (constant)', ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

        <?php echo Html::endTag('div'); ?>

        <?php echo Html::beginTag('div', ['class' => 'code-example']); ?>
            <?php echo "AnimationHelper::shake('horizontal')\n"; ?>
            <?php echo "AnimationHelper::shake('crazy')\n"; ?>
            <?php echo "AnimationHelper::shake('little', ['constant' => true])"; ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('section'); ?>


    <!-- Random Animation Section -->
    <?php echo Html::beginTag('section', ['class' => 'demo-section']); ?>
        <?php echo Html::tag('h2', T::t('Random Animations')); ?>
        <?php echo Html::tag('p', T::t('Refresh the page to see different random animations.')); ?>

        <?php echo Html::beginTag('div', ['class' => 'demo-grid']); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Random Entrance', [
                    'class' => 'demo-box ' . AnimationHelper::random('animate', 'entrances'),
                ]); ?>
                <?php echo Html::tag('small', "random('animate', 'entrances')", ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::a(T::t('Random Hover'), '#', [
                    'class' => 'demo-button ' . AnimationHelper::random('hover', '2d'),
                ]); ?>
                <?php echo Html::tag('small', "random('hover', '2d')", ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

            <?php echo Html::beginTag('div', ['class' => 'demo-card']); ?>
                <?php echo Html::tag('div', 'Random Magic', [
                    'class' => 'demo-box ' . AnimationHelper::random('magic'),
                ]); ?>
                <?php echo Html::tag('small', "random('magic')", ['class' => 'd-block mt-2 text-muted']); ?>
            <?php echo Html::endTag('div'); ?>

        <?php echo Html::endTag('div'); ?>

        <?php echo Html::beginTag('div', ['class' => 'code-example']); ?>
            <?php echo "AnimationHelper::random('animate', 'entrances')  // Random entrance animation\n"; ?>
            <?php echo "AnimationHelper::random('hover')                  // Random from all hover effects\n"; ?>
            <?php echo "AnimationHelper::random('shake', 'directional')   // Random directional shake"; ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('section'); ?>


    <!-- Available Animations Reference -->
    <?php echo Html::beginTag('section', ['class' => 'demo-section']); ?>
        <?php echo Html::tag('h2', T::t('Available Animations Reference')); ?>

        <?php foreach (['animate' => 'Animate.css', 'hover' => 'Hover.css', 'magic' => 'Magic.css', 'aos' => 'AOS', 'shake' => 'CSShake'] as $lib => $name): ?>
            <?php echo Html::tag('h4', $name, ['class' => 'mt-4']); ?>
            <?php echo Html::beginTag('div', ['class' => 'mb-3']); ?>
                <?php foreach (AnimationHelper::getCategories($lib) as $category): ?>
                    <?php echo Html::tag('span', $category, [
                        'class' => 'badge bg-secondary me-1 mb-1',
                        'title' => implode(', ', AnimationHelper::getAnimations($lib, $category)),
                    ]); ?>
                <?php endforeach; ?>
            <?php echo Html::endTag('div'); ?>
        <?php endforeach; ?>

    <?php echo Html::endTag('section'); ?>

<?php echo Html::endTag('div'); ?>
