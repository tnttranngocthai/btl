<?php
require_once __DIR__ . '/../../../bootstrap.php';
api_allow('GET');
api_call(function () {
    $controller = api_controller('StudentController');
    $action = api_param('action');
    if ($action === 'filters') { $controller->studentTrainingScoreFilters(); }
    if ($action === 'export') { $controller->studentExportTrainingScores(); }
    $controller->studentTrainingScores();
});
