<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    $action = api_param('action');
    $assignmentId = api_param('assignment_id', ['id']);
    if ($method === 'GET') {
        if ($action === 'assignments') {
            if ($assignmentId !== '') { $controller->adminDepartmentAssignmentDetail($assignmentId); }
            $controller->adminDepartmentAssignments();
        }
        if ($action === 'logs') { $controller->adminDepartmentLogs(); }
        $controller->adminDepartmentsMeta();
    }
    if ($method === 'POST') {
        if ($action === 'assignments') { $controller->adminCreateDepartmentAssignment(); }
        api_invalid_action(['assignments']);
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        if ($action === 'assignments') {
            $assignmentId = api_require_param('assignment_id', ['id']);
            $controller->adminUpdateDepartmentAssignment($assignmentId);
        }
        api_invalid_action(['assignments']);
    }
    if ($method === 'DELETE') {
        if ($action === 'assignments') {
            $assignmentId = api_require_param('assignment_id', ['id']);
            $controller->adminDeleteDepartmentAssignment($assignmentId);
        }
        api_invalid_action(['assignments']);
    }
});
