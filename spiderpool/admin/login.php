<?php
require_once dirname(__DIR__) . '/security.php';

sp_session_start_secure();
sp_security_headers();

$error = '';
$notice = '';
$needSetup = sp_needs_setup();

// 已登录直接进后台
if (!$needSetup && sp_session_valid()) {
    header('Location: index.php'); exit;
}

// CSRF token
if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['_csrf'], $token)) {
        $error = '会话已过期，请重新提交';
    } elseif ($needSetup) {
        // ---- 首次初始化：设置管理密码 ----
        $p1 = $_POST['password'] ?? '';
        $p2 = $_POST['password2'] ?? '';
        if ($p1 !== $p2) {
            $error = '两次输入的密码不一致';
        } else {
            $err = sp_set_password($p1);
            if ($err) {
                $error = $err;
            } else {
                sp_login_success();
                header('Location: index.php'); exit;
            }
        }
    } else {
        // ---- 正常登录：限流 + 校验 ----
        $rl = sp_rate_limit('sp_login', 8, 900);
        if (!$rl['allowed']) {
            $mins = ceil($rl['retry_after'] / 60);
            $error = "尝试次数过多，请 {$mins} 分钟后再试";
        } else {
            $pass = $_POST['password'] ?? '';
            $hash = sp_auth_hash();
            if ($pass !== '' && $hash !== null && password_verify($pass, $hash)) {
                sp_login_success();
                sp_rate_limit_clear('sp_login');
                header('Location: index.php'); exit;
            }
            $error = '密码错误';
            if ($rl['remain'] <= 3) $error .= "（剩余 {$rl['remain']} 次尝试机会）";
        }
    }
}

if ($needSetup) {
    $notice = '检测到后台尚未设置密码，请先设置一个管理密码（至少 10 位，含字母和数字）。';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>蜘蛛池管理后台</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,sans-serif;background:linear-gradient(135deg,#0f172a,#1e293b);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.login-box{background:#fff;border-radius:16px;padding:40px;max-width:400px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.3)}
h1{font-size:1.3rem;text-align:center;margin-bottom:6px}
.sub{text-align:center;color:#94a3b8;font-size:.85rem;margin-bottom:24px}
.form-row{margin-bottom:16px}
.form-row label{display:block;font-size:.85rem;font-weight:600;color:#475569;margin-bottom:4px}
input{width:100%;padding:11px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:.95rem;font-family:inherit}
input:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
.btn{display:block;width:100%;padding:12px;background:#6366f1;color:#fff;border:none;border-radius:10px;font-size:1rem;font-weight:600;cursor:pointer}
.btn:hover{background:#4f46e5}
.alert{padding:11px 14px;border-radius:8px;margin-bottom:16px;font-size:.85rem}
.alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.alert-info{background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe}
.hint{font-size:.78rem;color:#94a3b8;margin-top:4px}
</style>
</head>
<body>
<div class="login-box">
  <h1>🕷️ 蜘蛛池管理</h1>
  <div class="sub"><?= htmlspecialchars(defined('SPIDER_DOMAIN') ? SPIDER_DOMAIN : 'dlkfk.cn', ENT_QUOTES, 'UTF-8') ?></div>

  <?php if ($notice): ?><div class="alert alert-info"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

  <form method="post">
    <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_csrf'], ENT_QUOTES, 'UTF-8') ?>">

    <?php if ($needSetup): ?>
    <div class="form-row">
      <label>设置管理密码</label>
      <input type="password" name="password" placeholder="至少 10 位，含字母和数字" required autofocus autocomplete="new-password">
      <div class="hint">请使用只有你知道的强密码，不要沿用其他站点的密码</div>
    </div>
    <div class="form-row">
      <label>确认密码</label>
      <input type="password" name="password2" placeholder="再输入一次" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn">设置密码并登录</button>
    <?php else: ?>
    <div class="form-row">
      <label>管理密码</label>
      <input type="password" name="password" placeholder="请输入管理密码" required autofocus autocomplete="current-password">
    </div>
    <button type="submit" class="btn">登 录</button>
    <?php endif; ?>
  </form>
</div>
</body>
</html>
