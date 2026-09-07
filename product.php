<?php
require_once __DIR__ . "/includes/config.php";
$slug = isset($_GET["slug"]) ? trim($_GET["slug"]) : "";
if (!$slug) { header("Location: /products.php"); exit; }
$product = db()->fetchOne("SELECT * FROM vk_products WHERE slug = :slug LIMIT 1", [":slug" => $slug]);
if (!$product) {
    include __DIR__ . "/includes/header.php";
    echo "<div style='padding:120px 0;text-align:center;'><div style='font-size:5rem;margin-bottom:20px;'>🔍</div><h2 style='margin-bottom:24px;'>产品不存在或已下架</h2><a href='/products.php' class='btn btn-primary'>返回产品列表</a></div>";
    include __DIR__ . "/includes/footer.php";
    exit;
}
$tiers = product_tiers($product);
$minPrice = $tiers ? min(array_column($tiers, "price")) : (float)$product["price"];
$usd_min = round($minPrice / 7.2, 2);
$icon = "🎵";
$bg = "linear-gradient(135deg, rgba(37,244,238,0.15), rgba(254,44,85,0.15))";
if (mb_strpos($product["name"], "小红书") !== false) { $icon="📕"; $bg="linear-gradient(135deg, rgba(254,44,85,0.15), rgba(255,122,156,0.15))"; }
else if (mb_strpos($product["name"], "快手") !== false) { $icon="🎬"; $bg="linear-gradient(135deg, rgba(255,73,6,0.15), rgba(255,184,0,0.15))"; }
else if (mb_strpos($product["name"], "B站") !== false || mb_strpos($product["name"], "视频号") !== false) { $icon="📺"; $bg="linear-gradient(135deg, rgba(0,161,214,0.15), rgba(252,113,99,0.15))"; }
$pageTitle = $product["seo_title"] ?: $product["name"];
$pageDesc = $product["seo_description"] ?: $product["short_desc"] ?: mb_substr(strip_tags($product["description"]), 0, 150);
$pageKeywords = $product["seo_keywords"] ?: "";

// 产品描述结构化转换函数
function format_description($text) {
    if (!$text) return '';
    $lines = explode("\n", $text);
    $html = '';
    $inList = false;
    $inSubList = false;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line === '￼') {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            if ($inSubList) { $html .= '</ul>'; $inSubList = false; }
            continue;
        }
        // 主标题（产品概述、核心功能详解等）
        if (preg_match('/^[一二三四五六七八九十]+、/', $line) || in_array($line, ['产品概述','核心功能详解','功能亮点','使用说明','注意事项','售后保障','常见问题'])) {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            if ($inSubList) { $html .= '</ul>'; $inSubList = false; }
            $html .= '<h2>' . htmlspecialchars($line) . '</h2>';
            continue;
        }
        // 子标题（1. 2. 3.）
        if (preg_match('/^\d+\.\s/', $line)) {
            if ($inSubList) { $html .= '</ul>'; $inSubList = false; }
            if (!$inList) { $html .= '<ul>'; $inList = true; }
            $html .= '<li><strong>' . htmlspecialchars($line) . '</strong></li>';
            continue;
        }
        // 子列表项（• 开头）
        if (preg_match('/^[•·●○◆◇■□★☆▶▷]/', $line)) {
            if (!$inSubList) { $html .= '<ul style="padding-left:20px;margin:6px 0;">'; $inSubList = true; }
            $html .= '<li style="padding:4px 0 4px 20px;font-size:0.9rem;">' . htmlspecialchars(ltrim($line, '•·●○◆◇■□★☆▶▷ ')) . '</li>';
            continue;
        }
        // 普通段落
        if ($inSubList) { $html .= '</ul>'; $inSubList = false; }
        if ($inList) { $html .= '</ul>'; $inList = false; }
        $html .= '<p>' . htmlspecialchars($line) . '</p>';
    }
    if ($inSubList) $html .= '</ul>';
    if ($inList) $html .= '</ul>';
    return $html;
}

include __DIR__ . "/includes/header.php";
?>
<style>
.prose h2{font-size:1.3rem;font-weight:700;margin:24px 0 14px;color:#fff;border-left:4px solid #8358FF;padding-left:12px;}
.prose ul{list-style:none;padding:0;margin:14px 0;}
.prose ul li{padding:8px 0 8px 28px;position:relative;color:rgba(255,255,255,0.7);}
.prose ul li::before{content:"✅";position:absolute;left:0;top:8px;}
.prose p{margin-bottom:14px;color:rgba(255,255,255,0.7);line-height:1.8;}
.prose strong{color:#fff;}
</style>
<section style="padding:40px 0 80px;">
<div class="container">
<div style="margin-bottom:28px;font-size:0.9rem;color:rgba(255,255,255,0.6);"><a href="/" style="color:rgba(255,255,255,0.6);">首页</a><span style="margin:0 8px;">›</span><a href="/products.php" style="color:rgba(255,255,255,0.6);">全部工具</a><span style="margin:0 8px;">›</span><span style="color:#fff;"><?=e($product["name"])?></span></div>
<div style="display:grid;grid-template-columns:1fr 400px;gap:40px;">
<div>
<div style="background:<?=$bg?>;border:1px solid rgba(255,255,255,0.08);border-radius:24px;height:360px;display:flex;align-items:center;justify-content:center;font-size:8rem;margin-bottom:32px;position:relative;overflow:hidden;">
<div style="position:absolute;top:20px;left:20px;z-index:2;"><span style="background:linear-gradient(135deg,#ff4757,#ff6b81);color:#fff;padding:5px 14px;border-radius:50px;font-size:0.75rem;font-weight:600;">🔥 热销</span></div>
<?php if (!empty($product["image"])): ?>
<img src="<?=e($product["image"])?>" alt="<?=e($product["name"])?>" style="width:100%;height:100%;object-fit:cover;">
<?php else: ?>
<?=$icon?>
<?php endif; ?>
</div>
<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:24px;padding:32px;" class="prose">
<h1 style="font-size:1.6rem;font-weight:800;margin-bottom:16px;"><?=e($product["name"])?></h1>
<div style="color:#fbbf24;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid rgba(255,255,255,0.08);">⭐⭐⭐⭐⭐ <span style="color:rgba(255,255,255,0.6);margin-left:8px;font-size:0.9rem;"><?=$product["sales"]?>人已购买</span></div>
<?=format_description($product["description"])?>
</div>
</div>
<div>
<div style="position:sticky;top:110px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:24px;padding:28px;">
<div style="display:flex;align-items:end;gap:10px;margin-bottom:12px;flex-wrap:wrap;">
<div class="price-cny" style="font-size:2.4rem;font-weight:900;background:linear-gradient(135deg,#8358FF,#18D2C9);-webkit-background-clip:text;-webkit-text-fill-color:transparent;line-height:1;">¥<?=number_format($minPrice,0)?></div>
<div class="price-usd" style="display:none;font-size:2.4rem;font-weight:900;background:linear-gradient(135deg,#8358FF,#18D2C9);-webkit-background-clip:text;-webkit-text-fill-color:transparent;line-height:1;">$<?=number_format($usd_min,2)?></div>
<div style="font-size:1rem;color:rgba(255,255,255,0.4);text-decoration:line-through;padding-bottom:4px;">¥<?=number_format($minPrice*1.4,0)?></div>
</div>
<form method="post" action="/order.php">
<?=csrf_field()?>
<input type="hidden" name="product_id" value="<?=$product["id"]?>">
<?php if($tiers):?>
<div style="margin-bottom:18px;">
<div style="font-weight:600;margin-bottom:10px;font-size:0.9rem;">永久卡⚡</div>
<div style="display:grid;gap:8px;">
<?php foreach($tiers as $i=>$t):?>
<label style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border:2px solid <?=$i===0?"#8358FF":"rgba(255,255,255,0.08)"?>;border-radius:12px;cursor:pointer;background:<?=$i===0?"rgba(131,88,255,0.08)":"rgba(255,255,255,0.02)"?>;">
<div style="display:flex;align-items:center;gap:10px;"><input type="radio" name="tier_id" value="<?=$t["id"]?>" <?=$i===0?"checked":""?> style="accent-color:#8358FF;"><span style="font-weight:500;font-size:0.9rem;"><?=e($t["name"])?></span></div>
<span style="font-weight:700;color:<?=$i===0?"#18D2C9":"#fff"?>;">¥<?=number_format($t["price"],0)?></span>
</label>
<?php endforeach;?>
</div>
</div>
<?php endif;?>
<div style="margin-bottom:18px;">
<div style="font-weight:600;margin-bottom:10px;font-size:0.9rem;">接收邮箱</div>
<input type="email" name="email" required placeholder="填写常用邮箱收卡密" style="width:100%;padding:12px 14px;border-radius:12px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);color:#fff;font-size:0.9rem;outline:none;">
</div>
<div style="margin-bottom:22px;">
<div style="font-weight:600;margin-bottom:10px;font-size:0.9rem;">支付方式</div>
<div style="display:grid;grid-template-columns:1fr;gap:8px;">
<label style="display:flex;align-items:center;justify-content:center;padding:10px;border:2px solid #8358FF;border-radius:12px;cursor:pointer;background:rgba(131,88,255,0.08);font-size:0.85rem;font-weight:500;"><input type="radio" name="pay_method" value="epay" checked style="display:none;">💰 支付宝/微信</label>
</div>
</div>
<button type="submit" class="btn btn-primary" style="width:100%;font-size:1.1rem;padding:16px;border-radius:14px;font-weight:700;">⚡ 秒发卡密</button>
</form>
<div style="margin-top:18px;display:grid;gap:10px;">
<div style="display:flex;align-items:center;gap:8px;font-size:0.82rem;color:rgba(255,255,255,0.7);">
<span style="color:#18D2C9;">⚡</span> 付款即发卡，无需等待，邮箱同步接收
</div>
<div style="display:flex;align-items:center;gap:8px;font-size:0.82rem;color:rgba(255,255,255,0.7);">
<span style="color:#8358FF;">🛡️</span> 正版保障，永久免费更新，永久售后
</div>
<div style="display:flex;align-items:center;gap:8px;font-size:0.82rem;color:rgba(255,255,255,0.7);">
<span style="color:#FF6B6B;">🎁</span> 买一送五，送防封教程+话术模板+代理IP渠道
</div>
<div style="display:flex;align-items:center;gap:8px;font-size:0.82rem;color:rgba(255,255,255,0.7);">
<span style="color:#52C41A;">💯</span> 7天内工具无法使用可联系客服协助解决
</div>
</div>
</div>
</div>
</div>
</div>

<!-- FAQ 常见问题 -->
<div style="max-width:800px;margin:40px auto 0;">
<h2 style="font-size:1.4rem;font-weight:800;margin-bottom:20px;text-align:center;">❓ 常见问题</h2>
<div style="display:grid;gap:12px;">

<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:18px 20px;">
<h3 style="font-size:1rem;font-weight:700;margin-bottom:8px;color:#fff;">海外网络环境可以使用吗？</h3>
<p style="color:rgba(255,255,255,0.65);font-size:0.9rem;line-height:1.7;margin:0;">可以。本工具支持海外华人在全球任何网络环境下使用，无需国内IP。工具通过官方API接口操作，不依赖国内网络环境，美国、加拿大、澳大利亚、新加坡、马来西亚等地区均可正常运行。</p>
</div>

<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:18px 20px;">
<h3 style="font-size:1rem;font-weight:700;margin-bottom:8px;color:#fff;">需要国内手机号吗？</h3>
<p style="color:rgba(255,255,255,0.65);font-size:0.9rem;line-height:1.7;margin:0;">不需要。工具本身不需要绑定国内手机号，您只需拥有目标平台（抖音/小红书/快手/B站）的账号即可使用。账号注册和养号教程会随产品一并赠送，帮助海外用户快速搭建运营环境。</p>
</div>

<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:18px 20px;">
<h3 style="font-size:1rem;font-weight:700;margin-bottom:8px;color:#fff;">付款后多久能收到卡密？</h3>
<p style="color:rgba(255,255,255,0.65);font-size:0.9rem;line-height:1.7;margin:0;">全自动发货，付款成功后系统立即发送卡密到您填写的邮箱，无需等待人工审核。支持支付宝和微信支付，海外用户可通过跨境支付方式完成付款，通常1-3分钟内即可收到。</p>
</div>

<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:18px 20px;">
<h3 style="font-size:1rem;font-weight:700;margin-bottom:8px;color:#fff;">卡密怎么使用？有教程吗？</h3>
<p style="color:rgba(255,255,255,0.65);font-size:0.9rem;line-height:1.7;margin:0;">收到卡密后，下载软件输入卡密激活即可使用。我们提供详细的图文教程和视频教程，购买后还赠送防封教程、话术模板和代理IP渠道，新手也能快速上手。使用过程中有任何问题可联系QQ客服一对一指导。</p>
</div>

<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:18px 20px;">
<h3 style="font-size:1rem;font-weight:700;margin-bottom:8px;color:#fff;">支持哪些平台？会封号吗？</h3>
<p style="color:rgba(255,255,255,0.65);font-size:0.9rem;line-height:1.7;margin:0;">目前支持抖音、小红书、快手、B站四大主流平台。工具采用模拟真人操作机制，内置随机延迟、行为模拟等防封策略，正常使用封号风险极低。我们会持续更新适配平台规则，购买后享受永久免费更新。</p>
</div>

<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:18px 20px;">
<h3 style="font-size:1rem;font-weight:700;margin-bottom:8px;color:#fff;">售后支持多久？工具无法使用怎么办？</h3>
<p style="color:rgba(255,255,255,0.65);font-size:0.9rem;line-height:1.7;margin:0;">提供永久售后支持，工具永久免费更新。如果7天内工具因平台规则变更导致无法使用，可联系客服协助解决或更换同等价值产品。我们的技术团队持续维护，确保工具长期稳定可用。</p>
</div>

</div>
</div>

</section>

<!-- Schema.org 结构化数据 -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "SoftwareApplication",
  "name": <?= json_encode($product["name"], JSON_UNESCAPED_UNICODE) ?>,
  "description": <?= json_encode($pageDesc, JSON_UNESCAPED_UNICODE) ?>,
  "image": "https://www.adlkwl.com<?= e($product["image"]) ?>",
  "url": "https://www.adlkwl.com/product/<?= e($product["slug"]) ?>.html",
  "applicationCategory": "BusinessApplication",
  "operatingSystem": "Windows 7/8/10/11",
  "softwareVersion": "2026 最新版",
  "brand": {
    "@type": "Brand",
    "name": "引流工具站"
  },
  "offers": {
    "@type": "Offer",
    "price": <?= $minPrice ?>,
    "priceCurrency": "CNY",
    "availability": "https://schema.org/InStock",
    "url": "https://www.adlkwl.com/product/<?= e($product["slug"]) ?>.html"
  },
  "aggregateRating": {
    "@type": "AggregateRating",
    "ratingValue": "4.9",
    "reviewCount": <?= (int)$product["sales"] + 128 ?>
  }
}
</script>

<?php include __DIR__ . "/includes/footer.php"; ?>
