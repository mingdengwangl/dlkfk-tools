<?php
/**
 * 蜘蛛池安全模块
 * 独立文件，被 admin/login.php 与 admin/header.php 引用。
 * 只用 PHP 7.3 兼容语法。
 */

define('SP_DATA_DIR', __DIR__ . '/data');
define('SP_AUTH_FILE', SP_DATA_DIR . '/auth.json');
define('SP_RL_DIR', SP_DATA_DIR . '/ratelimit');

// 后台会话有效期（秒），超时需重新登录
define('SP_SESSION_TTL', 7200);

/**
 * 取真实来源IP。不信任 XFF（可伪造），仅在明确配置了可信代理时才采用。
 * 蜘蛛池直连 Nginx，REMOTE_ADDR 即真实IP。
 */
function sp_client_ip() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * 文件限流。返回 ['allowed'=>bool, 'remain'=>int, 'retry_after'=>int]
 * 存文件而非 session，防止清 cookie 绕过。
 */
function sp_rate_limit($action, $max = 8, $window = 900) {
    if (!is_dir(SP_RL_DIR)) @mkdir(SP_RL_DIR, 0755, true);

    $file = SP_RL_DIR . '/' . $action . '_' . md5(sp_client_ip()) . '.json';
    $now = time();
    $rec = ['n' => 0, 'start' => $now];

    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $tmp = $raw ? json_decode($raw, true) : null;
        if (is_array($tmp) && isset($tmp['n'], $tmp['start'])) {
            if ($now - (int)$tmp['start'] < $window) {
                $rec = ['n' => (int)$tmp['n'], 'start' => (int)$tmp['start']];
            }
        }
    }

    $rec['n']++;
    @file_put_contents($file, json_encode($rec), LOCK_EX);

    // 低概率顺手清理过期文件
    if (mt_rand(1, 10) === 1) {
        $files = glob(SP_RL_DIR . '/*.json');
        if ($files) {
            foreach ($files as $f) {
                if ($now - @filemtime($f) > 86400) @unlink($f);
            }
        }
    }

    return [
        'allowed'     => $rec['n'] <= $max,
        'remain'      => max(0, $max - $rec['n']),
        'retry_after' => max(0, $window - ($now - $rec['start'])),
    ];
}

function sp_rate_limit_clear($action) {
    $file = SP_RL_DIR . '/' . $action . '_' . md5(sp_client_ip()) . '.json';
    if (is_file($file)) @unlink($file);
}

/**
 * 读取管理密码哈希。
 * 与旧版的关键区别：auth.json 缺失时不再自动写入弱密码，
 * 而是返回 null，由调用方引导管理员设置初始密码。
 */
function sp_auth_hash() {
    if (!is_file(SP_AUTH_FILE)) return null;
    $raw = @file_get_contents(SP_AUTH_FILE);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data) || empty($data['password_hash'])) return null;
    if ($data['password_hash'] === '__INIT__') return null;
    return $data['password_hash'];
}

/**
 * 是否处于「未初始化」状态：需要先设置密码
 */
function sp_needs_setup() {
    return sp_auth_hash() === null;
}

/**
 * 设置管理密码。返回错误信息字符串，成功返回空串。
 */
function sp_set_password($new) {
    if (mb_strlen($new, 'UTF-8') < 10) return '密码至少 10 位';
    if (!preg_match('/[a-z]/i', $new) || !preg_match('/\d/', $new)) {
        return '密码需同时包含字母和数字';
    }
    $weak = ['admin123', 'admin1234', 'password1', '1234567890', 'admin12345'];
    if (in_array(mb_strtolower($new, 'UTF-8'), $weak, true)) return '该密码过于常见，请更换';

    if (!is_dir(SP_DATA_DIR)) @mkdir(SP_DATA_DIR, 0755, true);
    $ok = @file_put_contents(
        SP_AUTH_FILE,
        json_encode(['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'updated_at' => date('c')]),
        LOCK_EX
    );
    return $ok === false ? '密码文件写入失败，请检查 data 目录权限' : '';
}

/**
 * 校验后台会话是否有效（含超时）。无效返回 false。
 */
function sp_session_valid() {
    if (empty($_SESSION['spider_admin'])) return false;
    $t = (int)($_SESSION['spider_login_time'] ?? 0);
    if ($t <= 0 || time() - $t > SP_SESSION_TTL) return false;
    // 绑定 UA 指纹，降低会话被盗用风险
    $fp = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (!empty($_SESSION['spider_fp']) && !hash_equals($_SESSION['spider_fp'], $fp)) return false;
    return true;
}

function sp_session_start_secure() {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function sp_login_success() {
    session_regenerate_id(true);
    $_SESSION['spider_admin'] = true;
    $_SESSION['spider_login_time'] = time();
    $_SESSION['spider_fp'] = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
}

/**
 * 后台通用安全响应头
 */
function sp_security_headers() {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
}
