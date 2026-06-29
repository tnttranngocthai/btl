<?php
/**
 * SharedController
 * Handles Settings, Notifications, Profile Avatar, and Terms endpoint.
 */

require_once __DIR__ . '/BaseController.php';

class SharedController extends BaseController
{
    private function projectRoot()
    {
        return dirname(__DIR__);
    }

    private function defaultAvatarPath()
    {
        return '/Public/Picture/avatar/default.png';
    }

    private function avatarApiBasePath()
    {
        return '/api/avatars/';
    }

    private function sanitizeAvatarUserId($userId)
    {
        return preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$userId);
    }

    private function avatarUploadErrorMessage($errorCode)
    {
        switch ((int)$errorCode) {
            case UPLOAD_ERR_OK:
                return '';
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'Dung lượng ảnh đại diện sau khi xử lý vẫn vượt giới hạn cho phép. Vui lòng thử ảnh khác.';
            case UPLOAD_ERR_PARTIAL:
                return 'Tệp avatar được tải lên chưa hoàn tất. Vui lòng thử lại.';
            case UPLOAD_ERR_NO_FILE:
                return 'Vui lòng chọn ảnh đại diện trước khi tải lên.';
            default:
                return 'Không thể nhận tệp avatar từ trình duyệt.';
        }
    }

    private function avatarPublicPath($userId)
    {
        return $this->avatarApiBasePath() . rawurlencode((string)$userId);
    }

    private function resolveAvatarExtension(array $file)
    {
        $name = (string)($file['name'] ?? '');
        $tmpPath = (string)($file['tmp_name'] ?? '');
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowedByExt = [
            'jpg' => 'jpg',
            'jpeg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp'
        ];
        $allowedByMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if ($tmpPath !== '' && is_uploaded_file($tmpPath) && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string)finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if (isset($allowedByMime[$mime])) {
                    return $allowedByMime[$mime];
                }
            }
        }

        return $allowedByExt[$extension] ?? '';
    }

    private function ensureAvatarTargetExists($userId)
    {
        $target = $this->loginModel->getUserById($userId);
        if (!$target) {
            $this->json(['success' => false, 'message' => 'User not found.'], 404);
        }
        return $target;
    }

    private function storeAvatarForUser($userId, $syncSession = false)
    {
        $file = $_FILES['avatar'] ?? null;
        $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (!$file || $uploadError !== UPLOAD_ERR_OK) {
            $this->json(['success' => false, 'message' => $this->avatarUploadErrorMessage($uploadError)], 422);
        }

        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            $this->json(['success' => false, 'message' => 'Dung lượng ảnh đại diện sau khi xử lý vẫn vượt giới hạn cho phép. Vui lòng thử ảnh khác.'], 422);
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $this->json(['success' => false, 'message' => 'Tệp avatar tải lên không hợp lệ.'], 422);
        }

        $ext = $this->resolveAvatarExtension($file);
        if ($ext === '') {
            $this->json(['success' => false, 'message' => 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WEBP.'], 422);
        }

        $avatarBlob = @file_get_contents($tmpPath);
        if ($avatarBlob === false || $avatarBlob === '') {
            $this->json(['success' => false, 'message' => 'Không thể đọc dữ liệu ảnh đại diện.'], 500);
        }

        $avatarPath = $this->avatarPublicPath($userId);
        $avatarMime = $ext === 'png'
            ? 'image/png'
            : ($ext === 'webp' ? 'image/webp' : 'image/jpeg');
        $saved = $this->profileModel->avatarExists($userId)
            ? $this->profileModel->updateAvatar($userId, $avatarPath, $avatarBlob, $avatarMime)
            : $this->profileModel->insertAvatar($userId, $avatarPath, $avatarBlob, $avatarMime);
        if (!$saved) {
            $this->json(['success' => false, 'message' => 'Không thể cập nhật hồ sơ avatar trong cơ sở dữ liệu.'], 500);
        }

        $resolvedPath = $this->profileModel->getAvtById($userId);
        if ($resolvedPath === '' || $resolvedPath === null) {
            $resolvedPath = $avatarPath;
        }
        if ($syncSession) {
            $_SESSION['avatar'] = $resolvedPath;
        }

        return $resolvedPath;
    }

    private function removeAvatarForUser($userId, $syncSession = false)
    {
        $this->profileModel->deleteAvatar($userId);
        if ($syncSession) {
            $_SESSION['avatar'] = $this->defaultAvatarPath();
        }
        return $this->defaultAvatarPath();
    }

    public function serveAvatar($userId)
    {
        $this->ensureAvatarTargetExists($userId);

        $record = null;
        $rs = $this->profileModel->getAvatarByUserId($userId);
        if ($rs instanceof mysqli_result && mysqli_num_rows($rs) > 0) {
            $record = mysqli_fetch_assoc($rs);
        }

        $avatarBlob = $record['avatar_blob'] ?? null;
        $avatarMime = trim((string)($record['avatar_mime'] ?? ''));
        if ($avatarBlob !== null && $avatarBlob !== '') {
            header('Content-Type: ' . ($avatarMime !== '' ? $avatarMime : 'image/jpeg'));
            header('Content-Length: ' . (string)strlen($avatarBlob));
            header('Cache-Control: public, max-age=300');
            echo $avatarBlob;
            exit;
        }

        $file = $this->projectRoot() . $this->defaultAvatarPath();
        if (!is_file($file)) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: image/png');
        header('Content-Length: ' . (string)filesize($file));
        header('Cache-Control: public, max-age=300');
        readfile($file);
        exit;
    }

    public function apiInfo()
        {
            $this->json([
                'success' => true,
                'message' => 'BAITAPLON REST API is available.',
                'data' => [
                    'service' => 'BAITAPLON REST API',
                    'canonical_base' => '/server/api/v1',
                    'default_version' => 'v1',
                    'available_versions' => ['v1'],
                    'routing' => [
                        'style' => 'endpoint files with route map',
                        'route_map' => '/server/routes/api_routes.php',
                        'note' => 'Client gọi các file endpoint trong /server/api/v1. Route map dùng để mô tả URL nào đi tới controller nào.'
                    ],
                    'response_format' => [
                        'success' => 'boolean',
                        'message' => 'string|null',
                        'data' => 'mixed',
                        'errors' => 'array',
                        'meta' => [
                            'status_code' => 'number',
                            'method' => 'GET|POST|PUT|PATCH|DELETE',
                            'path' => 'request URI',
                            'api_version' => 'v1',
                            'timestamp' => 'ISO-8601'
                        ]
                    ],
                    'auth' => [
                        'login' => 'POST /server/api/v1/auth/login.php',
                        'me' => 'GET /server/api/v1/auth/me.php',
                        'logout' => 'POST /server/api/v1/auth/logout.php'
                    ],
                    'examples' => [
                        'list_students' => 'GET /server/api/v1/admins/students.php',
                        'student_detail' => 'GET /server/api/v1/admins/students.php?student_id=SV001',
                        'create_student' => 'POST /server/api/v1/admins/students.php',
                        'update_student' => 'PATCH /server/api/v1/admins/students.php?student_id=SV001',
                        'delete_student' => 'DELETE /server/api/v1/admins/students.php?student_id=SV001'
                    ]
                ]
            ]);
        }

    public function Get_data()
        {
            $this->apiInfo();
        }

    public function mySettings()
        {
            list($user) = $this->requireAuth();
            $this->json([
                'success' => true,
                'data' => [
                    'preferences' => $this->settingsModel->getByUserId($user['user_id']),
                    'device_info' => $this->getDeviceInfo()
                ]
            ]);
        }

    public function updateMySettings()
        {
            list($user) = $this->requireAuth();
            $data = $this->getRequestData();
            $showEmail = $this->normalizeBoolean($data['show_email'] ?? false) ? 1 : 0;
            $loginAlert = $this->normalizeBoolean($data['login_alert'] ?? false) ? 1 : 0;
    
            $ok = $this->settingsModel->saveByUserId($user['user_id'], $showEmail, $loginAlert);
            if (!$ok) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot save settings.'
                ], 500);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Settings updated successfully.',
                'data' => $this->settingsModel->getByUserId($user['user_id'])
            ]);
        }

    public function myNotifications()
        {
            list($user) = $this->requireAuth();
            $limit = max(1, (int)($_GET['limit'] ?? 10));
            $this->json([
                'success' => true,
                'data' => $this->notificationModel->getForUser($user['user_id'], $user['role_id'], $limit),
                'meta' => [
                    'unread_count' => $this->notificationModel->countUnreadForUser($user['user_id'], $user['role_id'])
                ]
            ]);
        }

    public function markAllNotificationsRead()
        {
            list($user) = $this->requireAuth();
            $ok = $this->notificationModel->markAllAsRead($user['user_id'], $user['role_id']);
            if (!$ok) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot mark all notifications as read.'
                ], 500);
            }
            $this->json([
                'success' => true,
                'message' => 'All notifications marked as read.',
                'data' => ['user_id' => $user['user_id']]
            ]);
        }

    public function markNotificationRead($notificationId)
        {
            list($user) = $this->requireAuth();
            $ok = $this->notificationModel->markAsRead((int)$notificationId, $user['user_id']);
            if (!$ok) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot mark notification as read.'
                ], 500);
            }
            $this->json([
                'success' => true,
                'message' => 'Notification marked as read.',
                'data' => ['notification_id' => (int)$notificationId]
            ]);
        }

    public function sendNotification()
        {
            list($user) = $this->requireAuth('admin');
            $data = $this->getRequestData();
            $title = trim($data['title'] ?? '');
            $message = trim($data['message'] ?? '');
            $targetRole = trim($data['target_role'] ?? 'student');
            $targetUserId = trim($data['target_user_id'] ?? '');
            if ($title === '' || $message === '') {
                $this->json(['success' => false, 'message' => 'title and message are required.'], 422);
            }
            $ok = $this->notificationModel->createNotification($title, $message, $user['user_id'], $targetRole, $targetUserId === '' ? null : $targetUserId);
            if (!$ok) {
                $this->json(['success' => false, 'message' => 'Cannot send notification.'], 500);
            }
            $this->json([
                'success' => true,
                'message' => 'Notification sent successfully.'
            ], 201);
        }

    public function uploadAvatar()
        {
            list($user) = $this->requireAuth();
            $avatarPath = $this->storeAvatarForUser($user['user_id'], true);
            $this->json([
                'success' => true,
                'message' => 'Avatar updated successfully.',
                'data' => ['avatar' => $avatarPath]
            ]);
        }

    public function deleteAvatar()
        {
            list($user) = $this->requireAuth();
            $avatarPath = $this->removeAvatarForUser($user['user_id'], true);
            $this->json([
                'success' => true,
                'message' => 'Avatar deleted successfully.',
                'data' => ['avatar' => $avatarPath]
            ]);
        }

    public function adminUploadUserAvatar($userId)
        {
            $this->requireAuth('admin');
            $this->ensureAvatarTargetExists($userId);
            $avatarPath = $this->storeAvatarForUser($userId, false);
            $this->json([
                'success' => true,
                'message' => 'Avatar updated successfully.',
                'data' => [
                    'user_id' => $userId,
                    'avatar' => $avatarPath
                ]
            ]);
        }

    public function adminDeleteUserAvatar($userId)
        {
            $this->requireAuth('admin');
            $this->ensureAvatarTargetExists($userId);
            $avatarPath = $this->removeAvatarForUser($userId, false);
            $this->json([
                'success' => true,
                'message' => 'Avatar deleted successfully.',
                'data' => [
                    'user_id' => $userId,
                    'avatar' => $avatarPath
                ]
            ]);
        }

    public function previewProfileImport()
        {
            list($user) = $this->requireAuth();
            $rows = $this->readSpreadsheetRows(['file', 'txtfile']);
            if (count($rows) < 2) {
                $this->json(['success' => false, 'message' => 'Spreadsheet does not contain preview data.'], 422);
            }
    
            if ($user['role_id'] === 'student') {
                $profile = $this->resultToRow($this->profileModel->getUserprofilesById($user['user_id']));
            } elseif ($user['role_id'] === 'teacher') {
                $profile = $this->resultToRow($this->profileModel->getUserprofilesTeacherById($user['user_id']));
            } else {
                $profile = $this->resultToRow($this->profileModel->getUserprofilesAdminById($user['user_id']));
            }
    
            if (!$profile) {
                $this->json(['success' => false, 'message' => 'Profile not found.'], 404);
            }
    
            $row = $rows[1] ?? [];
            if (($rows[1][0] ?? '') === '' && isset($rows[2])) {
                $row = $rows[2];
            }
    
            $preview = $profile;
            if (trim((string)($row[0] ?? '')) !== '') {
                $preview['name'] = trim((string)$row[0]);
            }
            if (trim((string)($row[1] ?? '')) !== '') {
                $preview['birthday'] = date('Y-m-d', strtotime((string)$row[1]));
            }
            if (trim((string)($row[2] ?? '')) !== '') {
                $preview['gender'] = trim((string)$row[2]);
            }
            if (trim((string)($row[3] ?? '')) !== '') {
                $preview['address'] = trim((string)$row[3]);
            }
    
            $this->json([
                'success' => true,
                'message' => 'Profile import preview generated successfully.',
                'data' => [
                    'original' => $profile,
                    'preview' => $preview
                ]
            ]);
        }

    public function terms()
        {
            $this->json([
                'success' => true,
                'data' => $this->apiModel->getTerms()
            ]);
        }

    public function updateStudentProfile()
        {
            $this->updateOwnProfileForRole('student');
        }

    public function updateTeacherProfile()
        {
            $this->updateOwnProfileForRole('teacher');
        }

    public function updateAdminProfile()
        {
            $this->updateOwnProfileForRole('admin');
        }

}
