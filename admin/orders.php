<?php
$pageTitle = '订单管理';
include __DIR__ . '/header.php';

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

// 操作
if (isset($_GET['action']) && isset($_GET['id'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/orders.php'); }
    $id = (int)$_GET['id'];
    $order = db()->fetchOne("SELECT * FROM vk_orders WHERE id=?", [$id]);
    if ($order) {
        switch ($_GET['action']) {
            case 'pay':
                if ($order['status'] === 'pending') {
                    pay_success($order['order_no'], 'manual', 'MANUAL-' . date('YmdHis'));
                    $_SESSION['flash_success'] = '订单已标记为已支付并自动发货';
                }
                break;
            case 'deliver':
                if ($order['status'] === 'paid') {
                    deliver_order($order['id']);
                    $_SESSION['flash_success'] = '订单已手动发货';
                }
                break;
            case 'cancel':
                if ($order['status'] === 'pending') {
                    db()->update('vk_orders', ['status' => 'cancelled'], "id=?", [$id]);
                    $_SESSION['flash_success'] = '订单已取消';
                }
                break;
            case 'delete':
                if (in_array($order['status'], ['cancelled', 'pending'])) {
                    db()->delete('vk_orders', "id=?", [$id]);
                    $_SESSION['flash_success'] = '订单已删除';
                }
                break;
        }
    }
    redirect('/admin/orders.php?' . http_build_query(array_diff_key($_GET, ['action'=>'','id'=>''])));
}

$where = "1=1"; $params = [];
if ($statusFilter) { $where .= " AND o.status=?"; $params[] = $statusFilter; }
if ($search) { $where .= " AND (o.order_no LIKE ? OR o.email LIKE ? OR o.product_name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = "SELECT o.* FROM vk_orders o WHERE $where ORDER BY o.id DESC";
$result = db()->paginate($sql, $params, $page, 20);

$statusMap = ['pending'=>['待支付','badge-warning'],'paid'=>['已支付','badge-info'],'delivered'=>['已发货','badge-success'],'completed'=>['已完成','badge-success'],'cancelled'=>['已取消','badge-gray'],'refunded'=>['已退款','badge-danger']];
?>

<div class="card">
  <div class="card-title">
    <form class="form-inline" method="get">
      <select name="status" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="">全部状态</option>
        <?php foreach ($statusMap as $k => $v): ?>
        <option value="<?= $k ?>" <?= $statusFilter===$k?'selected':'' ?>><?= $v[0] ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="q" class="form-control" style="width:240px" placeholder="搜索订单号/邮箱/商品..." value="<?= e($search) ?>">
      <button type="submit" class="btn btn-outline">搜索</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>订单号</th><th>商品</th><th>数量</th><th>金额</th><th>邮箱</th><th>支付方式</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($result['data'] as $o):
        $st = $statusMap[$o['status']] ?? ['未知','badge-gray'];
      ?>
      <tr>
        <td><code style="font-size:.78rem"><?= e($o['order_no']) ?></code></td>
        <td class="truncate"><?= e($o['product_name']) ?></td>
        <td><?= $o['quantity'] ?></td>
        <td><?= format_price($o['amount']) ?></td>
        <td class="truncate"><?= e($o['email']) ?></td>
        <td><?= e($o['pay_type'] ?? '-') ?></td>
        <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
        <td style="white-space:nowrap"><?= format_time($o['created_at']) ?></td>
        <td style="white-space:nowrap">
          <?php if ($o['status'] === 'pending'): ?>
          <a href="?action=pay&id=<?= $o['id'] ?>&_token=<?= csrf_token() ?>&<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm" onclick="return confirm('确认收款并发货？')">确认收款</a>
          <a href="?action=cancel&id=<?= $o['id'] ?>&_token=<?= csrf_token() ?>&<?= http_build_query($_GET) ?>" class="btn btn-outline btn-sm">取消</a>
          <?php endif; ?>
          <?php if ($o['status'] === 'paid'): ?>
          <a href="?action=deliver&id=<?= $o['id'] ?>&_token=<?= csrf_token() ?>&<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm">手动发货</a>
          <?php endif; ?>
          <?php if (in_array($o['status'], ['delivered','completed'])): ?>
          <a href="/admin/order_detail.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm">详情</a>
          <?php endif; ?>
          <?php if (in_array($o['status'], ['cancelled','pending'])): ?>
          <a href="?action=delete&id=<?= $o['id'] ?>&_token=<?= csrf_token() ?>&<?= http_build_query($_GET) ?>" class="btn btn-danger btn-sm" onclick="return confirm('确定删除？')">删除</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$result['data']): ?><tr><td colspan="9" style="text-align:center;color:#94a3b8">暂无订单</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($result['pages'] > 1): ?>
  <div class="pagination">
    <?php if ($result['page'] > 1): ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $result['page']-1])) ?>">上一页</a><?php endif; ?>
    <?php for ($i = max(1,$result['page']-3); $i <= min($result['pages'],$result['page']+3); $i++): ?>
      <?php if ($i == $result['page']): ?><span class="current"><?= $i ?></span>
      <?php else: ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($result['page'] < $result['pages']): ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $result['page']+1])) ?>">下一页</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

  </main>
</div>
</body>
</html>
