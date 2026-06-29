<?php
require_once __DIR__ . '/../../../bootstrap.php';
$method = api_method();
api_allow(['POST', 'DELETE']);
api_call(function () use ($method) {
    $userId = api_require_param('user_id', ['id']);
    $controller = api_controller('SharedController');
    if ($method === 'POST') { $controller->adminUploadUserAvatar($userId); }
    $controller->adminDeleteUserAvatar($userId);
});
