<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    $controller = api_controller('SharedController');
    if ($method === 'GET') { $controller->mySettings(); }
    $controller->updateMySettings();
});
