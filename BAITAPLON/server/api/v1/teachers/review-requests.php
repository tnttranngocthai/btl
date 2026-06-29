<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('TeacherController');
    $action = api_param('action');
    if ($method === 'GET') {
        if ($action === 'assigned') { $controller->teacherAssignedReviewRequests(); }
        if ($action === 'history') { $controller->teacherReviewHistory(); }
        api_invalid_action(['assigned', 'history']);
    }
    $requestId = api_require_param('request_id', ['id']);
    $controller->teacherRespondReview($requestId);
});
