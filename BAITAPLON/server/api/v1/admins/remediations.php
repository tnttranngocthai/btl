<?php
require_once __DIR__ . '/../../bootstrap.php';
api_allow('GET');
api_call(function () {
    $controller = api_controller('AdminController');
    if (api_param('action') === 'filters') { $controller->adminRemediationFilters(); }
    $controller->adminRemediations();
});
