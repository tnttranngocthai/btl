<?php
class Admin_Giaovien_m extends connectDB {
    private static $avatarSchemaReady = false;

    private function hashPassword($plainPassword) {
        return password_hash((string)$plainPassword, PASSWORD_DEFAULT);
    }

    private function avatarColumnExists($columnName) {
        $columnName = mysqli_real_escape_string($this->con, (string)$columnName);
        $rs = mysqli_query($this->con, "SHOW COLUMNS FROM avatars LIKE '{$columnName}'");
        return $rs && mysqli_num_rows($rs) > 0;
    }

    private function ensureAvatarSchema() {
        if (self::$avatarSchemaReady) {
            return;
        }

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS avatars (
            user_id VARCHAR(100) NOT NULL,
            avt VARCHAR(255) NOT NULL,
            PRIMARY KEY (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if (!$this->avatarColumnExists('avatar_blob')) {
            mysqli_query($this->con, "ALTER TABLE avatars ADD COLUMN avatar_blob LONGBLOB NULL");
        }
        if (!$this->avatarColumnExists('avatar_mime')) {
            mysqli_query($this->con, "ALTER TABLE avatars ADD COLUMN avatar_mime VARCHAR(100) NULL");
        }

        self::$avatarSchemaReady = true;
    }

    private function avatarSelectSql($userIdColumn, $avatarColumn = 'av.avt', $blobColumn = 'av.avatar_blob') {
        return "CASE
            WHEN $blobColumn IS NOT NULL AND OCTET_LENGTH($blobColumn) > 0 THEN
                CONCAT('/api/avatars/', $userIdColumn)
            WHEN $avatarColumn IS NOT NULL AND TRIM($avatarColumn) <> '' AND $avatarColumn <> 'default.png' THEN
                CASE
                    WHEN $avatarColumn LIKE 'http://localhost/BAITAPLON%' THEN REPLACE($avatarColumn, 'http://localhost/BAITAPLON', '')
                    WHEN $avatarColumn LIKE '/BAITAPLON/%' THEN REPLACE($avatarColumn, '/BAITAPLON', '')
                    WHEN $avatarColumn LIKE '/%' THEN $avatarColumn
                    ELSE CONCAT('/Public/Picture/avatar/', $avatarColumn)
                END
            ELSE '/Public/Picture/avatar/default.png'
        END";
    }

    private function ensureOrganizationSchema() {
        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS academic_departments (
            department_id VARCHAR(100) NOT NULL,
            department_name VARCHAR(255) NOT NULL,
            department_type ENUM('academic','admin') NOT NULL DEFAULT 'academic',
            PRIMARY KEY (department_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS teacher_department_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teacher_id VARCHAR(100) NOT NULL,
            department_id VARCHAR(100) NOT NULL,
            is_department_head TINYINT(1) NOT NULL DEFAULT 0,
            assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_teacher_department (teacher_id, department_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $rs1 = mysqli_query($this->con, "SHOW COLUMNS FROM teachers LIKE 'department_id'");
        if (!$rs1 || mysqli_num_rows($rs1) === 0) {
            mysqli_query($this->con, "ALTER TABLE teachers ADD COLUMN department_id VARCHAR(100) NULL AFTER faculty_id");
        }
        $rs2 = mysqli_query($this->con, "SHOW COLUMNS FROM teachers LIKE 'is_department_head'");
        if (!$rs2 || mysqli_num_rows($rs2) === 0) {
            mysqli_query($this->con, "ALTER TABLE teachers ADD COLUMN is_department_head TINYINT(1) NOT NULL DEFAULT 0 AFTER degree");
        }

        mysqli_query($this->con, "INSERT IGNORE INTO academic_departments (department_id, department_name, department_type) VALUES
            ('BM_CNTT', 'Bo mon Cong nghe thong tin', 'academic'),
            ('BM_ATTT', 'Bo mon An toan thong tin', 'academic'),
            ('BM_NN', 'Bo mon Ngoai ngu', 'academic'),
            ('BM_KT', 'Bo mon Ke toan', 'academic'),
            ('BM_DTVT', 'Bo mon Dien tu vien thong', 'academic')
        ");
    }

    public function getAcademicDepartments() {
        $this->ensureOrganizationSchema();
        return mysqli_query($this->con, "SELECT department_id, department_name FROM academic_departments ORDER BY department_name ASC");
    }

    private function syncTeacherDepartmentAssignment($teacherId, $departmentId, $isHead) {
        $teacherId = mysqli_real_escape_string($this->con, $teacherId);
        $departmentId = mysqli_real_escape_string($this->con, $departmentId);
        $isHead = (int)$isHead;
        mysqli_query($this->con, "DELETE FROM teacher_department_assignments WHERE teacher_id = '$teacherId'");
        if ($departmentId !== '') {
            mysqli_query($this->con, "INSERT INTO teacher_department_assignments (teacher_id, department_id, is_department_head, assigned_at)
                VALUES ('$teacherId', '$departmentId', $isHead, NOW())");
        }
    }

public function Show_Data($search = "", $f_id = "") {
    $this->ensureOrganizationSchema();
    $this->ensureAvatarSchema();
    $avatarSql = $this->avatarSelectSql('u.user_id', 'av.avt', 'av.avatar_blob');
    $sql = "SELECT 
                u.user_id, u.email, 
                up.name, up.phone, 
                t.teacher_code, t.degree, t.faculty_id, t.work_status, t.department_id, t.is_department_head,
                f.faculty_name, d.department_name,
                $avatarSql AS avatar
            FROM users u
            INNER JOIN teachers t ON u.user_id = t.user_id 
            LEFT JOIN userprofiles up ON u.user_id = up.user_id
            LEFT JOIN faculties f ON t.faculty_id = f.faculty_id 
            LEFT JOIN academic_departments d ON d.department_id = t.department_id
            LEFT JOIN avatars av ON av.user_id = u.user_id
            WHERE u.role_id = 'teacher'";
    if ($search != "") {
        $sql .= " AND (up.name LIKE '%$search%' OR t.teacher_code LIKE '%$search%')";
    }
    if ($f_id != "") {
        $sql .= " AND t.faculty_id = '$f_id'";
    }
    $sql .= " ORDER BY t.faculty_id ASC";
    return mysqli_query($this->con, $sql);
}

public function Show_All_Khoa() {
        $sql = "SELECT * FROM faculties"; 
        return mysqli_query($this->con, $sql);
    }



 public function Admin_giaovien_ins($t_code, $email, $pass, $name, $gender, $birthday, $phone, $address, $f_id, $degree, $departmentId = '', $isDepartmentHead = 0) {
        $this->ensureOrganizationSchema();
        mysqli_begin_transaction($this->con);
        try {
            $sql1 = "INSERT INTO users (user_id, email, password, role_id) VALUES (?, ?, ?, 'teacher')";
            $stmt1 = mysqli_prepare($this->con, $sql1);
            $passwordHash = $this->hashPassword($pass);
            mysqli_stmt_bind_param($stmt1, "sss", $t_code, $email, $passwordHash);
            mysqli_stmt_execute($stmt1);

            $sql2 = "INSERT INTO userprofiles (user_id, name, gender, birthday, phone, address, faculty_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt2 = mysqli_prepare($this->con, $sql2);
            mysqli_stmt_bind_param($stmt2, "sssssss", $t_code, $name, $gender, $birthday, $phone, $address, $f_id);
            mysqli_stmt_execute($stmt2);

            $sql3 = "INSERT INTO teachers (user_id, faculty_id, teacher_code, degree, department_id, is_department_head, work_status) VALUES (?, ?, ?, ?, ?, ?, 'Đang công tác')";
            $stmt3 = mysqli_prepare($this->con, $sql3);
            mysqli_stmt_bind_param($stmt3, "sssssi", $t_code, $f_id, $t_code, $degree, $departmentId, $isDepartmentHead);
            mysqli_stmt_execute($stmt3);
            $this->syncTeacherDepartmentAssignment($t_code, $departmentId, $isDepartmentHead);

            mysqli_commit($this->con);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($this->con);
            return false;
        }
    }
    

public function Get_Giaovien_ID($user_id) {
    $this->ensureOrganizationSchema();
    $this->ensureAvatarSchema();
    $avatarSql = $this->avatarSelectSql('u.user_id', 'av.avt', 'av.avatar_blob');
    $sql = "SELECT u.*, up.*, t.*, f.faculty_name, d.department_name, $avatarSql AS avatar
            FROM users u
            LEFT JOIN userprofiles up ON u.user_id = up.user_id
            LEFT JOIN teachers t ON u.user_id = t.user_id
            LEFT JOIN faculties f ON t.faculty_id = f.faculty_id
            LEFT JOIN academic_departments d ON d.department_id = t.department_id
            LEFT JOIN avatars av ON av.user_id = u.user_id
            WHERE u.user_id = '$user_id'";
    return mysqli_query($this->con, $sql);
}

public function Admin_giaovien_upd($user_id, $email, $name, $gender, $birthday, $phone, $address, $t_code, $degree, $f_id, $status, $departmentId = '', $isDepartmentHead = 0) {
    $this->ensureOrganizationSchema();
    mysqli_begin_transaction($this->con);
    try {
        $sql1 = "UPDATE users SET email = ? WHERE user_id = ?";
        $stmt1 = mysqli_prepare($this->con, $sql1);
        mysqli_stmt_bind_param($stmt1, "ss", $email, $user_id);
        mysqli_stmt_execute($stmt1);

        $sql2 = "UPDATE userprofiles SET name = ?, gender = ?, birthday = ?, phone = ?, address = ? WHERE user_id = ?";
        $stmt2 = mysqli_prepare($this->con, $sql2);
        mysqli_stmt_bind_param($stmt2, "ssssss", $name, $gender, $birthday, $phone, $address, $user_id);
        mysqli_stmt_execute($stmt2);

        $sql3 = "UPDATE teachers SET degree = ?, work_status = ?, department_id = ?, is_department_head = ? WHERE user_id = ?";
        $stmt3 = mysqli_prepare($this->con, $sql3);
        mysqli_stmt_bind_param($stmt3, "sssis", $degree, $status, $departmentId, $isDepartmentHead, $user_id);
        mysqli_stmt_execute($stmt3);
        $this->syncTeacherDepartmentAssignment($user_id, $departmentId, $isDepartmentHead);

        mysqli_commit($this->con);
        return true;
    } catch (Exception $e) {
        mysqli_rollback($this->con);
        return false;
    }
}


   public function Admin_giaovien_del($teacherCode) {
    $this->ensureAvatarSchema();
    $sqlCheck = "SELECT COUNT(*) as total FROM course_offerings WHERE user_id = ?";
    $stmtCheck = mysqli_prepare($this->con, $sqlCheck);
    mysqli_stmt_bind_param($stmtCheck, "s", $teacherCode);
    mysqli_stmt_execute($stmtCheck);
    $result = mysqli_stmt_get_result($stmtCheck);
    $row = mysqli_fetch_assoc($result);

    if ($row['total'] > 0) {
        return "DẠY"; 
    }

    mysqli_begin_transaction($this->con);

    try {
        $sqlT = "DELETE FROM teachers WHERE user_id = ?";
        $stmtT = mysqli_prepare($this->con, $sqlT);
        mysqli_stmt_bind_param($stmtT, "s", $teacherCode);
        mysqli_stmt_execute($stmtT);

        $sqlP = "DELETE FROM userprofiles WHERE user_id = ?";
        $stmtP = mysqli_prepare($this->con, $sqlP);
        mysqli_stmt_bind_param($stmtP, "s", $teacherCode);
        mysqli_stmt_execute($stmtP);

        $sqlA = "DELETE FROM avatars WHERE user_id = ?";
        $stmtA = mysqli_prepare($this->con, $sqlA);
        mysqli_stmt_bind_param($stmtA, "s", $teacherCode);
        mysqli_stmt_execute($stmtA);

        $sqlU = "DELETE FROM users WHERE user_id = ?";
        $stmtU = mysqli_prepare($this->con, $sqlU);
        mysqli_stmt_bind_param($stmtU, "s", $teacherCode);
        mysqli_stmt_execute($stmtU);

        mysqli_commit($this->con);
        return "SUCCESS";

    } catch (Exception $e) {
        mysqli_rollback($this->con);
        return "ERROR";
    }
}








public function Get_Giaovien_Info($userId) {
        $sql = "SELECT u.name, t.teacher_code, f.faculty_name 
                FROM userprofiles u 
                JOIN teachers t ON u.user_id = t.user_id 
                LEFT JOIN faculties f ON t.faculty_id = f.faculty_id 
                WHERE u.user_id = ?";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, "s", $userId);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    }

  
    public function layDanhSachHocKyTheoGV($userId) {
        $sql = "SELECT DISTINCT t.term_id, t.term, t.year 
                FROM academic_terms t 
                JOIN course_offerings co ON t.term_id = co.term_id 
                WHERE co.user_id = ? 
                ORDER BY t.year DESC, t.term DESC";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, "s", $userId);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    }

 
    public function layDanhSachLopTheoKy($userId, $termId) {
        $sql = "SELECT DISTINCT cl.class_id, cl.class_name 
                FROM classes cl 
                JOIN course_offerings co ON cl.class_id = co.class_id 
                WHERE co.user_id = ?";
        
        if ($termId !== "Tất cả") {
            $sql .= " AND co.term_id = ?";
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, "ss", $userId, $termId);
        } else {
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, "s", $userId);
        }
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    }

  
    public function layLichDayChiTiet($userId, $termId, $classId) {
    $sql = "SELECT t.term, t.year, c.course_name, cl.class_name, co.course_id,
            CASE 
                WHEN t.end_date < CURRENT_DATE THEN 'OLD'
                WHEN CURRENT_DATE BETWEEN t.start_date AND t.end_date THEN 'ACTIVE'
                ELSE 'UPCOMING'
            END as system_status
            FROM course_offerings co 
            JOIN academic_terms t ON co.term_id = t.term_id 
            JOIN courses c ON co.course_id = c.course_id 
            JOIN classes cl ON co.class_id = cl.class_id 
            WHERE co.user_id = ?";

    $params = [$userId];
    $types = "s";

    if ($termId !== "Tất cả") {
        $sql .= " AND co.term_id = ?";
        $params[] = $termId; $types .= "s";
    }
    if ($classId !== "Tất cả lớp") {
        $sql .= " AND co.class_id = ?";
        $params[] = $classId; $types .= "s";
    }

    $stmt = mysqli_prepare($this->con, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}


public function get_faculty_id_by_name($name) {
        $sql = "SELECT faculty_id FROM faculties WHERE faculty_name = '$name' LIMIT 1";
        $res = mysqli_query($this->con, $sql);
        if($row = mysqli_fetch_array($res)) {
            return $row['faculty_id'];
        }
        return null; 
    }


}
?>
