<?php
class Api_m extends connectDB
{
    private static $apiSchemaReady = false;
    private static $avatarSchemaReady = false;

    private function esc($value)
    {
        return mysqli_real_escape_string($this->con, (string)$value);
    }

    private function avatarColumnExists($columnName)
    {
        $columnName = $this->esc($columnName);
        $rs = mysqli_query($this->con, "SHOW COLUMNS FROM avatars LIKE '{$columnName}'");
        return $rs && mysqli_num_rows($rs) > 0;
    }

    private function avatarSelectSql($userIdColumn, $avatarColumn = 'av.avt', $blobColumn = 'av.avatar_blob')
    {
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

    private function ensureAvatarSchema()
    {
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

    private function ensureApiSchema()
    {
        if (self::$apiSchemaReady) {
            return;
        }

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS api_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id VARCHAR(100) NOT NULL,
            role_id VARCHAR(50) NOT NULL,
            token_hash CHAR(64) NOT NULL,
            token_preview VARCHAR(24) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NULL,
            last_used_at DATETIME NULL,
            UNIQUE KEY uniq_token_hash (token_hash),
            INDEX idx_api_tokens_user (user_id),
            INDEX idx_api_tokens_expiry (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        self::$apiSchemaReady = true;
    }

    public function issueToken($userId, $roleId, $days = 7)
    {
        $this->ensureApiSchema();
        $userId = $this->esc($userId);
        $roleId = $this->esc($roleId);
        $plainToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $plainToken);
        $preview = substr($plainToken, 0, 12) . '...';
        $expiresAt = date('Y-m-d H:i:s', time() + ((int)$days * 86400));

        $sql = "INSERT INTO api_tokens (user_id, role_id, token_hash, token_preview, created_at, expires_at)
                VALUES ('$userId', '$roleId', '$tokenHash', '" . $this->esc($preview) . "', NOW(), '$expiresAt')";
        if (!mysqli_query($this->con, $sql)) {
            return false;
        }

        return [
            'token' => $plainToken,
            'expires_at' => $expiresAt
        ];
    }

    public function getUserByToken($token)
    {
        $this->ensureApiSchema();
        $tokenHash = hash('sha256', (string)$token);
        $tokenHash = $this->esc($tokenHash);
        $sql = "SELECT u.user_id, u.email, u.role_id, up.name, t.expires_at
                FROM api_tokens t
                JOIN users u ON u.user_id = t.user_id
                LEFT JOIN userprofiles up ON up.user_id = u.user_id
                WHERE t.token_hash = '$tokenHash'
                  AND (t.expires_at IS NULL OR t.expires_at >= NOW())
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        if (!$rs || mysqli_num_rows($rs) === 0) {
            return null;
        }

        mysqli_query($this->con, "UPDATE api_tokens SET last_used_at = NOW() WHERE token_hash = '$tokenHash'");
        return mysqli_fetch_assoc($rs);
    }

    public function revokeToken($token)
    {
        $this->ensureApiSchema();
        $tokenHash = $this->esc(hash('sha256', (string)$token));
        return mysqli_query($this->con, "DELETE FROM api_tokens WHERE token_hash = '$tokenHash'");
    }

    public function getTerms()
    {
        $sql = "SELECT term_id, term, year, start_date, end_date
                FROM academic_terms
                ORDER BY start_date DESC";
        $rs = mysqli_query($this->con, $sql);
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getStudentProfile($studentId)
    {
        $this->ensureAvatarSchema();
        $studentId = $this->esc($studentId);
        $avatarSql = $this->avatarSelectSql('u.user_id', 'av.avt', 'av.avatar_blob');
        $sql = "SELECT up.user_id, up.name, up.gender, up.birthday, up.phone, up.address,
                       u.email, s.class_id, c.class_name, c.homeroom_teacher_id,
                       ht.name AS homeroom_teacher_name, ng.ten_nganh AS major_name,
                       f.faculty_name, $avatarSql AS avatar
                FROM users u
                JOIN userprofiles up ON up.user_id = u.user_id
                LEFT JOIN students s ON s.user_id = u.user_id
                LEFT JOIN classes c ON c.class_id = s.class_id
                LEFT JOIN userprofiles ht ON ht.user_id = c.homeroom_teacher_id
                LEFT JOIN nganh ng ON ng.id_nganh = c.id_nganh
                LEFT JOIN faculties f ON f.faculty_id = c.faculty_id
                LEFT JOIN avatars av ON av.user_id = u.user_id
                WHERE u.user_id = '$studentId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function getTeacherProfile($teacherId)
    {
        $this->ensureAvatarSchema();
        $teacherId = $this->esc($teacherId);
        $avatarSql = $this->avatarSelectSql('u.user_id', 'av.avt', 'av.avatar_blob');
        $sql = "SELECT up.user_id, up.name, up.gender, up.birthday, up.phone, up.address,
                       u.email, t.degree, t.department_id, d.department_name,
                       t.faculty_id, f.faculty_name,
                       CASE WHEN EXISTS (
                           SELECT 1
                           FROM teacher_department_assignments my_head
                           WHERE my_head.teacher_id = u.user_id
                             AND my_head.is_department_head = 1
                       ) THEN 1 ELSE 0 END AS is_department_head,
                       head.teacher_id AS department_head_id,
                       head_up.name AS department_head_name,
                       $avatarSql AS avatar
                FROM users u
                JOIN userprofiles up ON up.user_id = u.user_id
                LEFT JOIN teachers t ON t.user_id = u.user_id
                LEFT JOIN academic_departments d ON d.department_id = t.department_id
                LEFT JOIN faculties f ON f.faculty_id = t.faculty_id
                LEFT JOIN teacher_department_assignments head
                   ON head.department_id = t.department_id
                  AND head.is_department_head = 1
                LEFT JOIN userprofiles head_up ON head_up.user_id = head.teacher_id
                LEFT JOIN avatars av ON av.user_id = u.user_id
                WHERE u.user_id = '$teacherId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function getAdminProfile($adminId)
    {
        $this->ensureAvatarSchema();
        $adminId = $this->esc($adminId);
        $avatarSql = $this->avatarSelectSql('u.user_id', 'av.avt', 'av.avatar_blob');
        $sql = "SELECT up.user_id, up.name, up.gender, up.birthday, up.phone, up.address,
                       u.email, 'Phòng Công nghệ Thông tin' AS department_name,
                       $avatarSql AS avatar
                FROM users u
                JOIN userprofiles up ON up.user_id = u.user_id
                LEFT JOIN avatars av ON av.user_id = u.user_id
                WHERE u.user_id = '$adminId'
                LIMIT 1";
        $rs = mysqli_query($this->con, $sql);
        return ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    }

    public function getTrainingScores($studentId, $termId = '')
    {
        $studentId = $this->esc($studentId);
        $termId = $this->esc($termId);
        $where = "WHERE ts.user_id = '$studentId'";
        if ($termId !== '') {
            $where .= " AND ts.term_id = '$termId'";
        }

        $sql = "SELECT ts.user_id, ts.term_id, at.term, at.year, at.start_date, at.end_date,
                       ts.study_score, ts.discipline_score, ts.activity_score,
                       ts.civic_score, ts.class_role_score, ts.total_score, ts.rank
                FROM student_training_score ts
                LEFT JOIN academic_terms at ON at.term_id = ts.term_id
                $where
                ORDER BY at.start_date DESC, ts.term_id DESC";
        $rs = mysqli_query($this->con, $sql);
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getTeacherOfferings($teacherId)
    {
        $teacherId = $this->esc($teacherId);
        $sql = "SELECT co.offering_id, co.term_id, co.course_id, c.course_name,
                       co.class_id, cl.class_name,
                       COUNT(DISTINCT e.user_id) AS student_count
                FROM course_offerings co
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN classes cl ON cl.class_id = co.class_id
                LEFT JOIN enrollments e ON e.offering_id = co.offering_id
                WHERE co.user_id = '$teacherId'
                GROUP BY co.offering_id, co.term_id, co.course_id, c.course_name, co.class_id, cl.class_name
                ORDER BY co.term_id DESC, co.course_id ASC, co.class_id ASC";
        $rs = mysqli_query($this->con, $sql);
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function teacherOwnsOffering($teacherId, $offeringId)
    {
        $teacherId = $this->esc($teacherId);
        $offeringId = $this->esc($offeringId);
        $rs = mysqli_query($this->con, "SELECT offering_id FROM course_offerings WHERE offering_id = '$offeringId' AND user_id = '$teacherId' LIMIT 1");
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function getOfferingStudents($teacherId, $offeringId)
    {
        $teacherId = $this->esc($teacherId);
        $offeringId = $this->esc($offeringId);
        $sql = "SELECT e.user_id AS student_id,
                       up.name AS student_name,
                       e.status,
                       g.attendance_score,
                       g.midterm_score,
                       g.final_score,
                       g.total10,
                       g.total4,
                       g.letter_grade,
                       g.pass_status
                FROM (
                    SELECT offering_id, user_id, MAX(status) AS status
                    FROM enrollments
                    GROUP BY offering_id, user_id
                ) e
                JOIN course_offerings co ON co.offering_id = e.offering_id
                LEFT JOIN userprofiles up ON up.user_id = e.user_id
                LEFT JOIN grades g ON g.offering_id = e.offering_id AND g.user_id = e.user_id
                WHERE co.user_id = '$teacherId'
                  AND co.offering_id = '$offeringId'
                ORDER BY up.name ASC, e.user_id ASC";
        $rs = mysqli_query($this->con, $sql);
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getStudentGrades($studentId, $termId = '')
    {
        $studentId = $this->esc($studentId);
        $termId = $this->esc($termId);
        $where = "WHERE g.user_id = '$studentId'";
        if ($termId !== '') {
            $where .= " AND co.term_id = '$termId'";
        }

        $sql = "SELECT g.grade_id, co.offering_id, co.term_id, co.class_id,
                       co.user_id AS teacher_id, up.name AS teacher_name,
                       c.course_id, c.course_name, c.credits,
                       g.attendance_score, g.midterm_score, g.final_score,
                       g.total10, g.total4, g.letter_grade, g.pass_status
                FROM grades g
                JOIN course_offerings co ON co.offering_id = g.offering_id
                JOIN courses c ON c.course_id = co.course_id
                LEFT JOIN userprofiles up ON up.user_id = co.user_id
                $where
                ORDER BY co.term_id DESC, c.course_id ASC";
        $rs = mysqli_query($this->con, $sql);
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
}
?>
