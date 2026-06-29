<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    if ($method === 'GET') { $controller->adminPendingCorrectionRequests(); }
    $requestId = api_require_param('request_id', ['id']);
    $action = api_param('action');
    if ($action === '') { $action = api_action(); }
    if ($action === 'approve') { $controller->adminApproveCorrection($requestId); }
    if ($action === 'reject') { $controller->adminRejectCorrection($requestId); }
    api_invalid_action(['approve', 'reject']);
});
