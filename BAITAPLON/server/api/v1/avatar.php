<?php
require_once __DIR__ . '/../bootstrap.php';
api_allow('GET');
api_call(function () {
    $userId = api_require_param('user_id', ['id']);
    api_controller('SharedController')->serveAvatar($userId);
});
