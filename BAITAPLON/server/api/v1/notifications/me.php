<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('SharedController');
    if ($method === 'GET') { $controller->myNotifications(); }
    $action = api_action();
    if ($action === 'read_all' || $action === 'read') { $controller->markAllNotificationsRead(); }
    api_invalid_action(['read_all']);
});
