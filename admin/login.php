<?php
require_once dirname(__DIR__) . '/includes/config.php';

if (current_admin()) redirect('/admin/dashboard.php');

$error = '';
$lockMsg = '';

// 展示层先探测限流状态（不累加）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1) CSRF 校验
    if (!verify_csrf()) {
        $error = '会话已过期，请重新提交';
    } else {
        // 2) 限流：同IP 15分钟内最多10次失败尝试
        $rl = rate_limit('admin_login', 10, 900);
        if (!$rl['allowed']) {
            $mins = ceil($rl['retry_after'] / 60);
            $error = "尝试次数过多，请 {$mins} 分钟后再试";
        } else {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $admin = db()->fetchOne("SELECT * FROM vk_admins WHERE username=? AND status=1", [$username]);
            if ($admin && password_verify($password, $admin['password'])) {
                // 3) 防会话固定：登录成功后重置 Session ID
                session_regenerate_id(true);

                $_SESSION['admin'] = [
                    'id'       => $admin['id'],
                    'username' => $admin['username'],
                    'role'     => $admin['role'],
                ];
                $_SESSION['admin_login_time'] = time();

                db()->update('vk_admins', [
                    'last_login_at' => date('Y-m-d H:i:s'),
                    'last_login_ip' => get_ip(),
                ], "id=?", [$admin['id']]);

                rate_limit_clear('admin_login');
                redirect('/admin/dashboard.php');
            } else {
                $error = '用户名或密码错误';
                if ($rl['remain'] <= 3) {
                    $error .= "（剩余 {$rl['remain']} 次尝试机会）";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>管理后台登录</title>
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <h1>🔐 管理后台</h1>
    <p><?= e(get_setting('site_name', 'VKard')) ?></p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-row"><label>用户名</label><input type="text" name="username" class="form-control" required autofocus autocomplete="username"></div>
      <div class="form-row"><label>密码</label><input type="password" name="password" class="form-control" required autocomplete="current-password"></div>
      <div class="form-row"><button type="submit" class="btn btn-primary btn-lg" style="width:100%">登 录</button></div>
    </form>
  </div>
</div>
</body>
</html>
