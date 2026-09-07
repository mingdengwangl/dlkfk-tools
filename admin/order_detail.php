<?php
$pageTitle = '订单详情';
include __DIR__ . '/header.php';

$id = (int)($_GET['id'] ?? 0);
$order = db()->fetchOne("SELECT * FROM vk_orders WHERE id=?", [$id]);
if (!$order) { echo '<div class="alert alert-error">订单不存在</div>'; exit; }

$cards = get_order_cards($order['id']);
$payment = db()->fetchOne("SELECT * FROM vk_payments WHERE order_id=? ORDER BY id DESC LIMIT 1", [$order['id']]);

$statusMap = ['pending'=>['待支付','badge-warning'],'paid'=>['已支付','badge-info'],'delivered'=>['已发货','badge-success'],'completed'=>['已完成','badge-success'],'cancelled'=>['已取消','badge-gray'],'refunded'=>['已退款','badge-danger']];
$st = $statusMap[$order['status']] ?? ['未知','badge-gray'];
?>

<div class="card">
  <div class="card-title">
    <span>订单 <?= e($order['order_no']) ?></span>
    <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    <div class="form-row"><label>订单号</label><div style="padding:10px 0"><?= e($order['order_no']) ?></div></div>
    <div class="form-row"><label>商品</label><div style="padding:10px 0"><?= e($order['product_name']) ?></div></div>
    <div class="form-row"><label>数量</label><div style="padding:10px 0"><?= $order['quantity'] ?></div></div>
    <div class="form-row"><label>金额</label><div style="padding:10px 0;font-weight:700;color:#6366f1"><?= format_price($order['amount']) ?></div></div>
    <div class="form-row"><label>邮箱</label><div style="padding:10px 0"><?= e($order['email']) ?></div></div>
    <div class="form-row"><label>联系方式</label><div style="padding:10px 0"><?= e($order['contact'] ?: '-') ?></div></div>
    <div class="form-row"><label>支付方式</label><div style="padding:10px 0"><?= e($order['pay_type'] ?: '-') ?></div></div>
    <div class="form-row"><label>交易号</label><div style="padding:10px 0;font-family:monospace;font-size:.85rem"><?= e($order['pay_trade_no'] ?: '-') ?></div></div>
    <div class="form-row"><label>买家IP</label><div style="padding:10px 0"><?= e($order['buyer_ip'] ?: '-') ?></div></div>
    <div class="form-row"><label>下单时间</label><div style="padding:10px 0"><?= format_time($order['created_at']) ?></div></div>
    <div class="form-row"><label>支付时间</label><div style="padding:10px 0"><?= format_time($order['paid_at']) ?></div></div>
    <div class="form-row"><label>发货时间</label><div style="padding:10px 0"><?= format_time($order['delivered_at']) ?></div></div>
  </div>

<?php if ($cards): ?>
<div class="card">
  <div class="card-title">🔑 发货卡密 (<?= count($cards) ?> 张)</div>
  <?php foreach ($cards as $c): ?>
  <div style="padding:10px 14px;background:#f8fafc;border-radius:6px;margin-bottom:6px;font-family:monospace;font-size:.85rem;word-break:break-all">
    <?= e($c['card_data']) ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<a href="/admin/orders.php" class="btn btn-outline">← 返回订单列表</a>

  </main>
</div>
</body>
</html>
