<?php
require_once __DIR__ . '/../../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'PUT', 'PATCH']);
api_call(function () use ($method) {
    if ($method === 'GET') { api_controller('StudentController')->studentProfile(); }
    api_controller('SharedController')->updateStudentProfile();
});
