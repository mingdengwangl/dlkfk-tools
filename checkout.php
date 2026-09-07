<?php
require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/');

$productId = (int)($_POST['product_id'] ?? 0);
$quantity = max(1, min(10, (int)($_POST['quantity'] ?? 1)));
$email = trim($_POST['email'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$tierKey = trim($_POST['tier'] ?? '');

if (!$productId || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = '请填写正确的接收邮箱';
    redirect(product_url($_POST['slug'] ?? ''));
}

// 限流：同IP 10分钟内最多下 15 单，防刷单占库存
$rl = rate_limit('checkout', 15, 600);
if (!$rl['allowed']) {
    $_SESSION['flash_error'] = '下单过于频繁，请稍后再试';
    redirect(product_url($_POST['slug'] ?? ''));
}

$result = create_order($productId, $quantity, $email, $contact, $tierKey);
if (isset($result['error'])) {
    $_SESSION['flash_error'] = $result['error'];
    redirect(product_url($_POST['slug'] ?? ''));
}

$order = $result;
$_SESSION['last_order_id'] = $order['order_id'];
$_SESSION['last_order_no'] = $order['order_no'];

$epayEnabled = get_setting('epay_enabled');

$pageTitle = '选择支付方式';
$robots = 'noindex, nofollow';
include __DIR__ . '/includes/header.php';
?>

<div class="container-sm">
  <div class="breadcrumb">
    <a href="/">首页</a><span>›</span>
    <a href="/products.php">全部商品</a><span>›</span>
    选择支付方式
  </div>

  <div class="pay-options">
    <h1 style="font-size:1.4rem;font-weight:700;margin-bottom:8px">确认订单</h1>
    <div class="order-info" style="text-align:left;margin-bottom:24px">
      <div class="item"><div class="label">订单号</div><div class="value"><?= e($order['order_no']) ?></div></div>
      <div class="item"><div class="label">商品</div><div class="value"><?= e($order['product_name']) ?></div></div>
      <div class="item"><div class="label">数量</div><div class="value"><?= $quantity ?></div></div>
      <div class="item"><div class="label">金额</div><div class="value" style="color:#6366f1;font-size:1.1rem"><?= format_price($order['amount']) ?></div></div>
    </div>

    <h2 style="font-size:1.1rem;font-weight:600;margin-bottom:16px">选择支付方式</h2>

    <div style="display:flex;flex-direction:column;gap:12px;max-width:400px;margin:0 auto">
      <?php if ($epayEnabled):
        $epayUrl = epay_build_url($order['order_no'], $order['amount'], $order['product_name']);
        if ($epayUrl): ?>
      <a href="<?= e($epayUrl) ?>" class="btn btn-primary btn-lg btn-block">
        💳 在线支付（支付宝/微信）
      </a>
      <?php endif; endif; ?>

      <?php if (!$epayEnabled): ?>
      <div class="alert alert-warning">暂未配置支付方式，请联系管理员。</div>
      <?php endif; ?>
    </div>

    <div style="margin-top:24px;font-size:.85rem;color:#94a3b8">
      订单将在 <?= (int)get_setting('order_timeout', 1800) / 60 ?> 分钟内未支付自动取消
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
