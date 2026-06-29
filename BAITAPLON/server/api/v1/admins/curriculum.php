<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    if ($method === 'GET') {
        if (api_param('action') === 'filters') { $controller->adminCurriculumFilters(); }
        $controller->adminCurriculum();
    }
    $courseId = api_require_param('course_id', ['id']);
    $controller->adminUpdateCurriculumCourse($courseId);
});
