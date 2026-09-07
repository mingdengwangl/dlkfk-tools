<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = '引流干货教程';
$pageDescription = '抖音/小红书引流防封教程、实操案例、玩法分享';
$articles = db()->fetchAll("SELECT * FROM vk_articles WHERE status=1 ORDER BY id DESC");
include __DIR__ . '/includes/header.php';
?>
<section style="padding:60px 0;">
<div class="container">
<div style="text-align:center;margin-bottom:40px;">
<h2 style="font-size:2.2rem;font-weight:800;margin-bottom:12px;">引流<span style="background:linear-gradient(135deg,#8358FF,#18D2C9);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">干货教程</span></h2>
<p style="color:rgba(255,255,255,0.6);max-width:600px;margin:0 auto;">最新防封技巧、引流玩法、实操案例，免费学习</p>
</div>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;">
<?php if(empty($articles)): ?>
<!-- 默认示例文章 -->
<a href="#" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:16px;overflow:hidden;text-decoration:none;transition:all 0.3s;display:block;">
<div style="height:160px;background:linear-gradient(135deg,rgba(37,244,238,0.15),rgba(254,44,85,0.15));display:flex;align-items:center;justify-content:center;font-size:3rem;">🎯</div>
<div style="padding:20px;">
<div style="font-size:0.8rem;color:#18D2C9;margin-bottom:8px;">2026-09-01</div>
<h3 style="font-size:1.1rem;font-weight:700;margin-bottom:8px;color:#fff;">2026抖音最新防封技巧，封号率降到0.1%</h3>
<p style="color:rgba(255,255,255,0.6);font-size:0.85rem;line-height:1.6;">详解2026抖音最新风控规则，从IP环境、养号流程、话术规则三个维度教你做到零封号...</p>
</div>
</a>
<a href="#" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:16px;overflow:hidden;text-decoration:none;transition:all 0.3s;display:block;">
<div style="height:160px;background:linear-gradient(135deg,rgba(254,44,85,0.15),rgba(255,122,156,0.15));display:flex;align-items:center;justify-content:center;font-size:3rem;">📕</div>
<div style="padding:20px;">
<div style="font-size:0.8rem;color:#18D2C9;margin-bottom:8px;">2026-08-28</div>
<h3 style="font-size:1.1rem;font-weight:700;margin-bottom:8px;color:#fff;">小红书7天上热门玩法，笔记篇篇10w+</h3>
<p style="color:rgba(255,255,255,0.6);font-size:0.85rem;line-height:1.6;">独家小红书最新算法玩法，教你写标题、选封面、布局关键词，7天做出万赞笔记...</p>
</div>
</a>
<a href="#" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:16px;overflow:hidden;text-decoration:none;transition:all 0.3s;display:block;">
<div style="height:160px;background:linear-gradient(135deg,rgba(255,73,6,0.15),rgba(255,184,0,0.15));display:flex;align-items:center;justify-content:center;font-size:3rem;">💰</div>
<div style="padding:20px;">
<div style="font-size:0.8rem;color:#18D2C9;margin-bottom:8px;">2026-08-25</div>
<h3 style="font-size:1.1rem;font-weight:700;margin-bottom:8px;color:#fff;">新手用引流工具当天变现3000+实操案例</h3>
<p style="color:rgba(255,255,255,0.6);font-size:0.85rem;line-height:1.6;">0基础新手买了工具后第一天操作，当天引流300个精准粉，变现3000+的完整流程...</p>
</div>
</a>
<?php else: foreach($articles as $a): ?>
<a href="/article/<?=$a['slug']?>.html" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:16px;overflow:hidden;text-decoration:none;transition:all 0.3s;display:block;">
<div style="height:160px;background:linear-gradient(135deg,rgba(131,88,255,0.2),rgba(24,210,201,0.2));display:flex;align-items:center;justify-content:center;font-size:3rem;">📝</div>
<div style="padding:20px;">
<div style="font-size:0.8rem;color:#18D2C9;margin-bottom:8px;"><?=date('Y-m-d',strtotime($a['created_at']))?></div>
<h3 style="font-size:1.1rem;font-weight:700;margin-bottom:8px;color:#fff;"><?=e(mb_substr($a['title'],0,30))?>...</h3>
<p style="color:rgba(255,255,255,0.6);font-size:0.85rem;line-height:1.6;"><?=e(mb_substr(strip_tags($a['content']),0,60))?>...</p>
</div>
</a>
<?php endforeach; endif; ?>
</div>
</div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
