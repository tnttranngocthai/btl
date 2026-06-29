<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    $classId = api_param('class_id', ['id']);
    $action = api_param('action');
    if ($method === 'GET') {
        if ($action === 'meta') { $controller->adminClassMeta(); }
        if ($action === 'export') { $controller->adminExportClasses(); }
        if ($action === 'offerings') {
            $classId = api_require_param('class_id', ['id']);
            $controller->adminClassOfferings($classId);
        }
        if ($classId !== '') { $controller->adminClassDetail($classId); }
        $controller->adminClasses();
    }
    if ($method === 'POST') {
        if ($action === 'import') { $controller->adminImportClasses(); }
        if ($action === 'homeroom_teacher') {
            $classId = api_require_param('class_id', ['id']);
            $controller->adminAssignHomeroomTeacher($classId);
        }
        $controller->adminCreateClass();
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        if ($action === 'homeroom_teacher') {
            $classId = api_require_param('class_id', ['id']);
            $controller->adminAssignHomeroomTeacher($classId);
        }
        api_invalid_action(['homeroom_teacher']);
    }
});
