<?php
/**
 * TeacherController
 * Handles all teacher-facing endpoints: offerings, grade entry, correction requests.
 */

require_once __DIR__ . '/BaseController.php';

class TeacherController extends BaseController
{
    private function mapGradeEntryStudents(array $students, $teacherId)
    {
        foreach ($students as &$student) {
            $permissions = $this->gradeModel->getGradePermissions(
                $teacherId,
                $student['offering_id'] ?? '',
                $student['user_id'] ?? ''
            );
            $student['permissions'] = $permissions;
            $student['exam_mode'] = $permissions['exam_mode'] ?? ($student['exam_mode'] ?? 'standard');
        }
        unset($student);

        return $students;
    }

    public function teacherProfile()
        {
            list($user) = $this->requireAuth('teacher');
            $profile = $this->apiModel->getTeacherProfile($user['user_id']);
            $this->json([
                'success' => true,
                'data' => $profile
            ]);
        }

    public function teacherOfferings()
        {
            list($user) = $this->requireAuth('teacher');
            $this->json([
                'success' => true,
                'data' => $this->apiModel->getTeacherOfferings($user['user_id'])
            ]);
        }

    public function teacherComputerExamApprovals()
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->gradeModel->isTeacherDepartmentHead($user['user_id'])) {
                $this->json(['success' => false, 'message' => 'Chi truong bo mon moi duoc duyet diem thi may.'], 403);
            }
            $termId = trim($_GET['term_id'] ?? '');
            $courseId = trim($_GET['course_id'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
            $status = trim($_GET['status'] ?? 'pending_head');
            if (!in_array($status, ['pending_head', 'approved_head', 'rejected_head', 'all'], true)) {
                $status = 'pending_head';
            }

            $filters = $this->gradeModel->getComputerExamApprovalFilters($user['user_id'], $termId, $courseId);
            $rows = $this->resultToArray($this->gradeModel->getComputerExamApprovalRows($user['user_id'], $termId, $courseId, $classId, $status));
            $summaryRows = $this->resultToArray($this->gradeModel->getComputerExamApprovalRows($user['user_id'], $termId, $courseId, $classId, 'all'));
            $summary = [
                'total' => count($summaryRows),
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0
            ];
            foreach ($summaryRows as $row) {
                if (($row['import_status'] ?? '') === 'pending_head') {
                    $summary['pending']++;
                } elseif (($row['import_status'] ?? '') === 'approved_head') {
                    $summary['approved']++;
                } elseif (($row['import_status'] ?? '') === 'rejected_head') {
                    $summary['rejected']++;
                }
            }

            $this->json([
                'success' => true,
                'data' => [
                    'filters' => [
                        'terms' => $this->resultToArray($filters['terms']),
                        'courses' => $this->resultToArray($filters['courses']),
                        'classes' => $this->resultToArray($filters['classes'])
                    ],
                    'selected' => [
                        'term_id' => $termId,
                        'course_id' => $courseId,
                        'class_id' => $classId,
                        'status' => $status
                    ],
                    'summary' => $summary,
                    'rows' => $rows
                ]
            ]);
        }

    public function teacherGradeEntryMeta()
        {
            list($user) = $this->requireAuth('teacher');
            $termId = trim($_GET['term_id'] ?? '');
            $courseId = trim($_GET['course_id'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
            $loadStudents = trim((string)($_GET['load_students'] ?? '1')) !== '0';
            $teacherId = $user['user_id'];
    
            $approvedPermissions = $this->gradeModel->getApprovedPermissionsForSelection($teacherId, $termId, $courseId, $classId);
            $approvedPermissionUsers = array_values(array_map(function ($item) {
                return $item['student_id'];
            }, $approvedPermissions));
            $primaryDepartmentContext = $this->gradeModel->getTeacherPrimaryDepartmentContext($teacherId);
            $departmentContext = $courseId === ''
                ? $primaryDepartmentContext
                : $this->gradeModel->getDepartmentContextForCourse($teacherId, $courseId);
            $shouldLoadRows = $loadStudents && $termId !== '' && $courseId !== '' && $classId !== '';
            $students = $shouldLoadRows
                ? $this->mapGradeEntryStudents(
                    $this->resultToArray($this->gradeModel->getStudents($termId, $courseId, $classId, $teacherId, true)),
                    $teacherId
                )
                : [];
            $selectedOfferingId = '';
            $selectedExamMode = 'standard';
            $selectedPermissions = null;
            if (!empty($students)) {
                $selectedOfferingId = $students[0]['offering_id'] ?? '';
                $selectedExamMode = $students[0]['exam_mode'] ?? 'standard';
                $selectedPermissions = $students[0]['permissions'] ?? null;
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'terms' => $this->resultToArray($this->gradeModel->getAcademicTerms()),
                    'courses' => $this->resultToArray($this->gradeModel->getCoursesByTeacher($teacherId, $termId, true)),
                    'classes' => $this->resultToArray($this->gradeModel->getClassByTeacher($teacherId, $termId, $courseId, true)),
                    'students' => $students,
                    'selected_term' => $termId,
                    'selected_course' => $courseId,
                    'selected_class' => $classId,
                    'selected_offering_id' => $selectedOfferingId,
                    'selected_exam_mode' => $selectedExamMode,
                    'selected_permissions' => $selectedPermissions,
                    'workflow' => $shouldLoadRows
                        ? $this->gradeModel->getWorkflowBySelection($termId, $courseId, $classId, $teacherId, true)
                        : null,
                    'global_window' => $this->gradeModel->getActiveGlobalWindow(),
                    'current_term_id' => $this->gradeModel->getCurrentActiveTermId(),
                    'approved_permissions' => $approvedPermissions,
                    'approved_permission_users' => $approvedPermissionUsers,
                    'approved_correction_requests' => $this->resultToArray($this->gradeModel->getApprovedRequestsByTeacher($teacherId)),
                    'pending_correction_requests' => $this->resultToArray($this->gradeModel->getPendingRequestsByTeacher($teacherId)),
                    'department_pending_corrections' => $this->resultToArray($this->gradeModel->getDepartmentPendingCorrections($teacherId)),
                    'department_context' => $departmentContext,
                    'primary_department_context' => $primaryDepartmentContext,
                    'is_department_head' => (int)($primaryDepartmentContext['is_department_head'] ?? 0),
                    'score_policy' => $this->gradeModel->getScorePolicyBySelection($termId, $courseId, $classId),
                    'assigned_review_requests' => $this->resultToArray($this->teacherStatsModel->getAssignedReviewRequests($teacherId, 8)),
                    'role_and_name' => $this->resultToArray($this->reviewModel->getUserprofileById($teacherId))
                ]
            ]);
        }

    public function teacherDepartmentFinalEntryMeta()
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->gradeModel->isTeacherDepartmentHead($user['user_id'])) {
                $this->json(['success' => false, 'message' => 'Chi truong bo mon moi duoc nhap diem cuoi ky cho giang vien khac.'], 403);
            }

            $termId = trim($_GET['term_id'] ?? '');
            $courseId = trim($_GET['course_id'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
            $ownedTeacherId = trim($_GET['teacher_id'] ?? '');
            $loadStudents = trim((string)($_GET['load_students'] ?? '1')) !== '0';
            $teacherId = $user['user_id'];

            $filters = $this->gradeModel->getDepartmentFinalEntryFilters($teacherId, $termId, $courseId, $ownedTeacherId);
            $offerings = $this->resultToArray($this->gradeModel->getDepartmentFinalEntryOfferings($teacherId, $termId, $courseId, $classId, $ownedTeacherId));

            $selectedOffering = null;
            foreach ($offerings as $offering) {
                if (
                    ($termId === '' || (string)($offering['term_id'] ?? '') === $termId) &&
                    ($courseId === '' || (string)($offering['course_id'] ?? '') === $courseId) &&
                    ($classId === '' || (string)($offering['class_id'] ?? '') === $classId)
                ) {
                    $selectedOffering = $offering;
                    break;
                }
            }

            $shouldLoadRows = $loadStudents && $termId !== '' && $courseId !== '' && $classId !== '' && !empty($selectedOffering);
            $students = $shouldLoadRows
                ? $this->mapGradeEntryStudents(
                    $this->resultToArray($this->gradeModel->getStudents($termId, $courseId, $classId, $teacherId)),
                    $teacherId
                )
                : [];

            $selectedPermissions = !empty($students) ? ($students[0]['permissions'] ?? null) : null;

            $summary = [
                'total_offerings' => count($offerings),
                'selected_students' => count($students),
                'pending' => 0,
                'locked' => 0
            ];
            foreach ($offerings as $offering) {
                $status = (string)($offering['workflow_status'] ?? 'draft');
                if ($status === 'pending') {
                    $summary['pending']++;
                } elseif ($status === 'locked') {
                    $summary['locked']++;
                }
            }

            $this->json([
                'success' => true,
                'data' => [
                    'filters' => [
                        'terms' => $this->resultToArray($filters['terms']),
                        'courses' => $this->resultToArray($filters['courses']),
                        'classes' => $this->resultToArray($filters['classes']),
                        'teachers' => $this->resultToArray($filters['teachers'])
                    ],
                    'offerings' => $offerings,
                    'students' => $students,
                    'selected' => [
                        'term_id' => $termId,
                        'course_id' => $courseId,
                        'class_id' => $classId,
                        'teacher_id' => $ownedTeacherId
                    ],
                    'selected_offering' => $selectedOffering,
                    'selected_permissions' => $selectedPermissions,
                    'global_window' => $this->gradeModel->getActiveGlobalWindow(),
                    'current_term_id' => $this->gradeModel->getCurrentActiveTermId(),
                    'is_department_head' => 1,
                    'score_policy' => $this->gradeModel->getScorePolicyBySelection($termId, $courseId, $classId),
                    'summary' => $summary
                ]
            ]);
        }

    public function teacherSubmitOffering($offeringId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            $workflow = $this->gradeModel->getWorkflowByOffering($offeringId);
            $status = $workflow['status'] ?? 'draft';
            if (!in_array($status, ['draft', 'reopened'], true)) {
                $this->json(['success' => false, 'message' => 'Only draft or reopened offerings can be submitted.'], 422);
            }
            $ok = $this->gradeModel->setWorkflowStatus($offeringId, 'pending', $user['user_id'], 'Giang vien gui cho duyet');
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot submit offering workflow.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Offering submitted for review successfully.',
                'data' => $this->gradeModel->getWorkflowByOffering($offeringId)
            ]);
        }

    public function teacherRequestReopen($offeringId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            $data = $this->getRequestData();
            $note = trim($data['reopen_note'] ?? $data['note'] ?? 'Yeu cau mo lai de dieu chinh diem');
            $workflow = $this->gradeModel->getWorkflowByOffering($offeringId);
            $status = $workflow['status'] ?? 'draft';
            if ($status !== 'locked') {
                $this->json(['success' => false, 'message' => 'Only locked offerings can request reopen.'], 422);
            }
            $ok = $this->gradeModel->setWorkflowStatus($offeringId, 'pending', $user['user_id'], $note);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot request reopen.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Reopen request submitted successfully.',
                'data' => $this->gradeModel->getWorkflowByOffering($offeringId)
            ]);
        }

    public function teacherDashboard()
        {
            list($user) = $this->requireAuth('teacher');
            $courseId = trim($_GET['course_id'] ?? '');
            $courses = $this->resultToArray($this->teacherStatsModel->getcourse($user['user_id']));
            $grades = $this->resultToRow($this->teacherStatsModel->getgradetotal10($courseId, $user['user_id']));
            $rateResult = $this->teacherStatsModel->getproportion($courseId, $user['user_id']);
            $rateRow = ($rateResult instanceof mysqli_result) ? mysqli_fetch_assoc($rateResult) : null;
            $rate = ['pass' => 0, 'fail' => 0];
            if ($rateRow && (int)($rateRow['total'] ?? 0) > 0) {
                $rate = [
                    'pass' => round(((float)$rateRow['pass_count'] * 100) / (float)$rateRow['total'], 2),
                    'fail' => round(((float)$rateRow['fail_count'] * 100) / (float)$rateRow['total'], 2)
                ];
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'courses' => $courses,
                    'grade_distribution' => $grades,
                    'retake' => $this->resultToArray($this->teacherStatsModel->getretakecourse($courseId, $user['user_id'])),
                    'correction_pending_requests' => $this->resultToArray($this->gradeModel->getPendingRequestsByTeacher($user['user_id'])),
                    'correction_approved_requests' => $this->resultToArray($this->gradeModel->getApprovedRequestsByTeacher($user['user_id'])),
                    'correction_history' => $this->resultToArray($this->teacherStatsModel->getCorrectionHistory($user['user_id'])),
                    'assigned_review_requests' => $this->resultToArray($this->teacherStatsModel->getAssignedReviewRequests($user['user_id'])),
                    'review_history' => $this->resultToArray($this->teacherStatsModel->getReviewHistory($user['user_id'])),
                    'pass_fail_rate' => $rate,
                    'selected_course' => $courseId
                ],
                'meta' => ['course_id' => $courseId]
            ]);
        }

    public function teacherTeachingCourses()
        {
            list($user) = $this->requireAuth('teacher');
            $keyword = trim($_GET['keyword'] ?? '');
            $termId = trim($_GET['term_id'] ?? '');
    
            $sumcourseResult = $this->teacherCourseModel->getsumcourse($user['user_id'], $termId);
            $sumcourseRow = ($sumcourseResult instanceof mysqli_result) ? mysqli_fetch_assoc($sumcourseResult) : [];
    
            $this->json([
                'success' => true,
                'data' => [
                    'terms' => $this->resultToArray($this->teacherCourseModel->getAcademicTerms()),
                    'courses' => $this->resultToArray($this->teacherCourseModel->getcourse($user['user_id'], $keyword, $termId)),
                    'summary' => $sumcourseRow
                ],
                'meta' => ['keyword' => $keyword, 'term_id' => $termId]
            ]);
        }

    public function teacherStudentManagement()
        {
            list($user) = $this->requireAuth('teacher');
            $keyword = trim($_GET['keyword'] ?? '');
            $offeringId = trim($_GET['offering_id'] ?? '');
            $offerings = $this->resultToArray($this->teacherStudentManagementModel->getclass($user['user_id']));
            $selectedLabel = '';
            if (strpos($offeringId, 'course::') === 0) {
                $parts = explode('::', $offeringId, 3);
                $selectedTerm = $parts[1] ?? '';
                $selectedCourse = $parts[2] ?? '';
                foreach ($offerings as $item) {
                    if (($item['term_id'] ?? '') === $selectedTerm && ($item['course_id'] ?? '') === $selectedCourse) {
                        $selectedLabel = trim(($item['course_id'] ?? '') . ' - ' . ($item['course_name'] ?? '') . ' • ' . ($item['term_id'] ?? ''));
                        break;
                    }
                }
            } else {
                foreach ($offerings as $item) {
                    if (($item['offering_id'] ?? '') === $offeringId) {
                        $selectedLabel = trim(($item['course_id'] ?? '') . ' - ' . ($item['course_name'] ?? '') . ' • ' . ($item['lop_hoc'] ?? '') . ' • ' . ($item['term_id'] ?? ''));
                        break;
                    }
                }
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'students' => $this->resultToArray($this->teacherStudentManagementModel->filterstudent($keyword, $offeringId, $user['user_id'])),
                    'offerings' => $offerings,
                    'selected_offering' => $offeringId,
                    'selected_label' => $selectedLabel,
                    'keyword' => $keyword
                ]
            ]);
        }

    public function teacherExportTeachingCourses()
        {
            list($user) = $this->requireAuth('teacher');
            $keyword = trim($_GET['keyword'] ?? '');
            $termId = trim($_GET['term_id'] ?? '');
            $courses = $this->resultToArray($this->teacherCourseModel->getcourse($user['user_id'], $keyword, $termId));
            $rows = [];
            foreach ($courses as $row) {
                $rows[] = [
                    $row['ma_mon'] ?? $row['course_id'] ?? '',
                    trim(($row['ten_mon'] ?? $row['course_name'] ?? '') . ' ' . (($row['ma_lop_hp'] ?? '') !== '' ? '& ' . $row['ma_lop_hp'] : '')),
                    $row['so_tc'] ?? $row['credits'] ?? '',
                    $row['si_so'] ?? $row['student_count'] ?? '',
                    $row['trang_thai'] ?? $row['status'] ?? ''
                ];
            }
    
            $this->csvResponse(
                'teacher_courses_' . $user['user_id'] . '.csv',
                ['Mã môn', 'Tên môn & lớp', 'Số tín chỉ', 'Sĩ số', 'Trạng thái'],
                $rows
            );
        }

    public function teacherStudents($offeringIdFromRoute = '')
        {
            list($user) = $this->requireAuth('teacher');
            $offeringId = trim($offeringIdFromRoute !== '' ? $offeringIdFromRoute : ($_GET['offering_id'] ?? ''));
            if ($offeringId === '') {
                $this->json([
                    'success' => false,
                    'message' => 'offering_id is required.'
                ], 422);
            }
    
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json([
                    'success' => false,
                    'message' => 'You do not own this offering.'
                ], 403);
            }
    
            $this->json([
                'success' => true,
                'data' => array_map(function ($row) {
                    if (!isset($row['user_id']) && isset($row['student_id'])) {
                        $row['user_id'] = $row['student_id'];
                    }
                    if (!isset($row['name']) && isset($row['student_name'])) {
                        $row['name'] = $row['student_name'];
                    }
                    return $row;
                }, $this->apiModel->getOfferingStudents($user['user_id'], $offeringId))
            ]);
        }

    public function teacherOfferingRoster($offeringId)
        {
            list($user) = $this->requireAuth('teacher');
            $keyword = trim($_GET['keyword'] ?? '');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            $this->json([
                'success' => true,
                'data' => [
                    'offering_id' => $offeringId,
                    'students' => $this->resultToArray($this->teacherStudentManagementModel->filterstudent($keyword, $offeringId, $user['user_id'])),
                    'available_offerings' => $this->resultToArray($this->teacherStudentManagementModel->getclass($user['user_id']))
                ]
            ]);
        }

    public function teacherEnrollmentDetail($offeringId, $studentId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
    
            $detail = $this->resultToRow($this->teacherStudentManagementModel->getinformationupdate($studentId, $offeringId));
            if (!$detail) {
                $this->json(['success' => false, 'message' => 'Student enrollment not found.'], 404);
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'student' => [
                        'student_id' => $detail['ma_sv'] ?? $studentId,
                        'offering_id' => $detail['offering_id'] ?? $offeringId,
                        'class_id' => $detail['lop_hoc'] ?? '',
                        'faculty_name' => $detail['khoa'] ?? '',
                        'status' => $detail['trang_thai'] ?? ''
                    ],
                    'available_offerings' => $this->resultToArray($this->teacherStudentManagementModel->getclass($user['user_id']))
                ]
            ]);
        }

    public function teacherExportRoster($offeringId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
    
            $students = $this->resultToArray($this->teacherCourseModel->getstudentbyoffering($offeringId, ''));
            $rows = [];
            foreach ($students as $row) {
                $rows[] = [
                    $row['ma_sv'] ?? $row['student_code'] ?? $row['user_id'] ?? '',
                    $row['ho_ten'] ?? $row['name'] ?? '',
                    $row['ngay_sinh'] ?? $row['birthday'] ?? '',
                    $row['gioi_tinh'] ?? $row['gender'] ?? '',
                    $row['email'] ?? '',
                    $row['trang_thai'] ?? $row['status'] ?? ''
                ];
            }
    
            $this->csvResponse(
                'offering_roster_' . $offeringId . '.csv',
                ['Mã sinh viên', 'Họ tên', 'Ngày sinh', 'Giới tính', 'Email', 'Trạng thái'],
                $rows
            );
        }

    public function teacherExportGrades($offeringId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
    
            $students = $this->apiModel->getOfferingStudents($user['user_id'], $offeringId);
            $rows = [];
            foreach ($students as $row) {
                $rows[] = [
                    $row['user_id'] ?? '',
                    $row['name'] ?? '',
                    $row['attendance_score'] ?? '',
                    $row['midterm_score'] ?? '',
                    $row['final_score'] ?? '',
                    $row['total10'] ?? '',
                    $row['total4'] ?? ''
                ];
            }
    
            $this->csvResponse(
                'offering_grades_' . $offeringId . '.csv',
                ['Mã sinh viên', 'Họ và tên', 'Điểm chuyên cần', 'Điểm giữa kỳ', 'Điểm cuối kỳ', 'Tổng hệ 10', 'Tổng hệ 4'],
                $rows
            );
        }

    public function saveGrade($offeringIdFromRoute = '', $studentIdFromRoute = '')
        {
            list($user) = $this->requireAuth('teacher');
            $data = $this->getRequestData();
    
            $offeringId = trim($offeringIdFromRoute !== '' ? $offeringIdFromRoute : ($data['offering_id'] ?? ''));
            $studentId = trim($studentIdFromRoute !== '' ? $studentIdFromRoute : ($data['student_id'] ?? $data['user_id'] ?? ''));
            $attendance = $this->normalizeScoreValue($data['attendance_score'] ?? $data['attendance'] ?? null);
            $midterm = $this->normalizeScoreValue($data['midterm_score'] ?? $data['midterm'] ?? null);
            $final = $this->normalizeScoreValue($data['final_score'] ?? $data['final'] ?? null);
    
            if ($offeringId === '' || $studentId === '' || $attendance === false || $midterm === false || $final === false) {
                $this->json([
                    'success' => false,
                    'message' => 'offering_id, student_id and numeric scores are required.'
                ], 422);
            }
    
            if (!$this->gradeModel->canAccessOfferingForGradeEntry($user['user_id'], $offeringId)) {
                $this->json([
                    'success' => false,
                    'message' => 'You do not have access to this offering.'
                ], 403);
            }

            if (!$this->gradeModel->canTeacherEdit($user['user_id'], $offeringId, $studentId)) {
                $this->json([
                    'success' => false,
                    'message' => 'Grade entry window is closed for this student/offering.'
                ], 403);
            }

            $permissions = $this->gradeModel->getGradePermissions($user['user_id'], $offeringId, $studentId);
            $current = $this->gradeModel->getGradeSummary($offeringId, $studentId);

            if (!$permissions['can_edit_attendance']) {
                $attendance = $current['attendance_score'] ?? null;
            }
            if (!$permissions['can_edit_midterm']) {
                $midterm = $current['midterm_score'] ?? null;
            }
            if (!$permissions['can_edit_final']) {
                $final = $current['final_score'] ?? null;
            }

            if (
                !$permissions['can_edit_attendance'] &&
                !$permissions['can_edit_midterm'] &&
                !$permissions['can_edit_final']
            ) {
                $this->json([
                    'success' => false,
                    'message' => 'You do not have permission to edit official grade components for this offering.'
                ], 403);
            }
    
            if ($this->gradeModel->gradeExists($offeringId, $studentId)) {
                $ok = $this->gradeModel->updateGrade($offeringId, $studentId, $attendance, $midterm, $final, $user['user_id'], '');
            } else {
                $ok = $this->gradeModel->insertGrade($offeringId, $studentId, $attendance, $midterm, $final, $user['user_id'], 1, 1, '');
            }
    
            if (!$ok) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot save grade.'
                ], 500);
            }
    
            $summary = $this->gradeModel->getGradeSummary($offeringId, $studentId);
            $this->notifyGradeUpdated($studentId, $offeringId, $summary['final_score'] ?? $final, 'sua diem qua API');
    
            $this->json([
                'success' => true,
                'message' => 'Grade saved successfully.',
                'data' => $summary
            ]);
        }

    public function teacherImportGrades($offeringId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->gradeModel->canAccessOfferingForGradeEntry($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not have access to this offering.'], 403);
            }
            $currentTermId = $this->gradeModel->getCurrentActiveTermId();
            if (!$this->gradeModel->isWithinGlobalWindow() || !$currentTermId || !$this->gradeModel->isOfferingInTerm($offeringId, $currentTermId)) {
                $this->json(['success' => false, 'message' => 'Bulk import is only available in the active grade-entry window for the current term.'], 403);
            }

            $examMode = $this->gradeModel->getAssessmentModeByOffering($offeringId);
            $rows = $this->readSpreadsheetRows(['file', 'fileExcel']);
            $updated = 0;
            $skipped = 0;
    
            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue;
                }

                $studentId = trim((string)($row[0] ?? ''));
                $attendance = $this->normalizeScoreValue($row[2] ?? null);
                $midterm = $this->normalizeScoreValue($row[3] ?? null);
                $final = $this->normalizeScoreValue($row[4] ?? null);
                $permissions = $this->gradeModel->getGradePermissions($user['user_id'], $offeringId, $studentId);
    
                if ($studentId === '' || $attendance === false || $midterm === false || $final === false) {
                    $skipped++;
                    continue;
                }
                if (!$permissions['within_edit_window']) {
                    $skipped++;
                    continue;
                }

                if ($examMode === 'computer_exam') {
                    if (!$permissions['can_approve_imported_scores']) {
                        $skipped++;
                        continue;
                    }

                    $ok = $this->gradeModel->importExamScores(
                        $offeringId,
                        $studentId,
                        $midterm,
                        $final,
                        'csv_exam_import',
                        'row_' . $index,
                        $user['user_id'],
                        'Import diem thi may'
                    );
                } else {
                    if (!$permissions['can_import_grades']) {
                        $skipped++;
                        continue;
                    }

                    $current = $this->gradeModel->getGradeSummary($offeringId, $studentId);
                    if (!$permissions['can_edit_attendance']) {
                        $attendance = $current['attendance_score'] ?? null;
                    }
                    if (!$permissions['can_edit_midterm']) {
                        $midterm = $current['midterm_score'] ?? null;
                    }
                    if (!$permissions['can_edit_final']) {
                        $final = $current['final_score'] ?? null;
                    }

                    if ($this->gradeModel->gradeExists($offeringId, $studentId)) {
                        $ok = $this->gradeModel->updateGrade($offeringId, $studentId, $attendance, $midterm, $final, $user['user_id'], '');
                    } else {
                        $ok = $this->gradeModel->insertGrade($offeringId, $studentId, $attendance, $midterm, $final, $user['user_id'], 1, 1, '');
                    }
                }
    
                if ($ok) {
                    $updated++;
                } else {
                    $skipped++;
                }
            }
    
            $this->json([
                'success' => true,
                'message' => $examMode === 'computer_exam' ? 'Imported exam scores are pending department head approval.' : 'Grade import processed.',
                'data' => [
                    'offering_id' => $offeringId,
                    'exam_mode' => $examMode,
                    'updated' => $updated,
                    'skipped' => $skipped
                ]
            ]);
        }

    public function teacherApproveImportedExamScore($offeringId, $studentId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->gradeModel->canAccessOfferingForGradeEntry($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not have access to this offering.'], 403);
            }

            $permissions = $this->gradeModel->getGradePermissions($user['user_id'], $offeringId, $studentId);
            if (!$permissions['can_approve_imported_scores']) {
                $this->json(['success' => false, 'message' => 'Only department heads can approve imported exam scores.'], 403);
            }
            if (($permissions['exam_mode'] ?? 'standard') !== 'computer_exam') {
                $this->json(['success' => false, 'message' => 'Imported exam-score approval only applies to computer-exam offerings.'], 422);
            }

            $data = $this->getRequestData();
            $note = trim($data['note'] ?? 'Duyet diem thi may');
            $ok = $this->gradeModel->approveImportedExamScores($offeringId, $studentId, $user['user_id'], $note);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot approve imported exam scores.'], 400);
            }

            $summary = $this->gradeModel->getGradeSummary($offeringId, $studentId);
            $this->notifyGradeUpdated($studentId, $offeringId, $summary['final_score'] ?? null, 'duyet diem thi may');
            $this->json(['success' => true, 'message' => 'Imported exam scores approved.', 'data' => $summary]);
        }

    public function teacherRejectImportedExamScore($offeringId, $studentId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->gradeModel->canAccessOfferingForGradeEntry($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not have access to this offering.'], 403);
            }

            $permissions = $this->gradeModel->getGradePermissions($user['user_id'], $offeringId, $studentId);
            if (!$permissions['can_approve_imported_scores']) {
                $this->json(['success' => false, 'message' => 'Only department heads can reject imported exam scores.'], 403);
            }
            if (($permissions['exam_mode'] ?? 'standard') !== 'computer_exam') {
                $this->json(['success' => false, 'message' => 'Imported exam-score rejection only applies to computer-exam offerings.'], 422);
            }

            $data = $this->getRequestData();
            $note = trim($data['note'] ?? 'Tu choi diem thi may');
            $ok = $this->gradeModel->rejectImportedExamScores($offeringId, $studentId, $user['user_id'], $note);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot reject imported exam scores.'], 400);
            }

            $this->json([
                'success' => true,
                'message' => 'Imported exam scores rejected.',
                'data' => $this->gradeModel->getGradeSummary($offeringId, $studentId)
            ]);
        }

    public function teacherCorrectionRequests()
        {
            list($user) = $this->requireAuth('teacher');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->gradeModel->getPendingRequestsByTeacher($user['user_id']))
            ]);
        }

    public function createTeacherCorrectionRequest()
        {
            list($user) = $this->requireAuth('teacher');
            $data = $this->getRequestData();
            $offeringId = trim($data['offering_id'] ?? '');
            $studentId = trim($data['student_id'] ?? '');
            $reason = trim($data['reason'] ?? '');
    
            if ($offeringId === '' || $studentId === '' || $reason === '') {
                $this->json(['success' => false, 'message' => 'offering_id, student_id and reason are required.'], 422);
            }
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            if (!$this->gradeModel->hasExistingGradeRecord($offeringId, $studentId)) {
                $this->json(['success' => false, 'message' => 'Only existing grade records can be corrected.'], 422);
            }
            if (!$this->isPreviousTermOffering($offeringId)) {
                $this->json(['success' => false, 'message' => 'Correction requests only apply to previous terms.'], 422);
            }
            if ($this->gradeModel->canTeacherEdit($user['user_id'], $offeringId, $studentId)) {
                $this->json(['success' => false, 'message' => 'This grade is currently editable directly; no correction request is required.'], 409);
            }
            if ($this->gradeModel->hasPendingCorrectionRequest($offeringId, $user['user_id'], $studentId)) {
                $this->json(['success' => false, 'message' => 'Correction request already exists.'], 409);
            }
            if ($this->gradeModel->hasConsumedCorrectionRequest($offeringId, $user['user_id'], $studentId)) {
                $this->json(['success' => false, 'message' => 'This grade has already been corrected once and cannot be corrected again.'], 409);
            }
            $request = $this->gradeModel->createCorrectionRequest($offeringId, $user['user_id'], $studentId, $reason);
            if (!$request) {
                $this->json(['success' => false, 'message' => 'Cannot create correction request.'], 500);
            }
            $departmentContext = [
                'department_id' => $request['department_id'] ?? '',
                'department_name' => $request['department_name'] ?? '',
                'is_department_head' => 0
            ];
            $this->notifyDepartmentCorrectionRequest($user['user_id'], $studentId, $offeringId, $reason, $departmentContext);
            $this->json(['success' => true, 'message' => 'Correction request sent to department head.'], 201);
        }

    public function createTeacherBatchCorrectionRequest()
        {
            list($user) = $this->requireAuth('teacher');
            $data = $this->getRequestData();
            $offeringId = trim($data['offering_id'] ?? '');
            $reason = trim($data['reason'] ?? '');

            if ($offeringId === '' || $reason === '') {
                $this->json(['success' => false, 'message' => 'offering_id and reason are required.'], 422);
            }
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            if (!$this->isPreviousTermOffering($offeringId)) {
                $this->json(['success' => false, 'message' => 'Batch correction requests only apply to previous terms.'], 422);
            }

            $result = $this->gradeModel->createBatchCorrectionRequests($offeringId, $user['user_id'], $reason);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot create batch correction requests.'], 500);
            }
            if ((int)($result['created_count'] ?? 0) <= 0) {
                $this->json([
                    'success' => false,
                    'message' => 'No eligible students were found for a new correction request in this class.'
                ], 409);
            }

            $departmentContext = $this->getDepartmentContext($user['user_id'], $this->gradeModel->getCourseIdByOffering($offeringId));
            $this->notifyDepartmentCorrectionRequest(
                $user['user_id'],
                'ca lop',
                $offeringId,
                'Yeu cau xin nhap lai diem cho ca lop. Ly do: ' . $reason . '. So sinh vien du dieu kien: ' . (int)($result['created_count'] ?? 0),
                $departmentContext
            );

            $this->json([
                'success' => true,
                'message' => 'Batch correction requests sent to department head.',
                'data' => $result
            ], 201);
        }

    public function teacherAssignedReviewRequests()
        {
            list($user) = $this->requireAuth('teacher');
            $limit = max(1, (int)($_GET['limit'] ?? 12));
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->teacherStatsModel->getAssignedReviewRequests($user['user_id'], $limit))
            ]);
        }

    public function teacherReviewHistory()
        {
            list($user) = $this->requireAuth('teacher');
            $limit = max(1, (int)($_GET['limit'] ?? 12));
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->teacherStatsModel->getReviewHistory($user['user_id'], $limit))
            ]);
        }

    public function teacherRespondReview($requestId)
    {
        list($user) = $this->requireAuth('teacher');
        $data = $this->getRequestData();
        $decision = trim($data['teacher_decision'] ?? $data['decision'] ?? 'keep_score');
        $response = trim($data['teacher_response'] ?? $data['response'] ?? '');
        $attendance = $this->normalizeScoreValue($data['attendance_score'] ?? $data['attendance'] ?? null);
        $midterm = $this->normalizeScoreValue($data['midterm_score'] ?? $data['midterm'] ?? null);
        $final = $this->normalizeScoreValue($data['final_score'] ?? $data['final'] ?? null);
        if ($response === '') {
            $this->json(['success' => false, 'message' => 'teacher_response is required.'], 422);
        }
        if ($decision === 'request_adjustment' && ($attendance === false || $midterm === false || $final === false || $attendance === null || $midterm === null || $final === null)) {
            $this->json(['success' => false, 'message' => 'attendance_score, midterm_score and final_score are required when requesting grade adjustment.'], 422);
        }
        $result = $this->teacherStatsModel->respondToReviewRequest((int)$requestId, $user['user_id'], $decision, $response, $attendance, $midterm, $final);
        if (!$result) {
            $this->json(['success' => false, 'message' => 'Cannot respond to review request.'], 400);
        }

        if ($decision === 'request_adjustment') {
            $this->notificationModel->createNotification(
                'Giang vien de xuat cap nhat diem phuc khao',
                'Giang vien ' . $user['user_id'] . ' da de xuat cap nhat diem phuc khao cho sinh vien ' . ($result['student_id'] ?? '') . ' o hoc phan ' . ($result['course_id'] ?? '') . '. Admin can duyet cuoi cung.',
                $user['user_id'],
                'admin',
                null
            );
            $this->notificationModel->createNotification(
                'Giang vien da tiep nhan phuc khao',
                'Giang vien da ra soat yeu cau phuc khao hoc phan ' . ($result['course_id'] ?? '') . ' va de xuat cap nhat diem. Yeu cau dang cho admin duyet cuoi cung.',
                $user['user_id'],
                'student',
                $result['student_id'] ?? null
            );
        } else {
            $this->notificationModel->createNotification(
                'Phuc khao da duoc giang vien ket luan',
                'Giang vien da ket luan giu nguyen diem hien tai cho hoc phan ' . ($result['course_id'] ?? '') . '. Ly do: ' . $response,
                $user['user_id'],
                'student',
                $result['student_id'] ?? null
            );
        }

        $this->json([
            'success' => true,
            'message' => 'Review response submitted successfully.',
            'data' => [
                'request_id' => (int)$requestId,
                'teacher_decision' => $decision,
                'status' => $result['status'] ?? null
            ]
        ]);
    }

    public function departmentCorrectionRequests()
        {
            list($user) = $this->requireAuth('teacher');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->gradeModel->getDepartmentPendingCorrections($user['user_id']))
            ]);
        }

    public function approveDepartmentCorrection($requestId)
        {
            list($user) = $this->requireAuth('teacher');
            $data = $this->getRequestData();
            $note = trim($data['note'] ?? '');
            $result = $this->gradeModel->approveCorrectionByDepartment((int)$requestId, $user['user_id'], $note);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot approve department correction request.'], 400);
            }
            $this->notifyAdminCorrectionRequest($result['teacher_id'] ?? '', $result['student_id'] ?? '', $result['offering_id'] ?? '', $note);
            $this->json([
                'success' => true,
                'message' => 'Department correction request approved.',
                'data' => $this->gradeModel->getCorrectionRequestById((int)$requestId)
            ]);
        }

    public function rejectDepartmentCorrection($requestId)
        {
            list($user) = $this->requireAuth('teacher');
            $data = $this->getRequestData();
            $note = trim($data['note'] ?? '');
            $result = $this->gradeModel->rejectCorrectionByDepartment((int)$requestId, $user['user_id'], $note);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot reject department correction request.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Department correction request rejected.',
                'data' => $this->gradeModel->getCorrectionRequestById((int)$requestId)
            ]);
        }

    public function teacherTrainingClasses()
        {
            list($user) = $this->requireAuth('teacher');
            $classesResult = $this->teacherTrainingModel->getHomeroomClasses($user['user_id']);
            $classes = $this->resultToArray($classesResult);
            $selectedClass = trim($_GET['class_id'] ?? ($classes[0]['class_id'] ?? ''));
            $terms = $selectedClass === '' ? [] : $this->resultToArray($this->teacherTrainingModel->getTermsByClass($selectedClass));
    
            $this->json([
                'success' => true,
                'data' => [
                    'classes' => $classes,
                    'terms' => $terms,
                    'selected_class' => $selectedClass
                ]
            ]);
        }

    public function teacherTrainingScores()
        {
            list($user) = $this->requireAuth('teacher');
            $classId = trim($_GET['class_id'] ?? '');
            $termId = trim($_GET['term_id'] ?? '');
            if ($classId === '' || $termId === '') {
                $this->json(['success' => false, 'message' => 'class_id and term_id are required.'], 422);
            }
    
            $classes = $this->resultToArray($this->teacherTrainingModel->getHomeroomClasses($user['user_id']));
            $ownsClass = false;
            foreach ($classes as $row) {
                if (($row['class_id'] ?? '') === $classId) {
                    $ownsClass = true;
                    break;
                }
            }
            if (!$ownsClass) {
                $this->json(['success' => false, 'message' => 'Forbidden for current homeroom assignment.'], 403);
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'students' => $this->resultToArray($this->teacherTrainingModel->getStudentsTrainingScore($classId, $termId)),
                    'terms' => $this->resultToArray($this->teacherTrainingModel->getTermsByClass($classId))
                ],
                'meta' => ['class_id' => $classId, 'term_id' => $termId]
            ]);
        }

    public function teacherUpdateTrainingScore($userId, $termId)
        {
            list($user) = $this->requireAuth('teacher');
            $data = $this->getRequestData();
            $classId = trim($data['class_id'] ?? '');
            if ($classId === '') {
                $this->json(['success' => false, 'message' => 'class_id is required.'], 422);
            }
    
            $classes = $this->resultToArray($this->teacherTrainingModel->getHomeroomClasses($user['user_id']));
            $ownsClass = false;
            foreach ($classes as $row) {
                if (($row['class_id'] ?? '') === $classId) {
                    $ownsClass = true;
                    break;
                }
            }
            if (!$ownsClass) {
                $this->json(['success' => false, 'message' => 'Forbidden for current homeroom assignment.'], 403);
            }
    
            $ok = $this->teacherTrainingModel->updateTrainingScore(
                $userId,
                $termId,
                $this->normalizeTrainingScoreValue($data['s1'] ?? 0),
                $this->normalizeTrainingScoreValue($data['s2'] ?? 0),
                $this->normalizeTrainingScoreValue($data['s3'] ?? 0),
                $this->normalizeTrainingScoreValue($data['s4'] ?? 0),
                $this->normalizeTrainingScoreValue($data['s5'] ?? 0),
                $user['user_id']
            );
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update training score.'], 400);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Training score updated successfully.',
                'data' => ['user_id' => $userId, 'term_id' => $termId, 'class_id' => $classId]
            ]);
        }

    public function teacherUpdateEnrollment($offeringId, $studentId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            $data = $this->getRequestData();
            $newClassId = trim($data['class_id'] ?? '');
            $newOfferingId = trim($data['new_offering_id'] ?? '');
            $status = trim($data['status'] ?? '');
            if (($newClassId === '' && $newOfferingId === '') || $status === '') {
                $this->json(['success' => false, 'message' => 'class_id/new_offering_id and status are required.'], 422);
            }
            $ok = $this->teacherStudentManagementModel->updatestudent($studentId, $offeringId, $newClassId, $status, $user['user_id'], $newOfferingId);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update enrollment.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Enrollment updated successfully.',
                'data' => ['student_id' => $studentId, 'old_offering_id' => $offeringId, 'new_class_id' => $newClassId, 'new_offering_id' => $newOfferingId, 'status' => $status]
            ]);
        }

    public function teacherCreateEnrollment($offeringId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            $data = $this->getRequestData();
            $studentId = trim($data['student_id'] ?? $data['user_id'] ?? $data['txtcode'] ?? '');
            $classId = trim($data['class_id'] ?? $data['lop_hoc_phan'] ?? '');
            $status = trim($data['status'] ?? $data['trang_thai'] ?? 'Đang học');
            if ($studentId === '' || $classId === '') {
                $this->json(['success' => false, 'message' => 'student_id and class_id are required.'], 422);
            }
            if ($this->teacherStudentManagementModel->checkStudentExists($studentId, $classId)) {
                $this->json(['success' => false, 'message' => 'Student already exists in this class.'], 409);
            }
            $ok = $this->teacherStudentManagementModel->createstudent($studentId, $classId, $status, $user['user_id']);
            if (!$ok || mysqli_affected_rows($this->teacherStudentManagementModel->con) <= 0) {
                $this->json(['success' => false, 'message' => 'Cannot create enrollment.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Enrollment created successfully.',
                'data' => ['student_id' => $studentId, 'class_id' => $classId, 'status' => $status]
            ], 201);
        }

    public function teacherDeleteEnrollment($offeringId, $studentId)
        {
            list($user) = $this->requireAuth('teacher');
            if (!$this->apiModel->teacherOwnsOffering($user['user_id'], $offeringId)) {
                $this->json(['success' => false, 'message' => 'You do not own this offering.'], 403);
            }
            $ok = $this->teacherStudentManagementModel->deletestudent($studentId, $offeringId);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot delete enrollment.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Enrollment deleted successfully.',
                'data' => ['student_id' => $studentId, 'offering_id' => $offeringId]
            ]);
        }

}
