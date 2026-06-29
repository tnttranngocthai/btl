<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    $action = api_param('action');
    if ($method === 'GET') {
        if ($action === 'window') { $controller->adminWorkflowWindow(); }
        $controller->adminWorkflows();
    }
    if ($method === 'POST') {
        if ($action === 'open') { $controller->adminOpenWorkflowWindow(); }
        if ($action === 'close') { $controller->adminCloseWorkflowWindow(); }
        if ($action === 'remind') { $controller->adminSendWorkflowReminders(); }
        api_invalid_action(['open', 'close', 'remind']);
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        if ($action === 'window') {
            $state = api_action();
            if ($state === 'open') { $controller->adminOpenWorkflowWindow(); }
            if ($state === 'close') { $controller->adminCloseWorkflowWindow(); }
            if ($state === 'remind') { $controller->adminSendWorkflowReminders(); }
            api_invalid_action(['open', 'close', 'remind']);
        }
        $offeringId = api_require_param('offering_id', ['id']);
        $controller->adminUpdateWorkflowStatus($offeringId);
    }
});
