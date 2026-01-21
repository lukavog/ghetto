<?php

/**
 * QR Scanner View for Event Check-in
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 */

use yii\bootstrap5\Html;
use yii\helpers\Url;
use app\helpers\T;

$this->title = T::t('Check-in Scanner: {event}', ['event' => $event->content->title]);

echo Html::beginTag('div', ['class' => 'admin-event-registrations-scanner']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Registrations'),
            ['event', 'event_id' => $event->id],
            ['class' => 'btn btn-outline-secondary']
        );
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row']);

        // Scanner
        echo Html::beginTag('div', ['class' => 'col-md-6']);
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', T::t('Scan QR Code'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    // Manual entry
                    echo Html::beginTag('div', ['class' => 'mb-4']);
                        echo Html::tag('label', T::t('Or enter token manually:'), ['class' => 'form-label']);
                        echo Html::beginTag('div', ['class' => 'input-group']);
                            echo Html::textInput('token', '', ['class' => 'form-control', 'id' => 'manual-token', 'placeholder' => T::t('Check-in token...')]);
                            echo Html::button(T::t('Check In'), ['class' => 'btn btn-primary', 'id' => 'manual-checkin-btn']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                    // Camera placeholder
                    echo Html::beginTag('div', ['id' => 'scanner-container', 'class' => 'text-center p-5 bg-light rounded']);
                        echo Html::tag('i', '', ['class' => 'fas fa-camera fa-3x text-muted mb-3']);
                        echo Html::tag('p', T::t('QR scanning requires a camera-enabled device.'), ['class' => 'text-muted mb-0']);
                        echo Html::tag('p', T::t('Use manual token entry above or scan with a separate QR reader app.'), ['class' => 'text-muted small']);
                    echo Html::endTag('div');

                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Results
        echo Html::beginTag('div', ['class' => 'col-md-6']);
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', T::t('Scan Result'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo Html::beginTag('div', ['id' => 'scan-result', 'class' => 'text-center p-4']);
                        echo Html::tag('i', '', ['class' => 'fas fa-qrcode fa-3x text-muted mb-3']);
                        echo Html::tag('p', T::t('Waiting for scan...'), ['class' => 'text-muted mb-0']);
                    echo Html::endTag('div');

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Recent check-ins
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::tag('div', Html::tag('h5', T::t('Recent Check-ins'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['id' => 'recent-checkins']);
                        echo Html::tag('p', T::t('No check-ins yet.'), ['class' => 'text-muted mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript for check-in
$processUrl = Url::to(['process-scan']);
$csrfToken = Yii::$app->request->csrfToken;
$successText = T::t('Checked in successfully!');
$errorText = T::t('Check-in failed');

$js = <<<JS
var recentCheckins = [];

function processToken(token) {
    if (!token) return;

    $.ajax({
        url: '{$processUrl}',
        type: 'POST',
        data: { token: token, _csrf: '{$csrfToken}' },
        success: function(response) {
            displayResult(response);
            if (response.success && response.registration) {
                addToRecent(response.registration);
            }
        },
        error: function() {
            displayResult({ success: false, message: '{$errorText}' });
        }
    });
}

function displayResult(response) {
    var container = $('#scan-result');
    var html = '';

    if (response.success) {
        html = '<div class="text-center text-success">' +
            '<i class="fas fa-check-circle fa-4x mb-3"></i>' +
            '<h4>' + response.message + '</h4>';
        if (response.registration) {
            html += '<p class="mb-0"><strong>' + response.registration.name + '</strong></p>' +
                '<p class="text-muted">' + response.registration.ticket + '</p>';
        }
        html += '</div>';
    } else {
        html = '<div class="text-center text-danger">' +
            '<i class="fas fa-times-circle fa-4x mb-3"></i>' +
            '<h4>' + response.message + '</h4>';
        if (response.registration) {
            html += '<p class="mb-0"><strong>' + response.registration.name + '</strong></p>' +
                '<p class="text-muted">' + response.registration.ticket + '</p>';
        }
        html += '</div>';
    }

    container.html(html);

    // Auto-clear after 5 seconds
    setTimeout(function() {
        container.html('<i class="fas fa-qrcode fa-3x text-muted mb-3"></i>' +
            '<p class="text-muted mb-0">Waiting for scan...</p>');
    }, 5000);
}

function addToRecent(registration) {
    recentCheckins.unshift(registration);
    if (recentCheckins.length > 10) recentCheckins.pop();

    var html = '<ul class="list-group list-group-flush">';
    for (var i = 0; i < recentCheckins.length; i++) {
        var r = recentCheckins[i];
        html += '<li class="list-group-item d-flex justify-content-between align-items-center">' +
            '<span>' + r.name + '</span>' +
            '<span class="badge bg-primary">' + r.ticket + '</span>' +
            '</li>';
    }
    html += '</ul>';

    $('#recent-checkins').html(html);
}

// Manual check-in button
$('#manual-checkin-btn').on('click', function() {
    var token = $('#manual-token').val().trim();
    if (token) {
        processToken(token);
        $('#manual-token').val('');
    }
});

// Enter key in manual input
$('#manual-token').on('keypress', function(e) {
    if (e.which === 13) {
        e.preventDefault();
        $('#manual-checkin-btn').click();
    }
});
JS;

$this->registerJs($js);
