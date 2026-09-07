<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = '订单查询';
include __DIR__ . '/includes/header.php';
?>
<section style="padding:60px 0;">
<div class="container" style="max-width:600px;margin:0 auto;">
<div style="text-align:center;margin-bottom:32px;">
<h2 style="font-size:2rem;font-weight:800;margin-bottom:12px;">订单<span style="background:linear-gradient(135deg,#8358FF,#18D2C9);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">查询</span></h2>
<p style="color:rgba(255,255,255,0.6);">输入下单邮箱查询您的订单和卡密</p>
</div>
<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:20px;padding:32px;">
<form method="get" action="">
<div style="margin-bottom:20px;">
<label style="display:block;font-weight:600;margin-bottom:8px;">下单邮箱</label>
<input type="email" name="email" required placeholder="请填写您下单时使用的邮箱" style="width:100%;padding:14px 16px;border-radius:12px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);color:#fff;font-size:0.95rem;outline:none;">
</div>
<button type="submit" class="btn btn-primary" style="width:100%;padding:14px;font-size:1rem;border-radius:12px;">查询订单</button>
</form>
<?php if(isset($_GET['email'])): 
$email = trim($_GET['email']);
$orders = db()->fetchAll("SELECT o.*, p.name as pname FROM vk_orders o LEFT JOIN vk_products p ON p.id=o.product_id WHERE o.email = :email ORDER BY o.id DESC", [':email'=>$email]);
if($orders):
?>
<div style="margin-top:32px;">
<h3 style="font-size:1.2rem;font-weight:700;margin-bottom:16px;">您的订单：</h3>
<div style="display:grid;gap:12px;">
<?php foreach($orders as $o):?>
<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:16px;">
<div style="display:flex;justify-content:space-between;margin-bottom:8px;">
<span style="font-weight:600;"><?=e($o['pname'])?></span>
<span style="color:<?=$o['status']==1?'#10b981':'#f59e0b'?>;font-size:0.85rem;"><?=$o['status']==1?'已支付':'待支付'?></span>
</div>
<div style="font-size:0.85rem;color:rgba(255,255,255,0.6);margin-bottom:8px;">订单号：<?=e($o['order_no'])?> | 金额：¥<?=number_format($o['price'],2)?> | 时间：<?=$o['created_at']?></div>
<?php if($o['status']==1): ?>
<div style="font-size:0.9rem;">卡密已发送到您的邮箱，请注意查收（可能在垃圾邮件）</div>
<?php endif; ?>
</div>
<?php endforeach;?>
</div>
</div>
<?php else: ?>
<div style="margin-top:24px;text-align:center;color:rgba(255,255,255,0.6);">未找到该邮箱对应的订单</div>
<?php endif; endif; ?>
</div>
<div style="text-align:center;margin-top:20px;font-size:0.85rem;color:rgba(255,255,255,0.5);">
查询不到订单？<a href="https://t.me/" target="_blank" style="color:#18D2C9;">联系客服</a>
</div>
</div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
