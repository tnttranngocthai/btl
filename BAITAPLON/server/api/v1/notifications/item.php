<?php
require_once __DIR__ . '/../../bootstrap.php';
api_allow(['POST', 'PATCH', 'PUT']);
api_call(function () {
    $notificationId = api_require_param('notification_id', ['id']);
    api_controller('SharedController')->markNotificationRead($notificationId);
});
