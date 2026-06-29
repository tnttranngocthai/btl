<?php
class Admin_QuyTrinhDiemModel extends connectDB {
    private static $workflowSchemaReady = false;

    private function ensureColumn($table, $column, $definition)
    {
        $table = mysqli_real_escape_string($this->con, $table);
        $column = mysqli_real_escape_string($this->con, $column);
        $rs = mysqli_query($this->con, "SHOW COLUMNS FROM `$table` LIKE '$column'");
        if (!$rs || mysqli_num_rows($rs) === 0) {
            mysqli_query($this->con, "ALTER TABLE `$table` ADD COLUMN $definition");
        }
    }

    private function hasIndex($table, $indexName)
    {
        $table = mysqli_real_escape_string($this->con, $table);
        $indexName = mysqli_real_escape_string($this->con, $indexName);
        $rs = mysqli_query($this->con, "SHOW INDEX FROM `$table` WHERE Key_name = '$indexName'");
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    private function dropForeignKeyIfExists($table, $constraintName)
    {
        $table = mysqli_real_escape_string($this->con, $table);
        $constraintName = mysqli_real_escape_string($this->con, $constraintName);
        $dbRs = mysqli_query($this->con, "SELECT DATABASE() AS db_name");
        $dbRow = $dbRs ? mysqli_fetch_assoc($dbRs) : null;
        $dbName = $dbRow['db_name'] ?? '';
        if ($dbName === '') {
            return;
        }

        $dbName = mysqli_real_escape_string($this->con, $dbName);
        $sql = "SELECT CONSTRAINT_NAME
                FROM information_schema.TABLE_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = '$dbName'
                  AND TABLE_NAME = '$table'
                  AND CONSTRAINT_NAME = '$constraintName'
                  AND CONSTRAINT_TYPE = 'FOREIGN KEY'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            mysqli_query($this->con, "ALTER TABLE `$table` DROP FOREIGN KEY `$constraintName`");
        }
    }

    private function seedDefaultAdminDepartmentAssignments()
    {
        $adminRs = mysqli_query($this->con, "SELECT u.user_id, COALESCE(up.name, u.user_id) AS admin_name
            FROM users u
            LEFT JOIN userprofiles up ON up.user_id = u.user_id
            WHERE u.role_id = 'admin'
            ORDER BY u.user_id ASC
            LIMIT 1");
        if (!$adminRs || mysqli_num_rows($adminRs) === 0) {
            return;
        }

        $admin = mysqli_fetch_assoc($adminRs);
        $userId = mysqli_real_escape_string($this->con, $admin['user_id'] ?? '');
        $displayNameSql = "'" . mysqli_real_escape_string($this->con, $admin['admin_name'] ?? ($admin['user_id'] ?? 'admin')) . "'";
        $defaults = [
            ['phong_dao_tao', 'Quan tri dao tao', 'Dieu phoi hoc vu tong hop'],
            ['phong_khao_thi', 'Xu ly quy trinh diem', 'Tiep nhan va xu ly phuc khao, sua diem'],
        ];

        foreach ($defaults as $item) {
            $departmentId = mysqli_real_escape_string($this->con, $item[0]);
            $titleSql = "'" . mysqli_real_escape_string($this->con, $item[1]) . "'";
            $responsibilitySql = "'" . mysqli_real_escape_string($this->con, $item[2]) . "'";
            $check = mysqli_query($this->con, "SELECT id FROM admin_department_assignments WHERE department_id = '$departmentId' LIMIT 1");
            if ($check && mysqli_num_rows($check) > 0) {
                continue;
            }

            mysqli_query($this->con, "INSERT INTO admin_department_assignments (department_id, user_id, display_name, title, responsibility, is_primary, assigned_at)
                VALUES ('$departmentId', '$userId', $displayNameSql, $titleSql, $responsibilitySql, 1, NOW())");
        }
    }

    private function getDefaultDepartmentHandler($departmentId)
    {
        $this->ensureWorkflowSchema();
        if ($departmentId === null || $departmentId === '') {
            return null;
        }

        $departmentId = mysqli_real_escape_string($this->con, $departmentId);
        $sql = "SELECT ada.id, ada.department_id, ada.user_id,
                       COALESCE(NULLIF(ada.display_name, ''), up.name, u.user_id) AS handler_name,
                       ada.title, ada.responsibility
                FROM admin_department_assignments ada
                JOIN users u ON u.user_id = ada.user_id
                LEFT JOIN userprofiles up ON up.user_id = ada.user_id
                WHERE ada.department_id = '$departmentId'
                ORDER BY ada.is_primary DESC, ada.id ASC
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    private function getReviewRequestById($requestId)
    {
        $requestId = (int)$requestId;
        $sql = "SELECT r.*, co.course_id, co.class_id, co.term_id, co.user_id AS teacher_id,
                       c.course_name, up.name AS student_name, tu.name AS teacher_name
                FROM grade_review_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN userprofiles up ON up.user_id = r.student_id
                LEFT JOIN userprofiles tu ON tu.user_id = co.user_id
                WHERE r.id = $requestId
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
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

    private function getScorePolicyByClassId($classId)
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

        $weights = $this->getScorePolicyByClassId($classId);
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

    private function toSqlNumber($value)
    {
        return $value === null ? 'NULL' : (string)(float)$value;
    }

    private function toSqlString($value)
    {
        if ($value === null || $value === '') {
            return 'NULL';
        }
        return "'" . mysqli_real_escape_string($this->con, (string)$value) . "'";
    }

    private function applyApprovedReviewScores($reviewRequest, $adminId, $note = '')
    {
        $requestId = (int)($reviewRequest['id'] ?? 0);
        $gradeId = (int)($reviewRequest['grade_id'] ?? 0);
        $offeringId = mysqli_real_escape_string($this->con, $reviewRequest['offering_id'] ?? '');
        $studentId = mysqli_real_escape_string($this->con, $reviewRequest['student_id'] ?? '');
        $classId = $reviewRequest['class_id'] ?? '';
        $computed = $this->computeGradePayload(
            $reviewRequest['proposed_attendance_score'] ?? null,
            $reviewRequest['proposed_midterm_score'] ?? null,
            $reviewRequest['proposed_final_score'] ?? null,
            $classId
        );

        if ($requestId <= 0 || $gradeId <= 0 || $offeringId === '' || $studentId === '' || $computed === false) {
            return false;
        }

        $currentRs = mysqli_query($this->con, "SELECT grade_id, attendance_score, midterm_score, final_score, total10, total4, letter_grade, pass_status
            FROM grades
            WHERE grade_id = $gradeId
              AND offering_id = '$offeringId'
              AND user_id = '$studentId'
            LIMIT 1");
        $current = ($currentRs && mysqli_num_rows($currentRs) > 0) ? mysqli_fetch_assoc($currentRs) : null;
        if (!$current) {
            return false;
        }

        $updateSql = "UPDATE grades
            SET attendance_score = " . $this->toSqlNumber($computed['attendance_score']) . ",
                midterm_score = " . $this->toSqlNumber($computed['midterm_score']) . ",
                final_score = " . $this->toSqlNumber($computed['final_score']) . ",
                total10 = " . $this->toSqlNumber($computed['total10']) . ",
                total4 = " . $this->toSqlNumber($computed['total4']) . ",
                letter_grade = " . $this->toSqlString($computed['letter_grade']) . ",
                pass_status = " . $this->toSqlNumber($computed['pass_status']) . ",
                update_at = NOW()
            WHERE grade_id = $gradeId";
        if (!mysqli_query($this->con, $updateSql)) {
            return false;
        }

        $noteSql = $this->toSqlString($note !== '' ? $note : 'Cap nhat diem theo ket qua phuc khao');
        $logSql = "INSERT INTO grade_change_logs (
                offering_id, user_id, request_id, request_type, action_type,
                old_attendance_score, new_attendance_score,
                old_midterm_score, new_midterm_score,
                old_final_score, new_final_score,
                old_total10, new_total10,
                old_total4, new_total4,
                changed_by, note, changed_at
            ) VALUES (
                '$offeringId', '$studentId', $requestId, 'review', 'update',
                " . $this->toSqlNumber($current['attendance_score'] ?? null) . ", " . $this->toSqlNumber($computed['attendance_score']) . ",
                " . $this->toSqlNumber($current['midterm_score'] ?? null) . ", " . $this->toSqlNumber($computed['midterm_score']) . ",
                " . $this->toSqlNumber($current['final_score'] ?? null) . ", " . $this->toSqlNumber($computed['final_score']) . ",
                " . $this->toSqlNumber($current['total10'] ?? null) . ", " . $this->toSqlNumber($computed['total10']) . ",
                " . $this->toSqlNumber($current['total4'] ?? null) . ", " . $this->toSqlNumber($computed['total4']) . ",
                '" . mysqli_real_escape_string($this->con, $adminId) . "', $noteSql, NOW()
            )";
        return mysqli_query($this->con, $logSql);
    }

    private function grantReviewEditPermission($reviewRequest)
    {
        $requestId = (int)($reviewRequest['id'] ?? 0);
        $offeringId = mysqli_real_escape_string($this->con, $reviewRequest['offering_id'] ?? '');
        $teacherId = mysqli_real_escape_string($this->con, $reviewRequest['teacher_id'] ?? '');
        $studentId = mysqli_real_escape_string($this->con, $reviewRequest['student_id'] ?? '');

        if ($requestId <= 0 || $offeringId === '' || $teacherId === '' || $studentId === '') {
            return false;
        }

        $existing = mysqli_query(
            $this->con,
            "SELECT id FROM grade_edit_permissions
             WHERE request_id = $requestId
               AND offering_id = '$offeringId'
               AND teacher_id = '$teacherId'
               AND student_id = '$studentId'
               AND status = 'approved'
             LIMIT 1"
        );
        if ($existing && mysqli_num_rows($existing) > 0) {
            return true;
        }

        $sql = "INSERT INTO grade_edit_permissions (request_id, offering_id, teacher_id, student_id, expires_at, status, created_at)
                VALUES ($requestId, '$offeringId', '$teacherId', '$studentId', NULL, 'approved', NOW())";
        return mysqli_query($this->con, $sql);
    }

    private function ensureWorkflowSchema()
    {
        if (self::$workflowSchemaReady) {
            return;
        }

        $queries = [
            "CREATE TABLE IF NOT EXISTS grade_entry_workflows (
                offering_id VARCHAR(100) NOT NULL,
                status ENUM('draft','pending','locked','reopened') NOT NULL DEFAULT 'draft',
                reopen_note VARCHAR(255) NULL,
                updated_by VARCHAR(100) NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (offering_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS grade_entry_workflow_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                offering_id VARCHAR(100) NOT NULL,
                old_status VARCHAR(20) NOT NULL,
                new_status VARCHAR(20) NOT NULL,
                changed_by VARCHAR(100) NULL,
                note VARCHAR(255) NULL,
                changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_workflow_logs_offering (offering_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS grade_entry_windows (
                id INT AUTO_INCREMENT PRIMARY KEY,
                is_open TINYINT(1) NOT NULL DEFAULT 0,
                deadline_at DATETIME NULL,
                opened_by VARCHAR(100) NULL,
                opened_at DATETIME NULL,
                closed_by VARCHAR(100) NULL,
                closed_at DATETIME NULL,
                note VARCHAR(255) NULL,
                INDEX idx_grade_entry_windows_open (is_open),
                INDEX idx_grade_entry_windows_deadline (deadline_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS grade_correction_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                offering_id VARCHAR(100) NOT NULL,
                teacher_id VARCHAR(100) NOT NULL,
                student_id VARCHAR(100) NOT NULL,
                reason VARCHAR(255) NOT NULL,
                status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                reviewed_by VARCHAR(100) NULL,
                reviewed_at DATETIME NULL,
                review_note VARCHAR(255) NULL,
                INDEX idx_grade_correction_requests_status (status),
                INDEX idx_grade_correction_requests_teacher (teacher_id),
                INDEX idx_grade_correction_requests_student (student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS grade_edit_permissions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                request_id INT NOT NULL,
                offering_id VARCHAR(100) NOT NULL,
                teacher_id VARCHAR(100) NOT NULL,
                student_id VARCHAR(100) NOT NULL,
                expires_at DATETIME NULL,
                status ENUM('approved','revoked') NOT NULL DEFAULT 'approved',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_grade_edit_permissions_teacher (teacher_id),
                INDEX idx_grade_edit_permissions_student (student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS grade_deadline_reminder_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                window_id INT NOT NULL,
                teacher_id VARCHAR(100) NOT NULL,
                sent_on DATE NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_grade_deadline_reminder_logs_window_teacher (window_id, teacher_id, sent_on)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS grade_change_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                offering_id VARCHAR(100) NOT NULL,
                user_id VARCHAR(100) NOT NULL,
                request_id INT NULL,
                action_type ENUM('insert','update') NOT NULL DEFAULT 'update',
                old_attendance_score DECIMAL(4,1) NULL,
                new_attendance_score DECIMAL(4,1) NULL,
                old_midterm_score DECIMAL(4,1) NULL,
                new_midterm_score DECIMAL(4,1) NULL,
                old_final_score DECIMAL(4,1) NULL,
                new_final_score DECIMAL(4,1) NULL,
                old_total10 DECIMAL(5,2) NULL,
                new_total10 DECIMAL(5,2) NULL,
                old_total4 DECIMAL(3,1) NULL,
                new_total4 DECIMAL(3,1) NULL,
                changed_by VARCHAR(100) NULL,
                note VARCHAR(255) NULL,
                changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_grade_change_logs_lookup (offering_id, user_id, changed_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS grade_review_requests (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS workflow_approval_history (
                id INT AUTO_INCREMENT PRIMARY KEY,
                workflow_type VARCHAR(100) NOT NULL,
                entity_key VARCHAR(100) NOT NULL,
                action_code VARCHAR(100) NOT NULL,
                actor_user_id VARCHAR(100) NULL,
                actor_role VARCHAR(100) NULL,
                department_id VARCHAR(100) NULL,
                note VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_workflow_approval_history_entity (workflow_type, entity_key, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        ];

        foreach ($queries as $sql) {
            mysqli_query($this->con, $sql);
        }

        $this->ensureColumn('grade_change_logs', 'request_type', "request_type ENUM('correction','review','manual') NULL AFTER request_id");

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS admin_departments (
            department_id VARCHAR(100) NOT NULL,
            department_name VARCHAR(255) NOT NULL,
            department_code VARCHAR(50) NULL,
            PRIMARY KEY (department_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS admin_department_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_id VARCHAR(100) NOT NULL,
            user_id VARCHAR(100) NOT NULL,
            display_name VARCHAR(255) NULL,
            title VARCHAR(100) NULL,
            responsibility VARCHAR(255) NULL,
            is_primary TINYINT(1) NOT NULL DEFAULT 0,
            assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admin_department_room (department_id),
            INDEX idx_admin_department_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        mysqli_query($this->con, "INSERT INTO admin_departments (department_id, department_name, department_code) VALUES
            ('phong_dao_tao', 'Phong Dao tao', 'DT'),
            ('phong_khao_thi', 'Phong Khao thi', 'KT')
            ON DUPLICATE KEY UPDATE
                department_name = VALUES(department_name),
                department_code = VALUES(department_code)");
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
        $this->ensureColumn('grade_correction_requests', 'department_id', "department_id VARCHAR(100) NULL AFTER student_id");
        $this->ensureColumn('grade_correction_requests', 'department_reviewed_by', "department_reviewed_by VARCHAR(100) NULL AFTER requested_at");
        $this->ensureColumn('grade_correction_requests', 'department_reviewed_at', "department_reviewed_at DATETIME NULL AFTER department_reviewed_by");
        $this->ensureColumn('grade_correction_requests', 'department_note', "department_note VARCHAR(255) NULL AFTER department_reviewed_at");
        $this->ensureColumn('grade_correction_requests', 'admin_department_id', "admin_department_id VARCHAR(100) NULL AFTER department_note");
        $this->ensureColumn('grade_correction_requests', 'approved_by_department', "approved_by_department TINYINT(1) NOT NULL DEFAULT 0 AFTER admin_department_id");
        $this->ensureColumn('grade_correction_requests', 'reviewed_handler_name', "reviewed_handler_name VARCHAR(255) NULL AFTER review_note");
        $this->ensureColumn('grade_correction_requests', 'reviewed_handler_responsibility', "reviewed_handler_responsibility VARCHAR(255) NULL AFTER reviewed_handler_name");
        mysqli_query($this->con, "ALTER TABLE grade_correction_requests MODIFY COLUMN status ENUM('pending','approved','rejected','department_pending','admin_pending','rejected_department','rejected_admin') NOT NULL DEFAULT 'pending'");
        mysqli_query($this->con, "UPDATE grade_correction_requests SET status = 'department_pending' WHERE status = 'pending'");
        mysqli_query($this->con, "UPDATE grade_correction_requests SET status = 'rejected_admin' WHERE status = 'rejected'");
        mysqli_query($this->con, "UPDATE grade_correction_requests SET status = 'admin_pending' WHERE status NOT IN ('department_pending','admin_pending','approved','rejected_department','rejected_admin')");
        mysqli_query($this->con, "ALTER TABLE grade_correction_requests MODIFY COLUMN status ENUM('department_pending','admin_pending','approved','rejected_department','rejected_admin') NOT NULL DEFAULT 'department_pending'");
        mysqli_query($this->con, "ALTER TABLE grade_review_requests MODIFY COLUMN status ENUM('pending','approved','rejected','submitted','forwarded_teacher','teacher_responded','closed_approved','closed_rejected') NOT NULL DEFAULT 'submitted'");
        $this->ensureColumn('grade_review_requests', 'reviewed_handler_name', "reviewed_handler_name VARCHAR(255) NULL AFTER review_note");
        $this->ensureColumn('grade_review_requests', 'reviewed_handler_responsibility', "reviewed_handler_responsibility VARCHAR(255) NULL AFTER reviewed_handler_name");
        $this->ensureColumn('grade_review_requests', 'final_handler_name', "final_handler_name VARCHAR(255) NULL AFTER final_note");
        $this->ensureColumn('grade_review_requests', 'final_handler_responsibility', "final_handler_responsibility VARCHAR(255) NULL AFTER final_handler_name");
        $this->ensureColumn('workflow_approval_history', 'handler_assignment_id', "handler_assignment_id INT NULL AFTER department_id");
        $this->ensureColumn('workflow_approval_history', 'handler_name', "handler_name VARCHAR(255) NULL AFTER handler_assignment_id");
        $this->ensureColumn('workflow_approval_history', 'handler_responsibility', "handler_responsibility VARCHAR(255) NULL AFTER handler_name");
        $this->ensureColumn('admin_department_assignments', 'display_name', "display_name VARCHAR(255) NULL AFTER user_id");
        $this->ensureColumn('admin_department_assignments', 'responsibility', "responsibility VARCHAR(255) NULL AFTER title");
        if ($this->hasIndex('admin_department_assignments', 'uniq_admin_department')) {
            mysqli_query($this->con, "ALTER TABLE admin_department_assignments DROP INDEX uniq_admin_department");
        }
        if (!$this->hasIndex('admin_department_assignments', 'idx_admin_department_room')) {
            mysqli_query($this->con, "ALTER TABLE admin_department_assignments ADD INDEX idx_admin_department_room (department_id)");
        }
        if (!$this->hasIndex('admin_department_assignments', 'idx_admin_department_user')) {
            mysqli_query($this->con, "ALTER TABLE admin_department_assignments ADD INDEX idx_admin_department_user (user_id)");
        }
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
        $this->dropForeignKeyIfExists('grade_edit_permissions', 'fk_grade_edit_permissions_request');
        mysqli_query($this->con, "INSERT INTO teacher_department_assignments (teacher_id, department_id, is_department_head, assigned_at) VALUES
            ('GV001', 'BM_CNTT', 1, NOW()),
            ('GV001', 'BM_ATTT', 1, NOW())
            ON DUPLICATE KEY UPDATE is_department_head = VALUES(is_department_head)");
        $this->seedDefaultAdminDepartmentAssignments();

        self::$workflowSchemaReady = true;
    }

    private function getDepartmentHandlerById($assignmentId, $departmentId = null)
    {
        $this->ensureWorkflowSchema();
        $assignmentId = (int)$assignmentId;
        if ($assignmentId <= 0) {
            return $this->getDefaultDepartmentHandler($departmentId);
        }

        $whereDepartment = '';
        if ($departmentId !== null && $departmentId !== '') {
            $departmentId = mysqli_real_escape_string($this->con, $departmentId);
            $whereDepartment = " AND ada.department_id = '$departmentId'";
        }

        $sql = "SELECT ada.id, ada.department_id, ada.user_id,
                       COALESCE(NULLIF(ada.display_name, ''), up.name, u.user_id) AS handler_name,
                       ada.title, ada.responsibility
                FROM admin_department_assignments ada
                JOIN users u ON u.user_id = ada.user_id
                LEFT JOIN userprofiles up ON up.user_id = ada.user_id
                WHERE ada.id = $assignmentId$whereDepartment
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            return mysqli_fetch_assoc($rs);
        }

        return $this->getDefaultDepartmentHandler($departmentId);
    }

    public function getDepartmentHandlers($departmentId)
    {
        $this->ensureWorkflowSchema();
        $departmentId = mysqli_real_escape_string($this->con, $departmentId);
        $sql = "SELECT ada.id, ada.department_id, ada.user_id,
                       COALESCE(NULLIF(ada.display_name, ''), up.name, u.user_id) AS handler_name,
                       ada.title, ada.responsibility, ada.is_primary
                FROM admin_department_assignments ada
                JOIN users u ON u.user_id = ada.user_id
                LEFT JOIN userprofiles up ON up.user_id = ada.user_id
                WHERE ada.department_id = '$departmentId'
                ORDER BY ada.is_primary DESC, handler_name ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getAllDepartmentHandlers()
    {
        $this->ensureWorkflowSchema();
        $sql = "SELECT ada.id, ada.department_id, ad.department_name, ada.user_id,
                       COALESCE(NULLIF(ada.display_name, ''), up.name, u.user_id) AS handler_name,
                       ada.title, ada.responsibility, ada.is_primary
                FROM admin_department_assignments ada
                JOIN admin_departments ad ON ad.department_id = ada.department_id
                JOIN users u ON u.user_id = ada.user_id
                LEFT JOIN userprofiles up ON up.user_id = ada.user_id
                ORDER BY ad.department_name ASC, ada.is_primary DESC, handler_name ASC";
        return mysqli_query($this->con, $sql);
    }

    private function logWorkflowApproval($workflowType, $entityKey, $actionCode, $actorUserId, $actorRole, $departmentId = null, $note = null, $handler = null)
    {
        $this->ensureWorkflowSchema();
        $workflowType = mysqli_real_escape_string($this->con, $workflowType);
        $entityKey = mysqli_real_escape_string($this->con, $entityKey);
        $actionCode = mysqli_real_escape_string($this->con, $actionCode);
        $actorUserIdSql = ($actorUserId === null || $actorUserId === '') ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $actorUserId) . "'";
        $actorRoleSql = ($actorRole === null || $actorRole === '') ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $actorRole) . "'";
        $departmentIdSql = ($departmentId === null || $departmentId === '') ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $departmentId) . "'";
        $noteSql = ($note === null || $note === '') ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $note) . "'";
        $handlerIdSql = (empty($handler['id'])) ? 'NULL' : (int)$handler['id'];
        $handlerNameSql = (empty($handler['handler_name'])) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['handler_name']) . "'";
        $handlerRespSql = (empty($handler['responsibility'])) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['responsibility']) . "'";

        $sql = "INSERT INTO workflow_approval_history (workflow_type, entity_key, action_code, actor_user_id, actor_role, department_id, handler_assignment_id, handler_name, handler_responsibility, note, created_at)
                VALUES ('$workflowType', '$entityKey', '$actionCode', $actorUserIdSql, $actorRoleSql, $departmentIdSql, $handlerIdSql, $handlerNameSql, $handlerRespSql, $noteSql, NOW())";
        return mysqli_query($this->con, $sql);
    }

    public function getAdminDepartmentsByUser($userId)
    {
        $this->ensureWorkflowSchema();
        $userId = mysqli_real_escape_string($this->con, $userId);
        $sql = "SELECT ada.department_id, ad.department_name, ad.department_code, ada.title, ada.is_primary
                FROM admin_department_assignments ada
                JOIN admin_departments ad ON ad.department_id = ada.department_id
                WHERE ada.user_id = '$userId'
                ORDER BY ada.is_primary DESC, ad.department_name ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getRecentApprovalHistory($workflowType = '', $limit = 40)
    {
        $this->ensureWorkflowSchema();
        $workflowType = mysqli_real_escape_string($this->con, $workflowType);
        $limit = max(1, (int)$limit);
        $where = $workflowType !== '' ? "WHERE h.workflow_type = '$workflowType'" : '';
        $sql = "SELECT h.*, ad.department_name, up.name AS actor_name
                FROM workflow_approval_history h
                LEFT JOIN admin_departments ad ON ad.department_id = h.department_id
                LEFT JOIN userprofiles up ON up.user_id = h.actor_user_id
                $where
                ORDER BY h.created_at DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }

    public function getTerms() {
        $this->ensureWorkflowSchema();
        return mysqli_query($this->con, "SELECT term_id, term, year FROM academic_terms ORDER BY start_date DESC");
    }

    public function getCurrentActiveTermId()
    {
        $this->ensureWorkflowSchema();
        $sql = "SELECT term_id
                FROM academic_terms
                WHERE CURDATE() BETWEEN start_date AND end_date
                ORDER BY start_date DESC
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            $row = mysqli_fetch_assoc($rs);
            return $row['term_id'];
        }
        return null;
    }

    public function getCurrentActiveTerm()
    {
        $this->ensureWorkflowSchema();
        $sql = "SELECT term_id, term, year
                FROM academic_terms
                WHERE CURDATE() BETWEEN start_date AND end_date
                ORDER BY start_date DESC
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function getTeachers() {
        $this->ensureWorkflowSchema();
        $sql = "SELECT u.user_id, up.name
                FROM users u
                JOIN userprofiles up ON up.user_id = u.user_id
                WHERE u.role_id = 'teacher'
                ORDER BY up.name ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getWorkflowList($termId = '', $teacherId = '') {
        $this->ensureWorkflowSchema();
        $termId = mysqli_real_escape_string($this->con, $termId);
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);

        $where = "WHERE 1=1";
        if ($termId !== '') {
            $where .= " AND co.term_id = '$termId'";
        }
        if ($teacherId !== '') {
            $where .= " AND co.user_id = '$teacherId'";
        }

        $sql = "SELECT
                    co.offering_id,
                    co.term_id,
                    co.course_id,
                    c.course_name,
                    co.class_id,
                    cl.class_name,
                    co.user_id AS teacher_id,
                    up.name AS teacher_name,
                    COALESCE(wf.status, 'draft') AS status,
                    wf.reopen_note,
                    wf.updated_by,
                    wf.updated_at,
                    COUNT(DISTINCT e.user_id) AS student_count
                FROM course_offerings co
                JOIN courses c ON c.course_id = co.course_id
                JOIN classes cl ON cl.class_id = co.class_id
                LEFT JOIN userprofiles up ON up.user_id = co.user_id
                LEFT JOIN grade_entry_workflows wf ON wf.offering_id = co.offering_id
                LEFT JOIN enrollments e ON e.offering_id = co.offering_id
                $where
                GROUP BY co.offering_id
                ORDER BY co.term_id DESC, co.course_id ASC, co.class_id ASC";

        return mysqli_query($this->con, $sql);
    }

    public function ensureWorkflowExists($offering_id, $updatedBy = 'system') {
        $this->ensureWorkflowSchema();
        $offering_id = mysqli_real_escape_string($this->con, $offering_id);
        $updatedBy = mysqli_real_escape_string($this->con, $updatedBy);
        $sql = "INSERT IGNORE INTO grade_entry_workflows (offering_id, status, updated_by, updated_at)
                VALUES ('$offering_id', 'draft', '$updatedBy', NOW())";
        return mysqli_query($this->con, $sql);
    }

    public function getWorkflow($offering_id) {
        $this->ensureWorkflowSchema();
        $offering_id = mysqli_real_escape_string($this->con, $offering_id);
        $this->ensureWorkflowExists($offering_id);
        $sql = "SELECT offering_id, status, reopen_note, updated_by, updated_at
                FROM grade_entry_workflows
                WHERE offering_id = '$offering_id'
                LIMIT 1";
        $result = mysqli_query($this->con, $sql);
        return ($result && mysqli_num_rows($result) > 0) ? mysqli_fetch_assoc($result) : null;
    }

    public function updateStatus($offering_id, $newStatus, $changedBy, $note = '') {
        $this->ensureWorkflowSchema();
        $offering_id = mysqli_real_escape_string($this->con, $offering_id);
        $newStatus = mysqli_real_escape_string($this->con, $newStatus);
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        $noteSql = ($note === '') ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $note) . "'";

        $this->ensureWorkflowExists($offering_id, $changedBy);
        $current = $this->getWorkflow($offering_id);
        $oldStatus = mysqli_real_escape_string($this->con, $current['status'] ?? 'draft');

        mysqli_begin_transaction($this->con);
        try {
            $sql1 = "UPDATE grade_entry_workflows
                     SET status = '$newStatus', reopen_note = $noteSql, updated_by = '$changedBy', updated_at = NOW()
                     WHERE offering_id = '$offering_id'";
            if (!mysqli_query($this->con, $sql1)) {
                throw new Exception('Update workflow failed');
            }

            $sql2 = "INSERT INTO grade_entry_workflow_logs (offering_id, old_status, new_status, changed_by, note, changed_at)
                     VALUES ('$offering_id', '$oldStatus', '$newStatus', '$changedBy', $noteSql, NOW())";
            if (!mysqli_query($this->con, $sql2)) {
                throw new Exception('Insert workflow log failed');
            }

            mysqli_commit($this->con);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }

    public function getCurrentWindow()
    {
        $this->ensureWorkflowSchema();
        $sql = "SELECT * FROM grade_entry_windows ORDER BY id DESC LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function closeExpiredWindowIfNeeded($closedBy = 'system')
    {
        $this->ensureWorkflowSchema();
        $window = $this->getCurrentWindow();
        if (!$window || (int)($window['is_open'] ?? 0) !== 1 || empty($window['deadline_at'])) {
            return $window;
        }

        if (strtotime($window['deadline_at']) > time()) {
            return $window;
        }

        $closedBy = mysqli_real_escape_string($this->con, $closedBy);
        $sql = "UPDATE grade_entry_windows
                SET is_open = 0,
                    closed_at = NOW(),
                    closed_by = '$closedBy',
                    note = 'Tu dong dong dot do qua deadline'
                WHERE id = " . (int)$window['id'] . "
                  AND is_open = 1";
        mysqli_query($this->con, $sql);

        return $this->getCurrentWindow();
    }

    public function openGlobalWindow($deadlineAt, $openedBy, $note = '')
    {
        $this->ensureWorkflowSchema();
        $openedBy = mysqli_real_escape_string($this->con, $openedBy);
        $deadlineSql = ($deadlineAt === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $deadlineAt) . "'");
        $noteSql = ($note === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $note) . "'");

        mysqli_begin_transaction($this->con);
        try {
            mysqli_query($this->con, "UPDATE grade_entry_windows SET is_open = 0, closed_at = NOW(), closed_by = '$openedBy' WHERE is_open = 1");
            $sql = "INSERT INTO grade_entry_windows (is_open, deadline_at, opened_by, opened_at, note)
                    VALUES (1, $deadlineSql, '$openedBy', NOW(), $noteSql)";
            if (!mysqli_query($this->con, $sql)) {
                throw new Exception('Cannot open window');
            }
            mysqli_commit($this->con);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }

    public function closeGlobalWindow($closedBy, $note = '')
    {
        $this->ensureWorkflowSchema();
        $closedBy = mysqli_real_escape_string($this->con, $closedBy);
        $noteSql = ($note === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $note) . "'");
        $sql = "UPDATE grade_entry_windows
                SET is_open = 0, closed_at = NOW(), closed_by = '$closedBy', note = $noteSql
                WHERE is_open = 1";
        return mysqli_query($this->con, $sql);
    }

    public function getPendingCorrectionRequests($termId = '', $teacherId = '')
    {
        $this->ensureWorkflowSchema();
        $termId = mysqli_real_escape_string($this->con, $termId);
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $currentTermId = $this->getCurrentActiveTermId();

        $where = "WHERE r.status = 'admin_pending'";
        if ($termId !== '') {
            $where .= " AND co.term_id = '$termId'";
        }
        if ($teacherId !== '') {
            $where .= " AND r.teacher_id = '$teacherId'";
        }
        if ($currentTermId !== null) {
            $currentTermId = mysqli_real_escape_string($this->con, $currentTermId);
            $where .= " AND co.term_id <> '$currentTermId'";
        }

        $sql = "SELECT r.id, r.offering_id, r.teacher_id, r.student_id, r.reason, r.requested_at, r.review_note,
                       COALESCE(NULLIF(r.admin_department_id, ''), 'phong_dao_tao') AS admin_department_id,
                       ad.department_name AS admin_department_name,
                       co.term_id, co.course_id, c.course_name, co.class_id,
                       t.name AS teacher_name,
                       s.name AS student_name
                FROM grade_correction_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN admin_departments ad ON ad.department_id = COALESCE(NULLIF(r.admin_department_id, ''), 'phong_dao_tao')
                LEFT JOIN userprofiles t ON t.user_id = r.teacher_id
                LEFT JOIN userprofiles s ON s.user_id = r.student_id
                $where
                ORDER BY r.requested_at DESC";
        return mysqli_query($this->con, $sql);
    }

    public function getCorrectionRequestById($requestId)
    {
        $this->ensureWorkflowSchema();
        $requestId = (int)$requestId;
        $sql = "SELECT r.*, co.term_id, co.course_id, c.course_name, co.class_id,
                       t.name AS teacher_name, s.name AS student_name
                FROM grade_correction_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN userprofiles t ON t.user_id = r.teacher_id
                LEFT JOIN userprofiles s ON s.user_id = r.student_id
                WHERE r.id = $requestId
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function approveCorrectionRequest($requestId, $adminId, $reviewNote = '', $expiresAt = null, $handlerAssignmentId = 0)
    {
        $this->ensureWorkflowSchema();
        $requestId = (int)$requestId;
        $adminId = mysqli_real_escape_string($this->con, $adminId);
        $reviewNoteSql = ($reviewNote === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $reviewNote) . "'");
        $expiresSql = ($expiresAt === null || $expiresAt === '' ? "DATE_ADD(NOW(), INTERVAL 2 DAY)" : "'" . mysqli_real_escape_string($this->con, $expiresAt) . "'");

        $reqRs = mysqli_query($this->con, "SELECT * FROM grade_correction_requests WHERE id = $requestId AND status = 'admin_pending' LIMIT 1");
        if (!$reqRs || mysqli_num_rows($reqRs) === 0) {
            return false;
        }
        $req = mysqli_fetch_assoc($reqRs);
        $handler = $this->getDepartmentHandlerById($handlerAssignmentId, $req['admin_department_id'] ?? 'phong_khao_thi');
        if (empty($handler)) {
            return false;
        }

        mysqli_begin_transaction($this->con);
        try {
            $sql1 = "UPDATE grade_correction_requests
                     SET status = 'approved', reviewed_by = '$adminId', reviewed_at = NOW(), review_note = $reviewNoteSql,
                         reviewed_handler_name = '" . mysqli_real_escape_string($this->con, $handler['handler_name']) . "',
                         reviewed_handler_responsibility = " . (empty($handler['responsibility']) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['responsibility']) . "'") . "
                     WHERE id = $requestId";
            if (!mysqli_query($this->con, $sql1)) {
                throw new Exception('cannot update request');
            }

            $teacherId = mysqli_real_escape_string($this->con, $req['teacher_id']);
            $offeringId = mysqli_real_escape_string($this->con, $req['offering_id']);
            $studentId = mysqli_real_escape_string($this->con, $req['student_id']);
            mysqli_query($this->con, "UPDATE grade_edit_permissions
                                      SET status = 'revoked'
                                      WHERE offering_id = '$offeringId'
                                        AND teacher_id = '$teacherId'
                                        AND student_id = '$studentId'
                                        AND status = 'approved'");

            $sql2 = "INSERT INTO grade_edit_permissions (request_id, offering_id, teacher_id, student_id, expires_at, status, created_at)
                     VALUES ($requestId, '$offeringId', '$teacherId', '$studentId', $expiresSql, 'approved', NOW())";
            if (!mysqli_query($this->con, $sql2)) {
                throw new Exception('cannot create permission');
            }

            $this->logWorkflowApproval('grade_correction', (string)$requestId, 'approve_admin', $adminId, 'admin', $req['admin_department_id'] ?? 'phong_khao_thi', $reviewNote, $handler);

            mysqli_commit($this->con);
            return $req;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }

    public function rejectCorrectionRequest($requestId, $adminId, $reviewNote = '', $handlerAssignmentId = 0)
    {
        $this->ensureWorkflowSchema();
        $requestId = (int)$requestId;
        $adminId = mysqli_real_escape_string($this->con, $adminId);
        $reviewNoteSql = ($reviewNote === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $reviewNote) . "'");

        $reqRs = mysqli_query($this->con, "SELECT * FROM grade_correction_requests WHERE id = $requestId AND status = 'admin_pending' LIMIT 1");
        if (!$reqRs || mysqli_num_rows($reqRs) === 0) {
            return false;
        }
        $req = mysqli_fetch_assoc($reqRs);
        $handler = $this->getDepartmentHandlerById($handlerAssignmentId, $req['admin_department_id'] ?? 'phong_khao_thi');
        if (empty($handler)) {
            return false;
        }

        $sql = "UPDATE grade_correction_requests
                SET status = 'rejected_admin', reviewed_by = '$adminId', reviewed_at = NOW(), review_note = $reviewNoteSql,
                    reviewed_handler_name = '" . mysqli_real_escape_string($this->con, $handler['handler_name']) . "',
                    reviewed_handler_responsibility = " . (empty($handler['responsibility']) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['responsibility']) . "'") . "
                WHERE id = $requestId";
        if (mysqli_query($this->con, $sql)) {
            $this->logWorkflowApproval('grade_correction', (string)$requestId, 'reject_admin', $adminId, 'admin', $req['admin_department_id'] ?? 'phong_khao_thi', $reviewNote, $handler);
            return $req;
        }
        return false;
    }

    public function getTeachersNeedReminder($deadlineAt)
    {
        $this->ensureWorkflowSchema();
        $deadlineAt = mysqli_real_escape_string($this->con, $deadlineAt);
        $currentTermId = $this->getCurrentActiveTermId();
        if ($currentTermId === null) {
            return false;
        }
        $currentTermId = mysqli_real_escape_string($this->con, $currentTermId);
        $sql = "SELECT DISTINCT co.user_id AS teacher_id
                FROM course_offerings co
                JOIN users u ON u.user_id = co.user_id AND u.role_id = 'teacher'
                LEFT JOIN grade_entry_workflows wf ON wf.offering_id = co.offering_id
                WHERE EXISTS (
                    SELECT 1
                    FROM enrollments e
                    LEFT JOIN grades g ON g.offering_id = e.offering_id AND g.user_id = e.user_id
                    WHERE e.offering_id = co.offering_id
                      AND (g.grade_id IS NULL OR g.final_score IS NULL)
                )
                  AND co.term_id = '$currentTermId'
                  AND COALESCE(wf.status, 'draft') <> 'locked'";
        return mysqli_query($this->con, $sql);
    }

    public function hasSentReminderToday($windowId, $teacherId)
    {
        $this->ensureWorkflowSchema();
        $windowId = (int)$windowId;
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $sql = "SELECT id FROM grade_deadline_reminder_logs
                WHERE window_id = $windowId
                  AND teacher_id = '$teacherId'
                  AND sent_on = CURDATE()
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function logReminder($windowId, $teacherId)
    {
        $this->ensureWorkflowSchema();
        $windowId = (int)$windowId;
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $sql = "INSERT INTO grade_deadline_reminder_logs (window_id, teacher_id, sent_on, created_at)
                VALUES ($windowId, '$teacherId', CURDATE(), NOW())";
        return mysqli_query($this->con, $sql);
    }

    public function getRecentGradeChangeLogs($termId = '', $teacherId = '', $limit = 40)
    {
        $this->ensureWorkflowSchema();
        $termId = mysqli_real_escape_string($this->con, $termId);
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $limit = max(1, (int)$limit);

        $where = "WHERE 1=1";
        if ($termId !== '') {
            $where .= " AND co.term_id = '$termId'";
        }
        if ($teacherId !== '') {
            $where .= " AND co.user_id = '$teacherId'";
        }

        $sql = "SELECT l.*, co.term_id, co.class_id, co.user_id AS teacher_id,
                       c.course_id, c.course_name,
                       su.name AS student_name,
                       tu.name AS teacher_name
                FROM grade_change_logs l
                JOIN course_offerings co ON co.offering_id = l.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN userprofiles su ON su.user_id = l.user_id
                LEFT JOIN userprofiles tu ON tu.user_id = co.user_id
                $where
                ORDER BY l.changed_at DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }

    private function getReviewRequestsByStatus($statuses, $termId = '', $limit = 50)
    {
        $this->ensureWorkflowSchema();
        $termId = mysqli_real_escape_string($this->con, $termId);
        $limit = max(1, (int)$limit);
        $statusItems = [];
        foreach ((array)$statuses as $status) {
            $statusItems[] = "'" . mysqli_real_escape_string($this->con, $status) . "'";
        }
        $where = "WHERE r.status IN (" . implode(',', $statusItems) . ")";
        if ($termId !== '') {
            $where .= " AND co.term_id = '$termId'";
        }

        $sql = "SELECT r.*, co.term_id, co.course_id, co.class_id,
                       c.course_name, up.name AS student_name, tu.name AS teacher_name,
                       g.attendance_score, g.midterm_score, g.final_score, g.total10, g.letter_grade
                FROM grade_review_requests r
                JOIN course_offerings co ON co.offering_id = r.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN grades g ON g.grade_id = r.grade_id
                LEFT JOIN userprofiles up ON up.user_id = r.student_id
                LEFT JOIN userprofiles tu ON tu.user_id = co.user_id
                $where
                ORDER BY r.requested_at DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }

    public function getPendingReviewRequests($termId = '', $limit = 50)
    {
        return $this->getReviewRequestsByStatus(['submitted'], $termId, $limit);
    }

    public function getTeacherRespondedReviewRequests($termId = '', $limit = 50)
    {
        return $this->getReviewRequestsByStatus(['teacher_responded'], $termId, $limit);
    }

    public function getRecentClosedReviewRequests($termId = '', $limit = 40)
    {
        return $this->getReviewRequestsByStatus(['closed_approved', 'closed_rejected'], $termId, $limit);
    }

    public function forwardReviewToTeacher($requestId, $adminId, $adminNote = '', $handlerAssignmentId = 0)
    {
        $this->ensureWorkflowSchema();
        $requestId = (int)$requestId;
        $adminId = mysqli_real_escape_string($this->con, $adminId);
        $adminNoteSql = ($adminNote === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $adminNote) . "'");
        $req = $this->getReviewRequestById($requestId);
        if (!$req || ($req['status'] ?? '') !== 'submitted') {
            return false;
        }
        $handler = $this->getDepartmentHandlerById($handlerAssignmentId, 'phong_khao_thi');
        if (empty($handler)) {
            return false;
        }
        $sql = "UPDATE grade_review_requests
                SET status = 'forwarded_teacher',
                    admin_note = $adminNoteSql,
                    forwarded_by = '$adminId',
                    forwarded_at = NOW(),
                    reviewed_by = '$adminId',
                    reviewed_at = NOW(),
                    review_note = $adminNoteSql,
                    reviewed_handler_name = '" . mysqli_real_escape_string($this->con, $handler['handler_name']) . "',
                    reviewed_handler_responsibility = " . (empty($handler['responsibility']) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['responsibility']) . "'") . "
                WHERE id = $requestId";
        if (mysqli_query($this->con, $sql)) {
            $this->logWorkflowApproval('grade_review', (string)$requestId, 'forward_teacher', $adminId, 'admin', 'phong_khao_thi', $adminNote, $handler);
            return $this->getReviewRequestById($requestId);
        }
        return false;
    }

    public function rejectReviewRequest($requestId, $adminId, $reviewNote = '', $handlerAssignmentId = 0)
    {
        $this->ensureWorkflowSchema();
        $requestId = (int)$requestId;
        $adminId = mysqli_real_escape_string($this->con, $adminId);
        $reviewNoteSql = ($reviewNote === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $reviewNote) . "'");
        $req = $this->getReviewRequestById($requestId);
        if (!$req || ($req['status'] ?? '') !== 'submitted') {
            return false;
        }
        $handler = $this->getDepartmentHandlerById($handlerAssignmentId, 'phong_khao_thi');
        if (empty($handler)) {
            return false;
        }
        $sql = "UPDATE grade_review_requests
                SET status = 'closed_rejected',
                    final_decision_by = '$adminId',
                    final_decision_at = NOW(),
                    final_note = $reviewNoteSql,
                    reviewed_by = '$adminId',
                    reviewed_at = NOW(),
                    review_note = $reviewNoteSql,
                    reviewed_handler_name = '" . mysqli_real_escape_string($this->con, $handler['handler_name']) . "',
                    reviewed_handler_responsibility = " . (empty($handler['responsibility']) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['responsibility']) . "'") . ",
                    final_handler_name = '" . mysqli_real_escape_string($this->con, $handler['handler_name']) . "',
                    final_handler_responsibility = " . (empty($handler['responsibility']) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['responsibility']) . "'") . "
                WHERE id = $requestId";
        if (mysqli_query($this->con, $sql)) {
            $this->logWorkflowApproval('grade_review', (string)$requestId, 'reject_review', $adminId, 'admin', 'phong_khao_thi', $reviewNote, $handler);
            return $this->getReviewRequestById($requestId);
        }
        return false;
    }

    public function finalizeReviewRequest($requestId, $adminId, $finalDecision, $finalNote = '', $handlerAssignmentId = 0)
    {
        $this->ensureWorkflowSchema();
        $requestId = (int)$requestId;
        $adminId = mysqli_real_escape_string($this->con, $adminId);
        $finalDecision = ($finalDecision === 'approved') ? 'approved' : 'rejected';
        $finalStatus = ($finalDecision === 'approved') ? 'closed_approved' : 'closed_rejected';
        $finalNoteSql = ($finalNote === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $finalNote) . "'");
        $req = $this->getReviewRequestById($requestId);
        if (!$req || ($req['status'] ?? '') !== 'teacher_responded') {
            return false;
        }
        $handler = $this->getDepartmentHandlerById($handlerAssignmentId, 'phong_khao_thi');
        if (empty($handler)) {
            return false;
        }

        mysqli_begin_transaction($this->con);
        try {
            $sql = "UPDATE grade_review_requests
                    SET status = '$finalStatus',
                        final_decision_by = '$adminId',
                        final_decision_at = NOW(),
                        final_note = $finalNoteSql,
                        reviewed_by = '$adminId',
                        reviewed_at = NOW(),
                        review_note = $finalNoteSql,
                        final_handler_name = '" . mysqli_real_escape_string($this->con, $handler['handler_name']) . "',
                        final_handler_responsibility = " . (empty($handler['responsibility']) ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $handler['responsibility']) . "'") . "
                    WHERE id = $requestId";
            if (!mysqli_query($this->con, $sql)) {
                throw new Exception('Update review final status failed');
            }

            if ($finalDecision === 'approved' && !$this->applyApprovedReviewScores($req, $adminId, $finalNote)) {
                throw new Exception('Apply approved review scores failed');
            }

            $this->logWorkflowApproval('grade_review', (string)$requestId, $finalDecision === 'approved' ? 'finalize_approved' : 'finalize_rejected', $adminId, 'admin', 'phong_khao_thi', $finalNote, $handler);

            mysqli_commit($this->con);
            return $this->getReviewRequestById($requestId);
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }
}
?>
