<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('TeacherController');
    if ($method === 'GET') {
        if (api_param('action') === 'classes') { $controller->teacherTrainingClasses(); }
        $controller->teacherTrainingScores();
    }
    $userId = api_require_param('user_id');
    $termId = api_require_param('term_id');
    $controller->teacherUpdateTrainingScore($userId, $termId);
});
