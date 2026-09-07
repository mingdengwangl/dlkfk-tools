<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'adlkwl88');
define('DB_USER', 'adlkwl88');
define('DB_PASS', 'adlkwl88');
define('DB_PREFIX', 'vk_');

define('SITE_URL', 'https://www.adlkwl.com');
define('AUTH_SALT', 'a7f3e9b2c1d4f6e8a0b5c3d7e9f1a2b4c6d8e0f3a5b7c9d1e3f5a7b9c1d3e5f7');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

date_default_timezone_set('Asia/Shanghai');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
$_logDir = ROOT_PATH . '/logs';
if (!is_dir($_logDir)) @mkdir($_logDir, 0755, true);
if (is_dir($_logDir) && is_writable($_logDir)) {
    ini_set('error_log', $_logDir . '/php_error.log');
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
        . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
        . "img-src 'self' data: https:; "
        . "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net; "
        . "connect-src 'self'; "
        . "frame-ancestors 'self'; "
        . "base-uri 'self'; "
        . "form-action 'self' https:");
}

// 修复secure参数自动识别HTTPS
session_set_cookie_params([
    'lifetime' => 7200,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) === 'on',
    'httponly' => true,
    'samesite' => 'Lax'
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
