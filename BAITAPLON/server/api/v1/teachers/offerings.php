<?php
require_once __DIR__ . '/../../bootstrap.php';
$method = api_method();
api_allow(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
api_call(function () use ($method) {
    $controller = api_controller('TeacherController');
    $offeringId = api_require_param('offering_id', ['id']);
    $studentId = api_param('student_id');
    $action = api_param('action');

    if ($method === 'GET') {
        if ($action === 'roster_export') { $controller->teacherExportRoster($offeringId); }
        if ($action === 'roster') { $controller->teacherOfferingRoster($offeringId); }
        if ($action === 'students_export' || $action === 'grades_export') { $controller->teacherExportGrades($offeringId); }
        if ($action === 'enrollment') {
            $studentId = api_require_param('student_id');
            $controller->teacherEnrollmentDetail($offeringId, $studentId);
        }
        if ($action === 'students') { $controller->teacherStudents($offeringId); }
        api_invalid_action(['students', 'students_export', 'roster', 'roster_export', 'enrollment']);
    }

    if ($method === 'POST') {
        if ($action === 'submit') { $controller->teacherSubmitOffering($offeringId); }
        if ($action === 'request_reopen') { $controller->teacherRequestReopen($offeringId); }
        if ($action === 'students') { $controller->teacherCreateEnrollment($offeringId); }
        if ($action === 'grades_import') { $controller->teacherImportGrades($offeringId); }
        if ($action === 'exam_approve') {
            $studentId = api_require_param('student_id');
            $controller->teacherApproveImportedExamScore($offeringId, $studentId);
        }
        if ($action === 'exam_reject') {
            $studentId = api_require_param('student_id');
            $controller->teacherRejectImportedExamScore($offeringId, $studentId);
        }
        api_invalid_action(['submit', 'request_reopen', 'students', 'grades_import', 'exam_approve', 'exam_reject']);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        if ($action === 'submit' || $action === 'request_reopen') {
            if ($action === 'submit') { $controller->teacherSubmitOffering($offeringId); }
            $controller->teacherRequestReopen($offeringId);
        }
        if ($action === 'grade') {
            $studentId = api_require_param('student_id');
            $controller->saveGrade($offeringId, $studentId);
        }
        if ($action === 'enrollment') {
            $studentId = api_require_param('student_id');
            $controller->teacherUpdateEnrollment($offeringId, $studentId);
        }
        if ($action === 'exam_score') {
            $studentId = api_require_param('student_id');
            $state = api_action();
            if ($state === 'approve') { $controller->teacherApproveImportedExamScore($offeringId, $studentId); }
            if ($state === 'reject') { $controller->teacherRejectImportedExamScore($offeringId, $studentId); }
            api_invalid_action(['approve', 'reject']);
        }
        api_invalid_action(['submit', 'request_reopen', 'grade', 'enrollment', 'exam_score']);
    }

    if ($method === 'DELETE') {
        if ($action === 'enrollment') {
            $studentId = api_require_param('student_id');
            $controller->teacherDeleteEnrollment($offeringId, $studentId);
        }
        api_invalid_action(['enrollment']);
    }
});
