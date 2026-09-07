<?php
require_once dirname(__DIR__) . '/includes/config.php';

$params = $_GET;
$orderNo = $params['out_trade_no'] ?? '';
$order = null;
$cards = [];

if ($orderNo && epay_verify_sign($params)) {
    $order = db()->fetchOne("SELECT * FROM vk_orders WHERE order_no=?", [$orderNo]);
    if ($order && $order['status'] === 'pending' && ($params['trade_status'] ?? '') === 'TRADE_SUCCESS') {
        pay_success($orderNo, 'epay', $params['trade_no'] ?? '');
        $order = db()->fetchOne("SELECT * FROM vk_orders WHERE order_no=?", [$orderNo]);
    }
}

if (!$order && !empty($_SESSION['last_order_no'])) {
    $orderNo = $_SESSION['last_order_no'];
    $order = db()->fetchOne("SELECT * FROM vk_orders WHERE order_no=?", [$orderNo]);
}

if (!$order) {
    redirect('/query.php');
}

if (in_array($order['status'], ['delivered', 'completed'])) {
    $cards = get_order_cards($order['id']);
}

$pageTitle = '支付结果';
$robots = 'noindex, nofollow';

$statusMap = [
    'pending' => ['待支付', 'status-pending', '⏳'],
    'paid' => ['已支付', 'status-paid', '✅'],
    'delivered' => ['已发货', 'status-delivered', '🎉'],
    'completed' => ['已完成', 'status-completed', '🎉'],
    'cancelled' => ['已取消', 'status-cancelled', '❌'],
    'refunded' => ['已退款', 'status-refunded', '↩️'],
];
$st = $statusMap[$order['status']] ?? ['未知', 'status-pending', '❓'];

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-sm" style="margin-top:24px">
  <?php if (in_array($order['status'], ['delivered', 'completed'])): ?>
  <div class="order-result" style="text-align:center">
    <div style="font-size:3rem;margin-bottom:12px">🎉</div>
    <h2 style="font-size:1.3rem;font-weight:700;margin-bottom:8px">支付成功，卡密已发货</h2>
    <p style="color:#64748b;margin-bottom:24px">卡密信息已发送到您的邮箱，请注意查收</p>

    <div class="order-info" style="text-align:left">
      <div class="item"><div class="label">订单号</div><div class="value"><?= e($order['order_no']) ?></div></div>
      <div class="item"><div class="label">商品</div><div class="value"><?= e($order['product_name']) ?></div></div>
      <div class="item"><div class="label">数量</div><div class="value"><?= $order['quantity'] ?></div></div>
      <div class="item"><div class="label">金额</div><div class="value"><?= format_price($order['amount']) ?></div></div>
    </div>

    <?php if ($cards): ?>
    <h3 style="font-size:1rem;font-weight:600;margin-top:24px;margin-bottom:12px;text-align:left">🔑 卡密信息</h3>
    <div class="card-list">
      <?php foreach ($cards as $c): ?>
      <div class="card-item">
        <span><?= e($c['card_data']) ?></span>
        <button class="copy-btn" onclick="copyCode(this, '<?= e(addslashes($c['card_data'])) ?>')">复制</button>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:16px;display:flex;gap:8px;justify-content:center">
      <button class="btn btn-outline btn-sm" onclick="copyAll()">一键复制全部</button>
      <button class="btn btn-outline btn-sm" onclick="window.print()">打印保存</button>
    </div>
    <?php endif; ?>

    <div style="margin-top:24px;display:flex;gap:8px;justify-content:center">
      <a href="/" class="btn btn-primary">继续购物</a>
      <a href="/query.php?order_no=<?= e($order['order_no']) ?>&email=<?= urlencode($order['email']) ?>" class="btn btn-outline">查看订单</a>
    </div>
  </div>

  <?php elseif ($order['status'] === 'paid'): ?>
  <div class="order-result" style="text-align:center">
    <div style="font-size:3rem;margin-bottom:12px">✅</div>
    <h2 style="font-size:1.3rem;font-weight:700;margin-bottom:8px">支付成功</h2>
    <p style="color:#64748b;margin-bottom:24px">正在处理发货，请稍候刷新页面查看卡密</p>
    <a href="/api/epay_return.php?out_trade_no=<?= e($order['order_no']) ?>" class="btn btn-primary">刷新查看</a>
    <a href="/query.php?order_no=<?= e($order['order_no']) ?>&email=<?= urlencode($order['email']) ?>" class="btn btn-outline" style="margin-top:8px">订单查询</a>
  </div>

  <?php elseif ($order['status'] === 'pending'): ?>
  <div class="order-result" style="text-align:center">
    <div style="font-size:3rem;margin-bottom:12px">⏳</div>
    <h2 style="font-size:1.3rem;font-weight:700;margin-bottom:8px">等待支付</h2>
    <p style="color:#64748b;margin-bottom:24px">订单尚未支付，请完成支付或重新下单</p>
    <?php $epayUrl = get_setting('epay_enabled') ? epay_build_url($order['order_no'], $order['amount'], $order['product_name']) : ''; ?>
    <?php if ($epayUrl): ?>
    <a href="<?= e($epayUrl) ?>" class="btn btn-primary">去支付</a>
    <?php endif; ?>
    <a href="/" class="btn btn-outline" style="margin-top:8px">返回首页</a>
  </div>

  <?php else: ?>
  <div class="order-result" style="text-align:center">
    <div style="font-size:3rem;margin-bottom:12px"><?= $st[2] ?></div>
    <h2 style="font-size:1.3rem;font-weight:700;margin-bottom:8px">订单状态：<?= $st[0] ?></h2>
    <a href="/query.php?order_no=<?= e($order['order_no']) ?>&email=<?= urlencode($order['email']) ?>" class="btn btn-outline">查看订单详情</a>
  </div>
  <?php endif; ?>
</div>

<script>
function copyCode(btn, text) {
  navigator.clipboard.writeText(text).then(function() {
    btn.textContent = '已复制'; setTimeout(function(){ btn.textContent = '复制'; }, 2000);
  });
}
function copyAll() {
  var items = document.querySelectorAll('.card-item span');
  var all = Array.from(items).map(function(el){ return el.textContent; }).join('\n');
  navigator.clipboard.writeText(all).then(function(){ alert('全部卡密已复制'); });
}
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
