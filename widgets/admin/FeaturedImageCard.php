<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * FeaturedImageCard Widget
 *
 * Admin widget for uploading and managing a featured/cover image.
 *
 * Usage:
 * ```php
 * echo FeaturedImageCard::widget([
 *     'model' => $model,
 *     'form' => $form,
 *     'attribute' => 'featuredImageFile',
 * ]);
 *
 * // With custom methods for Organization logo
 * echo FeaturedImageCard::widget([
 *     'model' => $model,
 *     'form' => $form,
 *     'attribute' => 'logoFile',
 *     'imageUrlMethod' => 'getLogoUrl',
 *     'thumbUrlMethod' => 'getLogoThumbUrl',
 *     'hasImageMethod' => 'hasLogo',
 *     'removeInputName' => 'remove_logo',
 *     'title' => 'Logo',
 *     'icon' => 'fas fa-building',
 * ]);
 * ```
 */
class FeaturedImageCard extends Widget
{
    /**
     * @var \yii\db\ActiveRecord The model instance
     */
    public $model;

    /**
     * @var \yii\widgets\ActiveForm The form instance
     */
    public $form;

    /**
     * @var string The file input attribute name
     */
    public $attribute = 'featuredImageFile';

    /**
     * @var string Method name to get full image URL
     */
    public $imageUrlMethod = 'getFeaturedImageUrl';

    /**
     * @var string Method name to get thumbnail URL
     */
    public $thumbUrlMethod = 'getFeaturedImageThumbUrl';

    /**
     * @var string Method name to check if model has image
     */
    public $hasImageMethod = 'hasFeaturedImage';

    /**
     * @var string Name for the hidden input to remove image
     */
    public $removeInputName = 'remove_featured_image';

    /**
     * @var string Card title
     */
    public $title = 'Featured Image';

    /**
     * @var string Card icon class
     */
    public $icon = 'fas fa-image';

    /**
     * @var array Additional card options
     */
    public $options = ['class' => 'card mb-4'];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if (!$this->model) {
            throw new \yii\base\InvalidConfigException('model is required');
        }

        if (!$this->form) {
            throw new \yii\base\InvalidConfigException('form is required');
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        $html .= Html::beginTag('div', $this->options);

            // Header
            $html .= Html::beginTag('div', ['class' => 'card-header']);
                $html .= Html::tag('h5',
                    Html::tag('i', '', ['class' => $this->icon . ' me-2']) . T::t($this->title),
                    ['class' => 'mb-0']
                );
            $html .= Html::endTag('div');

            // Body
            $html .= Html::beginTag('div', ['class' => 'card-body']);

                // Check if model has existing image
                $hasImage = $this->hasImage();

                if ($hasImage) {
                    $html .= $this->renderExistingImage();
                }

                // File input
                $html .= $this->renderFileInput();

            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Check if model has an existing image
     */
    protected function hasImage()
    {
        $method = $this->hasImageMethod;
        if (method_exists($this->model, $method)) {
            return $this->model->$method();
        }
        return false;
    }

    /**
     * Get image URL
     */
    protected function getImageUrl()
    {
        $method = $this->imageUrlMethod;
        if (method_exists($this->model, $method)) {
            return $this->model->$method();
        }
        return null;
    }

    /**
     * Get thumbnail URL
     */
    protected function getThumbUrl()
    {
        $method = $this->thumbUrlMethod;
        if (method_exists($this->model, $method)) {
            return $this->model->$method();
        }
        return $this->getImageUrl();
    }

    /**
     * Render existing image preview with remove option
     */
    protected function renderExistingImage()
    {
        $html = '';
        $thumbUrl = $this->getThumbUrl();
        $imageUrl = $this->getImageUrl();

        $html .= Html::beginTag('div', ['class' => 'featured-image-preview mb-3']);

            // Image thumbnail with link to full size
            $html .= Html::a(
                Html::img($thumbUrl, [
                    'class' => 'img-thumbnail',
                    'style' => 'max-width: 200px; max-height: 200px;',
                    'alt' => T::t($this->title),
                ]),
                $imageUrl,
                ['target' => '_blank', 'title' => T::t('View full size')]
            );

            // Remove checkbox
            $html .= Html::beginTag('div', ['class' => 'form-check mt-2']);
                $html .= Html::checkbox($this->removeInputName, false, [
                    'id' => $this->removeInputName,
                    'class' => 'form-check-input',
                ]);
                $html .= Html::label(T::t('Remove image'), $this->removeInputName, [
                    'class' => 'form-check-label text-danger',
                ]);
            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Render file input field
     */
    protected function renderFileInput()
    {
        $html = '';

        $hasImage = $this->hasImage();
        $label = $hasImage ? T::t('Replace image') : T::t('Upload image');

        $html .= $this->form->field($this->model, $this->attribute)->fileInput([
            'class' => 'form-control',
            'accept' => 'image/*',
        ])->label($label);

        return $html;
    }
}
