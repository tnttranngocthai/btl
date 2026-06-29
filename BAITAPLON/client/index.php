<?php
/**
 * CLIENT — SPA shell
 *
 * File này chỉ phục vụ giao diện. Client không truy vấn database trực tiếp.
 * Tất cả dữ liệu được lấy qua Backend API: /BAITAPLON/server/api/v1/*.php
 */
http_response_code(200);

function assetVer(string $relPath): string {
    $abs = __DIR__ . '/' . ltrim($relPath, '/');
    return file_exists($abs) ? filemtime($abs) : '1';
}

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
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
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UTT System - Smart Education</title>

    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <link rel="stylesheet" href="/BAITAPLON/client/Public/Css/Chung/main_theme.css?v=<?= assetVer('Public/Css/Chung/main_theme.css') ?>">
    <link rel="stylesheet" href="/BAITAPLON/client/Public/Css/frontend-shell.css?v=<?= assetVer('Public/Css/frontend-shell.css') ?>">
</head>
<body>
    <div id="frontend-root"></div>

    <script>
        window.__UTT_CONTEXT__ = {
            baseUrl: '/BAITAPLON/client',
            apiBase: '/BAITAPLON/server/api/v1',
            page: '',
            userId: '<?= htmlspecialchars($_SESSION['user_id'] ?? '', ENT_QUOTES) ?>',
            roleId: '<?= htmlspecialchars($_SESSION['role_id'] ?? '', ENT_QUOTES) ?>',
            rememberUser: <?= !empty($_COOKIE['remember_user']) ? 'true' : 'false' ?>,
            params: {}
        };
        window.__UTT_FRONTEND__ = {
            baseUrl: '/BAITAPLON/client',
            apiBase: '/BAITAPLON/server/api/v1'
        };
    </script>

    <script src="/BAITAPLON/client/Public/Js/rest-bridge.js?v=<?= assetVer('Public/Js/rest-bridge.js') ?>"></script>
    <script src="/BAITAPLON/client/Public/Js/frontend-routes.js?v=<?= assetVer('Public/Js/frontend-routes.js') ?>"></script>
    <script src="/BAITAPLON/client/Public/Js/frontend-app.js?v=<?= assetVer('Public/Js/frontend-app.js') ?>"></script>
</body>
</html>
