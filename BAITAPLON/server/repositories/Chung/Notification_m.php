<?php
class Notification_m extends connectDB {
    private static $schemaReady = false;

    private function ensureSchema() {
        if (self::$schemaReady) {
            return;
        }

        $sqlNotifications = "
            CREATE TABLE IF NOT EXISTS notifications (
                notification_id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                sender_user_id VARCHAR(100) NULL,
                target_role VARCHAR(100) NOT NULL DEFAULT 'student',
                target_user_id VARCHAR(100) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_target_role (target_role),
                INDEX idx_target_user (target_user_id),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";

        $sqlReads = "
            CREATE TABLE IF NOT EXISTS notification_reads (
                notification_id INT NOT NULL,
                user_id VARCHAR(100) NOT NULL,
                read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (notification_id, user_id),
                CONSTRAINT fk_notification_reads_notification
                    FOREIGN KEY (notification_id) REFERENCES notifications(notification_id)
                    ON DELETE CASCADE,
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";

        mysqli_query($this->con, $sqlNotifications);
        mysqli_query($this->con, $sqlReads);

        self::$schemaReady = true;
    }

    public function createNotification($title, $message, $senderUserId, $targetRole = 'student', $targetUserId = null) {
        $this->ensureSchema();

        $sql = "INSERT INTO notifications (title, message, sender_user_id, target_role, target_user_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($this->con, $sql);
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'sssss', $title, $message, $senderUserId, $targetRole, $targetUserId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function getForUser($userId, $roleId, $limit = 8) {
        $this->ensureSchema();

        $limit = max(1, (int)$limit);

        if ($roleId === 'admin') {
            $sql = "
                SELECT n.notification_id, n.title, n.message, n.created_at,
                       COALESCE(up.name, n.sender_user_id, 'System') AS sender_name,
                       CASE WHEN nr.user_id IS NULL THEN 0 ELSE 1 END AS is_read
                FROM notifications n
                LEFT JOIN userprofiles up ON up.user_id = n.sender_user_id
                LEFT JOIN notification_reads nr
                    ON nr.notification_id = n.notification_id
                   AND nr.user_id = ?
                ORDER BY n.created_at DESC
                LIMIT $limit
            ";
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, 's', $userId);
        } else {
            $sql = "
                SELECT n.notification_id, n.title, n.message, n.created_at,
                       COALESCE(up.name, n.sender_user_id, 'System') AS sender_name,
                       CASE WHEN nr.user_id IS NULL THEN 0 ELSE 1 END AS is_read
                FROM notifications n
                LEFT JOIN userprofiles up ON up.user_id = n.sender_user_id
                LEFT JOIN notification_reads nr
                    ON nr.notification_id = n.notification_id
                   AND nr.user_id = ?
                WHERE (n.target_user_id = ?)
                   OR (n.target_user_id IS NULL AND n.target_role = ?)
                ORDER BY n.created_at DESC
                LIMIT $limit
            ";
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $userId, $userId, $roleId);
        }

        if (!$stmt) {
            return [];
        }

        mysqli_stmt_execute($stmt);
        $rs = mysqli_stmt_get_result($stmt);
        $data = [];
        if ($rs) {
            while ($row = mysqli_fetch_assoc($rs)) {
                $data[] = $row;
            }
        }
        mysqli_stmt_close($stmt);

        return $data;
    }

    public function countUnreadForUser($userId, $roleId) {
        $this->ensureSchema();

        if ($roleId === 'admin') {
            $sql = "
                SELECT COUNT(*) AS total
                FROM notifications n
                LEFT JOIN notification_reads nr
                  ON nr.notification_id = n.notification_id
                 AND nr.user_id = ?
                WHERE nr.user_id IS NULL
            ";
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, 's', $userId);
        } else {
            $sql = "
                SELECT COUNT(*) AS total
                FROM notifications n
                LEFT JOIN notification_reads nr
                  ON nr.notification_id = n.notification_id
                 AND nr.user_id = ?
                WHERE ((n.target_user_id = ?) OR (n.target_user_id IS NULL AND n.target_role = ?))
                  AND nr.user_id IS NULL
            ";
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $userId, $userId, $roleId);
        }

        if (!$stmt) {
            return 0;
        }

        mysqli_stmt_execute($stmt);
        $rs = mysqli_stmt_get_result($stmt);
        $row = $rs ? mysqli_fetch_assoc($rs) : null;
        mysqli_stmt_close($stmt);

        return (int)($row['total'] ?? 0);
    }

    public function markAsRead($notificationId, $userId) {
        $this->ensureSchema();

        $notificationId = (int)$notificationId;
        $sql = "INSERT IGNORE INTO notification_reads (notification_id, user_id) VALUES (?, ?)";
        $stmt = mysqli_prepare($this->con, $sql);
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'is', $notificationId, $userId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function markAllAsRead($userId, $roleId) {
        $this->ensureSchema();

        if ($roleId === 'admin') {
            $sql = "
                INSERT IGNORE INTO notification_reads (notification_id, user_id)
                SELECT n.notification_id, ?
                FROM notifications n
            ";
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, 's', $userId);
        } else {
            $sql = "
                INSERT IGNORE INTO notification_reads (notification_id, user_id)
                SELECT n.notification_id, ?
                FROM notifications n
                WHERE (n.target_user_id = ?)
                   OR (n.target_user_id IS NULL AND n.target_role = ?)
            ";
            $stmt = mysqli_prepare($this->con, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $userId, $userId, $roleId);
        }

        if (!$stmt) {
            return false;
        }

        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function getRecentForAdmin($limit = 5) {
        $this->ensureSchema();

        $limit = max(1, (int)$limit);
        $sql = "
            SELECT n.notification_id, n.title, n.message, n.created_at,
                   COALESCE(up.name, n.sender_user_id, 'System') AS sender_name,
                   (SELECT COUNT(*) FROM students) AS total_students,
                   (
                      SELECT COUNT(*)
                      FROM notification_reads nr
                      JOIN users u ON u.user_id = nr.user_id
                      WHERE nr.notification_id = n.notification_id
                        AND u.role_id = 'student'
                   ) AS read_students
            FROM notifications n
            LEFT JOIN userprofiles up ON up.user_id = n.sender_user_id
            WHERE n.target_role = 'student' AND n.target_user_id IS NULL
            ORDER BY n.created_at DESC
            LIMIT $limit
        ";

        $rs = mysqli_query($this->con, $sql);
        $data = [];
        if ($rs) {
            while ($row = mysqli_fetch_assoc($rs)) {
                $data[] = $row;
            }
        }
        return $data;
    }

    public function countAdminNotificationsToday($senderUserId = null) {
        $this->ensureSchema();

        if (!empty($senderUserId)) {
            $sql = "
                SELECT COUNT(*) AS total
                FROM notifications
                WHERE target_role = 'student'
                  AND sender_user_id = ?
                  AND DATE(created_at) = CURDATE()
            ";
            $stmt = mysqli_prepare($this->con, $sql);
            if (!$stmt) {
                return 0;
            }
            mysqli_stmt_bind_param($stmt, 's', $senderUserId);
            mysqli_stmt_execute($stmt);
            $rs = mysqli_stmt_get_result($stmt);
            $row = $rs ? mysqli_fetch_assoc($rs) : null;
            mysqli_stmt_close($stmt);
            return (int)($row['total'] ?? 0);
        }

        $sql = "
            SELECT COUNT(*) AS total
            FROM notifications
            WHERE target_role = 'student'
              AND DATE(created_at) = CURDATE()
        ";
        $rs = mysqli_query($this->con, $sql);
        $row = $rs ? mysqli_fetch_assoc($rs) : null;
        return (int)($row['total'] ?? 0);
    }
}
?>