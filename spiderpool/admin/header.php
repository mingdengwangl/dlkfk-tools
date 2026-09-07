<?php
require_once dirname(__DIR__) . '/security.php';
sp_session_start_secure();
sp_security_headers();

// 会话校验：含超时与 UA 指纹绑定，失效即踢回登录页
if (!sp_session_valid()) {
    $_SESSION = [];
    header('Location: login.php?expired=1'); exit;
}
require_once dirname(__DIR__) . '/config.php';
$_currentPage = basename($_SERVER['PHP_SELF'], '.php');
$_csrfToken = $_SESSION['_csrf'] ?? ($_SESSION['_csrf'] = bin2hex(random_bytes(32)));

function sp_csrf_field() { return '<input type="hidden" name="_token" value="' . ($_SESSION['_csrf'] ?? '') . '">'; }
function sp_verify_csrf() { $t = $_POST['_token'] ?? $_GET['_token'] ?? ''; return $t && hash_equals($_SESSION['_csrf'] ?? '', $t); }
function sp_e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= isset($pageTitle) ? sp_e($pageTitle) . ' - ' : '' ?>蜘蛛池后台</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}body{font-family:-apple-system,sans-serif;background:#f1f5f9;color:#1e293b;font-size:.9rem}a{color:#6366f1;text-decoration:none}
.admin-wrap{display:flex;min-height:100vh}
.sidebar{position:fixed;top:0;left:0;bottom:0;width:220px;background:#0f172a;color:#94a3b8;overflow-y:auto;z-index:100}
.sidebar-logo{padding:20px 16px;display:flex;align-items:center;gap:10px;font-weight:700;color:#fff;font-size:1rem;border-bottom:1px solid #1e293b}
.sidebar-logo .icon{width:32px;height:32px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1rem}
.sidebar-menu{list-style:none;padding:8px 0}
.sidebar-group{padding:16px 16px 6px;font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:#475569}
.sidebar-menu li a{display:flex;align-items:center;gap:10px;padding:9px 16px;color:#94a3b8;font-size:.85rem;transition:all .15s}
.sidebar-menu li a:hover{color:#fff;background:rgba(255,255,255,.05)}
.sidebar-menu li a.active{color:#fff;background:rgba(99,102,241,.15);border-left:3px solid #6366f1}
.mi{font-size:1rem;width:20px;text-align:center}
.main-content{margin-left:220px;padding:24px;flex:1;min-width:0}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #e2e8f0}
.topbar h1{font-size:1.2rem;font-weight:700}
.topbar-right{font-size:.85rem;color:#64748b}
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px}
.stat-card{background:#fff;border-radius:12px;padding:20px;display:flex;align-items:center;gap:16px;border:1px solid #e2e8f0}
.stat-card .ic{width:48px;height:48px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem}
.ic-blue{background:#eff6ff;color:#3b82f6}.ic-green{background:#f0fdf4;color:#22c55e}.ic-purple{background:#faf5ff;color:#8b5cf6}.ic-amber{background:#fffbeb;color:#f59e0b}.ic-red{background:#fef2f2;color:#ef4444}
.stat-card .num{font-size:1.5rem;font-weight:700;line-height:1.2}.stat-card .label{font-size:.8rem;color:#94a3b8}
.card{background:#fff;border-radius:12px;padding:24px;border:1px solid #e2e8f0;margin-bottom:20px}
.card-title{font-size:1.05rem;font-weight:600;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center}
.table-wrap{overflow-x:auto}.table-wrap table{width:100%;border-collapse:collapse}
.table-wrap th{text-align:left;padding:10px 12px;font-size:.8rem;color:#64748b;border-bottom:2px solid #e2e8f0;font-weight:600}
.table-wrap td{padding:10px 12px;border-bottom:1px solid #f1f5f9;font-size:.85rem}
.table-wrap tr:hover{background:#f8fafc}
.form-row{margin-bottom:16px}.form-row label{display:block;font-size:.85rem;font-weight:600;color:#475569;margin-bottom:4px}
.form-control{width:100%;padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:.9rem;font-family:inherit}
.form-control:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
textarea.form-control{resize:vertical}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.form-inline{display:flex;gap:8px;align-items:center}
.form-check{display:flex;align-items:center;gap:8px;font-weight:normal}
.hint{font-size:.78rem;color:#94a3b8;margin-top:4px}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:8px 16px;border-radius:8px;font-weight:600;font-size:.85rem;border:none;cursor:pointer;transition:all .15s;text-decoration:none}
.btn-primary{background:#6366f1;color:#fff}.btn-primary:hover{background:#4f46e5}
.btn-success{background:#22c55e;color:#fff}.btn-success:hover{background:#16a34a}
.btn-danger{background:#ef4444;color:#fff}.btn-danger:hover{background:#dc2626}
.btn-outline{background:transparent;border:1px solid #e2e8f0;color:#475569}.btn-outline:hover{border-color:#6366f1;color:#6366f1}
.btn-sm{padding:5px 10px;font-size:.78rem}.btn-lg{padding:10px 24px;font-size:.95rem}
.alert{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:.85rem}
.alert-success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.alert-info{background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe}
.badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:.75rem;font-weight:600}
.badge-success{background:#dcfce7;color:#166534}.badge-warning{background:#fef3c7;color:#92400e}.badge-danger{background:#fef2f2;color:#991b1b}
.badge-info{background:#dbeafe;color:#1e40af}.badge-gray{background:#f1f5f9;color:#64748b}
.pagination{display:flex;gap:4px;margin-top:16px}.pagination a,.pagination span{padding:6px 12px;border-radius:6px;font-size:.8rem;border:1px solid #e2e8f0}
.pagination .current{background:#6366f1;color:#fff;border-color:#6366f1}
.truncate{max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
@media(max-width:900px){.sidebar{width:60px}.sidebar span,.sidebar-group{display:none}.main-content{margin-left:60px}.form-grid{grid-template-columns:1fr}.stat-grid{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar">
    <div class="sidebar-logo"><div class="icon">🕷️</div><span>蜘蛛池管理</span></div>
    <ul class="sidebar-menu">
      <li class="sidebar-group">数据概览</li>
      <li><a href="index.php" class="<?= $_currentPage==='index'?'active':'' ?>"><span class="mi">📊</span>仪表盘</a></li>
      <li class="sidebar-group">内容管理</li>
      <li><a href="sites.php" class="<?= $_currentPage==='sites'?'active':'' ?>"><span class="mi">🌐</span>子站管理</a></li>
      <li><a href="keywords.php" class="<?= $_currentPage==='keywords'?'active':'' ?>"><span class="mi">🔑</span>关键词管理</a></li>
      <li class="sidebar-group">系统</li>
      <li><a href="cache.php" class="<?= $_currentPage==='cache'?'active':'' ?>"><span class="mi">🗂️</span>缓存管理</a></li>
      <li><a href="seo_push.php" class="<?= $_currentPage==='seo_push'?'active':'' ?>"><span class="mi">🚀</span>SEO推送</a></li>
      <li><a href="settings.php" class="<?= $_currentPage==='settings'?'active':'' ?>"><span class="mi">⚙️</span>系统配置</a></li>
      <li class="sidebar-group">链接</li>
      <li><a href="<?= MAIN_SITE ?>" target="_blank"><span class="mi">🏠</span>主站首页</a></li>
      <li><a href="<?= MAIN_SITE ?>/admin/" target="_blank"><span class="mi">💼</span>主站后台</a></li>
      <li><a href="logout.php"><span class="mi">🚪</span>退出登录</a></li>
    </ul>
  </aside>
  <main class="main-content">
    <div class="topbar">
      <h1><?= sp_e($pageTitle ?? '蜘蛛池后台') ?></h1>
      <div class="topbar-right"><span>🕷️ <?= SPIDER_DOMAIN ?></span></div>
    </div>
    <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?= sp_e($_SESSION['flash_success']) ?></div>
    <?php unset($_SESSION['flash_success']); endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-error"><?= sp_e($_SESSION['flash_error']) ?></div>
    <?php unset($_SESSION['flash_error']); endif; ?>
