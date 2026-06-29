<?php
require_once __DIR__ . '/../../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST']);
api_call(function () use ($method) {
    $controller = api_controller('StudentController');
    if ($method === 'GET') { $controller->studentReviewRequests(); }
    $controller->createStudentReviewRequest();
});
