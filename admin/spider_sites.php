<?php
$pageTitle = '蜘蛛池 - 子站管理';
include __DIR__ . '/header.php';
require_once __DIR__ . '/../spiderpool/config.php';
if (!function_exists('sp_e')) { function sp_e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); } }

$subs = $GLOBALS['subdomains'];
$catFilter = $_GET['cat'] ?? '';
$cats = [];
foreach ($subs as $cfg) { $cats[$cfg[1]] = ($cats[$cfg[1]] ?? 0) + 1; }

$list = [];
foreach ($subs as $slug => $cfg) {
    if ($catFilter && $cfg[1] !== $catFilter) continue;
    $kws = get_keywords($slug);
    $cacheCount = count(glob(CACHE_DIR . '/' . $slug . '_*.html'));
    $list[] = ['slug' => $slug, 'name' => $cfg[0], 'cat' => $cfg[1], 'kwFile' => $cfg[2], 'desc' => $cfg[3], 'kwCount' => count($kws), 'cacheCount' => $cacheCount];
}
?>

<div class="stat-grid">
  <div class="stat-card"><div class="icon icon-blue">🌐</div><div class="info"><div class="num"><?= count($subs) ?></div><div class="label">总子站数</div></div></div>
  <div class="stat-card"><div class="icon icon-green">📂</div><div class="info"><div class="num"><?= count($cats) ?></div><div class="label">分类数</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">🔑</div><div class="info"><div class="num"><?= count($list) ?></div><div class="label">当前显示</div></div></div>
</div>

<div class="card">
  <div class="card-title">
    <form class="form-inline" method="get">
      <select name="cat" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="">全部分类</option>
        <?php foreach ($cats as $cat => $cnt): ?>
        <option value="<?= sp_e($cat) ?>" <?= $catFilter===$cat?'selected':'' ?>><?= sp_e($cat) ?> (<?= $cnt ?>)</option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>子域名</th><th>名称</th><th>分类</th><th>描述</th><th>关键词</th><th>缓存</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($list as $s): ?>
      <tr>
        <td><code><?= sp_e($s['slug']) ?></code></td>
        <td><?= sp_e($s['name']) ?></td>
        <td><span class="badge badge-info"><?= sp_e($s['cat']) ?></span></td>
        <td class="truncate" style="max-width:250px"><?= sp_e($s['desc']) ?></td>
        <td><?= $s['kwCount'] ?></td>
        <td><?= $s['cacheCount'] ?></td>
        <td style="white-space:nowrap">
          <a href="https://<?= sp_e($s['slug']) ?>.<?= SPIDER_DOMAIN ?>/" target="_blank" class="btn btn-outline btn-sm">访问</a>
          <a href="/admin/spider_keywords.php?sub=<?= sp_e($s['slug']) ?>" class="btn btn-outline btn-sm">关键词</a>
          <a href="/admin/spider_cache.php?sub=<?= sp_e($s['slug']) ?>" class="btn btn-outline btn-sm">缓存</a>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

  </main>
</div>
</body>
</html>
