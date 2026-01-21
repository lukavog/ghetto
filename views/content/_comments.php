<?php

/**
 * Comments Section Partial
 *
 * @var yii\web\View $this
 * @var app\models\Content $content
 * @var app\models\ContentComment[] $comments
 * @var app\models\ContentComment $commentForm
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;
use app\helpers\T;
use app\helpers\ContentHelper;

$allowGuests = ContentHelper::getConfig('comments.allowGuests', false);
$enableReplies = ContentHelper::getConfig('comments.enableReplies', true);
$isGuest = Yii::$app->user->isGuest;

echo Html::beginTag('div', ['id' => 'comments', 'class' => 'comments-section mt-5']);

    echo Html::tag('h4', T::t('Comments') . ' (' . count($comments) . ')', ['class' => 'mb-4']);

    // Comment form
    if (!$isGuest || $allowGuests) {
        echo Html::beginTag('div', ['class' => 'comment-form-wrapper card mb-4']);
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo Html::tag('h5', T::t('Leave a Comment'), ['class' => 'card-title']);

                $form = ActiveForm::begin([
                    'id' => 'comment-form',
                    'action' => ['/content/comment'],
                    'enableAjaxValidation' => false,
                    'options' => ['class' => 'comment-form'],
                ]);

                echo Html::hiddenInput('ContentComment[content_id]', $content->id);
                echo Html::hiddenInput('ContentComment[parent_id]', '', ['id' => 'comment-parent-id']);

                // Guest fields
                if ($isGuest) {
                    echo Html::beginTag('div', ['class' => 'row']);
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            echo $form->field($commentForm, 'author_name')->textInput([
                                'placeholder' => T::t('Your name'),
                                'required' => true,
                            ]);
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            echo $form->field($commentForm, 'author_email')->textInput([
                                'type' => 'email',
                                'placeholder' => T::t('Your email (not published)'),
                                'required' => true,
                            ]);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                }

                echo $form->field($commentForm, 'body')->textarea([
                    'rows' => 4,
                    'placeholder' => T::t('Write your comment...'),
                    'required' => true,
                ]);

                echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center']);
                    echo Html::beginTag('div', ['id' => 'reply-indicator', 'class' => 'd-none']);
                        echo Html::tag('span', '', ['class' => 'text-muted']);
                        echo Html::a(T::t('Cancel'), '#', [
                            'class' => 'btn btn-sm btn-link',
                            'id' => 'cancel-reply',
                        ]);
                    echo Html::endTag('div');

                    echo Html::submitButton(
                        Html::tag('i', '', ['class' => 'fas fa-paper-plane me-2']) . T::t('Submit'),
                        ['class' => 'btn btn-primary']
                    );
                echo Html::endTag('div');

                ActiveForm::end();
            echo Html::endTag('div');
        echo Html::endTag('div');
    } elseif ($isGuest) {
        echo Html::beginTag('div', ['class' => 'alert alert-info mb-4']);
            echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
            $loginLink = Html::a(T::t('log in'), ['/site/login']);
            echo strtr(T::t('Please {login} to leave a comment.'), ['{login}' => $loginLink]);
        echo Html::endTag('div');
    }

    // Message container
    echo Html::tag('div', '', ['id' => 'comment-message', 'class' => 'd-none mb-4']);

    // Comments list
    if (!empty($comments)) {
        echo Html::beginTag('div', ['class' => 'comments-list']);
        foreach ($comments as $comment) {
            echo renderComment($comment, $enableReplies, 0);
        }
        echo Html::endTag('div');
    } else {
        echo Html::beginTag('div', ['class' => 'text-muted text-center py-4']);
            echo Html::tag('i', '', ['class' => 'fas fa-comments fa-2x mb-2 d-block']);
            echo T::t('Be the first to comment!');
        echo Html::endTag('div');
    }

echo Html::endTag('div');

/**
 * Render a single comment with replies
 */
function renderComment($comment, $enableReplies, $depth)
{
    $maxDepth = \app\helpers\ContentHelper::getConfig('comments.maxDepth', 3);
    $html = '';

    $marginClass = $depth > 0 ? 'ms-4' : '';

    $html .= Html::beginTag('div', ['class' => 'comment-item card mb-3 ' . $marginClass, 'id' => 'comment-' . $comment->id]);
        $html .= Html::beginTag('div', ['class' => 'card-body']);

            // Comment header
            $html .= Html::beginTag('div', ['class' => 'd-flex justify-content-between mb-2']);
                $html .= Html::beginTag('div', ['class' => 'd-flex align-items-center']);
                    // Avatar
                    if ($comment->user) {
                        $html .= Html::img($comment->user->getAvatarUrl(), [
                            'class' => 'rounded-circle me-2',
                            'width' => 32,
                            'height' => 32,
                        ]);
                    } else {
                        $html .= Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-user']), [
                            'class' => 'rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center me-2',
                            'style' => 'width: 32px; height: 32px',
                        ]);
                    }
                    $html .= Html::beginTag('div');
                        $html .= Html::tag('strong', Html::encode($comment->getAuthorDisplayName()));
                        $html .= Html::tag('small', ' ' . $comment->getTimeAgo(), ['class' => 'text-muted']);
                    $html .= Html::endTag('div');
                $html .= Html::endTag('div');

                // Reply button
                if ($enableReplies && $depth < $maxDepth) {
                    $html .= Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-reply me-1']) . \app\helpers\T::t('Reply'),
                        '#comment-form',
                        [
                            'class' => 'btn btn-sm btn-outline-secondary reply-btn',
                            'data-comment-id' => $comment->id,
                            'data-author' => Html::encode($comment->getAuthorDisplayName()),
                        ]
                    );
                }
            $html .= Html::endTag('div');

            // Comment body
            $html .= Html::tag('div', nl2br(Html::encode($comment->body)), ['class' => 'comment-body']);

        $html .= Html::endTag('div');
    $html .= Html::endTag('div');

    // Render replies
    $replies = $comment->getReplies()->all();
    foreach ($replies as $reply) {
        $html .= renderComment($reply, $enableReplies, $depth + 1);
    }

    return $html;
}

// JavaScript for comment form
$commentUrl = Url::to(['/content/comment']);
$replyingToText = T::t('Replying to');
$errorMessage = T::t('An error occurred. Please try again.');
$js = <<<JS
// Reply button handling
$(document).on('click', '.reply-btn', function(e) {
    e.preventDefault();
    var commentId = $(this).data('comment-id');
    var author = $(this).data('author');

    $('#comment-parent-id').val(commentId);
    $('#reply-indicator').removeClass('d-none').find('span').text('{$replyingToText} ' + author);

    $('html, body').animate({
        scrollTop: $('#comment-form').offset().top - 100
    }, 500);
});

// Cancel reply
$('#cancel-reply').on('click', function(e) {
    e.preventDefault();
    $('#comment-parent-id').val('');
    $('#reply-indicator').addClass('d-none');
});

// AJAX form submission
$('#comment-form').on('beforeSubmit', function(e) {
    e.preventDefault();

    var form = $(this);
    var messageDiv = $('#comment-message');

    $.ajax({
        url: '{$commentUrl}',
        type: 'POST',
        data: form.serialize(),
        success: function(response) {
            if (response.success) {
                messageDiv.removeClass('d-none alert-danger').addClass('alert alert-success').html(response.message);
                form[0].reset();
                $('#comment-parent-id').val('');
                $('#reply-indicator').addClass('d-none');

                // Reload page after 2 seconds if approved
                if (response.status === 'approved') {
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                }
            } else {
                messageDiv.removeClass('d-none alert-success').addClass('alert alert-danger').html(response.message);
            }
        },
        error: function() {
            messageDiv.removeClass('d-none alert-success').addClass('alert alert-danger').html('{$errorMessage}');
        }
    });

    return false;
});
JS;
$this->registerJs($js);
