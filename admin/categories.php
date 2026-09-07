<?php
$pageTitle = '分类管理';
include __DIR__ . '/header.php';

if (isset($_GET['delete'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/categories.php'); }
    $id = (int)$_GET['delete'];
    $products = db()->fetchColumn("SELECT COUNT(*) FROM vk_products WHERE category_id=?", [$id]);
    if ($products > 0) { $_SESSION['flash_error'] = '该分类下有商品，无法删除'; }
    else { db()->delete('vk_categories', "id=?", [$id]); $_SESSION['flash_success'] = '分类已删除'; }
    redirect('/admin/categories.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/categories.php'); }
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'name_en' => trim($_POST['name_en'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'icon' => trim($_POST['icon'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'status' => (int)($_POST['status'] ?? 1),
    ];
    if (!$data['slug']) $data['slug'] = make_slug($data['name_en'] ?: $data['name']);
    if ($id) { db()->update('vk_categories', $data, "id=?", [$id]); $_SESSION['flash_success'] = '分类已更新'; }
    else { db()->insert('vk_categories', $data); $_SESSION['flash_success'] = '分类已添加'; }
    redirect('/admin/categories.php');
}

$editing = isset($_GET['edit']) ? db()->fetchOne("SELECT * FROM vk_categories WHERE id=?", [(int)$_GET['edit']]) : null;
$categories = db()->fetchAll("SELECT c.*, (SELECT COUNT(*) FROM vk_products WHERE category_id=c.id) as product_count FROM vk_categories c ORDER BY c.sort_order, c.id");
?>

<?php if ($editing || isset($_GET['add'])): $c = $editing ?: []; ?>
<div class="card">
  <div class="card-title"><?= $editing ? '编辑分类' : '添加分类' ?></div>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $c['id'] ?? '' ?>">
    <div class="form-grid">
      <div class="form-row"><label>分类名称 *</label><input type="text" name="name" class="form-control" value="<?= e($c['name'] ?? '') ?>" required></div>
      <div class="form-row"><label>英文名</label><input type="text" name="name_en" class="form-control" value="<?= e($c['name_en'] ?? '') ?>"></div>
      <div class="form-row"><label>URL Slug</label><input type="text" name="slug" class="form-control" value="<?= e($c['slug'] ?? '') ?>" placeholder="留空自动生成"></div>
      <div class="form-row"><label>图标 (Emoji)</label><input type="text" name="icon" class="form-control" value="<?= e($c['icon'] ?? '') ?>" placeholder="如 🎬"></div>
      <div class="form-row"><label>排序</label><input type="number" name="sort_order" class="form-control" value="<?= $c['sort_order'] ?? 0 ?>"></div>
      <div class="form-row"><label>状态</label>
        <select name="status" class="form-control"><option value="1" <?= ($c['status'] ?? 1)==1?'selected':'' ?>>启用</option><option value="0" <?= ($c['status'] ?? 1)==0?'selected':'' ?>>禁用</option></select>
      </div>
    </div>
    <div class="form-row"><label>描述</label><textarea name="description" class="form-control" style="min-height:60px"><?= e($c['description'] ?? '') ?></textarea></div>
    <div style="display:flex;gap:8px;margin-top:16px"><button type="submit" class="btn btn-primary">保存</button><a href="/admin/categories.php" class="btn btn-outline">取消</a></div>
  </form>
</div>
<?php else: ?>

<div style="display:flex;justify-content:flex-end;margin-bottom:16px"><a href="?add=1" class="btn btn-primary">+ 添加分类</a></div>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>排序</th><th>图标</th><th>名称</th><th>英文名</th><th>Slug</th><th>商品数</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($categories as $c): ?>
      <tr>
        <td><?= $c['sort_order'] ?></td>
        <td><?= e($c['icon']) ?></td>
        <td><?= e($c['name']) ?></td>
        <td><?= e($c['name_en'] ?? '') ?></td>
        <td><code><?= e($c['slug']) ?></code></td>
        <td><?= $c['product_count'] ?></td>
        <td><span class="badge <?= $c['status'] ? 'badge-success' : 'badge-gray' ?>"><?= $c['status'] ? '启用' : '禁用' ?></span></td>
        <td>
          <a href="?edit=<?= $c['id'] ?>" class="btn btn-outline btn-sm">编辑</a>
          <form method="post" action="?delete=<?= $c['id'] ?>" style="display:inline" onsubmit="return confirm('确定删除？')"><?= csrf_field() ?><button type="submit" class="btn btn-danger btn-sm">删除</button></form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

  </main>
</div>
</body>
</html>
