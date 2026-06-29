<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    $studentId = api_param('student_id', ['id']);
    $action = api_param('action');
    if ($method === 'GET') {
        if ($action === 'meta') { $controller->adminStudentMeta(); }
        if ($action === 'export') { $controller->adminExportStudents(); }
        if ($studentId !== '') { $controller->adminStudentDetail($studentId); }
        $controller->adminStudents();
    }
    if ($method === 'POST') {
        if ($action === 'import') { $controller->adminImportStudents(); }
        $controller->adminCreateStudent();
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        $studentId = api_require_param('student_id', ['id']);
        $controller->adminUpdateStudent($studentId);
    }
    if ($method === 'DELETE') {
        $studentId = api_require_param('student_id', ['id']);
        $controller->adminDeleteStudent($studentId);
    }
});
