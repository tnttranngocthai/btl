<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    if ($method === 'GET') {
        if (api_param('action') === 'filters') { $controller->adminTrainingScoreFilters(); }
        $controller->adminTrainingScores();
    }
    $userId = api_require_param('user_id');
    $termId = api_require_param('term_id');
    if ($method === 'POST') {
        if (api_param('action') === 'reset') { $controller->adminResetTrainingScore($userId, $termId); }
        api_invalid_action(['reset']);
    }
    $controller->adminUpdateTrainingScore($userId, $termId);
});
