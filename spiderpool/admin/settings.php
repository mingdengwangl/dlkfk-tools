<?php
$pageTitle = '系统配置';
include __DIR__ . '/header.php';

$dataDir = dirname(__DIR__) . '/data';
$settingsFile = $dataDir . '/settings.json';
$authFile = $dataDir . '/auth.json';

$defaults = [
    'main_site' => MAIN_SITE,
    'spider_domain' => SPIDER_DOMAIN,
    'use_cache' => USE_CACHE ? '1' : '0',
    'cache_time_days' => round(CACHE_TIME / 86400, 1),
    'related_count' => RELATED_COUNT,
];

$settings = $defaults;
if (file_exists($settingsFile)) {
    $saved = json_decode(file_get_contents($settingsFile), true);
    if ($saved) $settings = array_merge($defaults, $saved);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!sp_verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; header('Location: settings.php'); exit; }
    $action = $_POST['action'] ?? 'save';

    if ($action === 'save') {
        $settings = [
            'main_site' => rtrim(trim($_POST['main_site'] ?? ''), '/'),
            'spider_domain' => trim($_POST['spider_domain'] ?? ''),
            'use_cache' => isset($_POST['use_cache']) ? '1' : '0',
            'cache_time_days' => max(1, (float)($_POST['cache_time_days'] ?? 7)),
            'related_count' => max(4, min(20, (int)($_POST['related_count'] ?? 8))),
        ];
        if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);
        file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $_SESSION['flash_success'] = '配置已保存，部分设置需要清理缓存后生效';
        header('Location: settings.php'); exit;
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        // 改密码同样限流，防止拿到会话后暴力猜当前密码
        $rl = sp_rate_limit('sp_chpwd', 10, 900);
        $hash = sp_auth_hash();

        if (!$rl['allowed']) {
            $mins = ceil($rl['retry_after'] / 60);
            $_SESSION['flash_error'] = "操作过于频繁，请 {$mins} 分钟后再试";
        } elseif ($hash === null || !password_verify($current, $hash)) {
            $_SESSION['flash_error'] = '当前密码错误';
        } elseif ($newPass !== $confirm) {
            $_SESSION['flash_error'] = '两次输入的密码不一致';
        } else {
            // 统一走强度校验：至少10位、含字母和数字、拒绝常见弱密码
            $err = sp_set_password($newPass);
            if ($err) {
                $_SESSION['flash_error'] = $err;
            } else {
                sp_rate_limit_clear('sp_chpwd');
                // 改密后重置会话，强制用新密码重新登录
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['flash_success'] = '密码已修改，请用新密码重新登录';
                header('Location: login.php'); exit;
            }
        }
        header('Location: settings.php'); exit;
    }
}
?>

<form method="post">
  <?= sp_csrf_field() ?>
  <input type="hidden" name="action" value="save">

  <div class="card">
    <div class="card-title">🌐 域名配置</div>
    <div class="form-grid">
      <div class="form-row">
        <label>主站地址</label>
        <input type="url" name="main_site" class="form-control" value="<?= sp_e($settings['main_site']) ?>" placeholder="https://www.adlkwl.com">
        <div class="hint">所有CTA按钮和购买链接指向此地址</div>
      </div>
      <div class="form-row">
        <label>蜘蛛池域名</label>
        <input type="text" name="spider_domain" class="form-control" value="<?= sp_e($settings['spider_domain']) ?>" placeholder="dlkfk.cn">
        <div class="hint">泛域名解析的根域名，子站格式为 xxx.域名</div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-title">⚡ 缓存配置</div>
    <div class="form-row">
      <label class="form-check"><input type="checkbox" name="use_cache" value="1" <?= $settings['use_cache'] ? 'checked' : '' ?>> 启用页面缓存</label>
      <div class="hint">关闭后每次访问都会重新生成页面，适合调试</div>
    </div>
    <div class="form-grid">
      <div class="form-row">
        <label>缓存有效期（天）</label>
        <input type="number" name="cache_time_days" class="form-control" step="0.5" min="1" max="30" value="<?= sp_e($settings['cache_time_days']) ?>">
        <div class="hint">缓存过期后页面将在下次访问时重新生成</div>
      </div>
      <div class="form-row">
        <label>相关推荐数量</label>
        <input type="number" name="related_count" class="form-control" min="4" max="20" value="<?= sp_e($settings['related_count']) ?>">
        <div class="hint">每篇文章底部显示的相关关键词链接数量</div>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn-primary btn-lg">保存配置</button>
</form>

<div class="card" style="margin-top:24px">
  <div class="card-title">🔒 修改管理密码</div>
  <form method="post">
    <?= sp_csrf_field() ?>
    <input type="hidden" name="action" value="change_password">
    <div class="form-grid">
      <div class="form-row">
        <label>当前密码</label>
        <input type="password" name="current_password" class="form-control" required>
      </div>
      <div></div>
      <div class="form-row">
        <label>新密码</label>
        <input type="password" name="new_password" class="form-control" minlength="10" required autocomplete="new-password">
        <div class="hint">至少 10 位，需同时包含字母和数字</div>
      </div>
      <div class="form-row">
        <label>确认新密码</label>
        <input type="password" name="confirm_password" class="form-control" minlength="10" required autocomplete="new-password">
        <div class="hint">修改成功后需用新密码重新登录</div>
      </div>
    </div>
    <button type="submit" class="btn btn-outline">修改密码</button>
  </form>
</div>

  </main>
</div>
</body>
</html>
