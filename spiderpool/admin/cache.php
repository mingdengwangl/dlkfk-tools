<?php
$pageTitle = '缓存管理';
include __DIR__ . '/header.php';

$subs = $GLOBALS['subdomains'];
$cacheDir = dirname(__DIR__) . '/cache';
$subFilter = $_GET['sub'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!sp_verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; header('Location: cache.php'); exit; }
    $action = $_POST['action'] ?? '';

    if ($action === 'clear_all') {
        $files = glob($cacheDir . '/*.html');
        $count = 0;
        foreach ($files as $f) { unlink($f); $count++; }
        $_SESSION['flash_success'] = "已清理全部缓存，共 {$count} 个文件";
    } elseif ($action === 'clear_sub') {
        $s = $_POST['sub'] ?? '';
        if ($s && isset($subs[$s])) {
            $files = glob($cacheDir . '/' . $s . '_*.html');
            $count = 0;
            foreach ($files as $f) { unlink($f); $count++; }
            $_SESSION['flash_success'] = "已清理 {$s} 的缓存，共 {$count} 个文件";
        }
    } elseif ($action === 'clear_expired') {
        $files = glob($cacheDir . '/*.html');
        $count = 0;
        foreach ($files as $f) {
            if ((time() - filemtime($f)) > CACHE_TIME) { unlink($f); $count++; }
        }
        $_SESSION['flash_success'] = "已清理过期缓存，共 {$count} 个文件";
    }
    header('Location: cache.php' . ($subFilter ? "?sub=$subFilter" : '')); exit;
}

$totalFiles = 0; $totalSize = 0; $expiredFiles = 0;
$subStats = [];
if (is_dir($cacheDir)) {
    $files = glob($cacheDir . '/*.html');
    $totalFiles = count($files);
    foreach ($files as $f) {
        $sz = filesize($f);
        $totalSize += $sz;
        $age = time() - filemtime($f);
        if ($age > CACHE_TIME) $expiredFiles++;
        $name = basename($f, '.html');
        $parts = explode('_', $name, 2);
        $s = $parts[0];
        if (!isset($subStats[$s])) $subStats[$s] = ['count' => 0, 'size' => 0];
        $subStats[$s]['count']++;
        $subStats[$s]['size'] += $sz;
    }
}
arsort($subStats);
$totalSizeMB = round($totalSize / 1024 / 1024, 2);
?>

<div class="stat-grid">
  <div class="stat-card"><div class="ic ic-blue">🗂️</div><div><div class="num"><?= $totalFiles ?></div><div class="label">总缓存文件</div></div></div>
  <div class="stat-card"><div class="ic ic-green">💾</div><div><div class="num"><?= $totalSizeMB ?>MB</div><div class="label">缓存大小</div></div></div>
  <div class="stat-card"><div class="ic ic-amber">⏰</div><div><div class="num"><?= $expiredFiles ?></div><div class="label">过期文件</div></div></div>
  <div class="stat-card"><div class="ic ic-purple">⚡</div><div><div class="num"><?= round(CACHE_TIME / 86400, 1) ?>天</div><div class="label">缓存周期</div></div></div>
</div>

<div class="card">
  <div class="card-title">
    缓存操作
    <div style="display:flex;gap:8px">
      <form method="post" style="display:inline">
        <?= sp_csrf_field() ?>
        <input type="hidden" name="action" value="clear_expired">
        <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('确定清理过期缓存？')">清理过期 (<?= $expiredFiles ?>)</button>
      </form>
      <form method="post" style="display:inline">
        <?= sp_csrf_field() ?>
        <input type="hidden" name="action" value="clear_all">
        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('确定清空全部缓存？页面将在下次访问时重新生成。')">清空全部缓存</button>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-title">按子站分布</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>子站</th><th>名称</th><th>缓存数</th><th>大小</th><th>占比</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($subStats as $s => $st):
        $cfg = $subs[$s] ?? null;
        $pct = $totalFiles > 0 ? round($st['count'] / $totalFiles * 100, 1) : 0;
        $szKB = round($st['size'] / 1024, 1);
      ?>
      <tr>
        <td><code><?= sp_e($s) ?></code></td>
        <td><?= $cfg ? sp_e($cfg[0]) : '<span style="color:#94a3b8">未知</span>' ?></td>
        <td><?= $st['count'] ?></td>
        <td><?= $szKB ?>KB</td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div style="flex:1;height:6px;background:#f1f5f9;border-radius:3px;max-width:120px"><div style="height:100%;width:<?= $pct ?>%;background:#6366f1;border-radius:3px"></div></div>
            <span style="font-size:.75rem;color:#94a3b8"><?= $pct ?>%</span>
          </div>
        </td>
        <td>
          <form method="post" style="display:inline">
            <?= sp_csrf_field() ?>
            <input type="hidden" name="action" value="clear_sub">
            <input type="hidden" name="sub" value="<?= sp_e($s) ?>">
            <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('确定清理 <?= sp_e($s) ?> 的缓存？')">清理</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$subStats): ?><tr><td colspan="6" style="text-align:center;color:#94a3b8">暂无缓存文件</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

  </main>
</div>
</body>
</html>
