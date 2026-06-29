<?php
require_once __DIR__ . '/../../bootstrap.php';
api_allow('POST');
api_call(function () {
    $controller = api_controller('TeacherController');
    if (api_param('action') === 'batch') { $controller->createTeacherBatchCorrectionRequest(); }
    $controller->createTeacherCorrectionRequest();
});
