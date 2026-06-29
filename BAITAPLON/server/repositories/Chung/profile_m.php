<?php
class profile_m extends connectDB {
    private static $avatarSchemaReady = false;

    private function avatarColumnExists($columnName) {
        $columnName = mysqli_real_escape_string($this->con, (string)$columnName);
        $result = mysqli_query($this->con, "SHOW COLUMNS FROM avatars LIKE '{$columnName}'");
        return $result && mysqli_num_rows($result) > 0;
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

    private function hashPassword($plainPassword) {
        return password_hash((string)$plainPassword, PASSWORD_DEFAULT);
    }

    private function normalizeAvatarPath($value) {
        $value = trim((string)$value);
        if ($value === '' || strtolower($value) === 'default.png') {
            return '/Public/Picture/avatar/default.png';
        }
        if (stripos($value, 'http://localhost/BAITAPLON') === 0) {
            $value = substr($value, strlen('http://localhost/BAITAPLON'));
        }
        if (strpos($value, '/BAITAPLON/') === 0) {
            $value = substr($value, strlen('/BAITAPLON'));
        }
        if (preg_match('#^https?://#i', $value) === 1) {
            return $value;
        }
        if ($value[0] === '/') {
            return $value;
        }
        if (strpos($value, 'Public/') === 0) {
            return '/' . ltrim($value, '/');
        }
        return '/Public/Picture/avatar/' . ltrim($value, '/');
    }


    function getUserprofilesById($user_id){
        $sql = "SELECT up.*, u.email, c.class_name, f.faculty_name, ng.ten_nganh,
                       c.homeroom_teacher_id,
                       ht_up.name AS homeroom_teacher_name
            FROM userprofiles up
            JOIN users u ON up.user_id = u.user_id
            LEFT JOIN students s ON up.user_id = s.user_id
            LEFT JOIN classes c ON s.class_id = c.class_id
            LEFT JOIN faculties f ON (c.faculty_id = f.faculty_id OR up.faculty_id = f.faculty_id)
            LEFT JOIN nganh ng ON c.id_nganh = ng.id_nganh
            LEFT JOIN userprofiles ht_up ON ht_up.user_id = c.homeroom_teacher_id
            WHERE up.user_id = '$user_id'";

        return mysqli_query($this->con, $sql);
    }

    function getUserprofilesTeacherById($user_id){
        $sql = "SELECT up.*, u.email, f.faculty_name, t.degree,
                d.department_name,
                head.teacher_id AS department_head_id,
                head_up.name AS department_head_name
            FROM userprofiles up
            JOIN users u ON up.user_id = u.user_id
            JOIN teachers t ON up.user_id = t.user_id
            LEFT JOIN faculties f ON t.faculty_id = f.faculty_id
            LEFT JOIN academic_departments d ON d.department_id = t.department_id
            LEFT JOIN teacher_department_assignments head
                ON head.department_id = t.department_id
               AND head.is_department_head = 1
            LEFT JOIN userprofiles head_up ON head_up.user_id = head.teacher_id
            WHERE up.user_id = '$user_id'";

        return mysqli_query($this->con, $sql);
    }

    function getUserprofilesAdminById($user_id){
        $sql = "SELECT *, 'Phòng Công nghệ Thông tin' as faculty_name
            FROM userprofiles up
            JOIN users u ON up.user_id = u.user_id
            WHERE up.user_id = '$user_id'";

        return mysqli_query($this->con, $sql);
    }

    function changePassword($user_id, $newpassword){
        $passwordHash = $this->hashPassword($newpassword);
        $sql = "UPDATE users SET password = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $passwordHash, $user_id);
        return mysqli_stmt_execute($stmt);
    }

    function getPassword($user_id) {
        $sql = "SELECT password FROM users WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, "s", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            return $row['password'];
        }
        return null;
    }

    function updateProfile($user_id, $name, $birthday, $gender, $address, $phone = '', $email = ''){
        $sql = "UPDATE userprofiles 
                SET name = ?, gender = ?, birthday = ?, phone = ?, address = ?
                WHERE user_id = ?";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, "ssssss", $name, $gender, $birthday, $phone, $address, $user_id);
        mysqli_stmt_execute($stmt);
        
        if (!empty($email)) {
             $sql_u = "UPDATE users SET email = ? WHERE user_id = ?";
             $stmt_u = mysqli_prepare($this->con, $sql_u);
             mysqli_stmt_bind_param($stmt_u, "ss", $email, $user_id);
             mysqli_stmt_execute($stmt_u);
        }

        return true;
    }

    function getAvtById($user_id)  {
        $this->ensureAvatarSchema();
        $sql = "SELECT avt FROM avatars WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result && ($row = mysqli_fetch_assoc($result))) {
            return $this->normalizeAvatarPath($row['avt'] ?? '');
        }
        return $this->normalizeAvatarPath('');
    }

    public function avatarExists($user_id) {
        $this->ensureAvatarSchema();
        $sql = "SELECT 1 FROM avatars WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $user_id);
        mysqli_stmt_execute($stmt);
        $rs = mysqli_stmt_get_result($stmt);
        return ($rs && mysqli_num_rows($rs) > 0);
    }

    public function insertAvatar($user_id, $avt, $avatarBlob = null, $avatarMime = null) {
        $this->ensureAvatarSchema();
        $userIdSql = mysqli_real_escape_string($this->con, (string)$user_id);
        $avtSql = mysqli_real_escape_string($this->con, (string)$avt);
        $blobSql = $avatarBlob === null ? 'NULL' : ("'" . mysqli_real_escape_string($this->con, (string)$avatarBlob) . "'");
        $mimeSql = $avatarMime === null ? 'NULL' : ("'" . mysqli_real_escape_string($this->con, (string)$avatarMime) . "'");
        $sql = "INSERT INTO avatars (user_id, avt, avatar_blob, avatar_mime)
                VALUES ('{$userIdSql}', '{$avtSql}', {$blobSql}, {$mimeSql})";
        return mysqli_query($this->con, $sql);
    }

    public function updateAvatar($user_id, $avt, $avatarBlob = null, $avatarMime = null) {
        $this->ensureAvatarSchema();
        $userIdSql = mysqli_real_escape_string($this->con, (string)$user_id);
        $avtSql = mysqli_real_escape_string($this->con, (string)$avt);
        $blobSql = $avatarBlob === null ? 'NULL' : ("'" . mysqli_real_escape_string($this->con, (string)$avatarBlob) . "'");
        $mimeSql = $avatarMime === null ? 'NULL' : ("'" . mysqli_real_escape_string($this->con, (string)$avatarMime) . "'");
        $sql = "UPDATE avatars
                SET avt = '{$avtSql}',
                    avatar_blob = {$blobSql},
                    avatar_mime = {$mimeSql}
                WHERE user_id = '{$userIdSql}'";
        return mysqli_query($this->con, $sql);
    }

    public function getAvatarByUserId($user_id) {
        $this->ensureAvatarSchema();
        $sql = "SELECT avt, avatar_blob, avatar_mime FROM avatars WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $user_id);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    }

    public function deleteAvatar($user_id) {
        $this->ensureAvatarSchema();
        $sql = "DELETE FROM avatars WHERE user_id = ?";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $user_id);
        return mysqli_stmt_execute($stmt);
    }
}
?>
