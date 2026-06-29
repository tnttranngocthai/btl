<?php
class cai_dat_m extends connectDB {
    private static $schemaReady = false;

    private function ensureSchema() {
        if (self::$schemaReady) {
            return;
        }

        $sql = "
            CREATE TABLE IF NOT EXISTS user_settings (
                user_id VARCHAR(100) PRIMARY KEY,
                show_email TINYINT(1) NOT NULL DEFAULT 1,
                login_alert TINYINT(1) NOT NULL DEFAULT 1,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_user_settings_user
                    FOREIGN KEY (user_id) REFERENCES users(user_id)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";

        mysqli_query($this->con, $sql);
        self::$schemaReady = true;
    }

    public function getByUserId($user_id) {
        $this->ensureSchema();

        $sql = "SELECT user_id, show_email, login_alert FROM user_settings WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        if (!$stmt) {
            return [
                'show_email' => 1,
                'login_alert' => 1
            ];
        }

        mysqli_stmt_bind_param($stmt, 's', $user_id);
        mysqli_stmt_execute($stmt);
        $rs = mysqli_stmt_get_result($stmt);
        $row = $rs ? mysqli_fetch_assoc($rs) : null;
        mysqli_stmt_close($stmt);

        if (!$row) {
            return [
                'show_email' => 1,
                'login_alert' => 1
            ];
        }

        return [
            'show_email' => (int)$row['show_email'],
            'login_alert' => (int)$row['login_alert']
        ];
    }

    public function saveByUserId($user_id, $show_email, $login_alert) {
        $this->ensureSchema();

        $show_email = (int)$show_email;
        $login_alert = (int)$login_alert;

        $sql = "
            INSERT INTO user_settings (user_id, show_email, login_alert)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
                show_email = VALUES(show_email),
                login_alert = VALUES(login_alert)
        ";

        $stmt = mysqli_prepare($this->con, $sql);
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'sii', $user_id, $show_email, $login_alert);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $ok;
    }
}
?>