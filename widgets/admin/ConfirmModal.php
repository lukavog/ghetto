<?php

namespace app\widgets\admin;

use Yii;
use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * ConfirmModal
 *
 * Renders a Bootstrap 5 modal for confirmation dialogs.
 * Used primarily for delete confirmations in admin panel.
 *
 * This widget should be placed once in the admin layout. The JavaScript
 * will populate the modal content dynamically based on data attributes.
 *
 * Usage in layout:
 * ```php
 * echo ConfirmModal::widget();
 * ```
 *
 * The modal is triggered by elements with class 'admin-action-delete'
 * and data attributes:
 * - data-delete-url: The URL to POST to
 * - data-confirm-message: The confirmation message
 * - data-confirm-title: The modal title
 */
class ConfirmModal extends Widget
{
    /**
     * @var string Modal ID
     */
    public $id = 'admin-confirm-modal';

    /**
     * @var string Default title
     */
    public $defaultTitle = 'Confirm Action';

    /**
     * @var string Default message
     */
    public $defaultMessage = 'Are you sure you want to proceed?';

    /**
     * @var string Cancel button text
     */
    public $cancelText = 'Cancel';

    /**
     * @var string Confirm button text
     */
    public $confirmText = 'Delete';

    /**
     * @var string Confirm button class
     */
    public $confirmClass = 'btn-danger';

    /**
     * @inheritdoc
     */
    public function run()
    {
        $modalId = $this->id;

        // Modal header
        $header = Html::beginTag('div', ['class' => 'modal-header']);
        $header .= Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-exclamation-triangle text-danger me-2']) . Html::tag('span', T::t($this->defaultTitle), ['id' => $modalId . '-title-text']), [
            'class' => 'modal-title',
            'id' => $modalId . '-title',
        ]);
        $header .= Html::button(Html::tag('span', '&times;', ['aria-hidden' => 'true']), [
            'type' => 'button',
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => T::t('Close'),
        ]);
        $header .= Html::endTag('div');

        // Modal body
        $body = Html::beginTag('div', ['class' => 'modal-body']);
        $body .= Html::tag('p', T::t($this->defaultMessage), [
            'id' => $modalId . '-message',
            'class' => 'mb-0',
        ]);
        $body .= Html::endTag('div');

        // Modal footer
        $footer = Html::beginTag('div', ['class' => 'modal-footer']);
        $footer .= Html::button(T::t($this->cancelText), [
            'type' => 'button',
            'class' => 'btn btn-secondary',
            'data-bs-dismiss' => 'modal',
        ]);
        $footer .= Html::button(
            Html::tag('span', T::t($this->confirmText), ['class' => 'confirm-text']) .
            Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-spinner fa-spin me-1']) . T::t('Deleting...'), ['class' => 'loading-text d-none']),
            [
                'type' => 'button',
                'class' => 'btn ' . $this->confirmClass,
                'id' => $modalId . '-confirm-btn',
            ]
        );
        $footer .= Html::endTag('div');

        // Modal content
        $content = Html::tag('div', $header . $body . $footer, ['class' => 'modal-content']);

        // Modal dialog
        $dialog = Html::tag('div', $content, ['class' => 'modal-dialog modal-dialog-centered']);

        // Modal wrapper
        $modal = Html::tag('div', $dialog, [
            'class' => 'modal fade',
            'id' => $modalId,
            'tabindex' => '-1',
            'aria-labelledby' => $modalId . '-title',
            'aria-hidden' => 'true',
            'data-delete-url' => '',
        ]);

        return $modal;
    }
}
