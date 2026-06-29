<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    $action = api_param('action');
    if ($method === 'GET') {
        if ($action === 'faculties') { $controller->adminCourseOfferingFaculties(); }
        if ($action === 'majors') { $controller->adminCourseOfferingMajors(); }
        if ($action === 'classes') { $controller->adminCourseOfferingClasses(); }
        if ($action === 'teachers') { $controller->adminCourseOfferingTeachers(); }
        if ($action === 'setup') { $controller->adminCourseOfferingSetup(); }
        api_invalid_action(['faculties', 'majors', 'classes', 'teachers', 'setup']);
    }
    if ($action === 'bulk') { $controller->adminStoreCourseOfferings(); }
    api_invalid_action(['bulk']);
});
