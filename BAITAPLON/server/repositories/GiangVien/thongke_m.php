<?php
class thongke_m extends connectDB
{
    private static $reviewSchemaReady = false;

    private function esc($value)
    {
        return mysqli_real_escape_string($this->con, (string)$value);
    }

    private function ensureColumn($table, $column, $definition)
    {
        $table = $this->esc($table);
        $column = $this->esc($column);
        $rs = mysqli_query($this->con, "SHOW COLUMNS FROM `$table` LIKE '$column'");
        if (!$rs || mysqli_num_rows($rs) === 0) {
            mysqli_query($this->con, "ALTER TABLE `$table` ADD COLUMN $definition");
        }
    }

    private function normalizeScore($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return false;
        }
        $score = round((float)$value, 1);
        if ($score < 0 || $score > 10) {
            return false;
        }
        return $score;
    }

    private function scorePolicyByClassId($classId)
    {
        $cohort = 0;
        if (preg_match('/^(\d{2})/', (string)$classId, $matches)) {
            $cohort = (int)$matches[1];
        }
        return $cohort >= 75
            ? ['attendance' => 0.2, 'midterm' => 0.3, 'final' => 0.5]
            : ['attendance' => 0.1, 'midterm' => 0.3, 'final' => 0.6];
    }

    private function computeGradePayload($attendanceScore, $midtermScore, $finalScore, $classId = '')
    {
        $attendance = $this->normalizeScore($attendanceScore);
        $midterm = $this->normalizeScore($midtermScore);
        $final = $this->normalizeScore($finalScore);
        if ($attendance === false || $midterm === false || $final === false) {
            return false;
        }

        $weights = $this->scorePolicyByClassId($classId);
        $total10 = round(
            ($attendance * $weights['attendance']) +
            ($midterm * $weights['midterm']) +
            ($final * $weights['final']),
            1
        );

        if ($total10 >= 8.5) {
            $letter = 'A';
            $total4 = 4.0;
        } elseif ($total10 >= 7.0) {
            $letter = 'B';
            $total4 = 3.0;
        } elseif ($total10 >= 5.5) {
            $letter = 'C';
            $total4 = 2.0;
        } elseif ($total10 >= 4.0) {
            $letter = 'D';
            $total4 = 1.0;
        } else {
            $letter = 'F';
            $total4 = 0.0;
        }

        return [
            'attendance_score' => $attendance,
            'midterm_score' => $midterm,
            'final_score' => $final,
            'total10' => $total10,
            'total4' => $total4,
            'letter_grade' => $letter,
            'pass_status' => ($total10 >= 4.0) ? 1 : 0
        ];
    }

    private function getReviewRequestById($requestId)
    {
        $requestId = (int)$requestId;
        $sql = "SELECT r.*, co.class_id, co.term_id, co.course_id, c.course_name
                FROM grade_review_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                WHERE r.id = $requestId
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    private function ensureReviewSchema()
    {
        if (self::$reviewSchemaReady) {
            return;
        }

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS grade_review_requests (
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
            INDEX idx_grade_review_requests_teacher (teacher_id),
            INDEX idx_grade_review_requests_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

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
        $this->ensureColumn('grade_change_logs', 'request_type', "request_type ENUM('correction','review','manual') NULL AFTER request_id");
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
        mysqli_query($this->con, "UPDATE grade_change_logs l
            JOIN grade_correction_requests c ON c.id = l.request_id AND c.teacher_id = l.changed_by
            SET l.request_type = 'correction'
            WHERE l.request_id IS NOT NULL
              AND l.request_type IS NULL");
        mysqli_query($this->con, "UPDATE grade_change_logs l
            JOIN grade_review_requests r ON r.id = l.request_id
            SET l.request_type = 'review'
            WHERE l.request_id IS NOT NULL
              AND l.request_type IS NULL");
        mysqli_query($this->con, "UPDATE grade_change_logs
            SET request_type = 'manual'
            WHERE request_type IS NULL");
        self::$reviewSchemaReady = true;
    }

    public function getcourse($teacherId)
    {
        $teacherId = $this->esc($teacherId);
        $sql = "SELECT
                    co.course_id,
                    c.course_name,
                    COUNT(DISTINCT co.offering_id) AS offering_count,
                    GROUP_CONCAT(DISTINCT co.class_id ORDER BY co.class_id SEPARATOR ', ') AS classes
                FROM course_offerings co
                JOIN courses c ON co.course_id = c.course_id
                WHERE co.user_id = '$teacherId'
                GROUP BY co.course_id, c.course_name
                ORDER BY co.course_id ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getgradetotal10($courseId, $teacherId)
    {
        $teacherId = $this->esc($teacherId);
        $courseId = $this->esc($courseId);
        $sql = "SELECT
                    SUM(CASE WHEN total10 < 4 THEN 1 ELSE 0 END) AS d0_4,
                    SUM(CASE WHEN total10 >= 4 AND total10 < 5 THEN 1 ELSE 0 END) AS d4_5,
                    SUM(CASE WHEN total10 >= 5 AND total10 < 6 THEN 1 ELSE 0 END) AS d5_6,
                    SUM(CASE WHEN total10 >= 6 AND total10 < 7 THEN 1 ELSE 0 END) AS d6_7,
                    SUM(CASE WHEN total10 >= 7 AND total10 < 8 THEN 1 ELSE 0 END) AS d7_8,
                    SUM(CASE WHEN total10 >= 8 THEN 1 ELSE 0 END) AS d8_10
                FROM grades g
                JOIN course_offerings co ON g.offering_id = co.offering_id
                WHERE co.user_id = '$teacherId'
                  AND ('$courseId' = '' OR co.course_id = '$courseId')";
        return mysqli_query($this->con, $sql);
    }
    

    public function getproportion($courseId, $teacherId)
    {
        $teacherId = $this->esc($teacherId);
        $courseId = $this->esc($courseId);
        $sql = "SELECT
                    SUM(CASE WHEN pass_status = 1 THEN 1 ELSE 0 END) AS pass_count,
                    SUM(CASE WHEN pass_status = 0 THEN 1 ELSE 0 END) AS fail_count,
                    COUNT(*) AS total
                FROM grades g
                JOIN course_offerings co ON g.offering_id = co.offering_id
                WHERE co.user_id = '$teacherId'
                  AND ('$courseId' = '' OR co.course_id = '$courseId')";
        return mysqli_query($this->con, $sql);
    }

    public function getretakecourse($courseId, $teacherId)
    {
        $teacherId = $this->esc($teacherId);
        $courseId = $this->esc($courseId);
        $sql = "SELECT DISTINCT
                    s.user_id,
                    up.name,
                    g.total10,
                    co.offering_id,
                    co.course_id,
                    co.class_id,
                    CASE
                        WHEN CAST(LEFT(co.class_id, 2) AS UNSIGNED) >= 75 THEN 'Hoc lai'
                        ELSE 'Thi lai'
                    END AS status
                FROM grades g
                JOIN students s ON g.user_id = s.user_id
                JOIN userprofiles up ON s.user_id = up.user_id
                JOIN course_offerings co ON g.offering_id = co.offering_id
                WHERE co.user_id = '$teacherId'
                  AND ('$courseId' = '' OR co.course_id = '$courseId')
                  AND g.pass_status = '0'
                ORDER BY g.total10 ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getCorrectionHistory($teacherId, $limit = 12)
    {
        $teacherId = $this->esc($teacherId);
        $limit = max(1, (int)$limit);
        $sql = "SELECT r.id,
                       r.student_id,
                       up.name AS student_name,
                       r.reason,
                       r.status,
                       r.requested_at,
                       r.review_note,
                       r.department_note,
                       COALESCE(l_exact.old_attendance_score, l_fallback.old_attendance_score) AS old_attendance_score,
                       COALESCE(l_exact.new_attendance_score, l_fallback.new_attendance_score) AS new_attendance_score,
                       COALESCE(l_exact.old_midterm_score, l_fallback.old_midterm_score) AS old_midterm_score,
                       COALESCE(l_exact.new_midterm_score, l_fallback.new_midterm_score) AS new_midterm_score,
                       COALESCE(l_exact.old_final_score, l_fallback.old_final_score) AS old_final_score,
                       COALESCE(l_exact.new_final_score, l_fallback.new_final_score) AS new_final_score,
                       COALESCE(l_exact.old_total10, l_fallback.old_total10) AS old_total10,
                       COALESCE(l_exact.new_total10, l_fallback.new_total10) AS new_total10,
                       COALESCE(l_exact.changed_at, l_fallback.changed_at) AS corrected_at,
                       COALESCE(l_exact.note, l_fallback.note) AS change_note,
                       co.course_id,
                       c.course_name,
                       co.class_id,
                       co.term_id
                FROM grade_correction_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN userprofiles up ON up.user_id = r.student_id
                LEFT JOIN (
                    SELECT g1.*
                    FROM grade_change_logs g1
                    JOIN (
                        SELECT request_id, MAX(id) AS max_id
                        FROM grade_change_logs
                        WHERE request_id IS NOT NULL
                          AND request_type = 'correction'
                        GROUP BY request_id
                    ) latest_exact ON latest_exact.max_id = g1.id
                    WHERE g1.request_type = 'correction'
                ) l_exact
                  ON l_exact.request_id = r.id
                 AND l_exact.offering_id = r.offering_id
                 AND l_exact.user_id = r.student_id
                 AND l_exact.changed_by = r.teacher_id
                LEFT JOIN (
                    SELECT matched.request_id AS correction_request_id,
                           g2.*
                    FROM grade_change_logs g2
                    JOIN (
                        SELECT r2.id AS request_id,
                               MAX(l2.id) AS max_id
                        FROM grade_correction_requests r2
                        JOIN grade_change_logs l2
                          ON l2.offering_id = r2.offering_id
                         AND l2.user_id = r2.student_id
                         AND l2.changed_by = r2.teacher_id
                         AND l2.changed_at >= COALESCE(r2.reviewed_at, r2.requested_at)
                         AND (
                                (
                                    SELECT MIN(COALESCE(r3.reviewed_at, r3.requested_at))
                                    FROM grade_correction_requests r3
                                    WHERE r3.teacher_id = r2.teacher_id
                                      AND r3.offering_id = r2.offering_id
                                      AND r3.student_id = r2.student_id
                                      AND r3.id > r2.id
                                ) IS NULL
                                OR l2.changed_at < (
                                    SELECT MIN(COALESCE(r3.reviewed_at, r3.requested_at))
                                    FROM grade_correction_requests r3
                                    WHERE r3.teacher_id = r2.teacher_id
                                      AND r3.offering_id = r2.offering_id
                                      AND r3.student_id = r2.student_id
                                      AND r3.id > r2.id
                                )
                            )
                        WHERE r2.status = 'approved'
                        GROUP BY r2.id
                    ) matched ON matched.max_id = g2.id
                ) l_fallback
                  ON l_fallback.correction_request_id = r.id
                 AND l_exact.id IS NULL
                WHERE r.teacher_id = '$teacherId'
                  AND r.status = 'approved'
                  AND (l_exact.id IS NOT NULL OR l_fallback.id IS NOT NULL)
                ORDER BY COALESCE(l_exact.changed_at, l_fallback.changed_at) DESC, r.id DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }

    public function getAssignedReviewRequests($teacherId, $limit = 12)
    {
        $this->ensureReviewSchema();
        $teacherId = $this->esc($teacherId);
        $limit = max(1, (int)$limit);
        $sql = "SELECT r.*, co.term_id, co.course_id, co.class_id,
                       c.course_name, up.name AS student_name,
                       g.attendance_score, g.midterm_score, g.final_score, g.total10, g.letter_grade
                FROM grade_review_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN grades g ON g.grade_id = r.grade_id
                LEFT JOIN userprofiles up ON up.user_id = r.student_id
                WHERE r.teacher_id = '$teacherId'
                  AND r.status IN ('submitted', 'forwarded_teacher')
                ORDER BY COALESCE(r.forwarded_at, r.requested_at) DESC, r.id DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }

    public function getReviewHistory($teacherId, $limit = 12)
    {
        $this->ensureReviewSchema();
        $teacherId = $this->esc($teacherId);
        $limit = max(1, (int)$limit);
        $sql = "SELECT r.*, co.term_id, co.course_id, co.class_id,
                       c.course_name, up.name AS student_name,
                       COALESCE(l.old_attendance_score, g.attendance_score) AS from_attendance_score,
                       COALESCE(l.old_midterm_score, g.midterm_score) AS from_midterm_score,
                       COALESCE(l.old_final_score, g.final_score) AS from_final_score,
                       COALESCE(l.old_total10, g.total10) AS from_total10,
                       COALESCE(l.new_attendance_score, r.proposed_attendance_score) AS to_attendance_score,
                       COALESCE(l.new_midterm_score, r.proposed_midterm_score) AS to_midterm_score,
                       COALESCE(l.new_final_score, r.proposed_final_score) AS to_final_score,
                       COALESCE(l.new_total10, r.proposed_total10) AS to_total10
                FROM grade_review_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN grades g ON g.grade_id = r.grade_id
                LEFT JOIN userprofiles up ON up.user_id = r.student_id
                LEFT JOIN (
                    SELECT g1.*
                    FROM grade_change_logs g1
                    JOIN (
                        SELECT request_id, MAX(id) AS max_id
                        FROM grade_change_logs
                        WHERE request_id IS NOT NULL
                          AND request_type = 'review'
                        GROUP BY request_id
                    ) latest ON latest.max_id = g1.id
                    WHERE g1.request_type = 'review'
                ) l ON l.request_id = r.id
                WHERE r.teacher_id = '$teacherId'
                  AND r.status IN ('teacher_responded','closed_approved','closed_rejected')
                ORDER BY COALESCE(r.final_decision_at, r.teacher_responded_at, r.requested_at) DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }

    public function respondToReviewRequest($requestId, $teacherId, $decision, $response, $attendanceScore = null, $midtermScore = null, $finalScore = null)
    {
        $this->ensureReviewSchema();
        $requestId = (int)$requestId;
        $teacherId = $this->esc($teacherId);
        $decision = ($decision === 'request_adjustment') ? 'request_adjustment' : 'keep_score';
        $responseSql = "'" . $this->esc($response) . "'";

        $check = mysqli_query($this->con, "SELECT id FROM grade_review_requests WHERE id = $requestId AND teacher_id = '$teacherId' AND status IN ('submitted', 'forwarded_teacher') LIMIT 1");
        if (!$check || mysqli_num_rows($check) === 0) {
            return false;
        }

        $request = $this->getReviewRequestById($requestId);
        if (!$request) {
            return false;
        }

        if ($decision === 'request_adjustment') {
            $grade = $this->computeGradePayload($attendanceScore, $midtermScore, $finalScore, $request['class_id'] ?? '');
            if ($grade === false || $grade['attendance_score'] === null || $grade['midterm_score'] === null || $grade['final_score'] === null) {
                return false;
            }

            $sql = "UPDATE grade_review_requests
                    SET status = 'teacher_responded',
                        forwarded_at = COALESCE(forwarded_at, NOW()),
                        teacher_decision = '$decision',
                        teacher_response = $responseSql,
                        proposed_attendance_score = " . (float)$grade['attendance_score'] . ",
                        proposed_midterm_score = " . (float)$grade['midterm_score'] . ",
                        proposed_final_score = " . (float)$grade['final_score'] . ",
                        proposed_total10 = " . (float)$grade['total10'] . ",
                        proposed_total4 = " . (float)$grade['total4'] . ",
                        proposed_letter_grade = '" . $this->esc($grade['letter_grade']) . "',
                        proposed_pass_status = " . (int)$grade['pass_status'] . ",
                        teacher_responded_by = '$teacherId',
                        teacher_responded_at = NOW(),
                        final_decision_by = NULL,
                        final_decision_at = NULL,
                        final_note = NULL
                    WHERE id = $requestId";
            if (!mysqli_query($this->con, $sql)) {
                return false;
            }
            return $this->getReviewRequestById($requestId);
        }

        $sql = "UPDATE grade_review_requests
                SET status = 'closed_rejected',
                    forwarded_at = COALESCE(forwarded_at, NOW()),
                    teacher_decision = '$decision',
                    teacher_response = $responseSql,
                    proposed_attendance_score = NULL,
                    proposed_midterm_score = NULL,
                    proposed_final_score = NULL,
                    proposed_total10 = NULL,
                    proposed_total4 = NULL,
                    proposed_letter_grade = NULL,
                    proposed_pass_status = NULL,
                    teacher_responded_by = '$teacherId',
                    teacher_responded_at = NOW(),
                    final_decision_by = '$teacherId',
                    final_decision_at = NOW(),
                    final_note = $responseSql
                WHERE id = $requestId";
        if (!mysqli_query($this->con, $sql)) {
            return false;
        }
        return $this->getReviewRequestById($requestId);
    }

}
?>
