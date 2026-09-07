<?php
require_once __DIR__ . "/includes/config.php";
if ($_SERVER["REQUEST_METHOD"] != "POST") { header("Location: /products.php"); exit; }
if (!csrf_verify($_POST["_token"] ?? "")) die("Invalid token");
$pid = (int)($_POST["product_id"] ?? 0);
$tid = (int)($_POST["tier_id"] ?? 0);
$email = trim($_POST["email"] ?? "");
$pay = $_POST["pay_method"] ?? "epay";
if (!$pid || !filter_var($email, FILTER_VALIDATE_EMAIL)) { header("Location: /products.php"); exit; }
$p = db()->fetch("SELECT * FROM vk_products WHERE id=:id", [":id"=>$pid]);
if ($tid) {
    $t = db()->fetch("SELECT * FROM vk_product_tiers WHERE id=:id", [":id"=>$tid]);
    $price = $t["price"];
} else { $price = $p["price"]; }
$order_no = "DOU".date("YmdHis").rand(1000,9999);
db()->exec("INSERT INTO vk_orders (order_no,product_id,tier_id,email,price,pay_method,status,created_at) VALUES (:no,:pid,:tid,:email,:price,:pay,0,NOW())", [":no"=>$order_no,":pid"=>$pid,":tid"=>$tid,":email"=>$email,":price"=>$price,":pay"=>$pay]);
$pageTitle = "订单提交成功";
include __DIR__ . "/includes/header.php";
?>
<section style="padding:80px 0;">
<div class="container" style="max-width:500px;margin:0 auto;">
<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:20px;padding:40px 24px;text-align:center;">
<div style="font-size:3rem;margin-bottom:20px;">⏳</div>
<h2 style="font-size:1.5rem;margin-bottom:12px;">订单提交成功</h2>
<p style="color:rgba(255,255,255,0.6);margin-bottom:24px;">订单号：<?=$order_no?><br>支付后卡密发送到 <?=$email?></p>
<div style="background:rgba(131,88,255,0.08);border-radius:12px;padding:16px;margin-bottom:24px;text-align:left;">
<div style="margin-bottom:8px;">商品：<?=e($p["name"])?></div>
<div>金额：<span style="color:#18D2C9;font-weight:700;font-size:1.2rem;">¥<?=number_format($price,2)?></span></div>
</div>
<p style="color:#ff4757;font-size:0.9rem;">支付功能正在配置中，请联系Telegram客服完成支付，我们将手动为您发卡。</p>
<a href="https://t.me/" target="_blank" class="btn btn-primary" style="margin-top:20px;width:100%;padding:14px;border-radius:12px;">联系客服发卡</a>
</div>
</div>
</section>
<?php include __DIR__ . "/includes/footer.php"; ?>
