<?php
class Admin_DepartmentModel extends connectDB {
    private function syncDefaultDepartments() {
        mysqli_query($this->con, "INSERT INTO admin_departments (department_id, department_name, department_code) VALUES
            ('phong_dao_tao', 'Phong Dao tao', 'DT'),
            ('phong_khao_thi', 'Phong Khao thi', 'KT')
            ON DUPLICATE KEY UPDATE
                department_name = VALUES(department_name),
                department_code = VALUES(department_code)");

        mysqli_query($this->con, "DELETE FROM admin_department_assignment_logs
            WHERE department_id NOT IN ('phong_dao_tao', 'phong_khao_thi')");
        mysqli_query($this->con, "DELETE FROM admin_department_assignments
            WHERE department_id NOT IN ('phong_dao_tao', 'phong_khao_thi')");
        mysqli_query($this->con, "DELETE FROM admin_departments
            WHERE department_id NOT IN ('phong_dao_tao', 'phong_khao_thi')");
    }

    private function seedDefaultAssignments() {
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

    private function ensureSchema() {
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

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS admin_department_assignment_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_id VARCHAR(100) NOT NULL,
            user_id VARCHAR(100) NOT NULL,
            action_code ENUM('assign','remove','set_primary') NOT NULL DEFAULT 'assign',
            title VARCHAR(100) NULL,
            changed_by VARCHAR(100) NULL,
            changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            note VARCHAR(255) NULL,
            INDEX idx_admin_department_assignment_logs_department (department_id, changed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->syncDefaultDepartments();
        $this->seedDefaultAssignments();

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
    }

    private function ensureColumn($table, $column, $definition) {
        $table = mysqli_real_escape_string($this->con, $table);
        $column = mysqli_real_escape_string($this->con, $column);
        $rs = mysqli_query($this->con, "SHOW COLUMNS FROM `$table` LIKE '$column'");
        if (!$rs || mysqli_num_rows($rs) === 0) {
            mysqli_query($this->con, "ALTER TABLE `$table` ADD COLUMN $definition");
        }
    }

    private function hasIndex($table, $indexName) {
        $table = mysqli_real_escape_string($this->con, $table);
        $indexName = mysqli_real_escape_string($this->con, $indexName);
        $rs = mysqli_query($this->con, "SHOW INDEX FROM `$table` WHERE Key_name = '$indexName'");
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function getDepartments() {
        $this->ensureSchema();
        return mysqli_query($this->con, "SELECT department_id, department_name, department_code FROM admin_departments ORDER BY department_name ASC");
    }

    public function getAdminUsers() {
        $this->ensureSchema();
        $sql = "SELECT u.user_id, u.email, COALESCE(up.name, u.user_id) AS admin_name
                FROM users u
                LEFT JOIN userprofiles up ON up.user_id = u.user_id
                WHERE u.role_id = 'admin'
                ORDER BY admin_name ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getAssignments() {
        $this->ensureSchema();
        $sql = "SELECT ada.*, ad.department_name, ad.department_code,
                       COALESCE(up.name, u.user_id) AS admin_name, u.email
                FROM admin_department_assignments ada
                JOIN admin_departments ad ON ad.department_id = ada.department_id
                JOIN users u ON u.user_id = ada.user_id
                LEFT JOIN userprofiles up ON up.user_id = ada.user_id
                ORDER BY ad.department_name ASC, ada.is_primary DESC, admin_name ASC";
        return mysqli_query($this->con, $sql);
    }

    public function getAssignmentById($assignmentId) {
        $this->ensureSchema();
        $assignmentId = (int)$assignmentId;
        $sql = "SELECT * FROM admin_department_assignments WHERE id = $assignmentId LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function assignAdminToDepartment($departmentId, $userId, $displayName, $title, $responsibility, $isPrimary, $changedBy) {
        $this->ensureSchema();
        $departmentId = mysqli_real_escape_string($this->con, $departmentId);
        $userId = mysqli_real_escape_string($this->con, $userId);
        $displayNameSql = ($displayName === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $displayName) . "'");
        $titleSql = ($title === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $title) . "'");
        $responsibilitySql = ($responsibility === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $responsibility) . "'");
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        $isPrimary = (int)$isPrimary;

        mysqli_begin_transaction($this->con);
        try {
            if ($isPrimary === 1) {
                mysqli_query($this->con, "UPDATE admin_department_assignments SET is_primary = 0 WHERE department_id = '$departmentId'");
            }

            $sql = "INSERT INTO admin_department_assignments (department_id, user_id, display_name, title, responsibility, is_primary, assigned_at)
                    VALUES ('$departmentId', '$userId', $displayNameSql, $titleSql, $responsibilitySql, $isPrimary, NOW())";
            if (!mysqli_query($this->con, $sql)) {
                throw new Exception('assign failed');
            }

            mysqli_query($this->con, "INSERT INTO admin_department_assignment_logs (department_id, user_id, action_code, title, changed_by, changed_at, note)
                VALUES ('$departmentId', '$userId', 'assign', $titleSql, '$changedBy', NOW(), " . $responsibilitySql . ")");

            mysqli_commit($this->con);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }

    public function updateAssignment($assignmentId, $departmentId, $userId, $displayName, $title, $responsibility, $isPrimary, $changedBy) {
        $this->ensureSchema();
        $assignmentId = (int)$assignmentId;
        $departmentId = mysqli_real_escape_string($this->con, $departmentId);
        $userId = mysqli_real_escape_string($this->con, $userId);
        $displayNameSql = ($displayName === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $displayName) . "'");
        $titleSql = ($title === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $title) . "'");
        $responsibilitySql = ($responsibility === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $responsibility) . "'");
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        $isPrimary = (int)$isPrimary;

        $current = $this->getAssignmentById($assignmentId);
        if (empty($current)) {
            return false;
        }

        mysqli_begin_transaction($this->con);
        try {
            if ($isPrimary === 1) {
                mysqli_query($this->con, "UPDATE admin_department_assignments
                    SET is_primary = 0
                    WHERE department_id = '$departmentId'
                      AND id <> $assignmentId");
            }

            $sql = "UPDATE admin_department_assignments
                    SET department_id = '$departmentId',
                        user_id = '$userId',
                        display_name = $displayNameSql,
                        title = $titleSql,
                        responsibility = $responsibilitySql,
                        is_primary = $isPrimary
                    WHERE id = $assignmentId";
            if (!mysqli_query($this->con, $sql)) {
                throw new Exception('update failed');
            }

            mysqli_query($this->con, "INSERT INTO admin_department_assignment_logs (department_id, user_id, action_code, title, changed_by, changed_at, note)
                VALUES ('$departmentId', '$userId', 'assign', $titleSql, '$changedBy', NOW(), 'Cap nhat thong tin nguoi phu trach')");

            mysqli_commit($this->con);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }

    public function removeAssignment($assignmentId, $changedBy) {
        $this->ensureSchema();
        $assignmentId = (int)$assignmentId;
        $changedBy = mysqli_real_escape_string($this->con, $changedBy);
        $rs = mysqli_query($this->con, "SELECT * FROM admin_department_assignments WHERE id = $assignmentId LIMIT 1");
        if (!$rs || mysqli_num_rows($rs) === 0) {
            return false;
        }
        $row = mysqli_fetch_assoc($rs);

        mysqli_begin_transaction($this->con);
        try {
            mysqli_query($this->con, "DELETE FROM admin_department_assignments WHERE id = $assignmentId");
            mysqli_query($this->con, "INSERT INTO admin_department_assignment_logs (department_id, user_id, action_code, title, changed_by, changed_at, note)
                VALUES ('" . mysqli_real_escape_string($this->con, $row['department_id']) . "', '" . mysqli_real_escape_string($this->con, $row['user_id']) . "', 'remove', " . (($row['title'] ?? '') === '' ? 'NULL' : "'" . mysqli_real_escape_string($this->con, $row['title']) . "'") . ", '$changedBy', NOW(), 'Go phan cong phong ban')");
            mysqli_commit($this->con);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }

    public function getAssignmentLogs($limit = 30) {
        $this->ensureSchema();
        $limit = max(1, (int)$limit);
        $sql = "SELECT l.*, ad.department_name, COALESCE(up.name, l.user_id) AS admin_name, COALESCE(cp.name, l.changed_by) AS changed_by_name
                FROM admin_department_assignment_logs l
                LEFT JOIN admin_departments ad ON ad.department_id = l.department_id
                LEFT JOIN userprofiles up ON up.user_id = l.user_id
                LEFT JOIN userprofiles cp ON cp.user_id = l.changed_by
                ORDER BY l.changed_at DESC
                LIMIT $limit";
        return mysqli_query($this->con, $sql);
    }

    public function getHandlersByDepartment($departmentId) {
        $this->ensureSchema();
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
}
