<?php
/**
 * AdminController
 * Handles all admin-facing endpoints: workflows, students, teachers, classes, reports.
 */

require_once __DIR__ . '/BaseController.php';

class AdminController extends BaseController
{
    private function resolveTrainingInputHandler($assignmentId)
    {
        $assignmentId = (int)$assignmentId;
        if ($assignmentId <= 0) {
            return null;
        }

        $handler = $this->adminDepartmentModel->getAssignmentById($assignmentId);
        if (empty($handler) || ($handler['department_id'] ?? '') !== 'phong_dao_tao') {
            return null;
        }

        return $handler;
    }

    public function adminProfile()
        {
            list($user) = $this->requireAuth('admin');
            $profile = $this->apiModel->getAdminProfile($user['user_id']);
            $this->json([
                'success' => true,
                'data' => $profile
            ]);
        }

    public function adminDepartmentHandlers()
        {
            list($user) = $this->requireAuth('admin');
            $departmentId = trim($_GET['department_id'] ?? 'phong_khao_thi');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminDepartmentModel->getHandlersByDepartment($departmentId)),
                'meta' => ['admin_id' => $user['user_id'], 'department_id' => $departmentId]
            ]);
        }

    public function adminPendingCorrectionRequests()
        {
            list($user) = $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? '');
            $teacherId = trim($_GET['teacher_id'] ?? '');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminWorkflowModel->getPendingCorrectionRequests($termId, $teacherId)),
                'meta' => ['admin_id' => $user['user_id']]
            ]);
        }

    public function adminApproveCorrection($requestId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $note = trim($data['review_note'] ?? $data['note'] ?? '');
            $expiresAt = trim($data['expires_at'] ?? '');
            $handlerAssignmentId = (int)($data['handler_assignment_id'] ?? 0);
            $result = $this->adminWorkflowModel->approveCorrectionRequest((int)$requestId, $user['user_id'], $note, $expiresAt === '' ? null : $expiresAt, $handlerAssignmentId);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot approve correction request.'], 400);
            }
            $this->notificationModel->createNotification(
                'Yeu cau sua diem duoc phe duyet',
                'Yeu cau sua diem cho sinh vien ' . ($result['student_id'] ?? '') . ' tai hoc phan ' . ($result['offering_id'] ?? '') . ' da duoc phe duyet. Ban co the vao nhap diem de sua.',
                $user['user_id'],
                'teacher',
                $result['teacher_id'] ?? null
            );
            $this->json([
                'success' => true,
                'message' => 'Correction request approved.',
                'data' => $this->adminWorkflowModel->getCorrectionRequestById((int)$requestId)
            ]);
        }

    public function adminRejectCorrection($requestId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $note = trim($data['review_note'] ?? $data['note'] ?? '');
            $handlerAssignmentId = (int)($data['handler_assignment_id'] ?? 0);
            $result = $this->adminWorkflowModel->rejectCorrectionRequest((int)$requestId, $user['user_id'], $note, $handlerAssignmentId);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot reject correction request.'], 400);
            }
            $this->notificationModel->createNotification(
                'Yeu cau sua diem bi tu choi',
                'Yeu cau sua diem cho sinh vien ' . ($result['student_id'] ?? '') . ' tai hoc phan ' . ($result['offering_id'] ?? '') . ' bi tu choi. Ly do: ' . $note,
                $user['user_id'],
                'teacher',
                $result['teacher_id'] ?? null
            );
            $this->json([
                'success' => true,
                'message' => 'Correction request rejected.',
                'data' => $this->adminWorkflowModel->getCorrectionRequestById((int)$requestId)
            ]);
        }

    public function adminPendingReviewRequests()
        {
            $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? '');
            $limit = max(1, (int)($_GET['limit'] ?? 50));
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminWorkflowModel->getPendingReviewRequests($termId, $limit))
            ]);
        }

    public function adminTeacherRespondedReviewRequests()
        {
            $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? '');
            $limit = max(1, (int)($_GET['limit'] ?? 50));
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminWorkflowModel->getTeacherRespondedReviewRequests($termId, $limit))
            ]);
        }

    public function adminForwardReview($requestId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $note = trim($data['admin_note'] ?? $data['note'] ?? '');
            $handlerAssignmentId = (int)($data['handler_assignment_id'] ?? 0);
            $result = $this->adminWorkflowModel->forwardReviewToTeacher((int)$requestId, $user['user_id'], $note, $handlerAssignmentId);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot forward review request.'], 400);
            }
            $this->notificationModel->createNotification(
                'Yeu cau phuc khao da duoc tiep nhan',
                'Yeu cau phuc khao cua ban cho hoc phan ' . ($result['course_id'] ?? '') . ' da duoc admin tiep nhan va chuyen giang vien ra soat.',
                $user['user_id'],
                'student',
                $result['student_id'] ?? null
            );
            $this->notificationModel->createNotification(
                'Can ra soat phuc khao diem',
                'Admin vua chuyen cho ban mot yeu cau phuc khao cua sinh vien ' . ($result['student_id'] ?? '') . ' o hoc phan ' . ($result['course_id'] ?? '') . '. Vui long vao dashboard de phan hoi.',
                $user['user_id'],
                'teacher',
                $result['teacher_id'] ?? null
            );
            $this->json(['success' => true, 'message' => 'Review request forwarded.', 'data' => $result]);
        }

    public function adminRejectReview($requestId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $note = trim($data['review_note'] ?? $data['note'] ?? '');
            $handlerAssignmentId = (int)($data['handler_assignment_id'] ?? 0);
            $result = $this->adminWorkflowModel->rejectReviewRequest((int)$requestId, $user['user_id'], $note, $handlerAssignmentId);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot reject review request.'], 400);
            }
            $this->notificationModel->createNotification(
                'Yeu cau phuc khao bi tu choi',
                'Yeu cau phuc khao cua ban cho hoc phan ' . ($result['course_id'] ?? '') . ' bi tu choi. Ly do: ' . $note,
                $user['user_id'],
                'student',
                $result['student_id'] ?? null
            );
            $this->json(['success' => true, 'message' => 'Review request rejected.', 'data' => $result]);
        }

    public function adminFinalizeReview($requestId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $decision = trim($data['final_decision'] ?? $data['decision'] ?? '');
            $note = trim($data['final_note'] ?? $data['note'] ?? '');
            $handlerAssignmentId = (int)($data['handler_assignment_id'] ?? 0);
            if (!in_array($decision, ['approved', 'rejected'], true)) {
                $this->json(['success' => false, 'message' => 'final_decision must be approved or rejected.'], 422);
            }
            $result = $this->adminWorkflowModel->finalizeReviewRequest((int)$requestId, $user['user_id'], $decision, $note, $handlerAssignmentId);
            if (!$result) {
                $this->json(['success' => false, 'message' => 'Cannot finalize review request.'], 400);
            }
            $approved = ($decision === 'approved');
            $this->notificationModel->createNotification(
                $approved ? 'Phuc khao duoc chap nhan' : 'Phuc khao da co ket qua',
                $approved
                    ? 'Yeu cau phuc khao cua ban cho hoc phan ' . ($result['course_id'] ?? '') . ' da duoc chap nhan. Diem thanh phan moi da duoc admin duyet va cap nhat vao bang diem.'
                    : 'Yeu cau phuc khao cua ban cho hoc phan ' . ($result['course_id'] ?? '') . ' da duoc ket luan: khong chap nhan de xuat cap nhat diem.',
                $user['user_id'],
                'student',
                $result['student_id'] ?? null
            );
            $this->notificationModel->createNotification(
                $approved ? 'Admin da duyet cap nhat diem phuc khao' : 'Admin da ket luan phuc khao',
                $approved
                    ? 'Admin da chap nhan de xuat cap nhat diem phuc khao cua sinh vien ' . ($result['student_id'] ?? '') . ' tai hoc phan ' . ($result['course_id'] ?? '') . '. Diem moi da duoc ap dung.'
                    : 'Admin da ket luan phuc khao cua sinh vien ' . ($result['student_id'] ?? '') . ' tai hoc phan ' . ($result['course_id'] ?? '') . ' va khong chap nhan de xuat cap nhat diem.',
                $user['user_id'],
                'teacher',
                $result['teacher_id'] ?? null
            );
            $this->json(['success' => true, 'message' => 'Review request finalized.', 'data' => $result]);
        }

    public function adminRemediations()
        {
            $this->requireAuth('admin');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            if ($majorId === '') {
                $this->json(['success' => false, 'message' => 'major_id is required.'], 422);
            }
            $cohort = trim($_GET['cohort'] ?? $_GET['khoa'] ?? '');
            $termId = trim($_GET['term_id'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
            $rows = $this->adminHocLaiModel->getDanhSachHocLai($majorId, $cohort, $termId, $classId);
            $this->json([
                'success' => true,
                'data' => $rows,
                'meta' => [
                    'major_id' => $majorId,
                    'cohort' => $cohort,
                    'term_id' => $termId,
                    'class_id' => $classId
                ]
            ]);
        }

    public function adminDashboard()
        {
            list($user) = $this->requireAuth('admin');
            $stats = [
                'faculties' => $this->adminDashboardModel->countData('faculties'),
                'majors' => $this->adminDashboardModel->countData('nganh'),
                'students' => $this->adminDashboardModel->countData('students'),
                'classes' => $this->adminDashboardModel->countData('classes'),
                'courses' => $this->adminDashboardModel->countData('courses'),
                'offerings' => $this->adminDashboardModel->countData('course_offerings'),
                'lecturers' => $this->adminDashboardModel->countData('teachers')
            ];
    
            $this->json([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                    'chart_data' => $this->adminDashboardModel->getStudentCountByFaculty(),
                    'notifications' => $this->notificationModel->getRecentForAdmin(5),
                    'notifications_today' => $this->notificationModel->countAdminNotificationsToday($user['user_id'])
                ]
            ]);
        }

    public function adminWorkflows()
        {
            list($user) = $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? '');
            $teacherId = trim($_GET['teacher_id'] ?? '');
            $currentTerm = $this->adminWorkflowModel->getCurrentActiveTerm();
            $window = $this->adminWorkflowModel->closeExpiredWindowIfNeeded($user['user_id']);
    
            $this->json([
                'success' => true,
                'data' => [
                    'terms' => $this->resultToArray($this->adminWorkflowModel->getTerms()),
                    'teachers' => $this->resultToArray($this->adminWorkflowModel->getTeachers()),
                    'admin_departments' => $this->resultToArray($this->adminWorkflowModel->getAdminDepartmentsByUser($user['user_id'])),
                    'review_handlers' => $this->resultToArray($this->adminWorkflowModel->getDepartmentHandlers('phong_khao_thi')),
                    'department_handlers' => $this->resultToArray($this->adminWorkflowModel->getAllDepartmentHandlers()),
                    'list' => $this->resultToArray($this->adminWorkflowModel->getWorkflowList($termId, $teacherId)),
                    'pending_requests' => $this->resultToArray($this->adminWorkflowModel->getPendingCorrectionRequests($termId, $teacherId)),
                    'teacher_responded_review_requests' => $this->resultToArray($this->adminWorkflowModel->getTeacherRespondedReviewRequests($termId)),
                    'closed_review_requests' => $this->resultToArray($this->adminWorkflowModel->getRecentClosedReviewRequests($termId)),
                    'recent_grade_changes' => $this->resultToArray($this->adminWorkflowModel->getRecentGradeChangeLogs($termId, $teacherId)),
                    'approval_history' => $this->resultToArray($this->adminWorkflowModel->getRecentApprovalHistory('', 30)),
                    'window' => $window,
                    'current_term' => $currentTerm
                ],
                'meta' => [
                    'selected_term' => $termId,
                    'selected_teacher' => $teacherId
                ]
            ]);
        }

    public function adminUpdateWorkflowStatus($offeringId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $newStatus = trim($data['new_status'] ?? '');
            $note = trim($data['note'] ?? '');
            if ($offeringId === '' || $newStatus === '') {
                $this->json(['success' => false, 'message' => 'offering_id and new_status are required.'], 422);
            }
            $current = $this->adminWorkflowModel->getWorkflow($offeringId);
            $old = $current['status'] ?? 'draft';
            $allowed = [
                'draft' => ['pending'],
                'pending' => ['locked', 'reopened'],
                'locked' => ['reopened'],
                'reopened' => ['pending', 'locked']
            ];
            if (!isset($allowed[$old]) || !in_array($newStatus, $allowed[$old], true)) {
                $this->json(['success' => false, 'message' => 'Invalid workflow transition.'], 422);
            }
            $ok = $this->adminWorkflowModel->updateStatus($offeringId, $newStatus, $user['user_id'], $note);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update workflow status.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Workflow status updated successfully.',
                'data' => $this->adminWorkflowModel->getWorkflow($offeringId)
            ]);
        }

    public function adminWorkflowWindow()
        {
            $this->requireAuth('admin');
            $this->json([
                'success' => true,
                'data' => [
                    'current_term' => $this->adminWorkflowModel->getCurrentActiveTerm(),
                    'window' => $this->adminWorkflowModel->closeExpiredWindowIfNeeded('system')
                ]
            ]);
        }

    public function adminOpenWorkflowWindow()
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $deadline = trim($data['deadline_at'] ?? '');
            $note = trim($data['window_note'] ?? 'Admin mo dot nhap diem toan he thong.');
            $currentTerm = $this->adminWorkflowModel->getCurrentActiveTerm();
            if ($currentTerm === null) {
                $this->json(['success' => false, 'message' => 'No active term found.'], 400);
            }
            if ($deadline !== '' && strtotime($deadline) <= time()) {
                $this->json(['success' => false, 'message' => 'deadline_at must be in the future.'], 422);
            }
            $ok = $this->adminWorkflowModel->openGlobalWindow($deadline, $user['user_id'], $note);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot open grade-entry window.'], 400);
            }
            $termLabel = ($currentTerm['term'] ?? $currentTerm['term_id']) . ' - Năm học ' . ($currentTerm['year'] ?? '');
            $this->notificationModel->createNotification(
                'Mo dot nhap diem',
                'Admin da mo dot nhap diem cho ' . $termLabel . '. Deadline: ' . ($deadline !== '' ? $deadline : 'khong gioi han') . '. Chi duoc nhap diem cho hoc ky hien tai.',
                $user['user_id'],
                'teacher',
                null
            );
            $this->json([
                'success' => true,
                'message' => 'Grade-entry window opened successfully.',
                'data' => $this->adminWorkflowModel->getCurrentWindow()
            ]);
        }

    public function adminCloseWorkflowWindow()
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $note = trim($data['window_note'] ?? 'Admin chot dot nhap diem.');
            $ok = $this->adminWorkflowModel->closeGlobalWindow($user['user_id'], $note);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot close grade-entry window.'], 400);
            }
            $this->notificationModel->createNotification(
                'Chot dot nhap diem',
                'Admin da chot dot nhap diem. Neu can sua sau chot, vui long gui yeu cau co ly do theo tung sinh vien.',
                $user['user_id'],
                'teacher',
                null
            );
            $this->json([
                'success' => true,
                'message' => 'Grade-entry window closed successfully.',
                'data' => $this->adminWorkflowModel->getCurrentWindow()
            ]);
        }

    public function adminSendWorkflowReminders()
        {
            list($user) = $this->requireAuth('admin');
            $window = $this->adminWorkflowModel->closeExpiredWindowIfNeeded($user['user_id']);
            if (!$window || (int)($window['is_open'] ?? 0) !== 1) {
                $this->json(['success' => false, 'message' => 'No open grade-entry window.'], 400);
            }
            $teachers = $this->adminWorkflowModel->getTeachersNeedReminder($window['deadline_at'] ?? '');
            $sent = 0;
            if ($teachers instanceof mysqli_result) {
                while ($row = mysqli_fetch_assoc($teachers)) {
                    $teacherId = $row['teacher_id'] ?? '';
                    if ($teacherId === '' || $this->adminWorkflowModel->hasSentReminderToday($window['id'], $teacherId)) {
                        continue;
                    }
                    $this->notificationModel->createNotification(
                        'Nhac han nhap diem',
                        'He thong nhac han dot nhap diem hien tai. Deadline: ' . ($window['deadline_at'] ?? 'khong gioi han') . '. Vui long hoan tat nhap diem dung han.',
                        $user['user_id'],
                        'teacher',
                        $teacherId
                    );
                    $this->adminWorkflowModel->logReminder($window['id'], $teacherId);
                    $sent++;
                }
            }
            $this->json([
                'success' => true,
                'message' => 'Reminder dispatch completed.',
                'data' => ['sent' => $sent, 'window_id' => (int)$window['id']]
            ]);
        }

    public function adminWarningFilters()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $termId = trim($_GET['term_id'] ?? '');
    
            $this->json([
                'success' => true,
                'data' => [
                    'terms' => $this->resultToArray($this->adminWarningModel->getTerms()),
                    'faculties' => $this->resultToArray($this->adminWarningModel->getFaculties()),
                    'majors' => $facultyId === '' ? [] : $this->adminHocLaiModel->getNganhByFaculty($facultyId),
                    'classes' => $majorId === '' ? [] : $this->resultToArray($this->adminWarningModel->getClassesByMajorAndTerm($majorId, $termId, $facultyId))
                ]
            ]);
        }

    public function adminDepartmentsMeta()
        {
            $this->requireAuth('admin');
            $this->json([
                'success' => true,
                'data' => [
                    'departments' => $this->resultToArray($this->adminDepartmentModel->getDepartments()),
                    'admins' => $this->resultToArray($this->adminDepartmentModel->getAdminUsers())
                ]
            ]);
        }

    public function adminDepartmentAssignments()
        {
            $this->requireAuth('admin');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminDepartmentModel->getAssignments())
            ]);
        }

    public function adminDepartmentLogs()
        {
            $this->requireAuth('admin');
            $limit = max(1, (int)($_GET['limit'] ?? 40));
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminDepartmentModel->getAssignmentLogs($limit))
            ]);
        }

    public function adminCreateDepartmentAssignment()
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $departmentId = trim($data['department_id'] ?? '');
            $userId = trim($data['user_id'] ?? '');
            $displayName = trim($data['display_name'] ?? '');
            $title = trim($data['title'] ?? '');
            $responsibility = trim($data['responsibility'] ?? '');
            $isPrimary = $this->normalizeBoolean($data['is_primary'] ?? false) ? 1 : 0;
            if ($departmentId === '' || $userId === '') {
                $this->json(['success' => false, 'message' => 'department_id and user_id are required.'], 422);
            }
            $ok = $this->adminDepartmentModel->assignAdminToDepartment($departmentId, $userId, $displayName, $title, $responsibility, $isPrimary, $user['user_id']);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot create department assignment.'], 400);
            }
            $this->json(['success' => true, 'message' => 'Department assignment created successfully.'], 201);
        }

    public function adminDepartmentAssignmentDetail($assignmentId)
        {
            $this->requireAuth('admin');
            $row = $this->adminDepartmentModel->getAssignmentById((int)$assignmentId);
            if (!$row) {
                $this->json(['success' => false, 'message' => 'Department assignment not found.'], 404);
            }
            $this->json(['success' => true, 'data' => $row]);
        }

    public function adminUpdateDepartmentAssignment($assignmentId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $departmentId = trim($data['department_id'] ?? '');
            $userId = trim($data['user_id'] ?? '');
            $displayName = trim($data['display_name'] ?? '');
            $title = trim($data['title'] ?? '');
            $responsibility = trim($data['responsibility'] ?? '');
            $isPrimary = $this->normalizeBoolean($data['is_primary'] ?? false) ? 1 : 0;
            if ((int)$assignmentId <= 0 || $departmentId === '' || $userId === '') {
                $this->json(['success' => false, 'message' => 'assignment_id, department_id and user_id are required.'], 422);
            }
            $ok = $this->adminDepartmentModel->updateAssignment((int)$assignmentId, $departmentId, $userId, $displayName, $title, $responsibility, $isPrimary, $user['user_id']);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update department assignment.'], 400);
            }
            $this->json(['success' => true, 'message' => 'Department assignment updated successfully.', 'data' => $this->adminDepartmentModel->getAssignmentById((int)$assignmentId)]);
        }

    public function adminDeleteDepartmentAssignment($assignmentId)
        {
            list($user) = $this->requireAuth('admin');
            $ok = $this->adminDepartmentModel->removeAssignment((int)$assignmentId, $user['user_id']);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot delete department assignment.'], 400);
            }
            $this->json(['success' => true, 'message' => 'Department assignment deleted successfully.', 'data' => ['assignment_id' => (int)$assignmentId]]);
        }

    public function adminCurriculumFilters()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $this->json([
                'success' => true,
                'data' => [
                    'faculties' => $this->resultToArray($this->adminCurriculumModel->getFaculties()),
                    'majors' => $facultyId === '' ? [] : $this->resultToArray($this->adminCurriculumModel->getNganhByFaculty($facultyId))
                ]
            ]);
        }

    public function adminCurriculum()
        {
            $this->requireAuth('admin');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            if ($majorId === '') {
                $this->json(['success' => false, 'message' => 'major_id is required.'], 422);
            }
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminCurriculumModel->getCurriculumByNganh($majorId))
            ]);
        }

    public function adminUpdateCurriculumCourse($courseId)
        {
            $this->requireAuth('admin');
            $data = $this->getRequestData();
            $year = (int)($data['suggested_year'] ?? 0);
            $semester = (int)($data['suggested_semester'] ?? 0);
            if ($courseId === '' || $year <= 0 || $semester <= 0) {
                $this->json(['success' => false, 'message' => 'course_id, suggested_year and suggested_semester are required.'], 422);
            }
            $ok = $this->adminCurriculumModel->updateCourseCurriculum($courseId, $year, $semester);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update curriculum course.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Curriculum course updated successfully.',
                'data' => $this->adminCurriculumModel->getCourseDetails($courseId)
            ]);
        }

    public function adminWarnings()
        {
            $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? '');
            if ($termId === '') {
                $this->json(['success' => false, 'message' => 'term_id is required.'], 422);
            }
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
            $result = $this->adminWarningModel->getWarningList($termId, $facultyId, $majorId, $classId);
            $rows = [];
            $stats = ['total' => 0, 'high_risk' => 0];
            while ($row = mysqli_fetch_assoc($result)) {
                $row['level'] = (($row['gpa_4'] ?? 0) < 1.2 || ($row['count_failed'] ?? 0) >= 5) ? 2 : 1;
                if ($row['level'] === 2) {
                    $stats['high_risk']++;
                }
                $rows[] = $row;
            }
            $stats['total'] = count($rows);
    
            $this->json([
                'success' => true,
                'data' => $rows,
                'meta' => array_merge($stats, [
                    'term_id' => $termId,
                    'faculty_id' => $facultyId,
                    'major_id' => $majorId,
                    'class_id' => $classId
                ])
            ]);
        }

    public function adminScholarshipFilters()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $cohort = trim($_GET['cohort'] ?? $_GET['khoa'] ?? '');
    
            $this->json([
                'success' => true,
                'data' => [
                    'faculties' => $this->resultToArray($this->adminScholarshipModel->getFaculties()),
                    'majors' => $facultyId === '' ? [] : $this->resultToArray($this->adminScholarshipModel->getNganhByFaculty($facultyId)),
                    'cohorts' => $majorId === '' ? [] : $this->resultToArray($this->adminScholarshipModel->getKhoaByNganh($majorId)),
                    'terms' => $cohort === '' ? [] : $this->resultToArray($this->adminScholarshipModel->getPastTerms($cohort)),
                    'latest_past_term' => $this->adminScholarshipModel->getLatestPastTerm()
                ]
            ]);
        }

    public function adminScholarships()
        {
            $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $cohort = trim($_GET['cohort'] ?? $_GET['khoa'] ?? '');
            if ($termId === '' || $majorId === '') {
                $this->json(['success' => false, 'message' => 'term_id and major_id are required.'], 422);
            }
    
            $scholarships = $this->adminScholarshipModel->getScholarshipList($termId, $majorId, $cohort);
            $latestPastTerm = $this->adminScholarshipModel->getLatestPastTerm();
    
            $this->json([
                'success' => true,
                'data' => $scholarships['list'],
                'meta' => [
                    'limit' => $scholarships['limit'],
                    'tong_sv' => $scholarships['tong_sv'],
                    'official_count' => count($scholarships['list']),
                    'pending_training_count' => count($scholarships['pending_training'] ?? []),
                    'pending_training' => $scholarships['pending_training'] ?? [],
                    'term_id' => $termId,
                    'major_id' => $majorId,
                    'cohort' => $cohort,
                    'latest_past_term' => $latestPastTerm
                ]
            ]);
        }

    public function adminNotifyScholarships()
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $termId = trim($data['term_id'] ?? '');
            $majorId = trim($data['major_id'] ?? $data['id_nganh'] ?? '');
            $cohort = trim($data['cohort'] ?? $data['khoa'] ?? '');
    
            if ($termId === '' || $majorId === '') {
                $this->json(['success' => false, 'message' => 'term_id and major_id are required.'], 422);
            }
    
            $latestPastTerm = $this->adminScholarshipModel->getLatestPastTerm();
            $latestPastTermId = $latestPastTerm['term_id'] ?? '';
            if ($latestPastTermId === '' || $termId !== $latestPastTermId) {
                $termLabel = '';
                if (!empty($latestPastTerm)) {
                    $termLabel = ($latestPastTerm['term'] ?? '') . ' (' . ($latestPastTerm['year'] ?? '') . ')';
                }
                $this->json([
                    'success' => false,
                    'message' => !empty($termLabel)
                        ? 'Chi duoc gui thong bao hoc bong cho hoc ky lien truoc hien tai: ' . $termLabel . '.'
                        : 'Khong xac dinh duoc hoc ky lien truoc hien tai de gui thong bao.'
                ], 422);
            }
    
            $scholarships = $this->adminScholarshipModel->getScholarshipList($termId, $majorId, $cohort);
            $sent = 0;
            foreach ($scholarships['list'] as $row) {
                $multiplier = 1.0;
                $label = 'Khá';
                if (($row['gpa_4'] ?? 0) >= 3.6 && ($row['drl'] ?? 0) >= 90) {
                    $label = 'Xuất sắc';
                    $multiplier = 1.2;
                } elseif (($row['gpa_4'] ?? 0) >= 3.2 && ($row['drl'] ?? 0) >= 80) {
                    $label = 'Giỏi';
                    $multiplier = 1.1;
                }
                $amount = (float)(($row['tong_tin'] ?? 15) * 520000 * $multiplier);
                $title = 'Cong bo hoc bong hoc ky ' . $termId;
                $message = 'Chuc mung ban dat hoc bong loai ' . $label . '. Muc thuong du kien: ' . number_format($amount) . ' VND.';
                if ($this->notificationModel->createNotification($title, $message, $user['user_id'], 'student', $row['user_id'])) {
                    $sent++;
                }
            }
    
            $teacherTitle = 'Da cong bo ket qua hoc bong - ' . $termId;
            $teacherMsg = 'He thong da cong bo ' . count($scholarships['list']) . ' ket qua hoc bong cho sinh vien.';
            $this->notificationModel->createNotification($teacherTitle, $teacherMsg, $user['user_id'], 'teacher', null);
    
            $this->json([
                'success' => true,
                'message' => $sent > 0
                    ? ('Da gui thong bao hoc bong den ' . $sent . ' sinh vien.')
                    : 'Khong co sinh vien nao de gui thong bao hoc bong.',
                'data' => [
                    'sent' => $sent,
                    'total_eligible' => count($scholarships['list']),
                    'term_id' => $termId,
                    'major_id' => $majorId,
                    'cohort' => $cohort
                ]
            ]);
        }

    public function adminRemediationFilters()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $cohort = trim($_GET['cohort'] ?? $_GET['khoa'] ?? '');
            $termId = trim($_GET['term_id'] ?? '');
    
            $this->json([
                'success' => true,
                'data' => [
                    'faculties' => $this->resultToArray($this->adminHocLaiModel->getFaculties()),
                    'majors' => $facultyId === '' ? [] : $this->adminHocLaiModel->getNganhByFaculty($facultyId),
                    'cohorts' => $majorId === '' ? [] : $this->adminHocLaiModel->getKhoaByNganhAndTerm($majorId, $termId),
                    'terms' => $this->resultToArray($this->adminHocLaiModel->getTermsByCohort($cohort)),
                    'classes' => $majorId === '' ? [] : $this->adminHocLaiModel->getLopByNganh($majorId, $cohort, $termId)
                ]
            ]);
        }

    public function adminTrainingScoreFilters()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
    
            $requiredSync = $classId === '' ? ['inserted' => 0, 'required_terms' => []] : $this->adminTrainingModel->ensureRequiredTrainingScoreRows($classId);
    
            $this->json([
                'success' => true,
                'data' => [
                    'faculties' => $this->resultToArray($this->adminHocLaiModel->getFaculties()),
                    'majors' => $facultyId === '' ? [] : $this->adminHocLaiModel->getNganhByFaculty($facultyId),
                    'classes' => $majorId === '' ? [] : $this->adminHocLaiModel->getLopByNganh($majorId),
                    'terms' => $classId === '' ? [] : $this->resultToArray($this->adminTrainingModel->getTermsByClass($classId)),
                    'input_handlers' => $this->resultToArray($this->adminDepartmentModel->getHandlersByDepartment('phong_dao_tao')),
                    'required_sync' => $requiredSync,
                    'required_missing' => $classId === '' ? [] : $this->adminTrainingModel->getMissingRequiredTrainingCounts($classId)
                ]
            ]);
        }

    public function adminTrainingScores()
        {
            $this->requireAuth('admin');
            $classId = trim($_GET['class_id'] ?? '');
            $termId = trim($_GET['term_id'] ?? '');
            if ($classId === '' || $termId === '') {
                $this->json(['success' => false, 'message' => 'class_id and term_id are required.'], 422);
            }
            $this->adminTrainingModel->ensureRequiredTrainingScoreRows($classId);
            $this->json([
                'success' => true,
                'data' => [
                    'scores' => $this->resultToArray($this->adminTrainingModel->getDiemRL($classId, $termId)),
                    'history' => $this->resultToArray($this->adminTrainingModel->getAllClassHistory($classId, $termId))
                ],
                'meta' => [
                    'class_id' => $classId,
                    'term_id' => $termId,
                    'required_missing' => $this->adminTrainingModel->getMissingRequiredTrainingCounts($classId)
                ]
            ]);
        }

    public function adminUpdateTrainingScore($userId, $termId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $handler = $this->resolveTrainingInputHandler($data['handler_assignment_id'] ?? 0);
            if (empty($handler)) {
                $this->json(['success' => false, 'message' => 'Vui lòng chọn người nhập điểm hợp lệ.'], 422);
            }
            $s1 = $this->normalizeTrainingScoreValue($data['s1'] ?? 0);
            $s2 = $this->normalizeTrainingScoreValue($data['s2'] ?? 0);
            $s3 = $this->normalizeTrainingScoreValue($data['s3'] ?? 0);
            $s4 = $this->normalizeTrainingScoreValue($data['s4'] ?? 0);
            $s5 = $this->normalizeTrainingScoreValue($data['s5'] ?? 0);
            $total = $s1 + $s2 + $s3 + $s4 + $s5;

            $changedBy = (string)($handler['user_id'] ?? '');
            $handlerName = trim((string)($handler['display_name'] ?? ''));
            if ($handlerName === '') {
                $handlerName = trim((string)($handler['user_id'] ?? $user['user_id']));
            }

            $ok = $this->adminTrainingModel->updateDiemRL($userId, $termId, $s1, $s2, $s3, $s4, $s5, $total, $changedBy);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update training score.'], 400);
            }
    
            $title = 'Cap nhat diem ren luyen';
            $message = 'Diem ren luyen hoc ky ' . $termId . ' cua ban da duoc cap nhat boi ' . $handlerName . '. Tong diem hien tai: ' . $total . '.';
            $this->notificationModel->createNotification($title, $message, $user['user_id'], 'student', $userId);
    
            $this->json([
                'success' => true,
                'message' => 'Training score updated successfully.',
                'data' => ['user_id' => $userId, 'term_id' => $termId, 'total' => $total, 'updated_by' => $changedBy]
            ]);
        }

    public function adminResetTrainingScore($userId, $termId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $handler = $this->resolveTrainingInputHandler($data['handler_assignment_id'] ?? 0);
            if (empty($handler)) {
                $this->json(['success' => false, 'message' => 'Vui lòng chọn người nhập điểm hợp lệ.'], 422);
            }

            $changedBy = (string)($handler['user_id'] ?? '');
            $handlerName = trim((string)($handler['display_name'] ?? ''));
            if ($handlerName === '') {
                $handlerName = trim((string)($handler['user_id'] ?? $user['user_id']));
            }

            $ok = $this->adminTrainingModel->resetDiemRL($userId, $termId, $changedBy);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot reset training score.'], 400);
            }
    
            $title = 'Cap nhat diem ren luyen';
            $message = 'Diem ren luyen hoc ky ' . $termId . ' cua ban da duoc dat lai boi ' . $handlerName . '. Tong diem hien tai: 0.';
            $this->notificationModel->createNotification($title, $message, $user['user_id'], 'student', $userId);
    
            $this->json([
                'success' => true,
                'message' => 'Training score reset successfully.',
                'data' => ['user_id' => $userId, 'term_id' => $termId, 'updated_by' => $changedBy]
            ]);
        }

    public function adminStudentMeta()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
    
            $this->json([
                'success' => true,
                'data' => [
                    'faculties' => $this->resultToArray($this->adminStudentModel->getAllFaculties()),
                    'majors' => $facultyId === '' ? [] : $this->resultToArray($this->adminStudentModel->getNganhByFaculty($facultyId)),
                    'classes' => $majorId === '' ? [] : $this->resultToArray($this->adminStudentModel->getClassesByNganh($majorId))
                ]
            ]);
        }

    public function adminStudents()
        {
            $this->requireAuth('admin');
            $keyword = trim($_GET['keyword'] ?? '');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
    
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminStudentModel->Get_All_Students($keyword, $facultyId, $majorId, $classId))
            ]);
        }

    public function adminExportStudents()
        {
            $this->requireAuth('admin');
            $keyword = trim($_GET['keyword'] ?? '');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $classId = trim($_GET['class_id'] ?? '');
            $students = $this->resultToArray($this->adminStudentModel->Get_All_Students($keyword, $facultyId, $majorId, $classId));
            $rows = [];
            foreach ($students as $row) {
                $rows[] = [
                    $row['student_code'] ?? '',
                    $row['name'] ?? '',
                    $row['email'] ?? '',
                    $row['class_name'] ?? '',
                    $row['ten_nganh'] ?? '',
                    $row['faculty_name'] ?? '',
                    $row['status'] ?? ''
                ];
            }
            $this->csvResponse(
                'admin_students.csv',
                ['Mã SV', 'Họ tên', 'Email', 'Lớp', 'Ngành', 'Khoa', 'Trạng thái'],
                $rows
            );
        }

    public function adminImportStudents()
        {
            $this->requireAuth('admin');
            $rows = $this->readSpreadsheetRows(['file', 'txtfile']);
            $inserted = 0;
            $skipped = 0;
            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue;
                }
                $studentCode = trim((string)($row[0] ?? ''));
                if ($studentCode === '') {
                    $skipped++;
                    continue;
                }
                $payload = [
                    'userId' => $studentCode,
                    'studentCode' => $studentCode,
                    'name' => trim((string)($row[1] ?? '')),
                    'email' => trim((string)($row[2] ?? '')),
                    'password' => '123456',
                    'gender' => trim((string)($row[3] ?? '')),
                    'dob' => trim((string)($row[4] ?? '')),
                    'phone' => trim((string)($row[5] ?? '')),
                    'address' => trim((string)($row[6] ?? '')),
                    'facultyName' => trim((string)($row[7] ?? '')),
                    'className' => trim((string)($row[8] ?? '')),
                    'academicYear' => trim((string)($row[9] ?? '')),
                    'enrollYear' => (int)($row[10] ?? 0),
                    'studyStatus' => 'Đang học'
                ];
                if ($this->adminStudentModel->insertFullStudent($payload)) {
                    $inserted++;
                } else {
                    $skipped++;
                }
            }
            $this->json([
                'success' => true,
                'message' => 'Student import processed.',
                'data' => ['inserted' => $inserted, 'skipped' => $skipped]
            ]);
        }

    public function adminCreateStudent()
        {
            $this->requireAuth('admin');
            $data = $this->getRequestData();
            $payload = [
                'userId' => trim($data['user_id'] ?? $data['userId'] ?? ''),
                'email' => trim($data['email'] ?? ''),
                'password' => trim($data['password'] ?? ''),
                'name' => trim($data['name'] ?? ''),
                'gender' => trim($data['gender'] ?? ''),
                'dob' => trim($data['dob'] ?? $data['birthday'] ?? ''),
                'phone' => trim($data['phone'] ?? ''),
                'address' => trim($data['address'] ?? ''),
                'facultyName' => trim($data['faculty_name'] ?? $data['facultyName'] ?? ''),
                'academicYear' => trim($data['academic_year'] ?? $data['academicYear'] ?? ''),
                'studentCode' => trim($data['student_code'] ?? $data['studentCode'] ?? $data['user_id'] ?? $data['userId'] ?? ''),
                'className' => trim($data['class_name'] ?? $data['className'] ?? ''),
                'studyStatus' => trim($data['study_status'] ?? $data['studyStatus'] ?? 'Đang học'),
                'enrollYear' => (int)($data['enroll_year'] ?? $data['enrollYear'] ?? 0)
            ];
    
            if ($payload['userId'] === '' || $payload['email'] === '' || $payload['password'] === '' || $payload['name'] === '' || $payload['facultyName'] === '' || $payload['className'] === '') {
                $this->json(['success' => false, 'message' => 'user_id, email, password, name, faculty_name and class_name are required.'], 422);
            }
    
            $ok = $this->adminStudentModel->insertFullStudent($payload);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot create student.'], 400);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Student created successfully.',
                'data' => $this->resultToRow($this->adminStudentModel->getStudentByCode($payload['studentCode']))
            ], 201);
        }

    public function adminStudentDetail($studentId)
        {
            $this->requireAuth('admin');
            $row = $this->resultToRow($this->adminStudentModel->getStudentByIdentifier($studentId));
            if (!$row) {
                $this->json(['success' => false, 'message' => 'Student not found.'], 404);
            }
            $this->json(['success' => true, 'data' => $row]);
        }

    public function adminUpdateStudent($studentId)
        {
            $this->requireAuth('admin');
            $data = $this->getRequestData();
            $email = trim($data['email'] ?? '');
            $phone = trim($data['phone'] ?? '');
            $address = trim($data['address'] ?? '');
            if ($email === '') {
                $this->json(['success' => false, 'message' => 'email is required.'], 422);
            }
            $ok = $this->adminStudentModel->updateStudent($studentId, $email, $phone, $address);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update student.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Student updated successfully.',
                'data' => $this->resultToRow($this->adminStudentModel->getStudentByIdentifier($studentId))
            ]);
        }

    public function adminDeleteStudent($studentId)
        {
            $this->requireAuth('admin');
            $ok = $this->adminStudentModel->deleteStudent($studentId);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot delete student.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Student deleted successfully.',
                'data' => ['student_id' => $studentId]
            ]);
        }

    public function adminTeacherMeta()
        {
            $this->requireAuth('admin');
            $this->json([
                'success' => true,
                'data' => [
                    'faculties' => $this->resultToArray($this->adminTeacherModel->Show_All_Khoa()),
                    'departments' => $this->resultToArray($this->adminTeacherModel->getAcademicDepartments())
                ]
            ]);
        }

    public function adminTeachers()
        {
            $this->requireAuth('admin');
            $search = trim($_GET['keyword'] ?? $_GET['search'] ?? '');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminTeacherModel->Show_Data($search, $facultyId))
            ]);
        }

    public function adminExportTeachers()
        {
            $this->requireAuth('admin');
            $search = trim($_GET['keyword'] ?? $_GET['search'] ?? '');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $teachers = $this->resultToArray($this->adminTeacherModel->Show_Data($search, $facultyId));
            $rows = [];
            foreach ($teachers as $row) {
                $rows[] = [
                    $row['teacher_code'] ?? '',
                    $row['name'] ?? '',
                    $row['email'] ?? '',
                    $row['degree'] ?? '',
                    $row['faculty_name'] ?? '',
                    $row['work_status'] ?? ''
                ];
            }
            $this->csvResponse(
                'admin_teachers.csv',
                ['Mã giảng viên', 'Họ tên', 'Email', 'Học vị', 'Khoa', 'Trạng thái'],
                $rows
            );
        }

    public function adminImportTeachers()
        {
            $this->requireAuth('admin');
            $rows = $this->readSpreadsheetRows(['file', 'txtfile']);
            $inserted = 0;
            $skipped = 0;
            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue;
                }
                $teacherCode = trim((string)($row[0] ?? ''));
                if ($teacherCode === '') {
                    $skipped++;
                    continue;
                }
                $facultyId = $this->adminTeacherModel->get_faculty_id_by_name(trim((string)($row[7] ?? '')));
                if (!$facultyId) {
                    $skipped++;
                    continue;
                }
                $ok = $this->adminTeacherModel->Admin_giaovien_ins(
                    $teacherCode,
                    trim((string)($row[2] ?? '')),
                    '123456',
                    trim((string)($row[1] ?? '')),
                    trim((string)($row[3] ?? '')),
                    trim((string)($row[4] ?? '')),
                    trim((string)($row[5] ?? '')),
                    trim((string)($row[6] ?? '')),
                    $facultyId,
                    trim((string)($row[8] ?? ''))
                );
                if ($ok) {
                    $inserted++;
                } else {
                    $skipped++;
                }
            }
            $this->json([
                'success' => true,
                'message' => 'Teacher import processed.',
                'data' => ['inserted' => $inserted, 'skipped' => $skipped]
            ]);
        }

    public function adminCreateTeacher()
        {
            $this->requireAuth('admin');
            $data = $this->getRequestData();
            $teacherId = trim($data['teacher_id'] ?? $data['teacher_code'] ?? '');
            $email = trim($data['email'] ?? '');
            $password = trim($data['password'] ?? '');
            $name = trim($data['name'] ?? '');
            $gender = trim($data['gender'] ?? '');
            $birthday = trim($data['birthday'] ?? '');
            $phone = trim($data['phone'] ?? '');
            $address = trim($data['address'] ?? '');
            $facultyId = trim($data['faculty_id'] ?? '');
            $degree = trim($data['degree'] ?? '');
            $departmentId = trim($data['department_id'] ?? '');
            $isDepartmentHead = $this->normalizeBoolean($data['is_department_head'] ?? false) ? 1 : 0;
    
            if ($teacherId === '' || $email === '' || $password === '' || $name === '' || $facultyId === '') {
                $this->json(['success' => false, 'message' => 'teacher_id, email, password, name and faculty_id are required.'], 422);
            }
    
            $ok = $this->adminTeacherModel->Admin_giaovien_ins($teacherId, $email, $password, $name, $gender, $birthday, $phone, $address, $facultyId, $degree, $departmentId, $isDepartmentHead);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot create teacher.'], 400);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Teacher created successfully.',
                'data' => $this->resultToRow($this->adminTeacherModel->Get_Giaovien_ID($teacherId))
            ], 201);
        }

    public function adminTeacherDetail($teacherId)
        {
            $this->requireAuth('admin');
            $row = $this->resultToRow($this->adminTeacherModel->Get_Giaovien_ID($teacherId));
            if (!$row) {
                $this->json(['success' => false, 'message' => 'Teacher not found.'], 404);
            }
            $this->json(['success' => true, 'data' => $row]);
        }

    public function adminUpdateTeacher($teacherId)
        {
            $this->requireAuth('admin');
            $current = $this->resultToRow($this->adminTeacherModel->Get_Giaovien_ID($teacherId));
            if (!$current) {
                $this->json(['success' => false, 'message' => 'Teacher not found.'], 404);
            }
    
            $data = $this->getRequestData();
            $email = trim($data['email'] ?? ($current['email'] ?? ''));
            $name = trim($data['name'] ?? ($current['name'] ?? ''));
            $gender = trim($data['gender'] ?? ($current['gender'] ?? ''));
            $birthday = trim($data['birthday'] ?? ($current['birthday'] ?? ''));
            $phone = trim($data['phone'] ?? ($current['phone'] ?? ''));
            $address = trim($data['address'] ?? ($current['address'] ?? ''));
            $teacherCode = trim($data['teacher_code'] ?? ($current['teacher_code'] ?? $teacherId));
            $degree = trim($data['degree'] ?? ($current['degree'] ?? ''));
            $facultyId = trim($data['faculty_id'] ?? ($current['faculty_id'] ?? ''));
            $status = trim($data['work_status'] ?? ($current['work_status'] ?? 'Đang công tác'));
            $departmentId = trim($data['department_id'] ?? ($current['department_id'] ?? ''));
            $isDepartmentHead = array_key_exists('is_department_head', $data)
                ? ($this->normalizeBoolean($data['is_department_head']) ? 1 : 0)
                : (int)($current['is_department_head'] ?? 0);
    
            $ok = $this->adminTeacherModel->Admin_giaovien_upd($teacherId, $email, $name, $gender, $birthday, $phone, $address, $teacherCode, $degree, $facultyId, $status, $departmentId, $isDepartmentHead);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot update teacher.'], 400);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Teacher updated successfully.',
                'data' => $this->resultToRow($this->adminTeacherModel->Get_Giaovien_ID($teacherId))
            ]);
        }

    public function adminDeleteTeacher($teacherId)
        {
            $this->requireAuth('admin');
            $result = $this->adminTeacherModel->Admin_giaovien_del($teacherId);
            if ($result === 'DẠY') {
                $this->json(['success' => false, 'message' => 'Teacher is still assigned to course offerings.'], 409);
            }
            if ($result !== 'SUCCESS') {
                $this->json(['success' => false, 'message' => 'Cannot delete teacher.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Teacher deleted successfully.',
                'data' => ['teacher_id' => $teacherId]
            ]);
        }

    public function adminTeacherSchedules($teacherId)
        {
            $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? 'Tất cả');
            $classId = trim($_GET['class_id'] ?? 'Tất cả lớp');
            $teacherInfo = $this->resultToRow($this->adminTeacherModel->Get_Giaovien_Info($teacherId));
            if (!$teacherInfo) {
                $this->json(['success' => false, 'message' => 'Teacher not found.'], 404);
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'teacher' => $teacherInfo,
                    'terms' => $this->resultToArray($this->adminTeacherModel->layDanhSachHocKyTheoGV($teacherId)),
                    'classes' => $this->resultToArray($this->adminTeacherModel->layDanhSachLopTheoKy($teacherId, $termId)),
                    'schedules' => $this->resultToArray($this->adminTeacherModel->layLichDayChiTiet($teacherId, $termId, $classId)),
                    'selected_term' => $termId,
                    'selected_class' => $classId
                ]
            ]);
        }

    public function adminClassMeta()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $this->json([
                'success' => true,
                'data' => [
                    'faculties' => $this->resultToArray($this->adminClassModel->Get_Faculties()),
                    'majors' => $this->resultToArray($this->adminClassModel->Get_Nganh_By_Faculty($facultyId))
                ]
            ]);
        }

    public function adminClasses()
        {
            $this->requireAuth('admin');
            $search = trim($_GET['keyword'] ?? $_GET['search'] ?? '');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminClassModel->Show_Data($search, $facultyId, $majorId))
            ]);
        }

    public function adminExportClasses()
        {
            $this->requireAuth('admin');
            $search = trim($_GET['keyword'] ?? $_GET['search'] ?? '');
            $facultyId = trim($_GET['faculty_id'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            $classes = $this->resultToArray($this->adminClassModel->Show_Data($search, $facultyId, $majorId));
            $rows = [];
            foreach ($classes as $row) {
                $rows[] = [
                    $row['class_id'] ?? '',
                    $row['class_name'] ?? '',
                    $row['faculty_name'] ?? '',
                    $row['ten_nganh'] ?? ''
                ];
            }
            $this->csvResponse(
                'admin_classes.csv',
                ['Mã lớp', 'Tên lớp hành chính', 'Khoa', 'Ngành'],
                $rows
            );
        }

    public function adminImportClasses()
        {
            $this->requireAuth('admin');
            $rows = $this->readSpreadsheetRows(['file', 'txtfile']);
            $inserted = 0;
            $skipped = 0;
            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue;
                }
                $classId = trim((string)($row[0] ?? ''));
                if ($classId === '') {
                    $skipped++;
                    continue;
                }
                $facultyId = $this->adminClassModel->get_f_id(trim((string)($row[2] ?? '')));
                $majorId = $this->adminClassModel->get_n_id(trim((string)($row[3] ?? '')));
                if (!$facultyId || !$majorId) {
                    $skipped++;
                    continue;
                }
                if ($this->resultToRow($this->adminClassModel->Get_Class_Info($classId))) {
                    $skipped++;
                    continue;
                }
                try {
                    $ok = $this->adminClassModel->Admin_Lop_ins(
                        $classId,
                        trim((string)($row[1] ?? '')),
                        $facultyId,
                        $majorId
                    );
                } catch (Throwable $e) {
                    $ok = false;
                }
                if ($ok) {
                    $inserted++;
                } else {
                    $skipped++;
                }
            }
            $this->json([
                'success' => true,
                'message' => 'Class import processed.',
                'data' => ['inserted' => $inserted, 'skipped' => $skipped]
            ]);
        }

    public function adminCreateClass()
        {
            $this->requireAuth('admin');
            $data = $this->getRequestData();
            $classId = trim($data['class_id'] ?? '');
            $className = trim($data['class_name'] ?? '');
            $facultyId = trim($data['faculty_id'] ?? '');
            $majorId = trim($data['major_id'] ?? $data['id_nganh'] ?? '');
            if ($classId === '' || $className === '' || $facultyId === '' || $majorId === '') {
                $this->json(['success' => false, 'message' => 'class_id, class_name, faculty_id and major_id are required.'], 422);
            }
            if ($this->resultToRow($this->adminClassModel->Get_Class_Info($classId))) {
                $this->json(['success' => false, 'message' => 'Class already exists.'], 409);
            }
            try {
                $ok = $this->adminClassModel->Admin_Lop_ins($classId, $className, $facultyId, $majorId);
            } catch (Throwable $e) {
                $this->json(['success' => false, 'message' => 'Cannot create class.', 'errors' => [$e->getMessage()]], 400);
            }
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot create class.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Class created successfully.',
                'data' => $this->resultToRow($this->adminClassModel->Get_Class_Info($classId))
            ], 201);
        }

    public function adminClassDetail($classId)
        {
            $this->requireAuth('admin');
            $classInfo = $this->resultToRow($this->adminClassModel->Get_Class_Info($classId));
            if (!$classInfo) {
                $this->json(['success' => false, 'message' => 'Class not found.'], 404);
            }
    
            $cohort = 0;
            if (preg_match('/^(\\d+)/', $classId, $matches)) {
                $cohort = (int)$matches[1];
            }
            $enrollYear = 1949 + $cohort;
    
            $this->json([
                'success' => true,
                'data' => [
                    'class' => $classInfo,
                    'terms' => $this->resultToArray($this->adminClassModel->Get_Terms_By_Year($enrollYear)),
                    'homeroom_teacher' => $this->adminClassModel->getHomeroomTeacherByClass($classId),
                    'homeroom_teacher_options' => $this->resultToArray($this->adminClassModel->getHomeroomTeacherOptions($classInfo['faculty_id'] ?? ''))
                ]
            ]);
        }

    public function adminClassOfferings($classId)
        {
            $this->requireAuth('admin');
            $termId = trim($_GET['term_id'] ?? '');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminClassModel->Get_LopHP_By_Class($classId, $termId)),
                'meta' => ['class_id' => $classId, 'term_id' => $termId]
            ]);
        }

    public function adminAssignHomeroomTeacher($classId)
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $teacherId = trim($data['teacher_id'] ?? $data['homeroom_teacher_id'] ?? '');
            if ($teacherId === '') {
                $this->json(['success' => false, 'message' => 'teacher_id is required.'], 422);
            }
            $ok = $this->adminClassModel->assignHomeroomTeacher($classId, $teacherId, $user['user_id']);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot assign homeroom teacher.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Homeroom teacher assigned successfully.',
                'data' => $this->adminClassModel->getHomeroomTeacherByClass($classId)
            ]);
        }

    public function adminOfferingGrades($offeringId)
        {
            $this->requireAuth('admin');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminClassModel->Get_BangDiem_By_Offering($offeringId)),
                'meta' => ['offering_id' => $offeringId]
            ]);
        }

    public function adminCourseOfferingFaculties()
        {
            $this->requireAuth('admin');
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminOfferingSetupModel->layDanhSachKhoa())
            ]);
        }

    public function adminCourseOfferingMajors()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? $_GET['id_khoa'] ?? '');
            if ($facultyId === '') {
                $this->json(['success' => false, 'message' => 'faculty_id is required.'], 422);
            }
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminOfferingSetupModel->layNganhTheoKhoa($facultyId))
            ]);
        }

    public function adminCourseOfferingClasses()
        {
            $this->requireAuth('admin');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            if ($majorId === '') {
                $this->json(['success' => false, 'message' => 'major_id is required.'], 422);
            }
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminOfferingSetupModel->layLopTheoNganh($majorId))
            ]);
        }

    public function adminCourseOfferingTeachers()
        {
            $this->requireAuth('admin');
            $facultyId = trim($_GET['faculty_id'] ?? $_GET['id_khoa'] ?? '');
            if ($facultyId === '') {
                $this->json(['success' => false, 'message' => 'faculty_id is required.'], 422);
            }
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->adminOfferingSetupModel->layGVTheoKhoa($facultyId))
            ]);
        }

    public function adminCourseOfferingSetup()
        {
            $this->requireAuth('admin');
            $classId = trim($_GET['class_id'] ?? $_GET['id_lop'] ?? '');
            $majorId = trim($_GET['major_id'] ?? $_GET['id_nganh'] ?? '');
            if ($classId === '' || $majorId === '') {
                $this->json(['success' => false, 'message' => 'class_id and major_id are required.'], 422);
            }
            $dsKy = $this->resultToArray($this->adminOfferingSetupModel->layKyHocPhuHop($classId));
            $dsMon = $this->resultToArray($this->adminOfferingSetupModel->layMonChuaHoc($majorId, $classId));
    
            $this->json([
                'success' => true,
                'data' => [
                    'lopInfo' => $this->adminOfferingSetupModel->layThongTinLop($classId),
                    'dsKy' => $dsKy,
                    'dsMon' => $dsMon
                ]
            ]);
        }

    public function adminStoreCourseOfferings()
        {
            $this->requireAuth('admin');
            $data = $this->getRequestData();
            $termId = trim($data['term_id'] ?? $data['id_ky'] ?? '');
            $items = $data['items'] ?? $data['ds_tam'] ?? [];
            if (is_string($items)) {
                $decoded = json_decode($items, true);
                if (is_array($decoded)) {
                    $items = $decoded;
                }
            }
            if ($termId === '' || !is_array($items) || count($items) === 0) {
                $this->json(['success' => false, 'message' => 'term_id and a non-empty items array are required.'], 422);
            }
            $ok = $this->adminOfferingSetupModel->luuLichHoc($termId, $items);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot create course offerings.'], 400);
            }
            $this->json([
                'success' => true,
                'message' => 'Course offerings created successfully.',
                'data' => ['term_id' => $termId, 'count' => count($items)]
            ], 201);
        }

}
