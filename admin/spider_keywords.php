<?php
$pageTitle = '蜘蛛池 - 关键词管理';
include __DIR__ . '/header.php';
require_once __DIR__ . '/../spiderpool/config.php';
if (!function_exists('sp_e')) { function sp_e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); } }

$subs = $GLOBALS['subdomains'];
$sub = $_GET['sub'] ?? '';
if ($sub && !isset($subs[$sub])) $sub = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sub) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; header("Location: /admin/spider_keywords.php?sub=$sub"); exit; }
    $action = $_POST['action'] ?? '';
    $kwFile = KEYWORD_DIR . '/' . $subs[$sub][2];

    if ($action === 'add') {
        $newKws = array_filter(array_map('trim', explode("\n", $_POST['keywords'] ?? '')));
        if ($newKws) {
            $existing = file_exists($kwFile) ? array_filter(array_map('trim', file($kwFile, FILE_IGNORE_NEW_LINES))) : [];
            $added = 0; $dup = 0;
            foreach ($newKws as $kw) {
                if (in_array($kw, $existing)) { $dup++; continue; }
                $existing[] = $kw; $added++;
            }
            file_put_contents($kwFile, implode("\n", $existing) . "\n");
            $_SESSION['flash_success'] = "添加成功：新增 {$added} 个，重复 {$dup} 个";
        }
    } elseif ($action === 'delete') {
        $delKw = trim($_POST['keyword'] ?? '');
        if ($delKw && file_exists($kwFile)) {
            $lines = array_filter(array_map('trim', file($kwFile, FILE_IGNORE_NEW_LINES)));
            $lines = array_values(array_diff($lines, [$delKw]));
            file_put_contents($kwFile, implode("\n", $lines) . "\n");
            $_SESSION['flash_success'] = '关键词已删除';
        }
    }
    header("Location: /admin/spider_keywords.php?sub=$sub"); exit;
}

if (isset($_GET['delete_kw']) && $sub) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; header("Location: /admin/spider_keywords.php?sub=$sub"); exit; }
    $delKw = trim($_GET['delete_kw']);
    $kwFile = KEYWORD_DIR . '/' . $subs[$sub][2];
    if ($delKw && file_exists($kwFile)) {
        $lines = array_filter(array_map('trim', file($kwFile, FILE_IGNORE_NEW_LINES)));
        $lines = array_values(array_diff($lines, [$delKw]));
        file_put_contents($kwFile, implode("\n", $lines) . "\n");
        $_SESSION['flash_success'] = '关键词已删除';
    }
    header("Location: /admin/spider_keywords.php?sub=$sub"); exit;
}
?>

<?php if (!$sub): ?>
<div class="card">
  <div class="card-title">选择子站管理关键词</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>子域名</th><th>名称</th><th>分类</th><th>关键词文件</th><th>关键词数</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($subs as $slug => $cfg): $kws = get_keywords($slug); ?>
      <tr>
        <td><code><?= sp_e($slug) ?></code></td>
        <td><?= sp_e($cfg[0]) ?></td>
        <td><span class="badge badge-info"><?= sp_e($cfg[1]) ?></span></td>
        <td><code><?= sp_e($cfg[2]) ?></code></td>
        <td><?= count($kws) ?></td>
        <td><a href="?sub=<?= sp_e($slug) ?>" class="btn btn-primary btn-sm">管理</a></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else:
  $cfg = $subs[$sub];
  $kws = get_keywords($sub);
  $search = trim($_GET['q'] ?? '');
  $filtered = $kws;
  if ($search) { $filtered = array_filter($kws, function($k) use ($search) { return stripos($k, $search) !== false; }); $filtered = array_values($filtered); }
  $page = max(1, (int)($_GET['page'] ?? 1));
  $perPage = 30; $total = count($filtered); $pages = max(1, ceil($total / $perPage)); $page = min($page, $pages); $offset = ($page - 1) * $perPage; $pageKws = array_slice($filtered, $offset, $perPage);
?>

<div style="margin-bottom:16px">
  <a href="/admin/spider_keywords.php" class="btn btn-outline btn-sm">← 返回子站列表</a>
  <a href="https://<?= sp_e($sub) ?>.<?= SPIDER_DOMAIN ?>/" target="_blank" class="btn btn-outline btn-sm">访问 <?= sp_e($sub) ?>.<?= SPIDER_DOMAIN ?></a>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="icon icon-blue">🌐</div><div class="info"><div class="num" style="font-size:1.1rem"><?= sp_e($cfg[0]) ?></div><div class="label"><?= sp_e($sub) ?>.<?= SPIDER_DOMAIN ?></div></div></div>
  <div class="stat-card"><div class="icon icon-green">🔑</div><div class="info"><div class="num"><?= count($kws) ?></div><div class="label">关键词总数</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">📂</div><div class="info"><div class="num" style="font-size:1.1rem"><?= sp_e($cfg[1]) ?></div><div class="label">所属分类</div></div></div>
</div>

<div class="card">
  <div class="card-title">批量添加关键词</div>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <label>关键词列表（每行一个）</label>
      <textarea name="keywords" class="form-control" style="min-height:100px;font-family:monospace" placeholder="每行一个关键词&#10;如：tiktok marketing tool&#10;抖音截流工具推荐"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">添加关键词</button>
  </form>
</div>

<div class="card">
  <div class="card-title">
    <form class="form-inline" method="get">
      <input type="hidden" name="sub" value="<?= sp_e($sub) ?>">
      <input type="text" name="q" class="form-control" style="width:240px" placeholder="搜索关键词..." value="<?= sp_e($search) ?>">
      <button type="submit" class="btn btn-outline">搜索</button>
      <?php if ($search): ?><a href="?sub=<?= sp_e($sub) ?>" class="btn btn-outline">清除</a><?php endif; ?>
    </form>
    <span style="font-size:.8rem;color:#94a3b8">共 <?= $total ?> 条</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>关键词</th><th>页面链接</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($pageKws as $i => $kw): ?>
      <tr>
        <td><?= $offset + $i + 1 ?></td>
        <td><?= sp_e($kw) ?></td>
        <td><a href="https://<?= sp_e($sub) ?>.<?= SPIDER_DOMAIN ?>/<?= urlencode($kw) ?>.html" target="_blank" style="font-size:.8rem">查看页面</a></td>
        <td><a href="?sub=<?= sp_e($sub) ?>&delete_kw=<?= urlencode($kw) ?>&_token=<?= $_SESSION['_csrf'] ?? '' ?>" class="btn btn-danger btn-sm" onclick="return confirm('确定删除此关键词？')">删除</a></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$pageKws): ?><tr><td colspan="4" style="text-align:center;color:#94a3b8">暂无关键词</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php for ($i = max(1,$page-3); $i <= min($pages,$page+3); $i++): ?>
      <?php $q = array_merge($_GET, ['page' => $i]); ?>
      <?php if ($i == $page): ?><span class="current"><?= $i ?></span>
      <?php else: ?><a href="?<?= http_build_query($q) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

  </main>
</div>
</body>
</html>
