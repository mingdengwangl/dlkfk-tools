<?php
$pageTitle = '卡密管理';
include __DIR__ . '/header.php';

$products = db()->fetchAll("SELECT id, name FROM vk_products ORDER BY sort_order, id DESC");
$productId = $_GET['product_id'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

if (isset($_GET['delete'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/cards.php'); }
    $card = db()->fetchOne("SELECT * FROM vk_cards WHERE id=? AND status=0", [(int)$_GET['delete']]);
    if ($card) { db()->delete('vk_cards', "id=?", [$card['id']]); update_stock($card['product_id']); $_SESSION['flash_success'] = '卡密已删除'; }
    redirect('/admin/cards.php?' . http_build_query(array_diff_key($_GET, ['delete' => ''])));
}

$where = "1=1"; $params = [];
if ($productId) { $where .= " AND c.product_id=?"; $params[] = (int)$productId; }
if ($statusFilter !== '') { $where .= " AND c.status=?"; $params[] = (int)$statusFilter; }
if ($search) { $where .= " AND c.card_data LIKE ?"; $params[] = "%$search%"; }

$totalAll = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards");
$totalUnsold = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards WHERE status=0");
$totalSold = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards WHERE status=1");

$sql = "SELECT c.*, p.name as product_name FROM vk_cards c LEFT JOIN vk_products p ON c.product_id=p.id WHERE $where ORDER BY c.id DESC";
$result = db()->paginate($sql, $params, $page, 30);

$statusLabels = [0 => ['未售','badge-success'], 1 => ['已售','badge-info'], 2 => ['已用','badge-gray'], 3 => ['过期','badge-warning'], 4 => ['作废','badge-danger']];
?>

<div class="stat-grid" style="margin-bottom:16px">
  <div class="stat-card"><div class="icon icon-blue">🔑</div><div class="info"><div class="num"><?= $totalAll ?></div><div class="label">总卡密</div></div></div>
  <div class="stat-card"><div class="icon icon-green">✅</div><div class="info"><div class="num"><?= $totalUnsold ?></div><div class="label">未售</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">📤</div><div class="info"><div class="num"><?= $totalSold ?></div><div class="label">已售</div></div></div>
</div>

<div class="card">
  <div class="card-title">
    <form class="form-inline" method="get">
      <select name="product_id" class="form-control" style="width:auto"><option value="">全部商品</option>
        <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" <?= $productId==$p['id']?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
      </select>
      <select name="status" class="form-control" style="width:auto"><option value="">全部状态</option>
        <option value="0" <?= $statusFilter==='0'?'selected':'' ?>>未售</option>
        <option value="1" <?= $statusFilter==='1'?'selected':'' ?>>已售</option>
      </select>
      <input type="text" name="q" class="form-control" style="width:160px" placeholder="搜索卡密..." value="<?= e($search) ?>">
      <button type="submit" class="btn btn-outline">筛选</button>
    </form>
    <a href="/admin/card_import.php" class="btn btn-primary btn-sm">导入卡密</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>商品</th><th>卡密数据</th><th>状态</th><th>批次</th><th>添加时间</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($result['data'] as $c):
        $sl = $statusLabels[$c['status']] ?? ['未知','badge-gray'];
      ?>
      <tr>
        <td><?= $c['id'] ?></td>
        <td class="truncate"><?= e($c['product_name'] ?? '-') ?></td>
        <td class="truncate" style="max-width:300px;font-family:monospace;font-size:.8rem"><?= e(mb_substr($c['card_data'], 0, 60)) ?></td>
        <td><span class="badge <?= $sl[1] ?>"><?= $sl[0] ?></span></td>
        <td><?= e($c['batch'] ?? '-') ?></td>
        <td><?= format_time($c['created_at']) ?></td>
        <td>
          <?php if ($c['status'] == 0): ?><a href="?delete=<?= $c['id'] ?>&_token=<?= csrf_token() ?>&<?= http_build_query($_GET) ?>" class="btn btn-danger btn-sm" onclick="return confirm('确定删除？')">删除</a><?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$result['data']): ?><tr><td colspan="7" style="text-align:center;color:#94a3b8">暂无卡密</td></tr><?php endif; ?>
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
