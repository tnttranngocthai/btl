<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    $action = api_param('action');
    if ($method === 'GET') {
        if ($action === 'responded') { $controller->adminTeacherRespondedReviewRequests(); }
        $controller->adminPendingReviewRequests();
    }
    $requestId = api_require_param('request_id', ['id']);
    if ($action === '') { $action = api_action(); }
    if ($action === 'forward') { $controller->adminForwardReview($requestId); }
    if ($action === 'reject') { $controller->adminRejectReview($requestId); }
    if ($action === 'finalize') { $controller->adminFinalizeReview($requestId); }
    api_invalid_action(['forward', 'reject', 'finalize']);
});
