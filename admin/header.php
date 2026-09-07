<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_admin();
$_admin = current_admin();
$_currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>管理后台</title>
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar">
    <div class="sidebar-logo"><div class="icon">V</div><span><?= e(get_setting('site_name', 'VKard')) ?></span></div>
    <ul class="sidebar-menu">
      <li class="sidebar-group">数据概览</li>
      <li><a href="/admin/dashboard.php" class="<?= $_currentPage==='dashboard'?'active':'' ?>"><span class="icon">📊</span><span>仪表盘</span></a></li>

      <li class="sidebar-group">商品管理</li>
      <li><a href="/admin/products.php" class="<?= $_currentPage==='products'?'active':'' ?>"><span class="icon">📦</span><span>商品列表</span></a></li>
      <li><a href="/admin/categories.php" class="<?= $_currentPage==='categories'?'active':'' ?>"><span class="icon">📂</span><span>分类管理</span></a></li>
      <li><a href="/admin/cards.php" class="<?= $_currentPage==='cards'?'active':'' ?>"><span class="icon">🔑</span><span>卡密管理</span></a></li>
      <li><a href="/admin/card_import.php" class="<?= $_currentPage==='card_import'?'active':'' ?>"><span class="icon">📥</span><span>导入卡密</span></a></li>

      <li class="sidebar-group">订单与支付</li>
      <li><a href="/admin/orders.php" class="<?= $_currentPage==='orders'?'active':'' ?>"><span class="icon">🧾</span><span>订单管理</span></a></li>
      <li><a href="/admin/payment.php" class="<?= $_currentPage==='payment'?'active':'' ?>"><span class="icon">💳</span><span>支付配置</span></a></li>

      <li class="sidebar-group">内容与SEO</li>
      <li><a href="/admin/articles.php" class="<?= $_currentPage==='articles'?'active':'' ?>"><span class="icon">📝</span><span>文章管理</span></a></li>
      <li><a href="/admin/keywords.php" class="<?= $_currentPage==='keywords'?'active':'' ?>"><span class="icon">🔍</span><span>SEO关键词</span></a></li>
      <li><a href="/admin/reviews.php" class="<?= $_currentPage==='reviews'?'active':'' ?>"><span class="icon">💬</span><span>评价管理</span></a></li>
      <li><a href="/admin/spiders.php" class="<?= $_currentPage==='spiders'?'active':'' ?>"><span class="icon">🕷️</span><span>蜘蛛统计</span></a></li>

      <li class="sidebar-group">蜘蛛池</li>
      <li><a href="/admin/spider_dashboard.php" class="<?= strpos($_currentPage,'spider_')===0?'active':'' ?>"><span class="icon">🕸️</span><span>蜘蛛池概览</span></a></li>
      <li><a href="/admin/spider_sites.php" class="<?= $_currentPage==='spider_sites'?'active':'' ?>"><span class="icon">🌐</span><span>子站管理</span></a></li>
      <li><a href="/admin/spider_keywords.php" class="<?= $_currentPage==='spider_keywords'?'active':'' ?>"><span class="icon">🔑</span><span>关键词管理</span></a></li>
      <li><a href="/admin/spider_cache.php" class="<?= $_currentPage==='spider_cache'?'active':'' ?>"><span class="icon">🗂️</span><span>缓存管理</span></a></li>
      <li><a href="/admin/spider_seo_push.php" class="<?= $_currentPage==='spider_seo_push'?'active':'' ?>"><span class="icon">🚀</span><span>SEO推送</span></a></li>
      <li><a href="/admin/spider_settings.php" class="<?= $_currentPage==='spider_settings'?'active':'' ?>"><span class="icon">⚙️</span><span>蜘蛛池配置</span></a></li>

      <li class="sidebar-group">系统</li>
      <li><a href="/admin/settings.php" class="<?= $_currentPage==='settings'?'active':'' ?>"><span class="icon">⚙️</span><span>系统设置</span></a></li>
      <li><a href="/admin/logout.php"><span class="icon">🚪</span><span>退出登录</span></a></li>
    </ul>
  </aside>

  <main class="main-content">
    <div class="topbar">
      <h1><?= e($pageTitle ?? '管理后台') ?></h1>
      <div class="topbar-right">
        <span>👤 <?= e($_admin['username']) ?></span>
        <a href="/" target="_blank">访问前台</a>
        <a href="/admin/logout.php">退出</a>
      </div>
    </div>
    <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?= e($_SESSION['flash_success']) ?></div>
    <?php unset($_SESSION['flash_success']); endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-error"><?= e($_SESSION['flash_error']) ?></div>
    <?php unset($_SESSION['flash_error']); endif; ?>
