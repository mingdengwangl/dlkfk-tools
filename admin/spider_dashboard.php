<?php
$pageTitle = '蜘蛛池 - 仪表盘';
include __DIR__ . '/header.php';

// 加载蜘蛛池配置
require_once __DIR__ . '/../spiderpool/config.php';

// 蜘蛛池函数别名
if (!function_exists('sp_e')) { function sp_e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); } }

$subs = $GLOBALS['subdomains'];
$totalSubs = count($subs);
$totalKw = 0;
$kwPerSub = [];
foreach ($subs as $slug => $cfg) {
    $kws = get_keywords($slug);
    $c = count($kws);
    $totalKw += $c;
    $kwPerSub[$slug] = $c;
}

$cacheDir = __DIR__ . '/../spiderpool/cache';
$cacheFiles = 0; $cacheSize = 0;
if (is_dir($cacheDir)) {
    $files = glob($cacheDir . '/*.html');
    $cacheFiles = count($files);
    foreach ($files as $f) $cacheSize += filesize($f);
}
$cacheSizeMB = round($cacheSize / 1024 / 1024, 2);
$totalPages = $totalKw;
?>

<div class="stat-grid">
  <div class="stat-card"><div class="icon icon-blue">🌐</div><div class="info"><div class="num"><?= $totalSubs ?></div><div class="label">子站数量</div></div></div>
  <div class="stat-card"><div class="icon icon-green">🔑</div><div class="info"><div class="num"><?= $totalKw ?></div><div class="label">总关键词</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">📄</div><div class="info"><div class="num"><?= $totalPages ?></div><div class="label">可生成页面</div></div></div>
  <div class="stat-card"><div class="icon icon-amber">🗂️</div><div class="info"><div class="num"><?= $cacheFiles ?></div><div class="label">缓存文件 (<?= $cacheSizeMB ?>MB)</div></div></div>
</div>

<div class="card">
  <div class="card-title">子站关键词分布</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>子站</th><th>名称</th><th>分类</th><th>关键词数</th><th>占比</th><th>操作</th></tr></thead>
      <tbody>
      <?php
      arsort($kwPerSub);
      $top10 = array_slice($kwPerSub, 0, 15, true);
      foreach ($top10 as $slug => $cnt):
        $cfg = $subs[$slug];
        $pct = $totalKw > 0 ? round($cnt / $totalKw * 100, 1) : 0;
      ?>
      <tr>
        <td><a href="https://<?= sp_e($slug) ?>.<?= SPIDER_DOMAIN ?>/" target="_blank"><?= sp_e($slug) ?></a></td>
        <td><?= sp_e($cfg[0]) ?></td>
        <td><span class="badge badge-info"><?= sp_e($cfg[1]) ?></span></td>
        <td><?= $cnt ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div style="flex:1;height:6px;background:#f1f5f9;border-radius:3px"><div style="height:100%;width:<?= $pct ?>%;background:#6366f1;border-radius:3px"></div></div>
            <span style="font-size:.75rem;color:#94a3b8"><?= $pct ?>%</span>
          </div>
        </td>
        <td><a href="/admin/spider_keywords.php?sub=<?= sp_e($slug) ?>" class="btn btn-outline btn-sm">管理关键词</a></td>
      </tr>
      <?php endforeach; ?>
      <?php if (count($kwPerSub) > 15): ?>
      <tr><td colspan="6" style="text-align:center;color:#94a3b8">还有 <?= count($kwPerSub) - 15 ?> 个子站... <a href="/admin/spider_sites.php">查看全部</a></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
  <div class="card">
    <div class="card-title">快捷操作</div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <a href="/admin/spider_keywords.php" class="btn btn-primary" style="text-align:center">管理关键词</a>
      <a href="/admin/spider_cache.php" class="btn btn-outline" style="text-align:center">清理缓存</a>
      <a href="/admin/spider_settings.php" class="btn btn-outline" style="text-align:center">系统配置</a>
    </div>
  </div>
  <div class="card">
    <div class="card-title">系统信息</div>
    <div style="font-size:.85rem;line-height:2">
      <div><strong>蜘蛛池域名：</strong><?= sp_e(SPIDER_DOMAIN) ?></div>
      <div><strong>主站地址：</strong><a href="<?= MAIN_SITE ?>" target="_blank"><?= sp_e(MAIN_SITE) ?></a></div>
      <div><strong>缓存状态：</strong><span class="badge <?= USE_CACHE ? 'badge-success' : 'badge-gray' ?>"><?= USE_CACHE ? '已开启' : '已关闭' ?></span></div>
      <div><strong>缓存周期：</strong><?= round(CACHE_TIME / 86400, 1) ?> 天</div>
      <div><strong>PHP版本：</strong><?= PHP_VERSION ?></div>
    </div>
  </div>
</div>

  </main>
</div>
</body>
</html>
