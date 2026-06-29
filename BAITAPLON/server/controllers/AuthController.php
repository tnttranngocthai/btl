<?php
/**
 * AuthController
 * Handles Login, Logout, Password Reset, Me, Session Token.
 */

require_once __DIR__ . '/BaseController.php';

class AuthController extends BaseController
{
    private function resolveAvatarPath($userId)
        {
            $avatar = $this->profileModel->getAvtById($userId);
            return trim((string)$avatar) !== ''
                ? $avatar
                : '/Public/Picture/avatar/default.png';
        }

    private function isHttps()
        {
            return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        }

    private function cookieOptions($expires)
        {
            return [
                'expires' => $expires,
                'path' => '/',
                'secure' => $this->isHttps(),
                'httponly' => true,
                'samesite' => 'Lax'
            ];
        }

    private function setRememberCookie($token, $expiresAt)
        {
            setcookie('remember_user', $token, $this->cookieOptions($expiresAt));
        }

    private function clearRememberCookie()
        {
            setcookie('remember_user', '', $this->cookieOptions(time() - 3600));
        }

    public function login()
        {
            $data = $this->getRequestData();
            $username = trim($data['username'] ?? $data['user_id'] ?? '');
            $password = trim($data['password'] ?? '');
            $remember = !empty($data['remember']);
    
            if ($username === '' || $password === '') {
                $this->json([
                    'success' => false,
                    'message' => 'username and password are required.'
                ], 422);
            }
    
            $user = $this->loginModel->checkLogin($username, $password);
            if (!$user) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid credentials.'
                ], 401);
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['avatar'] = $this->resolveAvatarPath($user['user_id']);

            if (!empty($_COOKIE['remember_user'])) {
                $this->loginModel->revokeRememberToken((string)$_COOKIE['remember_user']);
            }
    
            if ($remember) {
                $rememberToken = $this->loginModel->issueRememberToken($user['user_id']);
                if ($rememberToken) {
                    $this->setRememberCookie(
                        $rememberToken['token'],
                        strtotime($rememberToken['expires_at'])
                    );
                } else {
                    $this->clearRememberCookie();
                }
            } else {
                $this->clearRememberCookie();
            }
    
            $tokenData = $this->apiModel->issueToken($user['user_id'], $user['role_id']);
            if (!$tokenData) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot issue API token.'
                ], 500);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Login successful.',
                'token_type' => 'Bearer',
                'access_token' => $tokenData['token'],
                'expires_at' => $tokenData['expires_at'],
                'user' => [
                    'user_id' => $user['user_id'],
                    'email' => $user['email'],
                    'role_id' => $user['role_id'],
                    'avatar' => $_SESSION['avatar']
                ]
            ]);
        }

    public function logout()
        {
            list($user, $token) = $this->requireAuth();
            $this->apiModel->revokeToken($token);
            if (!empty($_COOKIE['remember_user'])) {
                $this->loginModel->revokeRememberToken((string)$_COOKIE['remember_user']);
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', [
                        'expires' => time() - 42000,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => 'Lax'
                    ]);
                }
                session_destroy();
            }
            $this->clearRememberCookie();
            $this->json([
                'success' => true,
                'message' => 'Token revoked.',
                'user_id' => $user['user_id']
            ]);
        }

    public function changePassword()
        {
            list($user) = $this->requireAuth();
            $data = $this->getRequestData();
    
            $currentPassword = trim($data['current_password'] ?? '');
            $newPassword = trim($data['new_password'] ?? '');
            $confirmPassword = trim($data['confirm_password'] ?? '');
    
            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                $this->json([
                    'success' => false,
                    'message' => 'current_password, new_password and confirm_password are required.'
                ], 422);
            }
            if ($newPassword !== $confirmPassword) {
                $this->json([
                    'success' => false,
                    'message' => 'confirm_password does not match new_password.'
                ], 422);
            }

            if (!$this->loginModel->verifyUserPassword($user['user_id'], $currentPassword)) {
                $this->json([
                    'success' => false,
                    'message' => 'Current password is incorrect.'
                ], 403);
            }

            $ok = $this->loginModel->updatePasswordByUserId($user['user_id'], $newPassword);
            if (!$ok) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot change password.'
                ], 500);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Password changed successfully.',
                'data' => ['user_id' => $user['user_id']]
            ]);
        }

    public function requestPasswordReset()
        {
            $data = $this->getRequestData();
            $identifier = trim($data['identifier'] ?? '');
            if ($identifier === '') {
                $this->json(['success' => false, 'message' => 'identifier is required.'], 422);
            }
            $user = $this->loginModel->checkIdentity($identifier);
            if (!$user) {
                $this->json(['success' => false, 'message' => 'Account not found.'], 404);
            }
            $code = (string)rand(100000, 999999);
            $_SESSION['reset_code'] = $code;
            $_SESSION['reset_user_id'] = $user['user_id'];
            $_SESSION['reset_identity'] = $identifier;
            $_SESSION['reset_code_expires_at'] = time() + (10 * 60);
            unset($_SESSION['can_reset']);
            $email = $user['email'] ?? '';
            $maskedEmail = '';
            if ($email !== '') {
                $parts = explode('@', $email);
                $maskedEmail = substr($parts[0], 0, 2) . '****@' . ($parts[1] ?? '');
            }
            $this->json([
                'success' => true,
                'message' => 'Reset code issued successfully.',
                'data' => [
                    'user_id' => $user['user_id'],
                    'masked_email' => $maskedEmail,
                    'expires_at' => date('c', (int)$_SESSION['reset_code_expires_at'])
                ]
            ]);
        }

    public function forgotPasswordState()
        {
            $userId = trim($_SESSION['reset_user_id'] ?? '');
            $hasCode = !empty($_SESSION['reset_code']);
            $canReset = !empty($_SESSION['can_reset']);
            $expiresAt = (int)($_SESSION['reset_code_expires_at'] ?? 0);
    
            $user = null;
            $maskedEmail = '';
            if ($userId !== '') {
                $user = $this->loginModel->checkIdentity($userId);
                $email = trim($user['email'] ?? '');
                if ($email !== '') {
                    $parts = explode('@', $email);
                    $maskedEmail = substr($parts[0], 0, 2) . '****@' . ($parts[1] ?? '');
                }
            }
    
            $this->json([
                'success' => true,
                'data' => [
                    'has_reset_request' => ($userId !== '' && ($hasCode || $canReset)),
                    'can_reset' => $canReset,
                    'user_id' => $userId,
                    'name' => $user['name'] ?? '',
                    'masked_email' => $maskedEmail,
                    'expires_at' => $expiresAt > 0 ? date('c', $expiresAt) : null
                ]
            ]);
        }

    public function verifyPasswordResetCode()
        {
            $data = $this->getRequestData();
            $code = trim($data['otp_code'] ?? $data['code'] ?? '');
            if ($code === '') {
                $this->json(['success' => false, 'message' => 'otp_code is required.'], 422);
            }
            if (empty($_SESSION['reset_user_id']) || empty($_SESSION['reset_code'])) {
                $this->json(['success' => false, 'message' => 'Reset flow has not been initialized.'], 403);
            }
            if ((int)($_SESSION['reset_code_expires_at'] ?? 0) < time()) {
                unset($_SESSION['reset_code'], $_SESSION['reset_code_expires_at'], $_SESSION['can_reset']);
                $this->json(['success' => false, 'message' => 'Reset code has expired.'], 403);
            }
            if (!hash_equals((string)$_SESSION['reset_code'], $code)) {
                $this->json(['success' => false, 'message' => 'Reset code is invalid.'], 403);
            }
            $_SESSION['can_reset'] = true;
            $this->json([
                'success' => true,
                'message' => 'Reset code verified successfully.',
                'data' => ['user_id' => $_SESSION['reset_user_id']]
            ]);
        }

    public function resetForgottenPassword()
        {
            $data = $this->getRequestData();
            $newPassword = trim($data['new_password'] ?? '');
            $confirmPassword = trim($data['confirm_password'] ?? '');
            if ($newPassword === '' || $confirmPassword === '') {
                $this->json(['success' => false, 'message' => 'new_password and confirm_password are required.'], 422);
            }
            if ($newPassword !== $confirmPassword) {
                $this->json(['success' => false, 'message' => 'confirm_password does not match new_password.'], 422);
            }
            if (empty($_SESSION['can_reset']) || empty($_SESSION['reset_user_id'])) {
                $this->json(['success' => false, 'message' => 'Reset flow not verified.'], 403);
            }
            if ((int)($_SESSION['reset_code_expires_at'] ?? 0) < time()) {
                unset($_SESSION['reset_code'], $_SESSION['reset_user_id'], $_SESSION['reset_identity'], $_SESSION['reset_code_expires_at'], $_SESSION['can_reset']);
                $this->json(['success' => false, 'message' => 'Reset code has expired.'], 403);
            }
            $ok = $this->loginModel->resetPassword($_SESSION['reset_user_id'], $newPassword);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot reset password.'], 500);
            }
            unset($_SESSION['reset_code'], $_SESSION['reset_user_id'], $_SESSION['reset_identity'], $_SESSION['reset_code_expires_at'], $_SESSION['can_reset']);
            $this->json([
                'success' => true,
                'message' => 'Password reset successfully.'
            ]);
        }

    public function sessionToken()
        {
            $userId = trim($_SESSION['user_id'] ?? '');
            $roleId = trim($_SESSION['role_id'] ?? '');
            $email = trim($_SESSION['email'] ?? '');
    
            if ($userId === '' || $roleId === '') {
                $this->json([
                    'success' => false,
                    'message' => 'No active web session.'
                ], 401);
            }
    
            $tokenData = $this->apiModel->issueToken($userId, $roleId);
            if (!$tokenData) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot issue API token from current session.'
                ], 500);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Session token issued successfully.',
                'token_type' => 'Bearer',
                'access_token' => $tokenData['token'],
                'expires_at' => $tokenData['expires_at'],
                'user' => [
                    'user_id' => $userId,
                    'email' => $email,
                    'role_id' => $roleId,
                    'avatar' => $this->resolveAvatarPath($userId)
                ]
            ]);
        }

    public function me()
        {
            list($user) = $this->requireAuth();
            $user['avatar'] = $this->resolveAvatarPath($user['user_id'] ?? '');
            $this->json([
                'success' => true,
                'data' => $user
            ]);
        }

}
