<?php
/**
 * API Bootstrap — dùng cho mô hình client-server.
 * Mỗi endpoint trong api/v1 include file này, nạp route map, models và controller rồi trả JSON.
 */

$APP_ROOT = dirname(__DIR__);
chdir($APP_ROOT);

$debug = getenv('BAITAPLON_DEBUG') === '1';
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');

if (!defined('BAITAPLON_SESSION_DIR')) {
    define('BAITAPLON_SESSION_DIR', $APP_ROOT . '/var/sessions');
}
if (!is_dir(BAITAPLON_SESSION_DIR)) {
    @mkdir(BAITAPLON_SESSION_DIR, 0777, true);
}
if (is_dir(BAITAPLON_SESSION_DIR) && is_writable(BAITAPLON_SESSION_DIR)) {
    session_save_path(BAITAPLON_SESSION_DIR);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With, X-HTTP-Method-Override, X-API-Token');
header('Access-Control-Max-Age: 86400');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    require_once $APP_ROOT . '/config/connectDB.php';

    // Entity/model layer: mô tả cấu trúc dữ liệu nghiệp vụ.
    foreach (glob($APP_ROOT . '/models/*.php') as $entityFile) {
        require_once $entityFile;
    }

    // Route map: dùng để ghi nhận endpoint -> controller trong meta/log/báo cáo.
    require_once $APP_ROOT . '/routes/RouteRegistry.php';
    $GLOBALS['BAITAPLON_API_ROUTES'] = require $APP_ROOT . '/routes/api_routes.php';
    $GLOBALS['BAITAPLON_ROUTE_REGISTRY'] = new RouteRegistry($GLOBALS['BAITAPLON_API_ROUTES']);

    @include_once $APP_ROOT . '/Public/Classes/PHPExcel.php';
    @include_once $APP_ROOT . '/Public/Classes/PHPExcel/IOFactory.php';

    require_once $APP_ROOT . '/controllers/AuthController.php';
    require_once $APP_ROOT . '/controllers/SharedController.php';
    require_once $APP_ROOT . '/controllers/StudentController.php';
    require_once $APP_ROOT . '/controllers/TeacherController.php';
    require_once $APP_ROOT . '/controllers/AdminController.php';
} catch (Throwable $e) {
    api_json([
        'success' => false,
        'message' => api_public_error_message($e),
        'data' => null,
        'errors' => $debug ? ['exception' => $e->getMessage()] : []
    ], 500);
}

function api_method()
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $override = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '');
    return $override !== '' ? $override : $method;
}


function api_route_info()
{
    $registry = $GLOBALS['BAITAPLON_ROUTE_REGISTRY'] ?? null;
    if ($registry instanceof RouteRegistry) {
        return $registry->findByRequestUri($_SERVER['REQUEST_URI'] ?? '');
    }
    return null;
}

function api_json($data, $status = 200)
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
    $routeInfo = api_route_info();
    $routeMeta = [];
    if (is_array($routeInfo)) {
        $routeMeta = [
            'route_name' => $routeInfo['name'] ?? '',
            'resource' => $routeInfo['resource'] ?? '',
            'controller' => $routeInfo['controller'] ?? '',
            'endpoint' => $routeInfo['endpoint'] ?? ''
        ];
    }

    $data['meta'] = array_merge($data['meta'] ?? [], [
        'status_code' => $status,
        'method' => api_method(),
        'path' => $_SERVER['REQUEST_URI'] ?? '',
        'api_version' => 'v1',
        'timestamp' => date('c'),
        'routing_style' => 'client-server-endpoints-with-route-map',
        'route' => $routeMeta
    ]);

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_public_error_message(Throwable $e)
{
    $debug = getenv('BAITAPLON_DEBUG') === '1';
    if ($debug) {
        return $e->getMessage();
    }
    $message = $e->getMessage();
    if (stripos($message, 'Database connection failed') !== false) {
        return 'Khong ket noi duoc co so du lieu. Hay kiem tra MySQL/XAMPP.';
    }
    return 'API dang gap loi noi bo.';
}

function api_controller($className)
{
    try {
        $controller = new $className();
        if (property_exists($controller, 'apiVersion')) {
            $controller->apiVersion = 'v1';
        }
        return $controller;
    } catch (Throwable $e) {
        api_json([
            'success' => false,
            'message' => api_public_error_message($e),
            'errors' => getenv('BAITAPLON_DEBUG') === '1' ? ['exception' => $e->getMessage()] : []
        ], 500);
    }
}

function api_allow($allowedMethods)
{
    $allowedMethods = array_values(array_map('strtoupper', (array)$allowedMethods));
    if (!in_array(api_method(), $allowedMethods, true)) {
        header('Allow: ' . implode(', ', $allowedMethods));
        api_json([
            'success' => false,
            'message' => 'HTTP method khong duoc ho tro cho endpoint nay.',
            'data' => [
                'method' => api_method(),
                'allowed_methods' => $allowedMethods
            ]
        ], 405);
    }
}

function api_param($name, $aliases = [])
{
    $keys = array_merge([$name], (array)$aliases);
    foreach ($keys as $key) {
        if (isset($_GET[$key]) && trim((string)$_GET[$key]) !== '') {
            return trim((string)$_GET[$key]);
        }
    }
    return '';
}

function api_require_param($name, $aliases = [])
{
    $value = api_param($name, $aliases);
    if ($value === '') {
        api_json([
            'success' => false,
            'message' => 'Thieu tham so bat buoc: ' . $name,
            'errors' => [$name => 'required']
        ], 400);
    }
    return $value;
}

function api_action()
{
    $raw = $_GET['action'] ?? '';
    if ($raw === '') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (is_array($body)) {
            $raw = $body['action'] ?? $body['status'] ?? $body['state'] ?? $body['decision'] ?? '';
        }
    }
    $action = strtolower(str_replace('-', '_', trim((string)$raw)));
    $aliases = [
        'approved' => 'approve',
        'rejected' => 'reject',
        'submitted' => 'submit',
        'reopen' => 'request_reopen',
        'reopened' => 'request_reopen',
        'read' => 'read',
        'read_all' => 'read_all',
        'forwarded' => 'forward',
        'finalized' => 'finalize'
    ];
    return $aliases[$action] ?? $action;
}

function api_invalid_action($allowed)
{
    api_json([
        'success' => false,
        'message' => 'Action khong hop le cho endpoint nay.',
        'errors' => ['action' => 'Allowed values: ' . implode(', ', (array)$allowed)]
    ], 422);
}

function api_call($callable)
{
    try {
        $callable();
    } catch (Throwable $e) {
        api_json([
            'success' => false,
            'message' => api_public_error_message($e),
            'errors' => getenv('BAITAPLON_DEBUG') === '1' ? ['exception' => $e->getMessage()] : []
        ], 500);
    }
}
