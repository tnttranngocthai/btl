<?php
/**
 * StudentController
 * Handles all student-facing endpoints: dashboard, grades, roadmap, reviews.
 */

require_once __DIR__ . '/BaseController.php';

class StudentController extends BaseController
{
    public function studentProfile()
        {
            list($user) = $this->requireAuth('student');
            $profile = $this->apiModel->getStudentProfile($user['user_id']);
            $this->json([
                'success' => true,
                'data' => $profile
            ]);
        }

    public function studentDashboard()
        {
            list($user) = $this->requireAuth('student');
    
            $userId = $user['user_id'];
            $username = $this->studentOverviewModel->getUserNameById($userId);
            $roleId = $this->studentOverviewModel->getRoleIdById($userId);
            $roleName = $this->studentOverviewModel->getRoleNameByRoleId($roleId);
            $currentDate = date('Y-m-d');
            $termId = $this->studentOverviewModel->getTermIdByCurrentDate($currentDate);
            $coursesCount = $this->studentOverviewModel->getCoursesCountForUser($termId, $userId);
            $totalGpa = $this->studentOverviewModel->getTotalGPAForUser($userId);
            $gpaResult = $this->studentOverviewModel->getGPAResult($totalGpa);
            $totalCredit = $this->studentOverviewModel->getTotalCreditsForUser($userId);
            $gpaTerm = $this->studentOverviewModel->getGPAByTermId($userId, $termId);
            $courseDone = $this->studentOverviewModel->getCourseDoneById($userId, $termId);
            $numCourses = $this->studentOverviewModel->getCourseByTermId($termId);
            $gpaGood = $this->studentOverviewModel->getCountGPAGoodById($userId, $termId);
            $studentNotifications = $this->notificationModel->getForUser($userId, 'student', 3);
            $studentUnread = $this->notificationModel->countUnreadForUser($userId, 'student');
            $reviewRequests = $this->resultToArray($this->reviewModel->getRecentReviewRequestsByStudent($userId, 5));
            $termLabel = !empty($termId) ? $this->reviewModel->getTermDisplayById($termId) : '--';
            $avatar = $this->profileModel->getAvtById($userId);
    
            $this->json([
                'success' => true,
                'data' => [
                    'term_id' => $termId,
                    'term_label' => $termLabel,
                    'user_id' => $userId,
                    'username' => $username,
                    'rolename' => $roleName,
                    'courses_count' => $coursesCount,
                    'total_gpa' => $totalGpa,
                    'gpa_result' => $gpaResult,
                    'total_credit' => $totalCredit,
                    'gpa_term' => $gpaTerm,
                    'course_done' => $courseDone,
                    'num_courses' => $numCourses,
                    'gpa_good' => $gpaGood,
                    'student_notifications' => $studentNotifications,
                    'student_unread' => $studentUnread,
                    'review_requests' => $reviewRequests,
                    'avatar' => $avatar
                ]
            ]);
        }

    public function studentGrades()
        {
            list($user) = $this->requireAuth('student');
            $termId = trim($_GET['term_id'] ?? '');
            $course = trim($_GET['course'] ?? '');
            if ($course !== '') {
                $grades = $this->resultToArray($this->reviewModel->getGradesByIdCourses($user['user_id'], $course));
            } elseif ($termId !== '') {
                $grades = $this->resultToArray($this->reviewModel->getGradesById($user['user_id'], $termId));
            } else {
                $selectedTermId = $this->reviewModel->getLatestTermId($user['user_id']);
                $grades = $selectedTermId
                    ? $this->resultToArray($this->reviewModel->getGradesById($user['user_id'], $selectedTermId))
                    : [];
            }
            $this->json([
                'success' => true,
                'data' => $grades,
                'meta' => [
                    'term_id' => $termId,
                    'course' => $course
                ]
            ]);
        }

    public function studentGradeFilters()
        {
            list($user) = $this->requireAuth('student');
            $terms = $this->resultToArray($this->reviewModel->getDistinctTerms($user['user_id']));
            $currentDate = date('Y-m-d');
            $selectedTermId = $this->studentOverviewModel->getTermIdByCurrentDate($currentDate);
            $allowedTermIds = array_values(array_filter(array_map(function ($row) {
                return $row['term_id'] ?? '';
            }, $terms)));
            if (!in_array($selectedTermId, $allowedTermIds, true)) {
                $selectedTermId = $allowedTermIds[0] ?? '';
            }
    
            $studentClassId = $this->reviewModel->getStudentClassId($user['user_id']);
            $scorePolicy = $this->reviewModel->getScorePolicyByClassId($studentClassId);
            $totalGpa = (float)$this->reviewModel->getTotalGPAForUser($user['user_id']);
            $totalCredit = (int)$this->reviewModel->getTotalCreditsForUser($user['user_id']);
            $gpaResult = $this->reviewModel->getGPAResult($totalGpa);
    
            $this->json([
                'success' => true,
                'data' => [
                    'terms' => $terms,
                    'selected_term_id' => $selectedTermId,
                    'student_class_id' => $studentClassId,
                    'score_policy' => $scorePolicy,
                    'summary' => [
                        'total_gpa' => $totalGpa,
                        'total_credit' => $totalCredit,
                        'gpa_result' => $gpaResult
                    ]
                ]
            ]);
        }

    public function studentGradeDetail($courseId)
        {
            list($user) = $this->requireAuth('student');
            $rows = $this->resultToArray($this->reviewModel->getGrades($user['user_id'], $courseId));
            $this->json([
                'success' => true,
                'data' => $rows,
                'meta' => ['course_id' => $courseId]
            ]);
        }

    public function studentExportGrades()
        {
            list($user) = $this->requireAuth('student');
            $termId = trim($_GET['term_id'] ?? '');
            $course = trim($_GET['course'] ?? '');
            if ($course !== '') {
                $grades = $this->resultToArray($this->reviewModel->getGradesByIdCourses($user['user_id'], $course));
            } else {
                $grades = $this->apiModel->getStudentGrades($user['user_id'], $termId);
            }
    
            $rows = [];
            foreach ($grades as $row) {
                $policy = $this->reviewModel->getScorePolicyByClassId($row['class_id'] ?? '');
                $rows[] = [
                    $row['course_id'] ?? '',
                    $row['course_name'] ?? '',
                    $row['credits'] ?? '',
                    $row['attempt_no'] ?? '',
                    $row['exam_attempt_no'] ?? '',
                    $row['attendance_score'] ?? '',
                    $row['midterm_score'] ?? '',
                    $row['final_score'] ?? '',
                    $row['total10'] ?? '',
                    $row['total4'] ?? '',
                    $row['letter_grade'] ?? '',
                    ((string)($row['pass_status'] ?? '') === '1') ? 'Đạt' : 'Chưa đạt',
                    ((string)($row['pass_status'] ?? '') === '0') ? ($policy['retake_action_label'] ?? '--') : '--'
                ];
            }
    
            $this->csvResponse(
                'student_grades_' . $user['user_id'] . '.csv',
                ['Mã học phần', 'Tên học phần', 'Số tín chỉ', 'Lần học', 'Lần thi', 'CC', 'GK', 'CK', 'Điểm hệ 10', 'Điểm hệ 4', 'Điểm chữ', 'Đánh giá', 'Xử lý khi trượt'],
                $rows
            );
        }

    public function studentTrainingScores()
        {
            list($user) = $this->requireAuth('student');
            $termId = trim($_GET['term_id'] ?? '');
            $this->json([
                'success' => true,
                'data' => $this->apiModel->getTrainingScores($user['user_id'], $termId)
            ]);
        }

    public function studentTrainingScoreFilters()
        {
            list($user) = $this->requireAuth('student');
            $terms = $this->resultToArray($this->studentTrainingLookupModel->getDistinctTerms($user['user_id']));
            $selectedTermId = $this->studentTrainingLookupModel->getLatestAllowedTermId($user['user_id']);
            $allowedTermIds = array_values(array_filter(array_map(function ($row) {
                return $row['term_id'] ?? '';
            }, $terms)));
            if (!in_array($selectedTermId, $allowedTermIds, true)) {
                $selectedTermId = $allowedTermIds[0] ?? '';
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'terms' => $terms,
                    'selected_term_id' => $selectedTermId
                ]
            ]);
        }

    public function studentExportTrainingScores()
        {
            list($user) = $this->requireAuth('student');
            $termId = trim($_GET['term_id'] ?? '');
            $scores = $this->apiModel->getTrainingScores($user['user_id'], $termId);
            $rows = [];
            foreach ($scores as $row) {
                $rows[] = [
                    $row['term_id'] ?? '',
                    $row['term'] ?? '',
                    $row['study_score'] ?? 0,
                    $row['discipline_score'] ?? 0,
                    $row['activity_score'] ?? 0,
                    $row['civic_score'] ?? 0,
                    $row['class_role_score'] ?? 0,
                    $row['total_score'] ?? 0,
                    $row['rank'] ?? ''
                ];
            }
    
            $this->csvResponse(
                'student_training_scores_' . $user['user_id'] . '.csv',
                ['Mã kỳ', 'Học kỳ', 'S1', 'S2', 'S3', 'S4', 'S5', 'Tổng', 'Xếp loại'],
                $rows
            );
        }

    public function studentProgram()
        {
            list($user) = $this->requireAuth('student');
            $filters = $this->programModel->normalizeProgramFilters($user['user_id'], [
                'keyword' => trim($_GET['keyword'] ?? ''),
                'year' => trim($_GET['year'] ?? ''),
                'semester' => trim($_GET['semester'] ?? ''),
                'status' => trim($_GET['status'] ?? '')
            ]);
    
            $this->json([
                'success' => true,
                'data' => [
                    'student' => $this->programModel->getStudentProgramInfo($user['user_id']),
                    'courses' => $this->programModel->getProgramCourses($user['user_id'], $filters),
                    'summary' => $this->programModel->getProgramSummary($user['user_id']),
                    'years' => $this->programModel->getSuggestedYearsByStudent($user['user_id']),
                    'semesters' => $this->programModel->getSuggestedSemestersByStudent($user['user_id'], $filters['year'] ?? ''),
                    'filters' => $filters
                ]
            ]);
        }

    public function studentRoadmap()
        {
            list($user) = $this->requireAuth('student');
            $this->json([
                'success' => true,
                'data' => [
                    'student' => $this->roadmapModel->getStudentInfo($user['user_id']),
                    'roadmap' => $this->roadmapModel->getCurriculumWithStatus($user['user_id'])
                ]
            ]);
        }

    public function studentReviewRequests()
        {
            list($user) = $this->requireAuth('student');
            $limit = max(1, (int)($_GET['limit'] ?? 10));
            $this->json([
                'success' => true,
                'data' => $this->resultToArray($this->reviewModel->getRecentReviewRequestsByStudent($user['user_id'], $limit))
            ]);
        }

    public function createStudentReviewRequest()
        {
            list($user) = $this->requireAuth('student');
            $data = $this->getRequestData();
            $gradeId = (int)($data['grade_id'] ?? 0);
            $offeringId = trim($data['offering_id'] ?? '');
            $reason = trim($data['reason'] ?? '');
    
            if ($gradeId <= 0 || $offeringId === '' || $reason === '') {
                $this->json(['success' => false, 'message' => 'grade_id, offering_id and reason are required.'], 422);
            }
            $grade = $this->reviewModel->getOwnedGradeForReviewRequest($gradeId, $offeringId, $user['user_id']);
            if (!$grade) {
                $this->json(['success' => false, 'message' => 'Grade not found for the current student.'], 404);
            }
            if (($grade['final_score'] ?? null) === null && ($grade['total10'] ?? null) === null) {
                $this->json(['success' => false, 'message' => 'Only published grades can be reviewed.'], 422);
            }

            $currentTermId = $this->gradeModel->getCurrentActiveTermId();
            if (
                $currentTermId !== null &&
                (string)($grade['term_id'] ?? '') === (string)$currentTermId
            ) {
                $workflow = $this->gradeModel->getWorkflowByOffering($offeringId);
                if (($workflow['status'] ?? 'draft') !== 'locked') {
                    $this->json([
                        'success' => false,
                        'message' => 'Review requests for the current term are only available after the grade workflow is locked.'
                    ], 422);
                }
            }
            if ($this->reviewModel->hasPendingReviewRequest($gradeId, $user['user_id'])) {
                $this->json(['success' => false, 'message' => 'Review request already exists for this grade.'], 409);
            }
            $ok = $this->reviewModel->createReviewRequest($gradeId, $offeringId, $user['user_id'], $reason);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot create review request.'], 500);
            }
            $this->notificationModel->createNotification(
                'Yeu cau phuc khao moi',
                'Sinh vien ' . $user['user_id'] . ' gui yeu cau phuc khao cho hoc phan ' . $offeringId . '. Ly do: ' . $reason,
                $user['user_id'],
                'admin',
                null
            );
            if (!empty($grade['teacher_id'])) {
                $this->notificationModel->createNotification(
                    'Sinh vien vua gui phuc khao',
                    'Sinh vien ' . $user['user_id'] . ' vua gui yeu cau phuc khao cho hoc phan ' . $offeringId . '. Ban co the vao dashboard de xem va phan hoi.',
                    $user['user_id'],
                    'teacher',
                    $grade['teacher_id']
                );
            }
            $this->json(['success' => true, 'message' => 'Review request created.'], 201);
        }

}
