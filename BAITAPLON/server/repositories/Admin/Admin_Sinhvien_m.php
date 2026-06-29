<?php
class Admin_Sinhvien_m extends connectDB {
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

private function resolveStudentUserId($identifier) {
    $identifier = mysqli_real_escape_string($this->con, $identifier);
    $sql = "SELECT user_id
            FROM students
            WHERE user_id = '$identifier' OR student_code = '$identifier'
            LIMIT 1";
    $result = mysqli_query($this->con, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['user_id'] ?? null;
    }
    return null;
}

private function getCohortFromClassId($classId) {
    if (preg_match('/^(\d{2})/', (string)$classId, $matches)) {
        return (int)$matches[1];
    }
    return 0;
}

private function buildAcademicYearLabelFromClassId($classId) {
    $cohort = $this->getCohortFromClassId($classId);
    return $cohort > 0 ? ('K' . $cohort) : '';
}

private function getClassMeta($classNameOrId) {
    $sql = "SELECT class_id, faculty_id, enroll_year
            FROM classes
            WHERE class_name = ? OR class_id = ?
            LIMIT 1";
    $stmt = $this->con->prepare($sql);
    $stmt->bind_param("ss", $classNameOrId, $classNameOrId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? ($result->fetch_assoc() ?: null) : null;
}
  
public function Get_All_Students($keyword = "", $facultyId = "", $majorId = "", $classId = "") {
    $this->ensureAvatarSchema();
    $avatarSql = $this->avatarSelectSql('s.user_id', 'av.avt', 'av.avatar_blob');
    $sql = "SELECT s.student_code, p.name, u.email, c.class_id, c.class_name, n.ten_nganh, 
                   f.faculty_name, s.status, s.enroll_year, s.user_id,
                   $avatarSql AS avatar 
            FROM students s
            INNER JOIN users u ON s.user_id = u.user_id
            INNER JOIN userprofiles p ON s.user_id = p.user_id
            INNER JOIN classes c ON s.class_id = c.class_id
            INNER JOIN nganh n ON c.id_nganh = n.id_nganh 
            INNER JOIN faculties f ON c.faculty_id = f.faculty_id
            LEFT JOIN avatars av ON av.user_id = s.user_id
            WHERE 1=1"; 

    if (!empty($keyword)) $sql .= " AND (s.student_code LIKE '%$keyword%' OR p.name LIKE '%$keyword%')";
    if (!empty($facultyId)) $sql .= " AND c.faculty_id = '$facultyId'";
    if (!empty($majorId))   $sql .= " AND c.id_nganh = '$majorId'";
    if (!empty($classId))   $sql .= " AND c.class_id = '$classId'";

    $sql .= " ORDER BY s.student_code DESC";
    return mysqli_query($this->con, $sql);
}

public function getAllFaculties() {
    return mysqli_query($this->con, "SELECT faculty_id, faculty_name FROM faculties ORDER BY faculty_name ASC");
}

public function getNganhByFaculty($facultyId) {
    return mysqli_query($this->con, "SELECT id_nganh, ten_nganh FROM nganh WHERE faculty_id = '$facultyId' ORDER BY ten_nganh ASC");
}

public function getClassesByNganh($majorId) {
    return mysqli_query($this->con, "SELECT class_id, class_name FROM classes WHERE id_nganh = '$majorId' ORDER BY class_id ASC");
}





    public function insertFullStudent($data) {
        $conn = $this->con; 
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn->begin_transaction();

        try {
            $classMeta = $this->getClassMeta($data['className']);
            if (!$classMeta || empty($classMeta['class_id'])) {
                throw new RuntimeException('Class not found.');
            }

            $classId = (string)$classMeta['class_id'];
            $facultyId = (string)($classMeta['faculty_id'] ?? '');
            $enrollYear = (int)($classMeta['enroll_year'] ?? 0);
            $academicYear = $this->buildAcademicYearLabelFromClassId($classId);

            $sqlUser = "INSERT INTO users (user_id, email, password, role_id) VALUES (?, ?, ?, 'student')";
            $stmtUser = $conn->prepare($sqlUser);
            $passwordHash = $this->hashPassword($data['password']);
            $stmtUser->bind_param("sss", $data['userId'], $data['email'], $passwordHash);
            $stmtUser->execute();

            $sqlProfile = "INSERT INTO userprofiles (user_id, name, gender, birthday, phone, address, faculty_id, academic_year) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtProfile = $conn->prepare($sqlProfile);
            $stmtProfile->bind_param("ssssssss", 
                $data['userId'], $data['name'], $data['gender'], $data['dob'], 
                $data['phone'], $data['address'], $facultyId, $academicYear
            );
            $stmtProfile->execute();

            $sqlStu = "INSERT INTO students (user_id, student_code, class_id, status, enroll_year) 
                       VALUES (?, ?, ?, ?, ?)";
            $stmtStu = $conn->prepare($sqlStu);
            $stmtStu->bind_param("ssssi", 
                $data['userId'], $data['studentCode'], $classId, $data['studyStatus'], $enrollYear
            );
            $stmtStu->execute();

            $conn->commit();
            return true;

        } catch (Exception $e) {
            $conn->rollback();
            return false;
        }
    }
    public function Get_Faculties() {
    $sql = "SELECT * FROM faculties";
    return mysqli_query($this->con, $sql);
}
    public function Get_Classes() {
    $sql = "SELECT * FROM classes";
    return mysqli_query($this->con, $sql);
}




 
    public function getStudentByCode($student_code) {
    return $this->getStudentByIdentifier($student_code);
}

    public function getStudentByIdentifier($identifier) {
    $this->ensureAvatarSchema();
    $identifier = mysqli_real_escape_string($this->con, $identifier);
    $avatarSql = $this->avatarSelectSql('s.user_id', 'av.avt', 'av.avatar_blob');
    $sql = "SELECT s.*, up.name, up.gender, up.birthday, up.phone, up.address, up.academic_year, 
                   u.email, c.class_name, f.faculty_name, $avatarSql AS avatar
            FROM students s
            JOIN userprofiles up ON s.user_id = up.user_id
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN classes c ON s.class_id = c.class_id
            LEFT JOIN faculties f ON c.faculty_id = f.faculty_id
            LEFT JOIN avatars av ON av.user_id = s.user_id
            WHERE s.student_code = '$identifier' OR s.user_id = '$identifier'";
            
    $result = mysqli_query($this->con, $sql);
    
    if (!$result) {
        die("Lỗi SQL: " . mysqli_error($this->con));
    }
    return $result;
}
    public function updateStudent($identifier, $email, $phone, $address) {
    $user_id = $this->resolveStudentUserId($identifier);
    if (!$user_id) {
        return false;
    }
    $sql1 = "UPDATE users SET email = '$email' WHERE user_id = '$user_id'";
    $res1 = mysqli_query($this->con, $sql1);
    $sql2 = "UPDATE userprofiles SET phone = '$phone', address = '$address' WHERE user_id = '$user_id'";
    $res2 = mysqli_query($this->con, $sql2);
    return ($res1 && $res2);
}





    public function deleteStudent($identifier) {
    $conn = $this->con;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $this->ensureAvatarSchema();
    $userId = $this->resolveStudentUserId($identifier);
    if (!$userId) {
        return false;
    }

    $conn->begin_transaction();

    try {
      
        $queries = [
            "DELETE FROM avatars WHERE user_id = ?",
            "DELETE FROM grades WHERE user_id = ?",
            "DELETE FROM enrollments WHERE user_id = ?",
            "DELETE FROM student_training_score WHERE user_id = ?",
            "DELETE FROM students WHERE user_id = ?",
            "DELETE FROM userprofiles WHERE user_id = ?",
            "DELETE FROM users WHERE user_id = ?"
        ];

        foreach ($queries as $sql) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $userId);
            $stmt->execute();
        }

        $conn->commit();
        return true;

    } catch (Exception $e) {

        $conn->rollback();
        return false;
    }
}
}
?>
