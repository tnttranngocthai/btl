<?php
require_once __DIR__ . '/../../../bootstrap.php';
api_allow('GET');
api_call(function () { api_controller('TeacherController')->teacherDepartmentFinalEntryMeta(); });
