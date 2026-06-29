<?php
require_once __DIR__ . '/../../bootstrap.php';
api_allow(['POST', 'PUT', 'PATCH']);
api_call(function () {
    $controller = api_controller('TeacherController');
    $requestId = api_require_param('request_id', ['id']);
    $action = api_action();
    if ($action === '') { $action = api_param('action'); }
    if ($action === 'approve') { $controller->approveDepartmentCorrection($requestId); }
    if ($action === 'reject') { $controller->rejectDepartmentCorrection($requestId); }
    api_invalid_action(['approve', 'reject']);
});
