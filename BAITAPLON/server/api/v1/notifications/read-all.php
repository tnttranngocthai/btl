<?php
require_once __DIR__ . '/../../bootstrap.php';
api_allow('POST');
api_call(function () { api_controller('SharedController')->markAllNotificationsRead(); });
