<?php
/**
 * BaseController
 * Contains shared utilities: DB model loader, JSON response, Auth guard, Helpers.
 * Note: connectDB is loaded by api/bootstrap.php before this file is included.
 */

class BaseController
{
    public $apiVersion = 'unversioned';
    protected $apiModel;
    protected $loginModel;
    protected $gradeModel;
    protected $reviewModel;
    protected $adminWorkflowModel;
    protected $adminDepartmentModel;
    protected $adminHocLaiModel;
    protected $profileModel;
    protected $settingsModel;
    protected $notificationModel;
    protected $studentOverviewModel;
    protected $programModel;
    protected $roadmapModel;
    protected $studentTrainingLookupModel;
    protected $adminStudentModel;
    protected $adminTeacherModel;
    protected $adminClassModel;
    protected $adminOfferingSetupModel;
    protected $adminDashboardModel;
    protected $adminWarningModel;
    protected $adminScholarshipModel;
    protected $adminTrainingModel;
    protected $teacherTrainingModel;
    protected $teacherCourseModel;
    protected $teacherStudentManagementModel;
    protected $teacherStatsModel;
    protected $adminCurriculumModel;

    protected function resolveModelFile($model)
    {
        $folders = ["Admin", "GiangVien", "SinhVien", "Chung", ""];
        foreach ($folders as $folder) {
            $path = "./repositories/" . ($folder !== "" ? $folder . "/" : "") . $model . ".php";
            if (file_exists($path)) { return $path; }
        }
        return null;
    }

    public function model($model)
    {
        $modelFile = $this->resolveModelFile($model);
        if ($modelFile === null) { throw new Exception("Model not found: " . $model); }
        include_once $modelFile;
        return new $model;
    }

    public function __construct()
        {
            $this->apiModel = $this->model('Api_m');
            $this->loginModel = $this->model('login_m');
            $this->gradeModel = $this->model('nhapdiemsinhvien_m');
            $this->reviewModel = $this->model('tracuudiem_m');
            $this->adminWorkflowModel = $this->model('Admin_QuyTrinhDiemModel');
            $this->adminDepartmentModel = $this->model('Admin_DepartmentModel');
            $this->adminHocLaiModel = $this->model('Admin_HocLaiModel');
            $this->profileModel = $this->model('profile_m');
            $this->settingsModel = $this->model('cai_dat_m');
            $this->notificationModel = $this->model('Notification_m');
            $this->studentOverviewModel = $this->model('tongquancuahocsinh_m');
            $this->programModel = $this->model('tracuumon_m');
            $this->roadmapModel = $this->model('LoTrinhHocTapModel');
            $this->studentTrainingLookupModel = $this->model('tracuudiemrenluyen_m');
            $this->adminStudentModel = $this->model('Admin_Sinhvien_m');
            $this->adminTeacherModel = $this->model('Admin_Giaovien_m');
            $this->adminClassModel = $this->model('Admin_Lop_m');
            $this->adminOfferingSetupModel = $this->model('Admin_LopHP_m');
            $this->adminDashboardModel = $this->model('Admin_DashboardModel');
            $this->adminWarningModel = $this->model('Admin_CanhBaoModel');
            $this->adminScholarshipModel = $this->model('Admin_HocBongModel');
            $this->adminTrainingModel = $this->model('Admin_DiemRenLuyenModel');
            $this->teacherTrainingModel = $this->model('diemrenluyen_m');
            $this->teacherCourseModel = $this->model('quanlymondangday_m');
            $this->teacherStudentManagementModel = $this->model('quanlysinhvien_m');
            $this->teacherStatsModel = $this->model('thongke_m');
            $this->adminCurriculumModel = $this->model('Admin_CurriculumModel');
        }

    protected function json($data, $status = 200)
        {
            if (!is_array($data)) {
                $data = [
                    'success' => ($status >= 200 && $status < 400),
                    'message' => null,
                    'data' => $data
                ];
            }
    
            if (!array_key_exists('success', $data)) {
                $data['success'] = ($status >= 200 && $status < 400);
            }
            if (!array_key_exists('message', $data)) {
                $data['message'] = null;
            }
            if (!array_key_exists('data', $data)) {
                $data['data'] = null;
            }
            if (!array_key_exists('errors', $data)) {
                $data['errors'] = [];
            }
    
            $meta = [];
            if (isset($data['meta']) && is_array($data['meta'])) {
                $meta = $data['meta'];
            }
            $meta['status_code'] = $status;
            $meta['method'] = $this->getMethod();
            $meta['path'] = $_SERVER['REQUEST_URI'] ?? '/BAITAPLON/server/api/v1';
            $meta['api_version'] = $this->apiVersion;
            $meta['timestamp'] = date('c');
            $data['meta'] = $meta;
    
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

    protected function getRequestData()
        {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            return $_POST;
        }

    protected function getMethod()
        {
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            $override = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '');
            if ($override !== '') {
                $method = $override;
            }
            return $method;
        }

    protected function getBearerToken()
        {
            $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
            if (stripos($header, 'Bearer ') === 0) {
                return trim(substr($header, 7));
            }
            return $_SERVER['HTTP_X_API_TOKEN'] ?? '';
        }

    protected function requireAuth($roleId = '')
        {
            $token = $this->getBearerToken();
            if ($token === '') {
                $this->json([
                    'success' => false,
                    'message' => 'Missing Bearer token.'
                ], 401);
            }
    
            $user = $this->apiModel->getUserByToken($token);
            if (!$user) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid or expired token.'
                ], 401);
            }
    
            if ($roleId !== '' && ($user['role_id'] ?? '') !== $roleId) {
                $this->json([
                    'success' => false,
                    'message' => 'Forbidden for current role.'
                ], 403);
            }
    
            return [$user, $token];
        }

    protected function normalizeScoreValue($value)
        {
            if ($value === null || $value === '') {
                return null;
            }
            if (!is_numeric($value)) {
                return false;
            }
            $score = round((float)$value, 1);
            if ($score < 0) {
                $score = 0.0;
            }
            if ($score > 10) {
                $score = 10.0;
            }
            return $score;
        }

    protected function normalizeTrainingScoreValue($value)
        {
            $score = (int)$value;
            if ($score < 0) {
                return 0;
            }
            if ($score > 20) {
                return 20;
            }
            return $score;
        }

    protected function resultToArray($result)
        {
            if (is_array($result)) {
                return $result;
            }
            if ($result instanceof mysqli_result) {
                return $result->fetch_all(MYSQLI_ASSOC);
            }
            return [];
        }

    protected function resultToRow($result)
        {
            if (is_array($result)) {
                return $result;
            }
            if ($result instanceof mysqli_result && mysqli_num_rows($result) > 0) {
                return mysqli_fetch_assoc($result);
            }
            return null;
        }

    protected function normalizeBoolean($value)
        {
            if (is_bool($value)) {
                return $value;
            }
            $value = strtolower(trim((string)$value));
            return in_array($value, ['1', 'true', 'yes', 'on'], true);
        }

    protected function csvResponse($filename, array $headers, array $rows)
        {
            if (ob_get_length()) {
                ob_end_clean();
            }
            http_response_code(200);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
            exit;
        }

    protected function readSpreadsheetRows(array $fileKeys = ['file'])
        {
            $file = null;
            foreach ($fileKeys as $key) {
                if (isset($_FILES[$key]) && (int)($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) === 0) {
                    $file = $_FILES[$key];
                    break;
                }
            }
    
            if ($file === null) {
                $this->json([
                    'success' => false,
                    'message' => 'No upload file received.'
                ], 422);
            }
    
            $tmpPath = $file['tmp_name'] ?? '';
            $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    
            if ($tmpPath === '' || !is_file($tmpPath)) {
                $this->json([
                    'success' => false,
                    'message' => 'Uploaded file is invalid.'
                ], 422);
            }
    
            if ($ext === 'csv') {
                $rows = [];
                $handle = fopen($tmpPath, 'r');
                if ($handle === false) {
                    $this->json(['success' => false, 'message' => 'Cannot read uploaded CSV file.'], 400);
                }
                while (($row = fgetcsv($handle)) !== false) {
                    $rows[] = $row;
                }
                fclose($handle);
                return $rows;
            }
    
            if (!in_array($ext, ['xls', 'xlsx'], true)) {
                $this->json([
                    'success' => false,
                    'message' => 'Only csv, xls, and xlsx files are supported.'
                ], 422);
            }
    
            $reader = PHPExcel_IOFactory::createReaderForFile($tmpPath);
            $excel = $reader->load($tmpPath);
            return $excel->getSheet(0)->toArray(null, true, true, false);
        }

    protected function notifyGradeUpdated($studentId, $offeringId, $finalScore = null, $source = 'cap nhat diem')
        {
            $sender = $_SESSION['user_id'] ?? 'system';
            $title = 'Cap nhat diem hoc phan';
            $message = 'Diem hoc phan ' . $offeringId . ' vua duoc ' . $source . '.';
            if ($finalScore !== null && $finalScore !== '') {
                $message .= ' Diem cuoi ky hien tai: ' . $finalScore . '.';
            }
            $this->notificationModel->createNotification($title, $message, $sender, 'student', $studentId);
        }

    protected function notifyAdminCorrectionRequest($teacherId, $studentId, $offeringId, $reason)
        {
            $title = 'Yeu cau sua diem sau khi da chot';
            $message = 'Giang vien ' . $teacherId . ' yeu cau sua diem cho sinh vien ' . $studentId . ' tai hoc phan ' . $offeringId . '. Ly do: ' . $reason;
            $this->notificationModel->createNotification($title, $message, $teacherId, 'admin', null);
        }

    protected function notifyDepartmentCorrectionRequest($teacherId, $studentId, $offeringId, $reason, $departmentContext = null)
        {
            $departmentName = $departmentContext['department_name'] ?? 'Bo mon phu trach';
            $title = 'Yeu cau sua diem can duyet bo mon';
            $message = 'Giang vien ' . $teacherId . ' gui yeu cau sua diem cho sinh vien ' . $studentId . ' tai hoc phan ' . $offeringId . '. Don vi xu ly: ' . $departmentName . '. Ly do: ' . $reason;
            $sent = false;
            $departmentId = $departmentContext['department_id'] ?? '';
            if ($departmentId !== '') {
                $heads = $this->gradeModel->getDepartmentHeadUsersByDepartment($departmentId);
                if ($heads && mysqli_num_rows($heads) > 0) {
                    while ($head = mysqli_fetch_assoc($heads)) {
                        if (!empty($head['teacher_id'])) {
                            $this->notificationModel->createNotification($title, $message, $teacherId, 'teacher', $head['teacher_id']);
                            $sent = true;
                        }
                    }
                }
            }
            if (!$sent) {
                $this->notificationModel->createNotification($title, $message . ' Hien bo mon nay chua co truong bo mon, yeu cau da duoc gui den admin de theo doi.', $teacherId, 'admin', null);
            }
        }

    protected function getDepartmentContext($teacherId, $courseId = '')
        {
            if ($courseId === '') {
                return $this->gradeModel->getTeacherPrimaryDepartmentContext($teacherId);
            }
            return $this->gradeModel->getDepartmentContextForCourse($teacherId, $courseId);
        }

    protected function getCurrentTermId()
        {
            return $this->gradeModel->getCurrentActiveTermId();
        }

    protected function isPreviousTermOffering($offeringId)
        {
            $currentTermId = $this->getCurrentTermId();
            if ($currentTermId === null) {
                return false;
            }
            return !$this->gradeModel->isOfferingInTerm($offeringId, $currentTermId);
        }

    protected function getProfilePayloadByRole($user)
        {
            $roleId = $user['role_id'] ?? '';
            if ($roleId === 'student') {
                return $this->apiModel->getStudentProfile($user['user_id']);
            }
            if ($roleId === 'teacher') {
                return $this->apiModel->getTeacherProfile($user['user_id']);
            }
            if ($roleId === 'admin') {
                return $this->apiModel->getAdminProfile($user['user_id']);
            }
            return null;
        }

    protected function updateOwnProfileForRole($expectedRole)
        {
            list($user) = $this->requireAuth($expectedRole);
            $data = $this->getRequestData();
    
            $name = trim($data['name'] ?? '');
            $birthday = trim($data['birthday'] ?? '');
            $gender = trim($data['gender'] ?? '');
            $address = trim($data['address'] ?? '');
            $phone = trim($data['phone'] ?? '');
            $email = trim($data['email'] ?? '');
    
            if ($name === '' || $birthday === '' || $gender === '' || $address === '') {
                $this->json([
                    'success' => false,
                    'message' => 'name, birthday, gender and address are required.'
                ], 422);
            }
    
            $ok = $this->profileModel->updateProfile($user['user_id'], $name, $birthday, $gender, $address, $phone, $email);
            if (!$ok) {
                $this->json([
                    'success' => false,
                    'message' => 'Cannot update profile.'
                ], 500);
            }
    
            $_SESSION['user_name'] = $name;
    
            $this->json([
                'success' => true,
                'message' => 'Profile updated successfully.',
                'data' => $this->getProfilePayloadByRole($user)
            ]);
        }

    protected function getDeviceInfo()
        {
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Khong xac dinh';
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Khong xac dinh';
    
            $device = 'Thiet bi hien tai';
            if (stripos($ua, 'Windows') !== false) {
                $device = 'Windows PC';
            } elseif (stripos($ua, 'Macintosh') !== false) {
                $device = 'Mac';
            } elseif (stripos($ua, 'iPhone') !== false) {
                $device = 'iPhone';
            } elseif (stripos($ua, 'Android') !== false) {
                $device = 'Android';
            } elseif (stripos($ua, 'Linux') !== false) {
                $device = 'Linux';
            }
    
            $browser = 'Trinh duyet';
            if (stripos($ua, 'Edg/') !== false) {
                $browser = 'Microsoft Edge';
            } elseif (stripos($ua, 'Chrome/') !== false) {
                $browser = 'Google Chrome';
            } elseif (stripos($ua, 'Firefox/') !== false) {
                $browser = 'Mozilla Firefox';
            } elseif (stripos($ua, 'Safari/') !== false) {
                $browser = 'Safari';
            }
    
            return [
                'device' => $device,
                'browser' => $browser,
                'ip' => $ip,
                'user_agent' => $ua
            ];
        }

}
