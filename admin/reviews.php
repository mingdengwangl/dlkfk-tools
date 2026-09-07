<?php
$pageTitle = '评价管理';
include __DIR__ . '/header.php';

// 建表（首次访问自动创建）
db()->query("CREATE TABLE IF NOT EXISTS `vk_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `nickname` varchar(50) NOT NULL,
  `role` varchar(80) DEFAULT '',
  `rating` tinyint(1) NOT NULL DEFAULT '5',
  `content` text NOT NULL,
  `reply` text,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `submit_ip` varchar(45) DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product` (`product_id`, `status`),
  KEY `idx_featured` (`is_featured`, `status`),
  KEY `idx_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$products = db()->fetchAll("SELECT id, name FROM vk_products WHERE status IN (1,2) ORDER BY sort_order");

// 状态变更
if (isset($_GET['act'], $_GET['id'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/reviews.php'); }
    $id = (int)$_GET['id'];
    $act = $_GET['act'];
    if ($act === 'pass')     db()->update('vk_reviews', ['status' => 1], "id=?", [$id]);
    if ($act === 'reject')   db()->update('vk_reviews', ['status' => 2], "id=?", [$id]);
    if ($act === 'feature')  db()->update('vk_reviews', ['is_featured' => 1, 'status' => 1], "id=?", [$id]);
    if ($act === 'unfeature')db()->update('vk_reviews', ['is_featured' => 0], "id=?", [$id]);
    if ($act === 'delete')   db()->delete('vk_reviews', "id=?", [$id]);
    $_SESSION['flash_success'] = '操作完成';
    redirect('/admin/reviews.php?status=' . ($_GET['status'] ?? ''));
}

// 新增 / 编辑
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/reviews.php'); }
    $id = (int)($_POST['id'] ?? 0);

    $orderNo = trim($_POST['order_no'] ?? '');
    $orderId = null;
    $verified = 0;
    if ($orderNo !== '') {
        // 填了订单号就去核实：核实通过才打「已验证购买」标
        $o = db()->fetchOne("SELECT id FROM vk_orders WHERE order_no=? AND status IN ('delivered','completed')", [$orderNo]);
        if ($o) { $orderId = $o['id']; $verified = 1; }
        else { $_SESSION['flash_error'] = '订单号未找到或订单未完成，已按未验证保存'; }
    }

    $data = [
        'product_id'  => (int)($_POST['product_id'] ?? 0) ?: null,
        'order_id'    => $orderId,
        'nickname'    => trim($_POST['nickname'] ?? ''),
        'role'        => trim($_POST['role'] ?? ''),
        'rating'      => max(1, min(5, (int)($_POST['rating'] ?? 5))),
        'content'     => trim($_POST['content'] ?? ''),
        'reply'       => trim($_POST['reply'] ?? ''),
        'is_verified' => $verified,
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'status'      => (int)($_POST['status'] ?? 1),
    ];

    if ($data['nickname'] === '' || $data['content'] === '') {
        $_SESSION['flash_error'] = '昵称和评价内容不能为空';
        redirect('/admin/reviews.php?add=1');
    }

    if ($id) {
        db()->update('vk_reviews', $data, "id=?", [$id]);
        $_SESSION['flash_success'] = '评价已更新';
    } else {
        $data['submit_ip'] = get_ip();
        db()->insert('vk_reviews', $data);
        $_SESSION['flash_success'] = '评价已添加';
    }
    redirect('/admin/reviews.php');
}

$editing = null;
if (isset($_GET['edit'])) {
    $editing = db()->fetchOne("SELECT * FROM vk_reviews WHERE id=?", [(int)$_GET['edit']]);
}

$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$where = "1=1"; $params = [];
if ($statusFilter !== '') { $where .= " AND r.status=?"; $params[] = (int)$statusFilter; }

$sql = "SELECT r.*, p.name AS product_name, o.order_no
        FROM vk_reviews r
        LEFT JOIN vk_products p ON r.product_id=p.id
        LEFT JOIN vk_orders o ON r.order_id=o.id
        WHERE $where ORDER BY r.is_featured DESC, r.id DESC";
$result = db()->paginate($sql, $params, $page, 20);

$counts = [
    'pending'  => db()->fetchColumn("SELECT COUNT(*) FROM vk_reviews WHERE status=0"),
    'passed'   => db()->fetchColumn("SELECT COUNT(*) FROM vk_reviews WHERE status=1"),
    'featured' => db()->fetchColumn("SELECT COUNT(*) FROM vk_reviews WHERE is_featured=1 AND status=1"),
];
?>

<div class="alert alert-info">
  评价用于前台展示，请只录入真实客户的反馈。编造用户评价违反《广告法》第二十八条，且平台一旦被举报存在实际风险。
  填写订单号可自动核验，核验通过的评价前台会显示「已验证购买」标识，可信度更高。
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="ic ic-amber">⏳</div><div><div class="num"><?= $counts['pending'] ?></div><div class="label">待审核</div></div></div>
  <div class="stat-card"><div class="ic ic-green">✅</div><div><div class="num"><?= $counts['passed'] ?></div><div class="label">已通过</div></div></div>
  <div class="stat-card"><div class="ic ic-purple">⭐</div><div><div class="num"><?= $counts['featured'] ?></div><div class="label">首页精选</div></div></div>
</div>

<?php if ($editing || isset($_GET['add'])): ?>
<?php $r = $editing ?: []; ?>
<div class="card">
  <div class="card-title"><?= $editing ? '编辑评价' : '添加评价' ?></div>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $r['id'] ?? '' ?>">
    <div class="form-grid">
      <div class="form-row"><label>展示昵称 *</label>
        <input type="text" name="nickname" class="form-control" value="<?= e($r['nickname'] ?? '') ?>" required placeholder="建议脱敏，如 陈**">
      </div>
      <div class="form-row"><label>身份 / 行业</label>
        <input type="text" name="role" class="form-control" value="<?= e($r['role'] ?? '') ?>" placeholder="如 美妆电商 · 运营">
      </div>
      <div class="form-row"><label>关联商品</label>
        <select name="product_id" class="form-control">
          <option value="">站点整体评价</option>
          <?php foreach ($products as $p): ?>
          <option value="<?= $p['id'] ?>" <?= ($r['product_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row"><label>订单号（用于核验真实购买）</label>
        <input type="text" name="order_no" class="form-control" value="<?= e($r['order_no'] ?? '') ?>" placeholder="选填，填了会自动核验">
        <div class="hint"><?= !empty($r['is_verified']) ? '<span class="badge badge-success">已验证购买</span>' : '未验证' ?></div>
      </div>
      <div class="form-row"><label>评分</label>
        <select name="rating" class="form-control">
          <?php for ($i = 5; $i >= 1; $i--): ?>
          <option value="<?= $i ?>" <?= ($r['rating'] ?? 5) == $i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?> <?= $i ?>星</option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-row"><label>状态</label>
        <select name="status" class="form-control">
          <option value="1" <?= ($r['status'] ?? 1) == 1 ? 'selected' : '' ?>>已通过（前台显示）</option>
          <option value="0" <?= ($r['status'] ?? 1) == 0 ? 'selected' : '' ?>>待审核</option>
          <option value="2" <?= ($r['status'] ?? 1) == 2 ? 'selected' : '' ?>>已拒绝</option>
        </select>
        <label class="form-check" style="margin-top:8px">
          <input type="checkbox" name="is_featured" <?= !empty($r['is_featured']) ? 'checked' : '' ?>> 首页精选展示
        </label>
      </div>
    </div>
    <div class="form-row"><label>评价内容 *</label>
      <textarea name="content" class="form-control" style="min-height:100px" required><?= e($r['content'] ?? '') ?></textarea>
    </div>
    <div class="form-row"><label>商家回复（选填）</label>
      <textarea name="reply" class="form-control" style="min-height:60px"><?= e($r['reply'] ?? '') ?></textarea>
    </div>
    <div style="display:flex;gap:8px;margin-top:16px">
      <button type="submit" class="btn btn-primary"><?= $editing ? '保存修改' : '添加评价' ?></button>
      <a href="/admin/reviews.php" class="btn btn-outline">取消</a>
    </div>
  </form>
</div>

<?php else: ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <form class="form-inline" method="get">
    <select name="status" class="form-control" style="width:auto" onchange="this.form.submit()">
      <option value="">全部状态</option>
      <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>待审核</option>
      <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>已通过</option>
      <option value="2" <?= $statusFilter === '2' ? 'selected' : '' ?>>已拒绝</option>
    </select>
  </form>
  <a href="/admin/reviews.php?add=1" class="btn btn-primary">+ 添加评价</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>昵称</th><th>商品</th><th>评分</th><th>内容</th><th>验证</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($result['data'] as $r):
        $sl = [0 => ['待审核','badge-warning'], 1 => ['已通过','badge-success'], 2 => ['已拒绝','badge-danger']];
        $s = $sl[$r['status']] ?? ['未知','badge-gray'];
      ?>
      <tr>
        <td><?= $r['id'] ?></td>
        <td><?= e($r['nickname']) ?><?php if ($r['is_featured']): ?><br><span class="badge badge-info">精选</span><?php endif; ?></td>
        <td><?= e($r['product_name'] ?? '整站') ?></td>
        <td><?= str_repeat('★', (int)$r['rating']) ?></td>
        <td class="truncate" title="<?= e($r['content']) ?>"><?= e(mb_substr($r['content'], 0, 40)) ?></td>
        <td><?= $r['is_verified'] ? '<span class="badge badge-success">已验证</span>' : '<span class="badge badge-gray">未验证</span>' ?></td>
        <td><span class="badge <?= $s[1] ?>"><?= $s[0] ?></span></td>
        <td>
          <a href="?edit=<?= $r['id'] ?>" class="btn btn-outline btn-sm">编辑</a>
          <?php if ($r['status'] != 1): ?>
          <a href="?act=pass&id=<?= $r['id'] ?>&_token=<?= csrf_token() ?>" class="btn btn-success btn-sm">通过</a>
          <?php endif; ?>
          <?php if ($r['is_featured']): ?>
          <a href="?act=unfeature&id=<?= $r['id'] ?>&_token=<?= csrf_token() ?>" class="btn btn-outline btn-sm">取消精选</a>
          <?php else: ?>
          <a href="?act=feature&id=<?= $r['id'] ?>&_token=<?= csrf_token() ?>" class="btn btn-outline btn-sm">设精选</a>
          <?php endif; ?>
          <a href="?act=delete&id=<?= $r['id'] ?>&_token=<?= csrf_token() ?>" class="btn btn-danger btn-sm" onclick="return confirm('确定删除？')">删除</a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$result['data']): ?>
      <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:30px">
        暂无评价。真实客户反馈可在此录入，前台会自动展示；没有评价时前台显示服务保障信息，不会出现虚构内容。
      </td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($result['pages'] > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
      <?php if ($i == $result['page']): ?><span class="current"><?= $i ?></span>
      <?php else: ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

  </main>
</div>
</body>
</html>
