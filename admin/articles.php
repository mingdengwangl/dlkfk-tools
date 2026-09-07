<?php
$pageTitle = '文章管理';
include __DIR__ . '/header.php';

$cats = db()->fetchAll("SELECT * FROM vk_article_cats WHERE status=1 ORDER BY sort_order");
$products = db()->fetchAll("SELECT id, name FROM vk_products WHERE status=1 ORDER BY sort_order, id DESC");

if (isset($_GET['delete'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/articles.php'); }
    db()->delete('vk_articles', "id=?", [(int)$_GET['delete']]);
    $_SESSION['flash_success'] = '文章已删除';
    redirect('/admin/articles.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/articles.php'); }
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'title' => trim($_POST['title'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'cat_id' => (int)($_POST['cat_id'] ?? 0) ?: null,
        'summary' => trim($_POST['summary'] ?? ''),
        'content' => $_POST['content'] ?? '',
        'author' => trim($_POST['author'] ?? ''),
        'target_product_id' => (int)($_POST['target_product_id'] ?? 0) ?: null,
        'status' => (int)($_POST['status'] ?? 1),
        'seo_title' => trim($_POST['seo_title'] ?? ''),
        'seo_keywords' => trim($_POST['seo_keywords'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
    ];
    if (!$data['slug']) $data['slug'] = make_slug(substr($data['title'], 0, 80), (string)time());

    if ($id) { db()->update('vk_articles', $data, "id=?", [$id]); $_SESSION['flash_success'] = '文章已更新'; }
    else { db()->insert('vk_articles', $data); $_SESSION['flash_success'] = '文章已发布'; }
    redirect('/admin/articles.php');
}

$editing = isset($_GET['edit']) ? db()->fetchOne("SELECT * FROM vk_articles WHERE id=?", [(int)$_GET['edit']]) : null;
$page = max(1, (int)($_GET['page'] ?? 1));
$sql = "SELECT a.*, ac.name as cat_name FROM vk_articles a LEFT JOIN vk_article_cats ac ON a.cat_id=ac.id ORDER BY a.id DESC";
$result = db()->paginate($sql, [], $page, 20);
?>

<?php if ($editing || isset($_GET['add'])): $a = $editing ?: []; ?>
<div class="card">
  <div class="card-title"><?= $editing ? '编辑文章' : '发布文章' ?></div>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $a['id'] ?? '' ?>">
    <div class="form-row"><label>标题 *</label><input type="text" name="title" class="form-control" value="<?= e($a['title'] ?? '') ?>" required></div>
    <div class="form-grid">
      <div class="form-row"><label>URL Slug</label><input type="text" name="slug" class="form-control" value="<?= e($a['slug'] ?? '') ?>" placeholder="留空自动生成"></div>
      <div class="form-row"><label>分类</label>
        <select name="cat_id" class="form-control"><option value="">未分类</option>
          <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($a['cat_id'] ?? '')==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-row"><label>作者</label><input type="text" name="author" class="form-control" value="<?= e($a['author'] ?? '') ?>"></div>
      <div class="form-row"><label>关联商品（购买引导）</label>
        <select name="target_product_id" class="form-control"><option value="">不关联</option>
          <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" <?= ($a['target_product_id'] ?? '')==$p['id']?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row"><label>摘要</label><textarea name="summary" class="form-control" style="min-height:60px"><?= e($a['summary'] ?? '') ?></textarea></div>
    <div class="form-row"><label>正文 (HTML)</label><textarea name="content" class="form-control" style="min-height:300px"><?= e($a['content'] ?? '') ?></textarea></div>
    <div class="form-grid" style="margin-top:16px">
      <div class="form-row"><label>SEO标题</label><input type="text" name="seo_title" class="form-control" value="<?= e($a['seo_title'] ?? '') ?>"></div>
      <div class="form-row"><label>SEO关键词</label><input type="text" name="seo_keywords" class="form-control" value="<?= e($a['seo_keywords'] ?? '') ?>"></div>
    </div>
    <div class="form-row"><label>SEO描述</label><textarea name="seo_description" class="form-control" style="min-height:60px"><?= e($a['seo_description'] ?? '') ?></textarea></div>
    <div class="form-row"><label>状态</label><select name="status" class="form-control" style="width:auto"><option value="1" <?= ($a['status'] ?? 1)==1?'selected':'' ?>>发布</option><option value="0" <?= ($a['status'] ?? 1)==0?'selected':'' ?>>草稿</option></select></div>
    <div style="display:flex;gap:8px;margin-top:16px"><button type="submit" class="btn btn-primary">保存</button><a href="/admin/articles.php" class="btn btn-outline">取消</a></div>
  </form>
</div>
<?php else: ?>

<div style="display:flex;justify-content:flex-end;margin-bottom:16px"><a href="?add=1" class="btn btn-primary">+ 发布文章</a></div>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>标题</th><th>分类</th><th>浏览</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($result['data'] as $a): ?>
      <tr>
        <td><?= $a['id'] ?></td>
        <td class="truncate" style="max-width:300px"><?= e($a['title']) ?></td>
        <td><?= e($a['cat_name'] ?? '-') ?></td>
        <td><?= $a['views'] ?></td>
        <td><span class="badge <?= $a['status'] ? 'badge-success' : 'badge-gray' ?>"><?= $a['status'] ? '已发布' : '草稿' ?></span></td>
        <td><?= format_time($a['created_at']) ?></td>
        <td>
          <a href="?edit=<?= $a['id'] ?>" class="btn btn-outline btn-sm">编辑</a>
          <a href="/article.php?slug=<?= e($a['slug']) ?>" target="_blank" class="btn btn-outline btn-sm">查看</a>
          <a href="?delete=<?= $a['id'] ?>&_token=<?= csrf_token() ?>" class="btn btn-danger btn-sm" onclick="return confirm('确定删除？')">删除</a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$result['data']): ?><tr><td colspan="7" style="text-align:center;color:#94a3b8">暂无文章</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($result['pages'] > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
      <?php if ($i == $result['page']): ?><span class="current"><?= $i ?></span>
      <?php else: ?><a href="?page=<?= $i ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

  </main>
</div>
</body>
</html>
