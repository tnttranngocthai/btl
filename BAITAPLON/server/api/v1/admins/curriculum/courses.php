<?php
require_once __DIR__ . '/../../../bootstrap.php';
api_allow(['PUT', 'PATCH']);
api_call(function () {
    $courseId = api_require_param('course_id', ['id']);
    api_controller('AdminController')->adminUpdateCurriculumCourse($courseId);
});
