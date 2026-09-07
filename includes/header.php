<?php
header("Content-Type: text/html; charset=utf-8");
if (!defined('ROOT_PATH')) require_once __DIR__ . '/config.php';
log_spider();

$_siteName = get_setting('site_name', 'VKard');
$_siteDesc = get_setting('site_description', '');
$_siteKeywords = get_setting('site_keywords', '');
$_siteUrl = rtrim(get_setting('site_url', SITE_URL), '/');
$_pageTitle = isset($pageTitle) ? $pageTitle . ' - ' . $_siteName : $_siteName;
$_pageDesc = isset($pageDesc) ? $pageDesc : $_siteDesc;
$_pageKeywords = isset($pageKeywords) ? $pageKeywords : $_siteKeywords;
$_canonical = isset($canonical) ? $canonical : '';
$_robots = isset($robots) ? $robots : 'index, follow';
$_ogType = isset($ogType) ? $ogType : 'website';
$_blogEnabled = get_setting('blog_enabled', '1');
$_gaId = get_setting('google_analytics', '');
?>
<?php
header("Content-Type: text/html; charset=utf-8");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) : e(get_setting('site_name', '全平台引流工具站')) ?></title>
<meta name="description" content="<?= isset($pageDesc) && $pageDesc ? e($pageDesc) : e(get_setting('site_description', '海外华人专用全平台引流工具，付款秒发，24小时客服，安全支付')) ?>">
<meta name="keywords" content="<?= isset($pageKeywords) && $pageKeywords ? e($pageKeywords) : e(get_setting('site_keywords', '抖音引流工具,小红书引流,快手获客,B站截流,评论区截流,私信群发,矩阵群控,AI创作工具,引流获客')) ?>">
<meta name="robots" content="<?= $robots ?? 'index, follow' ?>">
<link rel="canonical" href="<?= canonical_url($_SERVER['REQUEST_URI'] ?? '/') ?>">
<meta property="og:title" content="<?= isset($pageTitle) ? e($pageTitle) : e(get_setting('site_name')) ?>">
<meta property="og:description" content="<?= isset($pageDesc) && $pageDesc ? e($pageDesc) : e(get_setting('site_description', 'Professional digital marketing tools')) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= canonical_url($_SERVER['REQUEST_URI'] ?? '/') ?>">
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="/assets/css/style.css?v=1788701512">

    <style id="nft_inline_style">
    * { margin:0; padding:0; box-sizing:border-box; }
    body { background:#0b0b1a !important; color:#fff !important; }
    .header { background:rgba(11,11,26,0.8) !important; backdrop-filter:blur(20px); border-bottom:1px solid rgba(255,255,255,0.1) !important; }
    .logo { background: linear-gradient(135deg, #8358ff, #18d2c9); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .hero h1 span { background: linear-gradient(135deg, #8358ff, #18d2c9, #ff66c4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-size:200% 200%; animation: gradient 3s infinite; }
    .btn-primary { background: linear-gradient(135deg, #8358ff, #18d2c9) !important; box-shadow:0 8px 32px rgba(131,88,255,0.3) !important; border:none !important; }
    .product-card, .stat-card, .platform-item, .feature-card { background:rgba(255,255,255,0.05) !important; border:1px solid rgba(255,255,255,0.1) !important; backdrop-filter:blur(10px); border-radius:16px; }
    @keyframes gradient { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }
    </style>
    </head>
<body style="background:#0F0F23; color:#fff; padding-top:0;">
<header class="header" style="background: rgba(11, 11, 26, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(255,255,255,0.1);;">
  <div class="container header-inner">
    <a href="/" class="logo">
      <div class="logo-icon">DLK</div>
      引流工具站
    </a>
    <button class="nav-toggle" onclick="document.querySelector('.nav').classList.toggle('open')">
      <span></span><span></span><span></span>
    </button>
    <nav class="nav">
      <a href="/" class="<?= $_SERVER['REQUEST_URI'] === '/' ? 'active' : '' ?>">首页</a>
      <a href="/products.php" <?= strpos($_SERVER['REQUEST_URI'], 'product') !== false ? 'class="active"' : '' ?>>全部工具</a>
      <a href="https://my.feishu.cn/docx/WNZzduT5Hob3CSxaqx8ciWZ16Pd" target="_blank" <?= strpos($_SERVER['REQUEST_URI'], 'blog') !== false || strpos($_SERVER['REQUEST_URI'], 'article') !== false ? 'class="active"' : '' ?>>使用教程</a>
      <a href="https://share.weiyun.com/8KmcZjf2" target="_blank">软件下载</a>
      <a href="/blog.php" <?= strpos($_SERVER['REQUEST_URI'], 'blog') !== false || strpos($_SERVER['REQUEST_URI'], 'article') !== false ? 'class="active"' : '' ?>>新闻资讯</a>
      <a href="/query.php" <?= strpos($_SERVER['REQUEST_URI'], 'query') !== false ? 'class="active"' : '' ?>>订单查询</a>
      <a href="http://wpa.qq.com/msgrd?v=3&uin=3639780070&site=qq&menu=yes" target="_blank" class="btn btn-primary btn-sm">联系客服</a>
    </nav>
  </div>
</header>

