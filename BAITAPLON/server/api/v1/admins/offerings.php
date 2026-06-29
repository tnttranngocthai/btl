<?php
require_once __DIR__ . '/../../bootstrap.php';
api_allow('GET');
api_call(function () {
    $offeringId = api_require_param('offering_id', ['id']);
    $action = api_param('action');
    if ($action === 'grades') { api_controller('AdminController')->adminOfferingGrades($offeringId); }
    api_invalid_action(['grades']);
});
