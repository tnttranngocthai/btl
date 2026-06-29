<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    $teacherId = api_param('teacher_id', ['id']);
    $action = api_param('action');
    if ($method === 'GET') {
        if ($action === 'meta') { $controller->adminTeacherMeta(); }
        if ($action === 'export') { $controller->adminExportTeachers(); }
        if ($action === 'schedules') {
            $teacherId = api_require_param('teacher_id', ['id']);
            $controller->adminTeacherSchedules($teacherId);
        }
        if ($teacherId !== '') { $controller->adminTeacherDetail($teacherId); }
        $controller->adminTeachers();
    }
    if ($method === 'POST') {
        if ($action === 'import') { $controller->adminImportTeachers(); }
        $controller->adminCreateTeacher();
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        $teacherId = api_require_param('teacher_id', ['id']);
        $controller->adminUpdateTeacher($teacherId);
    }
    if ($method === 'DELETE') {
        $teacherId = api_require_param('teacher_id', ['id']);
        $controller->adminDeleteTeacher($teacherId);
    }
});
