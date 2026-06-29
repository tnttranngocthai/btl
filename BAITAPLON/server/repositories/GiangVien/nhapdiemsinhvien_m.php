<?php
class nhapdiemsinhvien_m extends connectDB
{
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

    private function seedOrganizationData()
    {
        mysqli_query($this->con, "INSERT IGNORE INTO academic_departments (department_id, department_name, department_type) VALUES
            ('BM_CNTT', 'Bo mon Cong nghe thong tin', 'academic'),
            ('BM_ATTT', 'Bo mon An toan thong tin', 'academic'),
            ('BM_NN', 'Bo mon Ngoai ngu', 'academic'),
            ('BM_KT', 'Bo mon Ke toan', 'academic'),
            ('BM_DTVT', 'Bo mon Dien tu vien thong', 'academic')
        ");

        mysqli_query($this->con, "INSERT IGNORE INTO admin_departments (department_id, department_name, department_code) VALUES
            ('phong_dao_tao', 'Phong Dao tao', 'DT'),
            ('phong_khao_thi', 'Phong Khao thi va Dam bao chat luong dao tao', 'KTDBCL')
        ");

        mysqli_query($this->con, "INSERT IGNORE INTO course_department_assignments (course_id, department_id, assigned_at)
            SELECT c.course_id,
                   CASE
                       WHEN c.course_id LIKE 'AT%' THEN 'BM_ATTT'
                       WHEN c.course_id LIKE 'AV%' OR c.course_id LIKE 'EN%' THEN 'BM_NN'
                       WHEN c.course_id LIKE 'KT%' THEN 'BM_KT'
                       WHEN c.course_id LIKE 'DT%' OR c.course_id LIKE 'VT%' THEN 'BM_DTVT'
                       ELSE 'BM_CNTT'
                   END,
                   NOW()
            FROM courses c
        ");
    }

    private function getTeacherDepartmentContext($teacherId)
    {
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $sql = "SELECT d.department_id, d.department_name,
                       CASE WHEN tda.is_department_head = 1 THEN 1 ELSE 0 END AS is_department_head
                FROM teacher_department_assignments tda
                JOIN academic_departments d ON d.department_id = tda.department_id
                WHERE tda.teacher_id = '$teacherId'
                ORDER BY tda.is_department_head DESC, d.department_name ASC
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    private function getCourseDepartmentContext($courseId)
    {
        $courseId = mysqli_real_escape_string($this->con, $courseId);
        $sql = "SELECT d.department_id, d.department_name
                FROM course_department_assignments cda
                JOIN academic_departments d ON d.department_id = cda.department_id
                WHERE cda.course_id = '$courseId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    private function getTeacherDepartmentAssignment($teacherId, $departmentId)
    {
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $departmentId = mysqli_real_escape_string($this->con, $departmentId);
        $sql = "SELECT d.department_id, d.department_name,
                       CASE WHEN tda.is_department_head = 1 THEN 1 ELSE 0 END AS is_department_head
                FROM teacher_department_assignments tda
                JOIN academic_departments d ON d.department_id = tda.department_id
                WHERE tda.teacher_id = '$teacherId'
                  AND tda.department_id = '$departmentId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    private function getGradeEntryAccessCondition($teacherId, $offeringAlias = 'co')
    {
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $offeringAlias = preg_replace('/[^a-zA-Z0-9_]/', '', $offeringAlias) ?: 'co';

        return "(
            {$offeringAlias}.user_id = '$teacherId'
            OR EXISTS (
                SELECT 1
                FROM course_department_assignments cda
                JOIN teacher_department_assignments tda
                  ON tda.department_id = cda.department_id
                 AND tda.teacher_id = '$teacherId'
                 AND tda.is_department_head = 1
                WHERE cda.course_id = {$offeringAlias}.course_id
            )
        )";
    }

    public function getTeacherPrimaryDepartmentContext($teacherId)
    {
        $this->ensureWorkflowSchema();
        return $this->getTeacherDepartmentContext($teacherId);
    }

    public function isTeacherDepartmentHead($teacherId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $rs = mysqli_query($this->con, "SELECT teacher_id FROM teacher_department_assignments WHERE teacher_id = '$teacherId' AND is_department_head = 1 LIMIT 1");
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    private function backfillCorrectionRequestDepartments()
    {
        mysqli_query($this->con, "UPDATE grade_correction_requests r
            JOIN teacher_department_assignments tda ON tda.teacher_id = r.teacher_id
            SET r.department_id = tda.department_id
            WHERE (r.department_id IS NULL OR r.department_id = '')
              AND r.status IN ('department_pending', 'admin_pending')");

        mysqli_query($this->con, "UPDATE grade_correction_requests r
            JOIN teacher_department_assignments sender_tda ON sender_tda.teacher_id = r.teacher_id
            LEFT JOIN teacher_department_assignments head_tda
                   ON head_tda.department_id = r.department_id
                  AND head_tda.is_department_head = 1
            SET r.department_id = sender_tda.department_id
            WHERE r.status = 'department_pending'
              AND (head_tda.teacher_id IS NULL OR head_tda.teacher_id = '')
              AND sender_tda.department_id IS NOT NULL");
    }

    private function getLegacyFormulaPolicy($classId)
    {
        preg_match('/^(\d{2})/', (string) $classId, $matches);
        $khoa = isset($matches[1]) ? (int) $matches[1] : 75;

        if ($khoa >= 75) {
            return [
                'cohort' => $khoa,
                'attendance_weight' => 0.2,
                'midterm_weight' => 0.3,
                'final_weight' => 0.5,
                'allows_exam_retake' => 0,
                'retake_policy_label' => 'hoc_lai'
            ];
        }

        return [
            'cohort' => $khoa,
            'attendance_weight' => 0.1,
            'midterm_weight' => 0.3,
            'final_weight' => 0.6,
            'allows_exam_retake' => 1,
            'retake_policy_label' => 'thi_lai'
        ];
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
            "CREATE TABLE IF NOT EXISTS academic_departments (
                department_id VARCHAR(100) NOT NULL,
                department_name VARCHAR(255) NOT NULL,
                department_type ENUM('academic','admin') NOT NULL DEFAULT 'academic',
                PRIMARY KEY (department_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS teacher_department_assignments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                teacher_id VARCHAR(100) NOT NULL,
                department_id VARCHAR(100) NOT NULL,
                is_department_head TINYINT(1) NOT NULL DEFAULT 0,
                assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_teacher_department (teacher_id, department_id),
                INDEX idx_teacher_department_department (department_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS course_department_assignments (
                course_id VARCHAR(100) NOT NULL,
                department_id VARCHAR(100) NOT NULL,
                assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (course_id),
                INDEX idx_course_department_department (department_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS class_homeroom_assignments (
                class_id VARCHAR(100) NOT NULL,
                teacher_id VARCHAR(100) NOT NULL,
                assigned_by VARCHAR(100) NULL,
                assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (class_id),
                INDEX idx_homeroom_teacher (teacher_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS admin_departments (
                department_id VARCHAR(100) NOT NULL,
                department_name VARCHAR(255) NOT NULL,
                department_code VARCHAR(50) NULL,
                PRIMARY KEY (department_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS admin_department_assignments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                department_id VARCHAR(100) NOT NULL,
                user_id VARCHAR(100) NOT NULL,
                title VARCHAR(100) NULL,
                is_primary TINYINT(1) NOT NULL DEFAULT 0,
                assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_admin_department (department_id, user_id)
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

        $this->ensureColumn('classes', 'homeroom_teacher_id', "homeroom_teacher_id VARCHAR(100) NULL AFTER enroll_year");
        $this->ensureColumn('teachers', 'department_id', "department_id VARCHAR(100) NULL AFTER faculty_id");
        $this->ensureColumn('teachers', 'is_department_head', "is_department_head TINYINT(1) NOT NULL DEFAULT 0 AFTER degree");
        $this->ensureColumn('course_offerings', 'exam_mode', "exam_mode ENUM('standard','computer_exam') NOT NULL DEFAULT 'standard' AFTER term_id");
        $this->ensureColumn('grade_correction_requests', 'department_id', "department_id VARCHAR(100) NULL AFTER student_id");
        $this->ensureColumn('grade_correction_requests', 'department_reviewed_by', "department_reviewed_by VARCHAR(100) NULL AFTER requested_at");
        $this->ensureColumn('grade_correction_requests', 'department_reviewed_at', "department_reviewed_at DATETIME NULL AFTER department_reviewed_by");
        $this->ensureColumn('grade_correction_requests', 'department_note', "department_note VARCHAR(255) NULL AFTER department_reviewed_at");
        $this->ensureColumn('grade_correction_requests', 'admin_department_id', "admin_department_id VARCHAR(100) NULL AFTER department_note");
        $this->ensureColumn('grade_correction_requests', 'approved_by_department', "approved_by_department TINYINT(1) NOT NULL DEFAULT 0 AFTER admin_department_id");
        $this->ensureColumn('grades', 'imported_midterm_score', "imported_midterm_score DECIMAL(4,1) NULL AFTER midterm_score");
        $this->ensureColumn('grades', 'imported_final_score', "imported_final_score DECIMAL(4,1) NULL AFTER final_score");
        $this->ensureColumn('grades', 'import_status', "import_status ENUM('none','pending_head','approved_head','rejected_head') NOT NULL DEFAULT 'none' AFTER imported_final_score");
        $this->ensureColumn('grades', 'import_source', "import_source VARCHAR(100) NULL AFTER import_status");
        $this->ensureColumn('grades', 'import_ref', "import_ref VARCHAR(100) NULL AFTER import_source");
        $this->ensureColumn('grades', 'imported_at', "imported_at DATETIME NULL AFTER import_ref");
        $this->ensureColumn('grades', 'imported_by', "imported_by VARCHAR(100) NULL AFTER imported_at");
        $this->ensureColumn('grades', 'import_approved_by', "import_approved_by VARCHAR(100) NULL AFTER imported_by");
        $this->ensureColumn('grades', 'import_approved_at', "import_approved_at DATETIME NULL AFTER import_approved_by");
        $this->ensureColumn('grades', 'import_note', "import_note VARCHAR(255) NULL AFTER import_approved_at");
        $this->ensureColumn('grade_change_logs', 'request_type', "request_type ENUM('correction','review','manual') NULL AFTER request_id");
        mysqli_query($this->con, "ALTER TABLE grade_correction_requests MODIFY COLUMN status ENUM('pending','approved','rejected','department_pending','admin_pending','rejected_department','rejected_admin') NOT NULL DEFAULT 'pending'");
        mysqli_query($this->con, "UPDATE grade_correction_requests SET status = 'department_pending' WHERE status = 'pending'");
        mysqli_query($this->con, "UPDATE grade_correction_requests SET status = 'rejected_admin' WHERE status = 'rejected'");
        mysqli_query($this->con, "UPDATE grade_correction_requests SET status = 'admin_pending' WHERE status NOT IN ('department_pending','admin_pending','approved','rejected_department','rejected_admin')");
        mysqli_query($this->con, "ALTER TABLE grade_correction_requests MODIFY COLUMN status ENUM('department_pending','admin_pending','approved','rejected_department','rejected_admin') NOT NULL DEFAULT 'department_pending'");
        mysqli_query($this->con, "UPDATE teachers t
            SET t.department_id = COALESCE(t.department_id,
                CASE
                    WHEN t.faculty_id = 'F002' THEN 'BM_NN'
                    WHEN t.faculty_id = 'F003' THEN 'BM_KT'
                    WHEN t.faculty_id = 'F004' THEN 'BM_DTVT'
                    ELSE 'BM_CNTT'
                END
            )");
        mysqli_query($this->con, "INSERT IGNORE INTO teacher_department_assignments (teacher_id, department_id, is_department_head, assigned_at)
            SELECT user_id, department_id, COALESCE(is_department_head, 0), NOW()
            FROM teachers
            WHERE department_id IS NOT NULL");
        mysqli_query($this->con, "INSERT INTO teacher_department_assignments (teacher_id, department_id, is_department_head, assigned_at) VALUES
            ('GV001', 'BM_CNTT', 1, NOW()),
            ('GV001', 'BM_ATTT', 1, NOW())
            ON DUPLICATE KEY UPDATE is_department_head = VALUES(is_department_head)");
        $this->seedOrganizationData();
        $this->backfillCorrectionRequestDepartments();
        $this->dropForeignKeyIfExists('grade_edit_permissions', 'fk_grade_edit_permissions_request');

        self::$workflowSchemaReady = true;
    }

    private function normalizeScore($value)
    {
        if ($value === '' || $value === null) {
            return null;
        }
        $score = round((float) $value, 1);
        if ($score < 0) {
            $score = 0.0;
        }
        if ($score > 10) {
            $score = 10.0;
        }
        return $score;
    }

    private function computeGradePayload($attendance_score, $midterm_score, $final_score, $classId = '')
    {
        $policy = $this->getLegacyFormulaPolicy($classId);
        $attendance = $this->normalizeScore($attendance_score);
        $midterm = $this->normalizeScore($midterm_score);
        $final = $this->normalizeScore($final_score);

        $payload = [
            'attendance_score' => $attendance,
            'midterm_score' => $midterm,
            'final_score' => $final,
            'total10' => null,
            'total4' => null,
            'letter_grade' => null,
            'pass_status' => null
        ];

        if ($final === null || $attendance === null || $midterm === null) {
            return $payload;
        }

        $total10 = round(
            $attendance * $policy['attendance_weight'] +
            $midterm * $policy['midterm_weight'] +
            $final * $policy['final_weight'],
            2
        );
        $total4 = 0.0;
        $letter = 'F';

        if ($total10 >= 8.5) {
            $total4 = 4.0;
            $letter = 'A';
        } elseif ($total10 >= 7.0) {
            $total4 = 3.0;
            $letter = 'B';
        } elseif ($total10 >= 5.5) {
            $total4 = 2.0;
            $letter = 'C';
        } elseif ($total10 >= 4.0) {
            $total4 = 1.0;
            $letter = 'D';
        }

        $payload['total10'] = $total10;
        $payload['total4'] = $total4;
        $payload['letter_grade'] = $letter;
        $payload['pass_status'] = ($total10 >= 4.0) ? 1 : 0;

        return $payload;
    }

    private function getOfferingInfo($offeringId)
    {
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $rs = mysqli_query($this->con, "SELECT offering_id, course_id, class_id, user_id, term_id, exam_mode FROM course_offerings WHERE offering_id = '$offeringId' LIMIT 1");
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function getAssessmentModeByOffering($offeringId)
    {
        $offering = $this->getOfferingInfo($offeringId);
        return $offering['exam_mode'] ?? 'standard';
    }

    public function getCourseIdByOffering($offeringId)
    {
        $offering = $this->getOfferingInfo($offeringId);
        return $offering['course_id'] ?? '';
    }

    public function teacherOwnsOffering($teacherId, $offeringId)
    {
        $offering = $this->getOfferingInfo($offeringId);
        return $offering && (string) ($offering['user_id'] ?? '') === (string) $teacherId;
    }

    public function canAccessOfferingForGradeEntry($teacherId, $offeringId)
    {
        $offering = $this->getOfferingInfo($offeringId);
        if (!$offering) {
            return false;
        }

        if ((string) ($offering['user_id'] ?? '') === (string) $teacherId) {
            return true;
        }

        return $this->isDepartmentHeadForOffering($teacherId, $offeringId);
    }

    private function toSqlNumber($value)
    {
        return ($value === null) ? 'NULL' : (string) (0 + $value);
    }

    private function toSqlString($value)
    {
        return ($value === null || $value === '') ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $value) . "'";
    }

    private function getCurrentGrade($offering_id, $user_id)
    {
        $offering_id = mysqli_real_escape_string($this->con, $offering_id);
        $user_id = mysqli_real_escape_string($this->con, $user_id);
        $sql = "SELECT * FROM grades WHERE offering_id = '$offering_id' AND user_id = '$user_id' LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    private function getActivePermissionRequestId($teacherId, $offeringId, $studentId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $studentId = mysqli_real_escape_string($this->con, $studentId);
        $sql = "SELECT request_id
                FROM grade_edit_permissions
                WHERE teacher_id = '$teacherId'
                  AND offering_id = '$offeringId'
                  AND student_id = '$studentId'
                  AND status = 'approved'
                  AND (expires_at IS NULL OR expires_at >= NOW())
                ORDER BY id DESC
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            $row = mysqli_fetch_assoc($rs);
            return (int) $row['request_id'];
        }
        return null;
    }

    private function getLatestApprovedCorrectionRequestId($teacherId, $offeringId, $studentId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $studentId = mysqli_real_escape_string($this->con, $studentId);

        $sql = "SELECT id
                FROM grade_correction_requests
                WHERE teacher_id = '$teacherId'
                  AND offering_id = '$offeringId'
                  AND student_id = '$studentId'
                  AND status = 'approved'
                ORDER BY COALESCE(reviewed_at, requested_at) DESC, id DESC
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            $row = mysqli_fetch_assoc($rs);
            return (int)($row['id'] ?? 0);
        }

        return null;
    }

    private function logWorkflowApproval($workflowType, $entityKey, $actionCode, $actorUserId, $actorRole, $departmentId = null, $note = null)
    {
        $this->ensureWorkflowSchema();
        $workflowType = mysqli_real_escape_string($this->con, $workflowType);
        $entityKey = mysqli_real_escape_string($this->con, $entityKey);
        $actionCode = mysqli_real_escape_string($this->con, $actionCode);
        $actorUserIdSql = $this->toSqlString($actorUserId);
        $actorRoleSql = $this->toSqlString($actorRole);
        $departmentIdSql = $this->toSqlString($departmentId);
        $noteSql = $this->toSqlString($note);

        $sql = "INSERT INTO workflow_approval_history (workflow_type, entity_key, action_code, actor_user_id, actor_role, department_id, note, created_at)
                VALUES ('$workflowType', '$entityKey', '$actionCode', $actorUserIdSql, $actorRoleSql, $departmentIdSql, $noteSql, NOW())";
        return mysqli_query($this->con, $sql);
    }

    private function logGradeChange($offering_id, $user_id, $oldGrade, $newGrade, $changedBy, $note, $actionType = 'update')
    {
        $this->ensureWorkflowSchema();
        $offeringEscaped = mysqli_real_escape_string($this->con, $offering_id);
        $userEscaped = mysqli_real_escape_string($this->con, $user_id);
        $changedByEscaped = mysqli_real_escape_string($this->con, (string) $changedBy);
        $noteSql = $this->toSqlString($note);
        $requestId = $this->getActivePermissionRequestId((string) $changedBy, $offering_id, $user_id);
        if ($requestId === null) {
            $requestId = $this->getLatestApprovedCorrectionRequestId((string)$changedBy, $offering_id, $user_id);
        }
        $requestSql = ($requestId === null) ? 'NULL' : (string) $requestId;

        $sql = "INSERT INTO grade_change_logs (
                    offering_id, user_id, request_id, request_type, action_type,
                    old_attendance_score, new_attendance_score,
                    old_midterm_score, new_midterm_score,
                    old_final_score, new_final_score,
                    old_total10, new_total10,
                    old_total4, new_total4,
                    changed_by, note, changed_at
                ) VALUES (
                    '$offeringEscaped', '$userEscaped', $requestSql, " . ($requestId === null ? "'manual'" : "'correction'") . ", '" . mysqli_real_escape_string($this->con, $actionType) . "',
                    " . $this->toSqlNumber($oldGrade['attendance_score'] ?? null) . ", " . $this->toSqlNumber($newGrade['attendance_score'] ?? null) . ",
                    " . $this->toSqlNumber($oldGrade['midterm_score'] ?? null) . ", " . $this->toSqlNumber($newGrade['midterm_score'] ?? null) . ",
                    " . $this->toSqlNumber($oldGrade['final_score'] ?? null) . ", " . $this->toSqlNumber($newGrade['final_score'] ?? null) . ",
                    " . $this->toSqlNumber($oldGrade['total10'] ?? null) . ", " . $this->toSqlNumber($newGrade['total10'] ?? null) . ",
                    " . $this->toSqlNumber($oldGrade['total4'] ?? null) . ", " . $this->toSqlNumber($newGrade['total4'] ?? null) . ",
                    '$changedByEscaped', $noteSql, NOW()
                )";

        return mysqli_query($this->con, $sql);
    }

    public function getAcademicTerms()
    {
        $this->ensureWorkflowSchema();
        $sql = "SELECT * FROM academic_terms ORDER BY year DESC";
        return mysqli_query($this->con, $sql);
    }
    public function getCurrentAcademicTerms()
    {
        $sql = "SELECT * FROM academic_terms a where CURDATE() BETWEEN a.start_date AND a.end_date ORDER BY year DESC";
        return mysqli_query($this->con, $sql);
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

    public function isOfferingInTerm($offeringId, $termId)
    {
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $sql = "SELECT offering_id
                FROM course_offerings
                WHERE offering_id = '$offeringId'
                  AND term_id = '$termId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function hasExistingGradeRecord($offeringId, $studentId)
    {
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $studentId = mysqli_real_escape_string($this->con, $studentId);
        $sql = "SELECT grade_id
                FROM grades
                WHERE offering_id = '$offeringId'
                  AND user_id = '$studentId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function getCoursesByTeacher($teacherId, $term_id, $ownedOnly = false)
    {
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $term_id = mysqli_real_escape_string($this->con, $term_id);
        $accessCondition = $ownedOnly
            ? "co.user_id = '$teacherId'"
            : $this->getGradeEntryAccessCondition($teacherId, 'co');
        $sql = "SELECT DISTINCT c.course_id, c.course_name
                FROM course_offerings co
                JOIN courses c ON co.course_id = c.course_id
                WHERE $accessCondition
                  AND ('$term_id' = '' OR co.term_id = '$term_id')
                ORDER BY c.course_id";
        return mysqli_query($this->con, $sql);
    }
    public function getClassByTeacher($teacherId, $term_id, $course_id, $ownedOnly = false)
    {
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $term_id = mysqli_real_escape_string($this->con, $term_id);
        $course_id = mysqli_real_escape_string($this->con, $course_id);
        $accessCondition = $ownedOnly
            ? "co.user_id = '$teacherId'"
            : $this->getGradeEntryAccessCondition($teacherId, 'co');
        $sql = "SELECT DISTINCT s.class_id, s.class_name, s.faculty_id, s.id_nganh, s.enroll_year
                FROM classes s
                JOIN course_offerings co ON co.class_id = s.class_id
                WHERE $accessCondition
                  AND ('$term_id' = '' OR co.term_id = '$term_id')
                  AND ('$course_id' = '' OR co.course_id = '$course_id')
                ORDER BY s.class_id";
        return mysqli_query($this->con, $sql);
    }

    public function getStudents($term_id, $course_id, $class_id, $teacherId, $ownedOnly = false)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $accessCondition = $ownedOnly
            ? "co.user_id = '$teacherId'"
            : $this->getGradeEntryAccessCondition($teacherId, 'co');
        $sql = "
        SELECT DISTINCT
            s.user_id,
            up.name,
            g.attendance_score,
            g.midterm_score,
            g.imported_midterm_score,
            g.final_score,
            g.imported_final_score,
            g.total10,
            g.total4,
            g.letter_grade,
            g.pass_status,
            g.import_status,
            g.import_source,
            g.import_ref,
            g.imported_at,
            g.imported_by,
            g.import_approved_by,
            g.import_approved_at,
            g.import_note,
            co.offering_id,
            co.course_id,
            co.class_id AS offering_class_id,
            co.user_id AS teacher_id,
            co.exam_mode,
            COALESCE(wf.status, 'draft') AS workflow_status,
            cr.status AS correction_status,
            CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM grade_correction_requests done_req
                    JOIN grade_change_logs done_log ON done_log.request_id = done_req.id
                    WHERE done_req.offering_id = co.offering_id
                      AND done_req.teacher_id = '$teacherId'
                      AND done_req.student_id = s.user_id
                ) THEN 1
                ELSE 0
            END AS correction_consumed
        FROM course_offerings co
        JOIN (
            SELECT DISTINCT offering_id, user_id
            FROM enrollments
        ) e ON co.offering_id = e.offering_id
        JOIN students s ON e.user_id = s.user_id
        JOIN users u ON u.user_id = s.user_id
        JOIN roles r ON u.role_id = r.role_id
        JOIN userprofiles up ON s.user_id = up.user_id
        LEFT JOIN grades g 
            ON g.user_id = s.user_id
            AND g.offering_id = co.offering_id 
        LEFT JOIN grade_entry_workflows wf ON wf.offering_id = co.offering_id
        LEFT JOIN grade_correction_requests cr
            ON cr.offering_id = co.offering_id
            AND cr.student_id = s.user_id
            AND cr.teacher_id = '$teacherId'
            AND cr.status IN ('department_pending', 'admin_pending')
        WHERE co.term_id like '%$term_id%'
          AND co.course_id like '%$course_id%'
          AND co.class_id like '%$class_id%'
          AND $accessCondition
          AND r.role_name = 'Sinh viên'
    ";

        return mysqli_query($this->con, $sql);
    }

    public function getComputerExamApprovalRows($teacherId, $termId = '', $courseId = '', $classId = '', $status = 'pending_head')
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $courseId = mysqli_real_escape_string($this->con, $courseId);
        $classId = mysqli_real_escape_string($this->con, $classId);
        $status = mysqli_real_escape_string($this->con, $status);
        $statusCondition = $status === 'all'
            ? "g.import_status IN ('pending_head', 'approved_head', 'rejected_head')"
            : "g.import_status = '$status'";

        $sql = "
            SELECT
                co.offering_id,
                co.course_id,
                c.course_name,
                co.class_id,
                cl.class_name,
                co.user_id AS teacher_id,
                teacher_profile.name AS teacher_name,
                co.term_id,
                at.year AS academic_year,
                at.term AS term_label,
                d.department_id,
                d.department_name,
                s.user_id AS student_id,
                up.name AS student_name,
                g.attendance_score,
                g.midterm_score,
                g.final_score,
                g.imported_midterm_score,
                g.imported_final_score,
                g.import_status,
                g.import_source,
                g.import_ref,
                g.imported_at,
                g.imported_by,
                g.import_note,
                g.import_approved_by,
                g.import_approved_at,
                g.total10,
                g.total4,
                g.letter_grade,
                g.pass_status
            FROM course_offerings co
            JOIN course_department_assignments cda ON cda.course_id = co.course_id
            JOIN teacher_department_assignments tda
              ON tda.department_id = cda.department_id
             AND tda.teacher_id = '$teacherId'
             AND tda.is_department_head = 1
            JOIN academic_departments d ON d.department_id = cda.department_id
            JOIN courses c ON c.course_id = co.course_id
            JOIN classes cl ON cl.class_id = co.class_id
            JOIN enrollments e ON e.offering_id = co.offering_id
            JOIN students s ON s.user_id = e.user_id
            JOIN userprofiles up ON up.user_id = s.user_id
            JOIN grades g ON g.offering_id = co.offering_id AND g.user_id = s.user_id
            LEFT JOIN academic_terms at ON at.term_id = co.term_id
            LEFT JOIN userprofiles teacher_profile ON teacher_profile.user_id = co.user_id
            WHERE co.exam_mode = 'computer_exam'
              AND $statusCondition
              AND ('$termId' = '' OR co.term_id = '$termId')
              AND ('$courseId' = '' OR co.course_id = '$courseId')
              AND ('$classId' = '' OR co.class_id = '$classId')
            ORDER BY co.term_id DESC, co.course_id ASC, co.class_id ASC, up.name ASC
        ";

        return mysqli_query($this->con, $sql);
    }

    public function getComputerExamApprovalFilters($teacherId, $termId = '', $courseId = '')
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $courseId = mysqli_real_escape_string($this->con, $courseId);
        $headCondition = "EXISTS (
            SELECT 1
            FROM course_department_assignments cda
            JOIN teacher_department_assignments tda
              ON tda.department_id = cda.department_id
             AND tda.teacher_id = '$teacherId'
             AND tda.is_department_head = 1
            WHERE cda.course_id = co.course_id
        )";

        $terms = mysqli_query($this->con, "
            SELECT DISTINCT at.*
            FROM course_offerings co
            JOIN academic_terms at ON at.term_id = co.term_id
            JOIN grades g ON g.offering_id = co.offering_id
            WHERE co.exam_mode = 'computer_exam'
              AND g.import_status IN ('pending_head', 'approved_head', 'rejected_head')
              AND $headCondition
            ORDER BY at.start_date DESC, at.term_id DESC
        ");

        $courses = mysqli_query($this->con, "
            SELECT DISTINCT c.course_id, c.course_name
            FROM course_offerings co
            JOIN courses c ON c.course_id = co.course_id
            JOIN grades g ON g.offering_id = co.offering_id
            WHERE co.exam_mode = 'computer_exam'
              AND g.import_status IN ('pending_head', 'approved_head', 'rejected_head')
              AND ('$termId' = '' OR co.term_id = '$termId')
              AND $headCondition
            ORDER BY c.course_id
        ");

        $classes = mysqli_query($this->con, "
            SELECT DISTINCT cl.class_id, cl.class_name
            FROM course_offerings co
            JOIN classes cl ON cl.class_id = co.class_id
            JOIN grades g ON g.offering_id = co.offering_id
            WHERE co.exam_mode = 'computer_exam'
              AND g.import_status IN ('pending_head', 'approved_head', 'rejected_head')
              AND ('$termId' = '' OR co.term_id = '$termId')
              AND ('$courseId' = '' OR co.course_id = '$courseId')
              AND $headCondition
            ORDER BY cl.class_id
        ");

        return [
            'terms' => $terms,
            'courses' => $courses,
            'classes' => $classes
        ];
    }

    public function getDepartmentFinalEntryOfferings($teacherId, $termId = '', $courseId = '', $classId = '', $ownedTeacherId = '')
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $courseId = mysqli_real_escape_string($this->con, $courseId);
        $classId = mysqli_real_escape_string($this->con, $classId);
        $ownedTeacherId = mysqli_real_escape_string($this->con, $ownedTeacherId);

        $sql = "
            SELECT
                co.offering_id,
                co.term_id,
                at.year AS academic_year,
                at.term AS term_label,
                co.course_id,
                c.course_name,
                co.class_id,
                cl.class_name,
                co.user_id AS teacher_id,
                teacher_profile.name AS teacher_name,
                COALESCE(wf.status, 'draft') AS workflow_status,
                COUNT(DISTINCT e.user_id) AS student_count
            FROM course_offerings co
            JOIN course_department_assignments cda ON cda.course_id = co.course_id
            JOIN teacher_department_assignments tda
              ON tda.department_id = cda.department_id
             AND tda.teacher_id = '$teacherId'
             AND tda.is_department_head = 1
            JOIN courses c ON c.course_id = co.course_id
            JOIN classes cl ON cl.class_id = co.class_id
            LEFT JOIN userprofiles teacher_profile ON teacher_profile.user_id = co.user_id
            LEFT JOIN academic_terms at ON at.term_id = co.term_id
            LEFT JOIN grade_entry_workflows wf ON wf.offering_id = co.offering_id
            LEFT JOIN enrollments e ON e.offering_id = co.offering_id
            WHERE co.exam_mode = 'standard'
              AND co.user_id <> '$teacherId'
              AND ('$termId' = '' OR co.term_id = '$termId')
              AND ('$courseId' = '' OR co.course_id = '$courseId')
              AND ('$classId' = '' OR co.class_id = '$classId')
              AND ('$ownedTeacherId' = '' OR co.user_id = '$ownedTeacherId')
            GROUP BY
                co.offering_id,
                co.term_id,
                at.year,
                at.term,
                co.course_id,
                c.course_name,
                co.class_id,
                cl.class_name,
                co.user_id,
                teacher_profile.name,
                wf.status
            ORDER BY co.term_id DESC, co.course_id ASC, co.class_id ASC
        ";

        return mysqli_query($this->con, $sql);
    }

    public function getDepartmentFinalEntryFilters($teacherId, $termId = '', $courseId = '', $ownedTeacherId = '')
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $courseId = mysqli_real_escape_string($this->con, $courseId);
        $ownedTeacherId = mysqli_real_escape_string($this->con, $ownedTeacherId);

        $baseWhere = "
            co.exam_mode = 'standard'
            AND co.user_id <> '$teacherId'
            AND EXISTS (
                SELECT 1
                FROM course_department_assignments cda
                JOIN teacher_department_assignments tda
                  ON tda.department_id = cda.department_id
                 AND tda.teacher_id = '$teacherId'
                 AND tda.is_department_head = 1
                WHERE cda.course_id = co.course_id
            )
        ";

        $terms = mysqli_query($this->con, "
            SELECT DISTINCT at.*
            FROM course_offerings co
            JOIN academic_terms at ON at.term_id = co.term_id
            WHERE $baseWhere
            ORDER BY at.start_date DESC, at.term_id DESC
        ");

        $courses = mysqli_query($this->con, "
            SELECT DISTINCT c.course_id, c.course_name
            FROM course_offerings co
            JOIN courses c ON c.course_id = co.course_id
            WHERE $baseWhere
              AND ('$termId' = '' OR co.term_id = '$termId')
              AND ('$ownedTeacherId' = '' OR co.user_id = '$ownedTeacherId')
            ORDER BY c.course_id
        ");

        $classes = mysqli_query($this->con, "
            SELECT DISTINCT cl.class_id, cl.class_name
            FROM course_offerings co
            JOIN classes cl ON cl.class_id = co.class_id
            WHERE $baseWhere
              AND ('$termId' = '' OR co.term_id = '$termId')
              AND ('$courseId' = '' OR co.course_id = '$courseId')
              AND ('$ownedTeacherId' = '' OR co.user_id = '$ownedTeacherId')
            ORDER BY cl.class_id
        ");

        $teachers = mysqli_query($this->con, "
            SELECT DISTINCT co.user_id AS teacher_id, up.name AS teacher_name
            FROM course_offerings co
            LEFT JOIN userprofiles up ON up.user_id = co.user_id
            WHERE $baseWhere
              AND ('$termId' = '' OR co.term_id = '$termId')
              AND ('$courseId' = '' OR co.course_id = '$courseId')
            ORDER BY up.name ASC, co.user_id ASC
        ");

        return [
            'terms' => $terms,
            'courses' => $courses,
            'classes' => $classes,
            'teachers' => $teachers
        ];
    }
    function getOfferingId($termId, $courseId, $classId)
    {
        $sql = "
        SELECT offering_id
        FROM course_offerings
        WHERE term_id = ?
          AND course_id = ?
          AND class_id = ?
        LIMIT 1
    ";

        $stmt = $this->con->prepare($sql);
        $stmt->bind_param("sss", $termId, $courseId, $classId);
        $stmt->execute();
        $rs = $stmt->get_result();

        if ($rs->num_rows > 0) {
            return $rs->fetch_assoc()['offering_id'];
        }
        return null;
    }

    public function getActiveGlobalWindow()
    {
        $this->ensureWorkflowSchema();
        $sql = "SELECT * FROM grade_entry_windows WHERE is_open = 1 ORDER BY id DESC LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function isWithinGlobalWindow()
    {
        $window = $this->getActiveGlobalWindow();
        if (!$window) {
            return false;
        }
        if (empty($window['deadline_at'])) {
            return true;
        }
        return strtotime($window['deadline_at']) >= time();
    }

    public function hasApprovedPermission($teacherId, $offeringId, $studentId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $studentId = mysqli_real_escape_string($this->con, $studentId);
        $sql = "SELECT id FROM grade_edit_permissions
            WHERE teacher_id = '$teacherId'
              AND offering_id = '$offeringId'
              AND student_id = '$studentId'
              AND status = 'approved'
              AND (expires_at IS NULL OR expires_at >= NOW())
            ORDER BY id DESC
            LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function canTeacherEdit($teacherId, $offeringId, $studentId)
    {
        if ($this->hasApprovedPermission($teacherId, $offeringId, $studentId)) {
            return true;
        }

        $currentTermId = $this->getCurrentActiveTermId();
        if (!$this->isWithinGlobalWindow() || $currentTermId === null || !$this->isOfferingInTerm($offeringId, $currentTermId)) {
            return false;
        }

        $workflow = $this->getWorkflowByOffering($offeringId);
        $workflowStatus = $workflow['status'] ?? 'draft';
        return in_array($workflowStatus, ['draft', 'reopened', 'pending'], true);
    }

    public function getGradePermissions($teacherId, $offeringId, $studentId)
    {
        $examMode = $this->getAssessmentModeByOffering($offeringId);
        $ownsOffering = $this->teacherOwnsOffering($teacherId, $offeringId);
        $isDepartmentHead = $this->isDepartmentHeadForOffering($teacherId, $offeringId);
        $withinWindow = $this->canTeacherEdit($teacherId, $offeringId, $studentId);

        $canEditAttendance = false;
        $canEditMidterm = false;
        $canEditFinal = false;
        $canImportGrades = false;
        $canApproveImportedScores = false;

        if ($withinWindow && $ownsOffering) {
            $canEditAttendance = true;
            $canEditMidterm = ($examMode === 'standard');
            $canImportGrades = ($examMode === 'standard');
        }

        if ($withinWindow && $isDepartmentHead) {
            if ($examMode === 'standard') {
                $canEditFinal = true;
                $canImportGrades = true;
            } else {
                $canApproveImportedScores = true;
                $canImportGrades = true;
            }
        }

        return [
            'exam_mode' => $examMode,
            'owns_offering' => $ownsOffering ? 1 : 0,
            'is_department_head' => $isDepartmentHead ? 1 : 0,
            'within_edit_window' => $withinWindow ? 1 : 0,
            'can_edit_attendance' => $canEditAttendance ? 1 : 0,
            'can_edit_midterm' => $canEditMidterm ? 1 : 0,
            'can_edit_final' => $canEditFinal ? 1 : 0,
            'can_import_grades' => $canImportGrades ? 1 : 0,
            'can_approve_imported_scores' => $canApproveImportedScores ? 1 : 0
        ];
    }

    public function createCorrectionRequest($offeringId, $teacherId, $studentId, $reason)
    {
        $this->ensureWorkflowSchema();
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $studentId = mysqli_real_escape_string($this->con, $studentId);
        $reason = mysqli_real_escape_string($this->con, $reason);
        $offering = $this->getOfferingInfo($offeringId);
        $departmentId = null;
        if ($offering) {
            $context = $this->getDepartmentContextForCourse($teacherId, $offering['course_id'] ?? '');
            $departmentId = $context['department_id'] ?? null;
        }
        $departmentSql = $this->toSqlString($departmentId);

    $sql = "INSERT INTO grade_correction_requests
            (offering_id, teacher_id, student_id, department_id, reason, status, requested_at)
            VALUES
            ('$offeringId', '$teacherId', '$studentId', $departmentSql, '$reason', 'department_pending', NOW())";
        $ok = mysqli_query($this->con, $sql);
        if (!$ok) {
            return false;
        }

        $requestId = (int)mysqli_insert_id($this->con);
        $this->logWorkflowApproval('grade_correction', (string)$requestId, 'submit_department', $teacherId, 'teacher', $departmentId, $reason);

        return $this->getCorrectionRequestById($requestId);
    }

    public function createBatchCorrectionRequests($offeringId, $teacherId, $reason)
    {
        $this->ensureWorkflowSchema();
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);

        $sql = "SELECT DISTINCT e.user_id AS student_id
                FROM enrollments e
                JOIN grades g
                  ON g.offering_id = e.offering_id
                 AND g.user_id = e.user_id
                WHERE e.offering_id = '$offeringId'
                ORDER BY e.user_id ASC";
        $rs = mysqli_query($this->con, $sql);
        if (!$rs) {
            return false;
        }

        $created = 0;
        $skipped = 0;
        $createdRequestIds = [];
        while ($row = mysqli_fetch_assoc($rs)) {
            $studentId = trim((string)($row['student_id'] ?? ''));
            if ($studentId === '') {
                $skipped++;
                continue;
            }
            if (
                $this->hasPendingCorrectionRequest($offeringId, $teacherId, $studentId) ||
                $this->hasApprovedPermission($teacherId, $offeringId, $studentId) ||
                $this->hasConsumedCorrectionRequest($offeringId, $teacherId, $studentId)
            ) {
                $skipped++;
                continue;
            }
            $request = $this->createCorrectionRequest($offeringId, $teacherId, $studentId, $reason);
            if ($request) {
                $created++;
                if (!empty($request['id'])) {
                    $createdRequestIds[] = (int)$request['id'];
                }
            } else {
                $skipped++;
            }
        }

        return [
            'created_count' => $created,
            'skipped_count' => $skipped,
            'request_ids' => $createdRequestIds
        ];
    }

    public function hasPendingCorrectionRequest($offeringId, $teacherId, $studentId)
    {
        $this->ensureWorkflowSchema();
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $studentId = mysqli_real_escape_string($this->con, $studentId);

        $sql = "SELECT id FROM grade_correction_requests
            WHERE offering_id = '$offeringId'
              AND teacher_id = '$teacherId'
              AND student_id = '$studentId'
              AND status IN ('department_pending', 'admin_pending')
            LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function hasConsumedCorrectionRequest($offeringId, $teacherId, $studentId)
    {
        $this->ensureWorkflowSchema();
        $offeringId = mysqli_real_escape_string($this->con, $offeringId);
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $studentId = mysqli_real_escape_string($this->con, $studentId);

        $sql = "SELECT done_req.id
                FROM grade_correction_requests done_req
                JOIN grade_change_logs done_log ON done_log.request_id = done_req.id
                WHERE done_req.offering_id = '$offeringId'
                  AND done_req.teacher_id = '$teacherId'
                  AND done_req.student_id = '$studentId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function approveCorrectionByDepartment($requestId, $teacherId, $note = '')
    {
        $this->ensureWorkflowSchema();
        $requestId = (int) $requestId;
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $noteSql = $this->toSqlString($note);
        $rs = mysqli_query($this->con, "SELECT * FROM grade_correction_requests WHERE id = $requestId AND status = 'department_pending' LIMIT 1");
        if (!$rs || mysqli_num_rows($rs) === 0) {
            return false;
        }

        $request = mysqli_fetch_assoc($rs);
        if (!$this->canDepartmentHeadHandleCorrectionRequest($teacherId, $request)) {
            return false;
        }

        $sql = "UPDATE grade_correction_requests
            SET status = 'admin_pending',
                approved_by_department = 1,
                department_reviewed_by = '$teacherId',
                department_reviewed_at = NOW(),
                department_note = $noteSql,
                admin_department_id = 'phong_dao_tao'
            WHERE id = $requestId";
    if (!mysqli_query($this->con, $sql)) {
        return false;
    }

    $this->logWorkflowApproval('grade_correction', (string)$requestId, 'approve_department', $teacherId, 'department_head', $request['department_id'] ?? null, $note);

    return $request;
}

    public function rejectCorrectionByDepartment($requestId, $teacherId, $note = '')
    {
        $this->ensureWorkflowSchema();
        $requestId = (int) $requestId;
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $noteSql = $this->toSqlString($note);
        $rs = mysqli_query($this->con, "SELECT * FROM grade_correction_requests WHERE id = $requestId AND status = 'department_pending' LIMIT 1");
        if (!$rs || mysqli_num_rows($rs) === 0) {
            return false;
        }

        $request = mysqli_fetch_assoc($rs);
        if (!$this->canDepartmentHeadHandleCorrectionRequest($teacherId, $request)) {
            return false;
        }

        $sql = "UPDATE grade_correction_requests
            SET status = 'rejected_department',
                department_reviewed_by = '$teacherId',
                department_reviewed_at = NOW(),
                department_note = $noteSql
            WHERE id = $requestId";
    if (!mysqli_query($this->con, $sql)) {
        return false;
    }

    $this->logWorkflowApproval('grade_correction', (string)$requestId, 'reject_department', $teacherId, 'department_head', $request['department_id'] ?? null, $note);

    return $request;
}

    public function getApprovedPermissionsForSelection($teacherId, $termId, $courseId, $classId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $termId = mysqli_real_escape_string($this->con, $termId);
        $courseId = mysqli_real_escape_string($this->con, $courseId);
        $classId = mysqli_real_escape_string($this->con, $classId);

        $sql = "SELECT p.id, p.student_id, p.offering_id, p.expires_at, u.name AS student_name
            FROM grade_edit_permissions p
            JOIN course_offerings co ON co.offering_id = p.offering_id
            LEFT JOIN userprofiles u ON u.user_id = p.student_id
            WHERE p.teacher_id = '$teacherId'
              AND p.status = 'approved'
              AND (p.expires_at IS NULL OR p.expires_at >= NOW())
              AND co.term_id LIKE '%$termId%'
              AND co.course_id LIKE '%$courseId%'
              AND co.class_id LIKE '%$classId%'
            ORDER BY p.id DESC";

        $rs = mysqli_query($this->con, $sql);
        $data = [];
        if ($rs) {
            while ($row = mysqli_fetch_assoc($rs)) {
                $data[] = $row;
            }
        }
        return $data;
    }

    public function getApprovedRequestsByTeacher($teacherId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);

        $sql = "SELECT p.id,
                   p.student_id,
                   p.offering_id,
                   p.expires_at,
                   p.created_at,
                   u.name AS student_name,
                   co.term_id,
                   co.course_id,
                   co.class_id,
                   c.course_name
            FROM grade_edit_permissions p
            JOIN course_offerings co ON co.offering_id = p.offering_id
            JOIN courses c ON c.course_id = co.course_id
            LEFT JOIN userprofiles u ON u.user_id = p.student_id
            WHERE p.teacher_id = '$teacherId'
              AND p.status = 'approved'
              AND (p.expires_at IS NULL OR p.expires_at >= NOW())
            ORDER BY p.id DESC";

        return mysqli_query($this->con, $sql);
    }

    public function getScorePolicyBySelection($termId, $courseId, $classId)
    {
        $offeringId = $this->getOfferingId($termId, $courseId, $classId);
        if ($offeringId === null) {
            return $this->getLegacyFormulaPolicy($classId);
        }

        $offering = $this->getOfferingInfo($offeringId);
        return $this->getLegacyFormulaPolicy($offering['class_id'] ?? $classId);
    }

    public function getDepartmentContextForCourse($teacherId, $courseId)
    {
        $this->ensureWorkflowSchema();
        $courseContext = $this->getCourseDepartmentContext($courseId);
        if ($courseContext) {
            $assignment = $this->getTeacherDepartmentAssignment($teacherId, $courseContext['department_id']);
            if ($assignment) {
                return $assignment;
            }

            return [
                'department_id' => $courseContext['department_id'],
                'department_name' => $courseContext['department_name'],
                'is_department_head' => 0
            ];
        }

        return $this->getTeacherDepartmentContext($teacherId);
    }

    public function isDepartmentHeadForOffering($teacherId, $offeringId)
    {
        $offering = $this->getOfferingInfo($offeringId);
        if (!$offering) {
            return false;
        }

        $courseContext = $this->getCourseDepartmentContext($offering['course_id'] ?? '');
        if (!$courseContext) {
            return false;
        }

        $assignment = $this->getTeacherDepartmentAssignment($teacherId, $courseContext['department_id']);
        return !empty($assignment) && (int) ($assignment['is_department_head'] ?? 0) === 1;
    }

    private function canDepartmentHeadHandleCorrectionRequest($teacherId, array $request)
    {
        $departmentId = trim((string)($request['department_id'] ?? ''));
        if ($departmentId !== '') {
            $assignment = $this->getTeacherDepartmentAssignment($teacherId, $departmentId);
            return !empty($assignment) && (int)($assignment['is_department_head'] ?? 0) === 1;
        }

        return $this->isDepartmentHeadForOffering($teacherId, $request['offering_id'] ?? '');
    }

    public function getDepartmentPendingCorrections($teacherId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $sql = "SELECT r.*, co.term_id, co.course_id, co.class_id, c.course_name,
                   up.name AS student_name, tp.name AS teacher_name, d.department_name
            FROM grade_correction_requests r
            JOIN course_offerings co ON co.offering_id = r.offering_id
            JOIN courses c ON c.course_id = co.course_id
            LEFT JOIN teacher_department_assignments sender_tda ON sender_tda.teacher_id = r.teacher_id
            JOIN teacher_department_assignments tda
              ON tda.department_id = COALESCE(r.department_id, sender_tda.department_id)
             AND tda.teacher_id = '$teacherId'
             AND tda.is_department_head = 1
            LEFT JOIN userprofiles up ON up.user_id = r.student_id
            LEFT JOIN userprofiles tp ON tp.user_id = r.teacher_id
            LEFT JOIN academic_departments d ON d.department_id = COALESCE(r.department_id, sender_tda.department_id)
            WHERE r.status = 'department_pending'
            ORDER BY r.requested_at DESC";
        return mysqli_query($this->con, $sql);
    }

    public function getCorrectionRequestById($requestId)
    {
        $this->ensureWorkflowSchema();
        $requestId = (int)$requestId;
        $sql = "SELECT r.*, co.term_id, co.course_id, co.class_id, c.course_name,
                   up.name AS student_name, tp.name AS teacher_name, d.department_name
            FROM grade_correction_requests r
            JOIN course_offerings co ON co.offering_id = r.offering_id
            JOIN courses c ON c.course_id = co.course_id
            LEFT JOIN userprofiles up ON up.user_id = r.student_id
            LEFT JOIN userprofiles tp ON tp.user_id = r.teacher_id
            LEFT JOIN academic_departments d ON d.department_id = r.department_id
            WHERE r.id = $requestId
            LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function getDepartmentHeadUsersByDepartment($departmentId)
    {
        $this->ensureWorkflowSchema();
        $departmentId = mysqli_real_escape_string($this->con, $departmentId);
        $sql = "SELECT tda.teacher_id, up.name
                FROM teacher_department_assignments tda
                LEFT JOIN userprofiles up ON up.user_id = tda.teacher_id
                WHERE tda.department_id = '$departmentId'
                  AND tda.is_department_head = 1
                ORDER BY up.name ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getStudentNameById($studentId)
    {
        $studentId = mysqli_real_escape_string($this->con, $studentId);
        $sql = "SELECT name FROM userprofiles WHERE user_id = '$studentId' LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if ($rs && mysqli_num_rows($rs) > 0) {
            $row = mysqli_fetch_assoc($rs);
            return $row['name'];
        }
        return $studentId;
    }

    public function ensureWorkflowExists($offering_id, $user_id = 'system')
    {
        $this->ensureWorkflowSchema();
        $offering_id = mysqli_real_escape_string($this->con, $offering_id);
        $user_id = mysqli_real_escape_string($this->con, $user_id);
        $sql = "INSERT IGNORE INTO grade_entry_workflows (offering_id, status, updated_by, updated_at)
            VALUES ('$offering_id', 'draft', '$user_id', NOW())";
        return mysqli_query($this->con, $sql);
    }

    public function getWorkflowByOffering($offering_id)
    {
        $offering_id = mysqli_real_escape_string($this->con, $offering_id);
        $this->ensureWorkflowExists($offering_id);
        $sql = "SELECT offering_id, status, reopen_note, updated_by, updated_at
            FROM grade_entry_workflows
            WHERE offering_id = '$offering_id'
            LIMIT 1";
        $result = mysqli_query($this->con, $sql);
        return ($result && mysqli_num_rows($result) > 0) ? mysqli_fetch_assoc($result) : null;
    }

    public function getWorkflowBySelection($termId, $courseId, $classId, $teacherId, $ownedOnly = false)
    {
        if ($ownedOnly) {
            $termIdEsc = mysqli_real_escape_string($this->con, $termId);
            $courseIdEsc = mysqli_real_escape_string($this->con, $courseId);
            $classIdEsc = mysqli_real_escape_string($this->con, $classId);
            $teacherIdEsc = mysqli_real_escape_string($this->con, $teacherId);
            $rs = mysqli_query($this->con, "SELECT offering_id
                FROM course_offerings
                WHERE term_id = '$termIdEsc'
                  AND course_id = '$courseIdEsc'
                  AND class_id = '$classIdEsc'
                  AND user_id = '$teacherIdEsc'
                LIMIT 1");
            $row = ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
            $offering_id = $row['offering_id'] ?? null;
        } else {
            $offering_id = $this->getOfferingId($termId, $courseId, $classId);
        }
        if (!$offering_id) {
            return null;
        }
        return $this->getWorkflowByOffering($offering_id);
    }

    public function setWorkflowStatus($offering_id, $newStatus, $changedBy, $note = null)
    {
        $this->ensureWorkflowSchema();
        $offering_id = mysqli_real_escape_string($this->con, $offering_id);
        $newStatus = mysqli_real_escape_string($this->con, $newStatus);
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        $noteSql = ($note === null || $note === '') ? "NULL" : "'" . mysqli_real_escape_string($this->con, $note) . "'";

        $this->ensureWorkflowExists($offering_id, $changedBy);
        $current = $this->getWorkflowByOffering($offering_id);
        $oldStatus = $current['status'] ?? 'draft';
        $oldStatusEscaped = mysqli_real_escape_string($this->con, $oldStatus);

        mysqli_begin_transaction($this->con);
        try {
            $sqlUpdate = "UPDATE grade_entry_workflows
                      SET status = '$newStatus', reopen_note = $noteSql, updated_by = '$changedBy', updated_at = NOW()
                      WHERE offering_id = '$offering_id'";
            mysqli_query($this->con, $sqlUpdate);

            $sqlLog = "INSERT INTO grade_entry_workflow_logs (offering_id, old_status, new_status, changed_by, note, changed_at)
                   VALUES ('$offering_id', '$oldStatusEscaped', '$newStatus', '$changedBy', $noteSql, NOW())";
            mysqli_query($this->con, $sqlLog);

            mysqli_commit($this->con);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }

    private function ensureGradeRow($offeringId, $studentId, $updatedBy = 'system')
    {
        if ($this->gradeExists($offeringId, $studentId)) {
            return true;
        }

        return $this->insertGrade($offeringId, $studentId, null, null, null, $updatedBy, 1, 1, 'Khoi tao dong diem');
    }

    public function importExamScores($offeringId, $studentId, $midtermScore, $finalScore, $sourceSystem, $sourceRef, $importedBy, $note = '')
    {
        $this->ensureWorkflowSchema();
        if (!$this->ensureGradeRow($offeringId, $studentId, $importedBy)) {
            return false;
        }

        $offeringIdEscaped = mysqli_real_escape_string($this->con, $offeringId);
        $studentIdEscaped = mysqli_real_escape_string($this->con, $studentId);
        $importedByEscaped = mysqli_real_escape_string($this->con, (string) $importedBy);
        $sourceSql = $this->toSqlString($sourceSystem);
        $refSql = $this->toSqlString($sourceRef);
        $noteSql = $this->toSqlString($note);
        $midtermSql = $this->toSqlNumber($this->normalizeScore($midtermScore));
        $finalSql = $this->toSqlNumber($this->normalizeScore($finalScore));

        $sql = "UPDATE grades
                SET imported_midterm_score = $midtermSql,
                    imported_final_score = $finalSql,
                    import_status = 'pending_head',
                    import_source = $sourceSql,
                    import_ref = $refSql,
                    imported_at = NOW(),
                    imported_by = '$importedByEscaped',
                    import_approved_by = NULL,
                    import_approved_at = NULL,
                    import_note = $noteSql,
                    update_by = '$importedByEscaped',
                    update_at = NOW()
                WHERE offering_id = '$offeringIdEscaped'
                  AND user_id = '$studentIdEscaped'";

        return mysqli_query($this->con, $sql);
    }

    public function approveImportedExamScores($offeringId, $studentId, $approvedBy, $note = '')
    {
        $this->ensureWorkflowSchema();
        $current = $this->getCurrentGrade($offeringId, $studentId);
        if (!$current || ($current['import_status'] ?? 'none') !== 'pending_head') {
            return false;
        }

        $updated = $this->updateGrade(
            $offeringId,
            $studentId,
            $current['attendance_score'] ?? null,
            $current['imported_midterm_score'] ?? null,
            $current['imported_final_score'] ?? null,
            $approvedBy,
            $note !== '' ? $note : 'Duyet diem tu he thong thi'
        );

        if (!$updated) {
            return false;
        }

        $offeringIdEscaped = mysqli_real_escape_string($this->con, $offeringId);
        $studentIdEscaped = mysqli_real_escape_string($this->con, $studentId);
        $approvedByEscaped = mysqli_real_escape_string($this->con, (string) $approvedBy);
        $noteSql = $this->toSqlString($note);

        return mysqli_query($this->con, "UPDATE grades
                SET import_status = 'approved_head',
                    import_approved_by = '$approvedByEscaped',
                    import_approved_at = NOW(),
                    import_note = $noteSql
                WHERE offering_id = '$offeringIdEscaped'
                  AND user_id = '$studentIdEscaped'");
    }

    public function rejectImportedExamScores($offeringId, $studentId, $approvedBy, $note = '')
    {
        $this->ensureWorkflowSchema();
        $current = $this->getCurrentGrade($offeringId, $studentId);
        if (!$current || ($current['import_status'] ?? 'none') !== 'pending_head') {
            return false;
        }

        $offeringIdEscaped = mysqli_real_escape_string($this->con, $offeringId);
        $studentIdEscaped = mysqli_real_escape_string($this->con, $studentId);
        $approvedByEscaped = mysqli_real_escape_string($this->con, (string) $approvedBy);
        $noteSql = $this->toSqlString($note);

        return mysqli_query($this->con, "UPDATE grades
                SET import_status = 'rejected_head',
                    import_approved_by = '$approvedByEscaped',
                    import_approved_at = NOW(),
                    import_note = $noteSql
                WHERE offering_id = '$offeringIdEscaped'
                  AND user_id = '$studentIdEscaped'");
    }





    public function insertGrade(
        $offering_id,
        $user_id,
        $attendance_score,
        $midterm_score,
        $final_score,
        $update_by,
        $attempt_no = 1,
        $exam_attempt_no = 1,
        $note = ''
    ) {
        $this->ensureWorkflowSchema();
        $offering = $this->getOfferingInfo($offering_id);
        $policy = $this->getLegacyFormulaPolicy($offering['class_id'] ?? '');
        $grade = $this->computeGradePayload($attendance_score, $midterm_score, $final_score, $offering['class_id'] ?? '');
        if ((int) $policy['allows_exam_retake'] !== 1) {
            $exam_attempt_no = 1;
        }
        $attendanceSql = $this->toSqlNumber($grade['attendance_score']);
        $midtermSql = $this->toSqlNumber($grade['midterm_score']);
        $finalSql = $this->toSqlNumber($grade['final_score']);
        $total10Sql = $this->toSqlNumber($grade['total10']);
        $total4Sql = $this->toSqlNumber($grade['total4']);
        $letterSql = $this->toSqlString($grade['letter_grade']);
        $passSql = $this->toSqlNumber($grade['pass_status']);
        $noteSql = $this->toSqlString($note);
        $updateByEscaped = mysqli_real_escape_string($this->con, (string) $update_by);

        $sql = "
        INSERT INTO grades (
            offering_id,
            user_id,
            attempt_no,
            exam_attempt_no,
            attendance_score,
            midterm_score,
            final_score,
            total10,
            total4,
            letter_grade,
            pass_status,
            note,
            update_by,
            update_at
        ) VALUES (
            '$offering_id',
            '$user_id',
            '$attempt_no',
            '$exam_attempt_no',
            $attendanceSql,
            $midtermSql,
            $finalSql,
            $total10Sql,
            $total4Sql,
            $letterSql,
            $passSql,
            $noteSql,
            '$updateByEscaped',
            NOW()
        )
    ";
        $result = mysqli_query($this->con, $sql);
        if ($result) {
            $this->logGradeChange($offering_id, $user_id, [], $grade, $update_by, $note, 'insert');
        }
        return $result;
    }



    public function gradeExists($offering_id, $user_id)
    {
        $sql = "
        SELECT grade_id 
        FROM grades
        WHERE offering_id = '$offering_id'
          AND user_id = '$user_id'
        LIMIT 1
    ";

        $result = mysqli_query($this->con, $sql);
        return mysqli_num_rows($result) > 0;
    }


    public function updateGrade(
        $offering_id,
        $user_id,
        $attendance_score,
        $midterm_score,
        $final_score,
        $updated_by,
        $note
    ) {
        $this->ensureWorkflowSchema();
        $current = $this->getCurrentGrade($offering_id, $user_id);
        $offering = $this->getOfferingInfo($offering_id);
        if ($current) {
            if ($attendance_score === null || $attendance_score === '') {
                $attendance_score = $current['attendance_score'];
            }
            if ($midterm_score === null || $midterm_score === '') {
                $midterm_score = $current['midterm_score'];
            }
            if ($final_score === null || $final_score === '') {
                $final_score = $current['final_score'];
            }
        }
        $grade = $this->computeGradePayload($attendance_score, $midterm_score, $final_score, $offering['class_id'] ?? '');
        $attendanceSql = $this->toSqlNumber($grade['attendance_score']);
        $midtermSql = $this->toSqlNumber($grade['midterm_score']);
        $finalSql = $this->toSqlNumber($grade['final_score']);
        $total10Sql = $this->toSqlNumber($grade['total10']);
        $total4Sql = $this->toSqlNumber($grade['total4']);
        $letterSql = $this->toSqlString($grade['letter_grade']);
        $passSql = $this->toSqlNumber($grade['pass_status']);
        $noteSql = $this->toSqlString($note);
        $updatedByEscaped = mysqli_real_escape_string($this->con, (string) $updated_by);

        $sql = "
        UPDATE grades SET
            attendance_score = $attendanceSql,
            midterm_score    = $midtermSql,
            final_score      = $finalSql,
            total10          = $total10Sql,
            total4           = $total4Sql,
            letter_grade     = $letterSql,
            pass_status      = $passSql,
            note             = $noteSql,
            update_by        = '$updatedByEscaped',
            update_at        = NOW()
        WHERE offering_id = '$offering_id'
          AND user_id = '$user_id'
    ";
        $result = mysqli_query($this->con, $sql);
        if ($result) {
            $this->logGradeChange($offering_id, $user_id, $current ?: [], $grade, $updated_by, $note, 'update');
            $requestId = $this->getActivePermissionRequestId((string)$updated_by, $offering_id, $user_id);
            if ($requestId !== null) {
                mysqli_query($this->con, "UPDATE grade_edit_permissions SET status = 'revoked'
                    WHERE request_id = " . (int)$requestId . "
                      AND offering_id = '" . mysqli_real_escape_string($this->con, $offering_id) . "'
                      AND student_id = '" . mysqli_real_escape_string($this->con, $user_id) . "'");
            }
        }
        return $result;
    }

    public function getPendingRequestsByTeacher($teacherId)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $sql = "SELECT r.*, up.name AS student_name, c.course_name, co.course_id, co.class_id, co.term_id, d.department_name
                FROM grade_correction_requests r
                JOIN course_offerings co ON r.offering_id = co.offering_id
                JOIN courses c ON co.course_id = c.course_id
                JOIN userprofiles up ON r.student_id = up.user_id
                LEFT JOIN academic_departments d ON d.department_id = r.department_id
                WHERE r.teacher_id = '$teacherId' AND r.status IN ('department_pending', 'admin_pending')
                ORDER BY r.requested_at DESC";
        return mysqli_query($this->con, $sql);
    }

    public function getGradeSummary($offering_id, $user_id)
    {
        $row = $this->getCurrentGrade($offering_id, $user_id);
        if (!$row) {
            return null;
        }

        return [
            'attendance_score' => $row['attendance_score'],
            'midterm_score' => $row['midterm_score'],
            'final_score' => $row['final_score'],
            'imported_midterm_score' => $row['imported_midterm_score'] ?? null,
            'imported_final_score' => $row['imported_final_score'] ?? null,
            'import_status' => $row['import_status'] ?? 'none',
            'import_source' => $row['import_source'] ?? null,
            'import_ref' => $row['import_ref'] ?? null,
            'imported_at' => $row['imported_at'] ?? null,
            'imported_by' => $row['imported_by'] ?? null,
            'import_approved_by' => $row['import_approved_by'] ?? null,
            'import_approved_at' => $row['import_approved_at'] ?? null,
            'import_note' => $row['import_note'] ?? null,
            'total10' => $row['total10'],
            'total4' => $row['total4'],
            'letter_grade' => $row['letter_grade'],
            'pass_status' => $row['pass_status']
        ];
    }

    public function getRecentGradeChangeLogs($teacherId = '', $limit = 30)
    {
        $this->ensureWorkflowSchema();
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $limit = max(1, (int) $limit);
        $where = ($teacherId !== '') ? "WHERE co.user_id = '$teacherId'" : '';

        $sql = "SELECT l.*, up.name AS student_name, c.course_id, c.course_name
                FROM grade_change_logs l
                JOIN course_offerings co ON co.offering_id = l.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN userprofiles up ON up.user_id = l.user_id
                $where
                ORDER BY l.changed_at DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }
}
