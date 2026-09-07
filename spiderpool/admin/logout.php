<?php
require_once dirname(__DIR__) . '/security.php';
sp_session_start_secure();

// 清空数据、销毁会话、并让浏览器丢弃 cookie
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: login.php');
exit;
