<?php
$pageTitle = '系统设置';
include __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/settings.php'); }
    $fields = ['site_name','site_url','site_description','site_keywords','admin_email',
               'auto_deliver','order_timeout','stock_warning','email_notify',
               'blog_enabled','auto_sitemap','spider_log','google_analytics',
               'google_index_key','bing_indexnow_key','telegram_bot_token','telegram_notify','footer_code'];
    $checkboxes = ['auto_deliver','email_notify','blog_enabled','auto_sitemap','spider_log','telegram_notify'];

    foreach ($fields as $f) {
        if (in_array($f, $checkboxes)) {
            update_setting($f, isset($_POST[$f]) ? '1' : '0');
        } else {
            update_setting($f, $_POST[$f] ?? '');
        }
    }

    if (get_setting('auto_sitemap')) {
        generate_sitemap();
    }

    $_SESSION['flash_success'] = '设置已保存';
    redirect('/admin/settings.php');
}
?>

<form method="post">
  <?= csrf_field() ?>
  <div class="card">
    <div class="card-title">🌐 基本信息</div>
    <div class="form-grid">
      <div class="form-row"><label>站点名称</label><input type="text" name="site_name" class="form-control" value="<?= e(get_setting('site_name')) ?>"></div>
      <div class="form-row"><label>站点URL</label><input type="url" name="site_url" class="form-control" value="<?= e(get_setting('site_url')) ?>" placeholder="https://your-domain.com"></div>
    </div>
    <div class="form-row"><label>站点描述</label><textarea name="site_description" class="form-control" style="min-height:60px"><?= e(get_setting('site_description')) ?></textarea></div>
    <div class="form-row"><label>站点关键词</label><input type="text" name="site_keywords" class="form-control" value="<?= e(get_setting('site_keywords')) ?>" placeholder="用逗号分隔"></div>
    <div class="form-row"><label>管理员邮箱</label><input type="email" name="admin_email" class="form-control" value="<?= e(get_setting('admin_email')) ?>"></div>
  </div>

  <div class="card">
    <div class="card-title">🧾 订单与发货</div>
    <div class="form-row"><label class="form-check"><input type="checkbox" name="auto_deliver" value="1" <?= get_setting('auto_deliver') ? 'checked' : '' ?>> 支付后自动发货</label></div>
    <div class="form-grid">
      <div class="form-row"><label>订单超时时间（秒）</label><input type="number" name="order_timeout" class="form-control" value="<?= e(get_setting('order_timeout', '1800')) ?>"><div class="hint">未支付订单自动过期时间，默认1800秒（30分钟）</div></div>
      <div class="form-row"><label>库存预警阈值</label><input type="number" name="stock_warning" class="form-control" value="<?= e(get_setting('stock_warning', '5')) ?>"></div>
    </div>
    <div class="form-row"><label class="form-check"><input type="checkbox" name="email_notify" value="1" <?= get_setting('email_notify') ? 'checked' : '' ?>> 发货后邮件通知买家</label></div>
  </div>

  <div class="card">
    <div class="card-title">🔍 SEO设置</div>
    <div class="form-row"><label class="form-check"><input type="checkbox" name="blog_enabled" value="1" <?= get_setting('blog_enabled') ? 'checked' : '' ?>> 启用博客/文章模块</label></div>
    <div class="form-row"><label class="form-check"><input type="checkbox" name="auto_sitemap" value="1" <?= get_setting('auto_sitemap') ? 'checked' : '' ?>> 自动生成Sitemap</label></div>
    <div class="form-row"><label class="form-check"><input type="checkbox" name="spider_log" value="1" <?= get_setting('spider_log') ? 'checked' : '' ?>> 记录搜索引擎蜘蛛访问</label></div>
    <div class="form-grid">
      <div class="form-row"><label>Google Analytics ID</label><input type="text" name="google_analytics" class="form-control" value="<?= e(get_setting('google_analytics')) ?>" placeholder="G-XXXXXXXXXX"></div>
      <div class="form-row"><label>Google Indexing API Key</label><input type="text" name="google_index_key" class="form-control" value="<?= e(get_setting('google_index_key')) ?>"></div>
      <div class="form-row"><label>Bing IndexNow Key</label><input type="text" name="bing_indexnow_key" class="form-control" value="<?= e(get_setting('bing_indexnow_key')) ?>"><div class="hint">用于主动推送URL到Bing搜索引擎</div></div>
    </div>
  </div>

  <div class="card">
    <div class="card-title">🤖 Telegram通知</div>
    <div class="form-row"><label class="form-check"><input type="checkbox" name="telegram_notify" value="1" <?= get_setting('telegram_notify') ? 'checked' : '' ?>> 启用Telegram订单通知</label></div>
    <div class="form-row"><label>Bot Token</label><input type="text" name="telegram_bot_token" class="form-control" value="<?= e(get_setting('telegram_bot_token')) ?>" placeholder="从 @BotFather 获取"></div>
  </div>

  <div class="card">
    <div class="card-title">📌 其他</div>
    <div class="form-row"><label>页脚代码（HTML/JS）</label><textarea name="footer_code" class="form-control" style="min-height:80px;font-family:monospace;font-size:.85rem"><?= e(get_setting('footer_code')) ?></textarea>
    <div class="hint">会插入到每个前台页面底部，可用于统计代码、客服插件等</div></div>
  </div>

  <button type="submit" class="btn btn-primary btn-lg">保存设置</button>
</form>

  </main>
</div>
</body>
</html>
