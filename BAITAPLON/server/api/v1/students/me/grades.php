<?php
require_once __DIR__ . '/../../../bootstrap.php';
api_allow('GET');
api_call(function () {
    $controller = api_controller('StudentController');
    $action = api_param('action');
    $courseId = api_param('course_id', ['id']);
    if ($action === 'filters') { $controller->studentGradeFilters(); }
    if ($action === 'export') { $controller->studentExportGrades(); }
    if ($courseId !== '') { $controller->studentGradeDetail($courseId); }
    $controller->studentGrades();
});
