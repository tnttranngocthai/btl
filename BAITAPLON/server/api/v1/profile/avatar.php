<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['POST', 'DELETE']);
api_call(function () use ($method) {
    $controller = api_controller('SharedController');
    if ($method === 'POST') { $controller->uploadAvatar(); }
    $controller->deleteAvatar();
});
