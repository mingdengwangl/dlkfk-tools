<?php
$pageTitle = 'SEO关键词';
include __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败，请重试'; redirect('/admin/keywords.php'); }
    if ($_POST['action'] === 'import') {
        $lines = array_filter(array_map('trim', explode("\n", $_POST['keywords'] ?? '')));
        $group = trim($_POST['group_name'] ?? '');
        $count = 0;
        foreach ($lines as $kw) {
            if (!$kw) continue;
            $exists = db()->fetchColumn("SELECT COUNT(*) FROM vk_seo_keywords WHERE keyword=?", [$kw]);
            if (!$exists) {
                db()->insert('vk_seo_keywords', ['keyword' => $kw, 'group_name' => $group ?: null]);
                $count++;
            }
        }
        $_SESSION['flash_success'] = "成功导入 $count 个关键词（共 " . count($lines) . " 个，去重后）";
    }
    redirect('/admin/keywords.php');
}

if (isset($_GET['delete'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/keywords.php'); }
    db()->delete('vk_seo_keywords', "id=?", [(int)$_GET['delete']]);
    $_SESSION['flash_success'] = '关键词已删除';
    redirect('/admin/keywords.php');
}

$groupFilter = $_GET['group'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$where = "1=1"; $params = [];
if ($groupFilter) { $where .= " AND group_name=?"; $params[] = $groupFilter; }

$sql = "SELECT * FROM vk_seo_keywords WHERE $where ORDER BY id DESC";
$result = db()->paginate($sql, $params, $page, 30);

$groups = db()->fetchAll("SELECT group_name, COUNT(*) as cnt FROM vk_seo_keywords WHERE group_name IS NOT NULL AND group_name!='' GROUP BY group_name ORDER BY cnt DESC");
$totalKw = db()->fetchColumn("SELECT COUNT(*) FROM vk_seo_keywords");
$indexedGoogle = db()->fetchColumn("SELECT COUNT(*) FROM vk_seo_keywords WHERE google_indexed=1");
$indexedBing = db()->fetchColumn("SELECT COUNT(*) FROM vk_seo_keywords WHERE bing_indexed=1");
$pendingArticles = db()->fetchColumn("SELECT COUNT(*) FROM vk_seo_keywords WHERE article_status='pending'");

$statusLabels = ['pending'=>['待生成','badge-gray'],'generating'=>['生成中','badge-warning'],'published'=>['已发布','badge-success'],'failed'=>['失败','badge-danger']];
?>

<div class="stat-grid" style="margin-bottom:16px">
  <div class="stat-card"><div class="icon icon-blue">🔍</div><div class="info"><div class="num"><?= $totalKw ?></div><div class="label">总关键词</div></div></div>
  <div class="stat-card"><div class="icon icon-green">🟢</div><div class="info"><div class="num"><?= $indexedGoogle ?></div><div class="label">Google已收录</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">🔵</div><div class="info"><div class="num"><?= $indexedBing ?></div><div class="label">Bing已收录</div></div></div>
  <div class="stat-card"><div class="icon icon-amber">📝</div><div class="info"><div class="num"><?= $pendingArticles ?></div><div class="label">待生成文章</div></div></div>
</div>

<div class="card">
  <div class="card-title">批量导入关键词</div>
  <form method="post">
    <input type="hidden" name="action" value="import">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-row"><label>关键词分组</label>
        <input type="text" name="group_name" class="form-control" placeholder="如：抖音引流、小红书获客、TikTok">
      </div>
      <div></div>
    </div>
    <div class="form-row"><label>关键词列表（每行一个）</label>
      <textarea name="keywords" class="form-control" style="min-height:120px" placeholder="抖音引流工具&#10;小红书获客软件&#10;TikTok automation tool&#10;海外华人引流"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">导入关键词</button>
  </form>
</div>

<div class="card">
  <div class="card-title">
    <form class="form-inline" method="get">
      <select name="group" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="">全部分组</option>
        <?php foreach ($groups as $g): ?>
        <option value="<?= e($g['group_name']) ?>" <?= $groupFilter===$g['group_name']?'selected':'' ?>><?= e($g['group_name']) ?> (<?= $g['cnt'] ?>)</option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>关键词</th><th>分组</th><th>文章状态</th><th>Google</th><th>Bing</th><th>添加时间</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($result['data'] as $kw):
        $sl = $statusLabels[$kw['article_status']] ?? ['未知','badge-gray'];
      ?>
      <tr>
        <td><?= e($kw['keyword']) ?></td>
        <td><?= e($kw['group_name'] ?? '-') ?></td>
        <td><span class="badge <?= $sl[1] ?>"><?= $sl[0] ?></span></td>
        <td><?= $kw['google_indexed'] ? '<span style="color:#22c55e">✓</span>' : '<span style="color:#cbd5e1">✗</span>' ?></td>
        <td><?= $kw['bing_indexed'] ? '<span style="color:#3b82f6">✓</span>' : '<span style="color:#cbd5e1">✗</span>' ?></td>
        <td><?= format_time($kw['created_at']) ?></td>
        <td><a href="?delete=<?= $kw['id'] ?>&_token=<?= csrf_token() ?>" class="btn btn-danger btn-sm" onclick="return confirm('确定？')">删除</a></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$result['data']): ?><tr><td colspan="7" style="text-align:center;color:#94a3b8">暂无关键词</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($result['pages'] > 1): ?>
  <div class="pagination">
    <?php for ($i = max(1,$result['page']-3); $i <= min($result['pages'],$result['page']+3); $i++): ?>
      <?php if ($i == $result['page']): ?><span class="current"><?= $i ?></span>
      <?php else: ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

  </main>
</div>
</body>
</html>
