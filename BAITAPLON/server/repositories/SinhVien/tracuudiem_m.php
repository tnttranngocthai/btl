<?php
    class tracuudiem_m extends connectDB{
        private static $reviewSchemaReady = false;

        private function ensureCohortPolicySchema() {
            mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS cohort_training_policies (
                cohort INT NOT NULL PRIMARY KEY,
                first_start_year INT NOT NULL,
                note VARCHAR(255) NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            mysqli_query($this->con, "INSERT INTO cohort_training_policies (cohort, first_start_year, note) VALUES
                (74, 2023, 'K74 bat dau nam hoc 2023-2024'),
                (75, 2024, 'K75 bat dau nam hoc 2024-2025'),
                (76, 2025, 'K76 bat dau nam hoc 2025-2026')
            ON DUPLICATE KEY UPDATE
                first_start_year = VALUES(first_start_year),
                note = VALUES(note)");
        }

        private function extractCohortFromClassId($classId) {
            if (preg_match('/^(\d{2})/', (string)$classId, $matches)) {
                return (int)$matches[1];
            }
            return 0;
        }

        private function getCohortStartYear($cohort) {
            $this->ensureCohortPolicySchema();
            $cohort = (int)$cohort;
            if ($cohort <= 0) {
                return 0;
            }
            $sql = "SELECT first_start_year FROM cohort_training_policies WHERE cohort = $cohort LIMIT 1";
            $rs = mysqli_query($this->con, $sql);
            if ($rs && mysqli_num_rows($rs) > 0) {
                $row = mysqli_fetch_assoc($rs);
                return (int)($row['first_start_year'] ?? 0);
            }
            return 1949 + $cohort;
        }

        private function ensureColumn($table, $column, $definition) {
            $table = mysqli_real_escape_string($this->con, $table);
            $column = mysqli_real_escape_string($this->con, $column);
            $rs = mysqli_query($this->con, "SHOW COLUMNS FROM `$table` LIKE '$column'");
            if (!$rs || mysqli_num_rows($rs) === 0) {
                mysqli_query($this->con, "ALTER TABLE `$table` ADD COLUMN $definition");
            }
        }

        private function getTeacherIdByOffering($offeringId) {
            $offeringId = mysqli_real_escape_string($this->con, $offeringId);
            $rs = mysqli_query($this->con, "SELECT user_id FROM course_offerings WHERE offering_id = '$offeringId' LIMIT 1");
            if ($rs && mysqli_num_rows($rs) > 0) {
                $row = mysqli_fetch_assoc($rs);
                return $row['user_id'];
            }
            return null;
        }

        private function ensureReviewSchema() {
            if (self::$reviewSchemaReady) {
                return;
            }

            $sql = "CREATE TABLE IF NOT EXISTS grade_review_requests (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        grade_id INT NOT NULL,
                        offering_id VARCHAR(100) NOT NULL,
                        student_id VARCHAR(100) NOT NULL,
                        teacher_id VARCHAR(100) NULL,
                        reason VARCHAR(255) NOT NULL,
                        status ENUM('pending','approved','rejected','submitted','forwarded_teacher','teacher_responded','closed_approved','closed_rejected') NOT NULL DEFAULT 'submitted',
                        admin_note VARCHAR(255) NULL,
                        forwarded_by VARCHAR(100) NULL,
                        forwarded_at DATETIME NULL,
                        teacher_decision ENUM('keep_score','request_adjustment') NULL,
                        teacher_response VARCHAR(255) NULL,
                        teacher_responded_by VARCHAR(100) NULL,
                        teacher_responded_at DATETIME NULL,
                        final_decision_by VARCHAR(100) NULL,
                        final_decision_at DATETIME NULL,
                        final_note VARCHAR(255) NULL,
                        requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        reviewed_by VARCHAR(100) NULL,
                        reviewed_at DATETIME NULL,
                        review_note VARCHAR(255) NULL,
                        INDEX idx_grade_review_requests_student (student_id),
                        INDEX idx_grade_review_requests_teacher (teacher_id),
                        INDEX idx_grade_review_requests_status (status),
                        INDEX idx_grade_review_requests_grade (grade_id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            mysqli_query($this->con, $sql);
            $this->ensureColumn('grade_review_requests', 'teacher_id', "teacher_id VARCHAR(100) NULL AFTER student_id");
            $this->ensureColumn('grade_review_requests', 'admin_note', "admin_note VARCHAR(255) NULL AFTER status");
            $this->ensureColumn('grade_review_requests', 'forwarded_by', "forwarded_by VARCHAR(100) NULL AFTER admin_note");
            $this->ensureColumn('grade_review_requests', 'forwarded_at', "forwarded_at DATETIME NULL AFTER forwarded_by");
            $this->ensureColumn('grade_review_requests', 'teacher_decision', "teacher_decision ENUM('keep_score','request_adjustment') NULL AFTER forwarded_at");
            $this->ensureColumn('grade_review_requests', 'teacher_response', "teacher_response VARCHAR(255) NULL AFTER teacher_decision");
            $this->ensureColumn('grade_review_requests', 'proposed_attendance_score', "proposed_attendance_score DECIMAL(4,1) NULL AFTER teacher_response");
            $this->ensureColumn('grade_review_requests', 'proposed_midterm_score', "proposed_midterm_score DECIMAL(4,1) NULL AFTER proposed_attendance_score");
            $this->ensureColumn('grade_review_requests', 'proposed_final_score', "proposed_final_score DECIMAL(4,1) NULL AFTER proposed_midterm_score");
            $this->ensureColumn('grade_review_requests', 'proposed_total10', "proposed_total10 DECIMAL(5,2) NULL AFTER proposed_final_score");
            $this->ensureColumn('grade_review_requests', 'proposed_total4', "proposed_total4 DECIMAL(3,1) NULL AFTER proposed_total10");
            $this->ensureColumn('grade_review_requests', 'proposed_letter_grade', "proposed_letter_grade VARCHAR(2) NULL AFTER proposed_total4");
            $this->ensureColumn('grade_review_requests', 'proposed_pass_status', "proposed_pass_status TINYINT(1) NULL AFTER proposed_letter_grade");
            $this->ensureColumn('grade_review_requests', 'teacher_responded_by', "teacher_responded_by VARCHAR(100) NULL AFTER teacher_response");
            $this->ensureColumn('grade_review_requests', 'teacher_responded_at', "teacher_responded_at DATETIME NULL AFTER teacher_responded_by");
            $this->ensureColumn('grade_review_requests', 'final_decision_by', "final_decision_by VARCHAR(100) NULL AFTER teacher_responded_at");
            $this->ensureColumn('grade_review_requests', 'final_decision_at', "final_decision_at DATETIME NULL AFTER final_decision_by");
            $this->ensureColumn('grade_review_requests', 'final_note', "final_note VARCHAR(255) NULL AFTER final_decision_at");
            mysqli_query($this->con, "ALTER TABLE grade_review_requests MODIFY COLUMN status ENUM('pending','approved','rejected','submitted','forwarded_teacher','teacher_responded','closed_approved','closed_rejected') NOT NULL DEFAULT 'submitted'");
            mysqli_query($this->con, "UPDATE grade_review_requests SET status = 'submitted' WHERE status = 'pending'");
            mysqli_query($this->con, "UPDATE grade_review_requests SET status = 'closed_approved' WHERE status = 'approved'");
            mysqli_query($this->con, "UPDATE grade_review_requests SET status = 'closed_rejected' WHERE status = 'rejected'");
            mysqli_query($this->con, "UPDATE grade_review_requests
                SET status = 'submitted',
                    teacher_decision = NULL,
                    teacher_response = NULL,
                    proposed_attendance_score = NULL,
                    proposed_midterm_score = NULL,
                    proposed_final_score = NULL,
                    proposed_total10 = NULL,
                    proposed_total4 = NULL,
                    proposed_letter_grade = NULL,
                    proposed_pass_status = NULL,
                    teacher_responded_by = NULL,
                    teacher_responded_at = NULL,
                    final_decision_by = NULL,
                    final_decision_at = NULL,
                    final_note = NULL
                WHERE status = 'teacher_responded'
                  AND teacher_decision = 'request_adjustment'
                  AND proposed_attendance_score IS NULL
                  AND proposed_midterm_score IS NULL
                  AND proposed_final_score IS NULL");
            mysqli_query($this->con, "UPDATE grade_review_requests r JOIN course_offerings co ON co.offering_id = r.offering_id SET r.teacher_id = co.user_id WHERE r.teacher_id IS NULL OR r.teacher_id = ''");
            self::$reviewSchemaReady = true;
        }

        public function getDistinctTerms($user_id = '') {
            $startYear = 0;
            if ($user_id !== '') {
                $classId = $this->getStudentClassId($user_id);
                $cohort = $this->extractCohortFromClassId($classId);
                $startYear = $this->getCohortStartYear($cohort);
            }
            if ($startYear <= 0) {
                $sql = "SELECT term_id, term, year
                        FROM academic_terms
                        ORDER BY start_date DESC";
                return mysqli_query($this->con, $sql);
            }

            $sql = "SELECT term_id, term, year
                    FROM academic_terms
                    WHERE start_year >= $startYear
                      AND start_date <= CURDATE()
                    ORDER BY start_date DESC";
            return mysqli_query($this->con, $sql);
        }

        public function getStudentClassId($user_id) {
            $user_id = mysqli_real_escape_string($this->con, $user_id);
            $sql = "SELECT class_id FROM students WHERE user_id = '$user_id' LIMIT 1";
            $result = mysqli_query($this->con, $sql);
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return $row['class_id'] ?? '';
            }
            return '';
        }

        public function getScorePolicyByClassId($classId) {
            $cohort = $this->extractCohortFromClassId($classId);
            if ($cohort >= 75) {
                return [
                    'cohort' => $cohort,
                    'attendance_weight' => 0.2,
                    'midterm_weight' => 0.3,
                    'final_weight' => 0.5,
                    'formula_label' => '20/30/50',
                    'retake_policy_label' => 'hoc_lai',
                    'retake_action_label' => 'Học lại'
                ];
            }

            return [
                'cohort' => $cohort,
                'attendance_weight' => 0.1,
                'midterm_weight' => 0.3,
                'final_weight' => 0.6,
                'formula_label' => '10/30/60',
                'retake_policy_label' => 'thi_lai',
                'retake_action_label' => 'Thi lại'
            ];
        }


        function getUserprofileById($user_id){
            $sql = "SELECT * FROM users u 
                    INNER JOIN roles r on u.role_id = r.role_id 
                    INNER JOIN userprofiles up on u.user_id = up.user_id
                    WHERE u.user_id = '$user_id'";
            
            return mysqli_query($this->con, $sql);
        }

        function getGradesById($user_id, $term_id){
            $this->ensureReviewSchema();
            $sql = "SELECT c.course_id, c.course_name, c.credits, g.attempt_no, 
                    g.grade_id,
                    g.exam_attempt_no,
                    g.attendance_score,
                    g.midterm_score,
                    g.final_score,
                    g.total10,
                    g.total4,
                    g.letter_grade,
                    g.total10 AS final_grade_10,
                    g.total4 AS final_grade_4,
                    g.letter_grade AS grade_letter,
                    g.pass_status,
                    co.offering_id,
                    co.term_id,
                    co.class_id,
                    co.user_id AS teacher_id,
                    teacher_up.name AS teacher_name,
                    (
                        SELECT MAX(g2.attempt_no)
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                    ) AS max_attempt_no,
                    (
                        SELECT MAX(g2.exam_attempt_no)
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                    ) AS max_exam_attempt_no,
                    (
                        SELECT g2.total10
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                          AND g2.attempt_no > 1
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS relearn_score,
                    (
                        SELECT g2.total10
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                          AND g2.exam_attempt_no > 1
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS exam_retake_score,
                    (
                        SELECT g2.total10
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS latest_total10,
                    (
                        SELECT g2.letter_grade
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS latest_letter_grade,
                    (
                        SELECT g2.pass_status
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS latest_pass_status
                    FROM course_offerings co 
                    INNER JOIN courses c on co.course_id = c.course_id
                    LEFT JOIN userprofiles teacher_up ON teacher_up.user_id = co.user_id
                    INNER JOIN grades g on co.offering_id = g.offering_id 
                    where g.user_id = '$user_id' and co.term_id = '$term_id'";

            return mysqli_query($this->con, $sql);
        }

        public function getGPAByTermId($user_id, $term_id){
            $sql = "SELECT 
                        SUM(g.total4 * c.credits) / SUM(c.credits) AS gpa_term
                    FROM grades g
                    JOIN course_offerings co ON g.offering_id = co.offering_id
                    JOIN courses c ON co.course_id = c.course_id
                    WHERE co.term_id = '$term_id'
                    AND g.user_id = '$user_id'";
            $result = mysqli_query($this->con, $sql);

            if($result){
                $row = mysqli_fetch_assoc($result);
                return $row['gpa_term'];
            }

            return 0;
            
        }

        public function getCourseDoneById($user_id, $term_id) {
            $sql = "SELECT 
                        COUNT(g.total4) AS course_done
                    FROM grades g
                    JOIN course_offerings co ON g.offering_id = co.offering_id
                    WHERE co.term_id = '$term_id'
                    AND g.total4 > 0
                    AND g.user_id = '$user_id'";
            $result = mysqli_query($this->con, $sql);

            if($result){
                $row = mysqli_fetch_assoc($result);

                return $row['course_done'];
            }
            return 0;
        }

        public function getCourseByTermId($term_id) {
            $sql = "SELECT 
                        COUNT(DISTINCT co.offering_id) AS num_courses
                    FROM enrollments e
                    JOIN course_offerings co ON e.offering_id = co.offering_id
                    WHERE co.term_id = '$term_id'";

            $result = mysqli_query($this->con, $sql);

            if($result){
                $row = mysqli_fetch_assoc($result);

                return $row['num_courses'];
            }
            return 0;
        }

        public function getTermIdByCurrentDate($current_date) {
            $sql = "SELECT term_id 
                    FROM academic_terms
                    WHERE start_date <= '$current_date' AND (end_date >= '$current_date' OR end_date IS NULL)";
            
            $result = mysqli_query($this->con, $sql);
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return $row['term_id'];
            }
            return null;
        }

        public function getLatestTermId($user_id = '') {
            $startYear = 0;
            if ($user_id !== '') {
                $classId = $this->getStudentClassId($user_id);
                $cohort = $this->extractCohortFromClassId($classId);
                $startYear = $this->getCohortStartYear($cohort);
            }
            if ($startYear > 0) {
                $sql = "SELECT term_id
                        FROM academic_terms
                        WHERE start_year >= $startYear
                          AND start_date <= CURDATE()
                        ORDER BY start_date DESC
                        LIMIT 1";
            } else {
                $sql = "SELECT term_id FROM academic_terms ORDER BY start_year DESC, term_id DESC LIMIT 1";
            }
            $result = mysqli_query($this->con, $sql);
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return $row['term_id'];
            }
            return null;
        }

        public function getTermIdByTerm($term, $user_id = '') {
            $term = mysqli_real_escape_string($this->con, $term);
            $startYear = 0;
            if ($user_id !== '') {
                $classId = $this->getStudentClassId($user_id);
                $cohort = $this->extractCohortFromClassId($classId);
                $startYear = $this->getCohortStartYear($cohort);
            }
            $sql = "select term_id from academic_terms where term = '$term'";
            if ($startYear > 0) {
                $sql .= " AND start_year >= $startYear";
            }
            
            $result = mysqli_query($this->con, $sql);
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return $row['term_id'];
            }
            return null;
        }

        function getGradesByIdCourses($user_id, $course){
            $this->ensureReviewSchema();
            $sql = "SELECT c.course_id, c.course_name, c.credits, g.attempt_no, g.exam_attempt_no, 
                    g.grade_id,
                    g.attendance_score,
                    g.midterm_score,
                    g.final_score,
                    g.total10,
                    g.total4,
                    g.letter_grade,
                    g.total10 AS final_grade_10,
                    g.total4 AS final_grade_4,
                    g.letter_grade AS grade_letter,
                    g.pass_status,
                    co.offering_id,
                    co.term_id,
                    co.class_id,
                    co.user_id AS teacher_id,
                    teacher_up.name AS teacher_name,
                    (
                        SELECT MAX(g2.attempt_no)
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                    ) AS max_attempt_no,
                    (
                        SELECT MAX(g2.exam_attempt_no)
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                    ) AS max_exam_attempt_no,
                    (
                        SELECT g2.total10
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                          AND g2.attempt_no > 1
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS relearn_score,
                    (
                        SELECT g2.total10
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                          AND g2.exam_attempt_no > 1
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS exam_retake_score,
                    (
                        SELECT g2.total10
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS latest_total10,
                    (
                        SELECT g2.letter_grade
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS latest_letter_grade,
                    (
                        SELECT g2.pass_status
                        FROM grades g2
                        JOIN course_offerings co2 ON co2.offering_id = g2.offering_id
                        WHERE g2.user_id = '$user_id'
                          AND co2.course_id = c.course_id
                        ORDER BY g2.attempt_no DESC, g2.exam_attempt_no DESC, g2.update_at DESC, g2.grade_id DESC
                        LIMIT 1
                    ) AS latest_pass_status
                    FROM grades g
                    JOIN course_offerings co ON g.offering_id = co.offering_id
                    JOIN courses c ON co.course_id = c.course_id
                    LEFT JOIN userprofiles teacher_up ON teacher_up.user_id = co.user_id
                    WHERE g.user_id = '$user_id'
                    AND (
                            c.course_id LIKE '%$course%'
                            OR c.course_name LIKE '%$course%'
                        )";

            return mysqli_query($this->con, $sql);
        }

        public function getTotalCreditsForUser($user_id){
            $sql = "SELECT SUM(c.credits) as total_credit
                    FROM grades g
                    INNER JOIN course_offerings co ON g.offering_id = co.offering_id
                    INNER JOIN courses c ON co.course_id = c.course_id
                    WHERE g.user_id = '$user_id' AND g.total4 > 0";
            $result = mysqli_query($this->con, $sql);

            if($result){
                $row = mysqli_fetch_assoc($result);
                return $row['total_credit'] ?? 0;
            }
            return 0;
        }

        public function getTotalGPAForUser($user_id) {
            $sql = "SELECT c.credits, g.total4
                    FROM grades g
                    INNER JOIN course_offerings co ON g.offering_id = co.offering_id
                    INNER JOIN courses c ON co.course_id = c.course_id
                    WHERE g.user_id = '$user_id' AND g.total4 > 0";

            $result = mysqli_query($this->con, $sql);
            $total_gpa = 0;
            $total_credits = 0;

            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $total_gpa += ((float)$row['total4']) * ((float)$row['credits']);
                    $total_credits += (float)$row['credits'];
                }
            }

            if ($total_credits > 0) {
                return $total_gpa / $total_credits;
            }
            return 0;
        }

        function getGrades($user_id, $course){
            $sql = "SELECT *
                    FROM grades g
                    JOIN course_offerings co ON g.offering_id = co.offering_id
                    JOIN courses c ON co.course_id = c.course_id
                    WHERE g.user_id = '$user_id'
                    AND (
                            c.course_id LIKE '%$course%'
                            OR c.course_name LIKE '%$course%'
                        )";

            return mysqli_query($this->con, $sql);
        }

        public function getYearByTermId($term_id) {
            $sql = "SELECT year FROM academic_terms WHERE term_id = '$term_id'";
            $result = mysqli_query($this->con, $sql);

            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return $row['year'];
            }
            return null;
        }

        public function getTermByTermId($term_id) {
            $sql = "SELECT term FROM academic_terms WHERE term_id = '$term_id'";
            $result = mysqli_query($this->con, $sql);

            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return $row['term'];
            }
            return null;
        }



        public function getGPAResult($gpa) {
            if ($gpa >= 3.6) {
                return "Xuất sắc";
            } elseif ($gpa >= 3.2) {
                return "Giỏi";
            } elseif ($gpa >= 2.5) {
                return "Khá";
            } elseif ($gpa >= 2.0) {
                return "Trung bình";
            } else {
                return "Yếu";
            }
        }

        public function getTermDisplayById($term_id) {
            $term_id = mysqli_real_escape_string($this->con, $term_id);
            $sql = "SELECT CONCAT(term, ' - Năm học ', year) AS term_label
                    FROM academic_terms
                    WHERE term_id = '$term_id'
                    LIMIT 1";
            $result = mysqli_query($this->con, $sql);
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                return $row['term_label'];
            }
            return $term_id;
        }

        public function hasPendingReviewRequest($gradeId, $studentId) {
            $this->ensureReviewSchema();
            $gradeId = (int)$gradeId;
            $studentId = mysqli_real_escape_string($this->con, $studentId);
            $sql = "SELECT id
                    FROM grade_review_requests
                    WHERE grade_id = $gradeId
                      AND student_id = '$studentId'
                      AND status IN ('submitted','forwarded_teacher','teacher_responded')
                    LIMIT 1";
            $rs = mysqli_query($this->con, $sql);
            return ($rs && mysqli_num_rows($rs) > 0);
        }

        public function getOwnedGradeForReviewRequest($gradeId, $offeringId, $studentId) {
            $gradeId = (int)$gradeId;
            $offeringId = mysqli_real_escape_string($this->con, $offeringId);
            $studentId = mysqli_real_escape_string($this->con, $studentId);
            $sql = "SELECT g.grade_id, g.offering_id, g.user_id AS student_id,
                           g.final_score, g.total10, co.term_id, co.user_id AS teacher_id
                    FROM grades g
                    JOIN course_offerings co ON co.offering_id = g.offering_id
                    WHERE g.grade_id = $gradeId
                      AND g.offering_id = '$offeringId'
                      AND g.user_id = '$studentId'
                    LIMIT 1";
            $rs = mysqli_query($this->con, $sql);
            return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
        }

        public function createReviewRequest($gradeId, $offeringId, $studentId, $reason) {
            $this->ensureReviewSchema();
            $gradeId = (int)$gradeId;
            $offeringId = mysqli_real_escape_string($this->con, $offeringId);
            $studentId = mysqli_real_escape_string($this->con, $studentId);
            $reason = mysqli_real_escape_string($this->con, $reason);
            $teacherId = $this->getTeacherIdByOffering($offeringId);
            $teacherSql = ($teacherId === null) ? "NULL" : "'" . mysqli_real_escape_string($this->con, $teacherId) . "'";
            $sql = "INSERT INTO grade_review_requests (grade_id, offering_id, student_id, teacher_id, reason, status, requested_at)
                    VALUES ($gradeId, '$offeringId', '$studentId', $teacherSql, '$reason', 'submitted', NOW())";
            return mysqli_query($this->con, $sql);
        }

        public function getReviewRequestMapByStudent($studentId) {
            $this->ensureReviewSchema();
            $studentId = mysqli_real_escape_string($this->con, $studentId);
            $sql = "SELECT r.grade_id, r.status, r.reason, r.requested_at,
                           COALESCE(NULLIF(r.final_note, ''), NULLIF(r.teacher_response, ''), NULLIF(r.admin_note, ''), r.review_note) AS review_note,
                           r.admin_note, r.teacher_response, r.teacher_decision, r.final_note
                    FROM grade_review_requests r
                    JOIN (
                        SELECT grade_id, MAX(id) AS max_id
                        FROM grade_review_requests
                        WHERE student_id = '$studentId'
                        GROUP BY grade_id
                    ) latest ON latest.max_id = r.id";
            $rs = mysqli_query($this->con, $sql);
            $map = [];
            if ($rs) {
                while ($row = mysqli_fetch_assoc($rs)) {
                    $map[(int)$row['grade_id']] = $row;
                }
            }
            return $map;
        }

        public function getRecentReviewRequestsByStudent($studentId, $limit = 5) {
            $this->ensureReviewSchema();
            $studentId = mysqli_real_escape_string($this->con, $studentId);
            $limit = max(1, (int)$limit);
            $sql = "SELECT r.*, c.course_id, c.course_name, at.term, at.year,
                           up.name AS teacher_name
                    FROM grade_review_requests r
                    JOIN course_offerings co ON co.offering_id = r.offering_id
                    JOIN courses c ON c.course_id = co.course_id
                    JOIN academic_terms at ON at.term_id = co.term_id
                    LEFT JOIN userprofiles up ON up.user_id = co.user_id
                    WHERE r.student_id = '$studentId'
                    ORDER BY r.id DESC
                    LIMIT $limit";
            return mysqli_query($this->con, $sql);
        }
    }
?>
