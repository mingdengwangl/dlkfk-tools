<?php
require_once __DIR__ . '/includes/config.php';

$orderNo = trim($_GET['order_no'] ?? $_POST['order_no'] ?? '');
$email = trim($_GET['email'] ?? $_POST['email'] ?? '');
$order = null;
$cards = [];
$queryError = '';
$needEmail = false;

$hasInput = ($orderNo !== '' || $email !== '');

if ($hasInput) {
    // 限流：同IP 10分钟内最多 20 次查询，阻断订单号枚举
    $rl = rate_limit('order_query', 20, 600);
    if (!$rl['allowed']) {
        $mins = ceil($rl['retry_after'] / 60);
        $queryError = "查询过于频繁，请 {$mins} 分钟后再试";
    } else {
        // 订单号 + 邮箱 双重校验：仅凭订单号无法取得卡密
        if ($orderNo !== '' && $email !== '') {
            $order = db()->fetchOne(
                "SELECT * FROM vk_orders WHERE order_no=? AND email=?",
                [$orderNo, $email]
            );
            if (!$order) $queryError = '未找到匹配的订单，请核对订单号与下单邮箱是否一致';
        } elseif ($orderNo !== '') {
            // 只给了订单号：确认订单存在但要求补充邮箱，不泄露任何订单信息
            $exists = db()->fetchColumn("SELECT COUNT(*) FROM vk_orders WHERE order_no=?", [$orderNo]);
            if ($exists) {
                $needEmail = true;
                $queryError = '为保护您的卡密安全，请补充下单时填写的邮箱地址';
            } else {
                $queryError = '未找到该订单号对应的订单';
            }
        } elseif ($email !== '') {
            // 只给了邮箱：同样要求补充订单号
            $needEmail = true;
            $queryError = '请同时填写订单号，双重校验后才能查看卡密';
        }

        if ($order) rate_limit_clear('order_query');
    }
}

if ($order && in_array($order['status'], ['delivered', 'completed'])) {
    $cards = get_order_cards($order['id']);
}

$pageTitle = '订单查询';
$robots = 'noindex, nofollow';
include __DIR__ . '/includes/header.php';

$statusMap = [
    'pending' => ['待支付', 'status-pending'],
    'paid' => ['已支付', 'status-paid'],
    'delivered' => ['已发货', 'status-delivered'],
    'completed' => ['已完成', 'status-completed'],
    'cancelled' => ['已取消', 'status-cancelled'],
    'refunded' => ['已退款', 'status-refunded'],
];
?>

<div class="container-sm">
  <div class="query-box" style="margin-top:24px">
    <h1>📋 订单查询</h1>
    <p>请输入订单号和下单邮箱，双重校验后查看订单状态与卡密</p>
    <form method="post" action="/query.php" style="max-width:480px;margin:0 auto;text-align:left">
      <div class="form-group">
        <label>订单号</label>
        <input type="text" name="order_no" class="form-input" placeholder="如 VK202609060001..." value="<?= e($orderNo) ?>" required>
      </div>
      <div class="form-group">
        <label>下单邮箱</label>
        <input type="email" name="email" class="form-input" placeholder="下单时填写的邮箱地址" value="<?= e($email) ?>" required
          <?= $needEmail ? 'autofocus' : '' ?>>
      </div>
      <button type="submit" class="btn btn-primary btn-block">查 询</button>
    </form>
    <p style="font-size:.8rem;color:#64748b;margin-top:16px;margin-bottom:0">
      为保护卡密安全，需订单号与邮箱同时匹配。如忘记信息请联系客服。
    </p>
  </div>

  <?php if ($queryError): ?>
  <div class="alert <?= $needEmail ? 'alert-warning' : 'alert-error' ?>" style="margin-top:20px;text-align:center"><?= e($queryError) ?></div>
  <?php endif; ?>

  <?php if ($order): ?>
  <div class="order-result">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
      <h2 style="font-size:1.1rem;font-weight:700">订单详情</h2>
      <?php $s = $statusMap[$order['status']] ?? ['未知','status-pending']; ?>
      <span class="status-badge <?= $s[1] ?>"><?= $s[0] ?></span>
    </div>

    <div class="order-info">
      <div class="item"><div class="label">订单号</div><div class="value"><?= e($order['order_no']) ?></div></div>
      <div class="item"><div class="label">商品</div><div class="value"><?= e($order['product_name']) ?></div></div>
      <div class="item"><div class="label">数量</div><div class="value"><?= $order['quantity'] ?></div></div>
      <div class="item"><div class="label">金额</div><div class="value"><?= format_price($order['amount']) ?></div></div>
      <div class="item"><div class="label">邮箱</div><div class="value"><?= e($order['email']) ?></div></div>
      <div class="item"><div class="label">下单时间</div><div class="value"><?= format_time($order['created_at']) ?></div></div>
    </div>

    <?php if ($order['status'] === 'pending'): ?>
    <div class="alert alert-warning">订单待支付，请尽快完成支付。</div>
    <div style="display:flex;gap:8px">
      <?php $epayUrl = get_setting('epay_enabled') ? epay_build_url($order['order_no'], $order['amount'], $order['product_name']) : '';
      if ($epayUrl): ?>
      <a href="<?= e($epayUrl) ?>" class="btn btn-primary">在线支付</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($order['status'] === 'paid'): ?>
    <div class="alert alert-info">订单已支付，正在处理发货，请稍候刷新页面。</div>
    <a href="/query.php?order_no=<?= e($order['order_no']) ?>&email=<?= urlencode($order['email']) ?>" class="btn btn-outline">刷新查看</a>
    <?php endif; ?>

    <?php if ($cards): ?>
    <h3 style="font-size:1rem;font-weight:600;margin-top:20px;margin-bottom:12px">🔑 卡密信息</h3>
    <div class="card-list">
      <?php foreach ($cards as $i => $c): ?>
      <div class="card-item">
        <span><?= e($c['card_data']) ?></span>
        <button class="copy-btn" onclick="copyCode(this, '<?= e(addslashes($c['card_data'])) ?>')">复制</button>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:16px">
      <button class="btn btn-outline btn-sm" onclick="copyAll()">一键复制全部</button>
    </div>
    <?php endif; ?>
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

<?php include __DIR__ . '/includes/footer.php'; ?>
