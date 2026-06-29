<?php
class login_m extends connectDB
{
    private static $rememberSchemaReady = false;

    private function ensureRememberTokenSchema()
    {
        if (self::$rememberSchemaReady) {
            return;
        }

        mysqli_query($this->con, "CREATE TABLE IF NOT EXISTS remember_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id VARCHAR(100) NOT NULL,
            token_hash CHAR(64) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            last_used_at DATETIME NULL,
            UNIQUE KEY uniq_remember_token_hash (token_hash),
            INDEX idx_remember_tokens_user (user_id),
            INDEX idx_remember_tokens_expiry (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        self::$rememberSchemaReady = true;
    }

    private function isPasswordHash($value)
    {
        return is_string($value) && preg_match('/^\$(2y|argon2i|argon2id)\$/', $value) === 1;
    }

    private function verifyStoredPassword($plainPassword, $storedPassword)
    {
        $plainPassword = (string)$plainPassword;
        $storedPassword = (string)$storedPassword;

        if ($storedPassword === '') {
            return false;
        }

        if ($this->isPasswordHash($storedPassword)) {
            return password_verify($plainPassword, $storedPassword);
        }

        return hash_equals($storedPassword, $plainPassword);
    }

    private function shouldUpgradePasswordHash($storedPassword)
    {
        return !$this->isPasswordHash($storedPassword)
            || password_needs_rehash((string)$storedPassword, PASSWORD_DEFAULT);
    }

    public function hashPassword($plainPassword)
    {
        return password_hash((string)$plainPassword, PASSWORD_DEFAULT);
    }

    public function updatePasswordByUserId($userId, $newPassword)
    {
        $passwordHash = $this->hashPassword($newPassword);
        $sql = "UPDATE users SET password = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $passwordHash, $userId);
        return mysqli_stmt_execute($stmt);
    }

    function checkLogin($username, $password)
    {
        $sql = "SELECT * FROM users WHERE user_id = ? OR email = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $username, $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            if ($this->verifyStoredPassword($password, $user['password'] ?? '')) {
                if ($this->shouldUpgradePasswordHash($user['password'] ?? '')) {
                    $this->updatePasswordByUserId($user['user_id'], $password);
                }
                return $user;
            }
        }

        return false;
    }

    public function verifyUserPassword($userId, $password)
    {
        $sql = "SELECT password FROM users WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $userId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (!$result || mysqli_num_rows($result) === 0) {
            return false;
        }

        $row = mysqli_fetch_assoc($result);
        $storedPassword = $row['password'] ?? '';
        if (!$this->verifyStoredPassword($password, $storedPassword)) {
            return false;
        }

        if ($this->shouldUpgradePasswordHash($storedPassword)) {
            $this->updatePasswordByUserId($userId, $password);
        }

        return true;
    }

    public function checkIdentity($identifier)
    {
        $sql = "SELECT u.*, up.name
                FROM users u
                LEFT JOIN userprofiles up ON up.user_id = u.user_id
                WHERE u.user_id = ? OR u.email = ?
                LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $identifier, $identifier);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result && mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
        return false;
    }

    public function getUserById($user_id)
    {
        $sql = "SELECT * FROM users WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result && mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
        return false;
    }

    public function resetPassword($identifier, $new_pwd)
    {
        $passwordHash = $this->hashPassword($new_pwd);
        $sql = "UPDATE users SET password = ? WHERE user_id = ? OR email = ?";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 'sss', $passwordHash, $identifier, $identifier);
        return mysqli_stmt_execute($stmt);
    }

    public function issueRememberToken($userId, $days = 30)
    {
        $this->ensureRememberTokenSchema();
        try {
            $plainToken = bin2hex(random_bytes(32));
        } catch (Throwable $e) {
            return false;
        }
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = date('Y-m-d H:i:s', time() + ((int)$days * 86400));

        $sql = "INSERT INTO remember_tokens (user_id, token_hash, expires_at)
                VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 'sss', $userId, $tokenHash, $expiresAt);
        if (!mysqli_stmt_execute($stmt)) {
            return false;
        }

        return [
            'token' => $plainToken,
            'expires_at' => $expiresAt
        ];
    }

    public function getUserByRememberToken($token)
    {
        $this->ensureRememberTokenSchema();
        $this->purgeExpiredRememberTokens();

        $tokenHash = hash('sha256', (string)$token);
        $sql = "SELECT u.*
                FROM remember_tokens rt
                JOIN users u ON u.user_id = rt.user_id
                WHERE rt.token_hash = ?
                  AND rt.expires_at >= NOW()
                LIMIT 1";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $tokenHash);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (!$result || mysqli_num_rows($result) === 0) {
            return false;
        }

        $user = mysqli_fetch_assoc($result);
        $touchSql = "UPDATE remember_tokens SET last_used_at = NOW() WHERE token_hash = ?";
        $touchStmt = mysqli_prepare($this->con, $touchSql);
        mysqli_stmt_bind_param($touchStmt, 's', $tokenHash);
        mysqli_stmt_execute($touchStmt);

        return $user;
    }

    public function revokeRememberToken($token)
    {
        $this->ensureRememberTokenSchema();
        $tokenHash = hash('sha256', (string)$token);
        $sql = "DELETE FROM remember_tokens WHERE token_hash = ?";
        $stmt = mysqli_prepare($this->con, $sql);
        mysqli_stmt_bind_param($stmt, 's', $tokenHash);
        return mysqli_stmt_execute($stmt);
    }

    public function purgeExpiredRememberTokens()
    {
        $this->ensureRememberTokenSchema();
        return mysqli_query($this->con, "DELETE FROM remember_tokens WHERE expires_at < NOW()");
    }
}
?>
