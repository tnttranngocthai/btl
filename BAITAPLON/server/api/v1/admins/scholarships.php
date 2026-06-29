<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST']);
api_call(function () use ($method) {
    $controller = api_controller('AdminController');
    if ($method === 'GET') {
        if (api_param('action') === 'filters') { $controller->adminScholarshipFilters(); }
        $controller->adminScholarships();
    }
    if (api_param('action') === 'notify') { $controller->adminNotifyScholarships(); }
    api_invalid_action(['notify']);
});
