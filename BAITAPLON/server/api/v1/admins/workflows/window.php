<?php
require_once __DIR__ . '/../../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    if ($method === 'GET') { $controller->adminWorkflowWindow(); }
    $action = api_param('action');
    if ($action === '') { $action = api_action(); }
    if ($action === 'open') { $controller->adminOpenWorkflowWindow(); }
    if ($action === 'close') { $controller->adminCloseWorkflowWindow(); }
    if ($action === 'remind') { $controller->adminSendWorkflowReminders(); }
    api_invalid_action(['open', 'close', 'remind']);
});
