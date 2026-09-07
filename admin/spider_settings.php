<?php
$pageTitle = '蜘蛛池 - 系统配置';
include __DIR__ . '/header.php';
require_once __DIR__ . '/../spiderpool/config.php';
if (!function_exists('sp_e')) { function sp_e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); } }

$dataDir = __DIR__ . '/../spiderpool/data';
$settingsFile = $dataDir . '/settings.json';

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
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; header('Location: /admin/spider_settings.php'); exit; }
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
    header('Location: /admin/spider_settings.php'); exit;
}
?>

<form method="post">
  <?= csrf_field() ?>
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
        <input type="text" name="spider_domain" class="form-control" value="<?= sp_e($settings['spider_domain']) ?>" placeholder="dlkseo.com">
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
  <div class="card-title">📖 蜘蛛池说明</div>
  <div style="font-size:.85rem;color:#475569;line-height:1.8">
    <p><strong>工作原理：</strong>蜘蛛池通过泛域名（*.<?= sp_e($settings['spider_domain']) ?>）生成大量SEO页面，每个关键词对应一个页面，页面内容自动生成并链接回主站，从而提升主站在Google/Bing的收录和排名。</p>
    <p><strong>当前子站：</strong><?= count($GLOBALS['subdomains']) ?> 个，覆盖抖音、小红书、快手、B站、TikTok、Instagram等平台。</p>
    <p><strong>管理密码：</strong>蜘蛛池已整合到主站后台，共用主站管理员账号，无需单独登录。</p>
  </div>
</div>

  </main>
</div>
</body>
</html>
