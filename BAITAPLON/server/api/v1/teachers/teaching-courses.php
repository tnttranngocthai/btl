<?php
require_once __DIR__ . '/../../bootstrap.php';
api_allow('GET');
api_call(function () {
    $controller = api_controller('TeacherController');
    if (api_param('action') === 'export') { $controller->teacherExportTeachingCourses(); }
    $controller->teacherTeachingCourses();
});
