<?php
require_once __DIR__ . "/includes/config.php";
$pageTitle = "新闻资讯_引流干货教程_防封技巧";
include __DIR__ . "/includes/header.php";

$page = max(1, intval($_GET["page"] ?? 1));
$perPage = 10;

$totalRow = db()->fetchOne("SELECT COUNT(*) as c FROM vk_articles WHERE status=1");
$total = is_array($totalRow) ? intval($totalRow["c"]) : intval($totalRow);
$totalPages = max(1, ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$articles = db()->fetchAll("SELECT * FROM vk_articles WHERE status=1 ORDER BY id DESC LIMIT $offset,$perPage");

function coverBg($aid) {
    $gs = array(
        "linear-gradient(135deg,#667eea,#764ba2)",
        "linear-gradient(135deg,#f093fb,#f5576c)",
        "linear-gradient(135deg,#4facfe,#00f2fe)",
        "linear-gradient(135deg,#43e97b,#38f9d7)",
        "linear-gradient(135deg,#fa709a,#fee140)",
        "linear-gradient(135deg,#30cfd0,#330867)",
        "linear-gradient(135deg,#a8edea,#fed6e3)",
        "linear-gradient(135deg,#ff9a9e,#fecfef)",
        "linear-gradient(135deg,#ffecd2,#fcb69f)",
        "linear-gradient(135deg,#84fab0,#8fd3f4)",
        "linear-gradient(135deg,#a1c4fd,#c2e9fb)",
        "linear-gradient(135deg,#d299c2,#fef9d7)",
    );
    return $gs[$aid % count($gs)];
}

$featured = ($page == 1 && !empty($articles)) ? $articles[0] : null;
$rest = ($page == 1 && !empty($articles)) ? array_slice($articles, 1) : $articles;
?>
<section style="padding:100px 0 50px;">
<div class="container">

<div style="text-align:center;margin-bottom:28px;">
  <h2 style="font-size:1.8rem;font-weight:800;margin-bottom:8px;">新闻<span style="background:linear-gradient(135deg,#8358FF,#18D2C9);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">资讯</span></h2>
  <p style="color:rgba(255,255,255,0.55);max-width:600px;margin:0 auto;font-size:0.9rem;">最新平台玩法、防封技巧、引流攻略 · 共 <?=$total?> 篇</p>
</div>

<?php if ($featured): ?>
<a href="/article.php?slug=<?=e($featured['slug'])?>" style="display:block;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:16px;overflow:hidden;margin-bottom:20px;text-decoration:none;color:#fff;transition:all 0.3s;">
  <div style="display:grid;grid-template-columns:1fr 1fr;min-height:220px;">
    <div style="background:<?=coverBg($featured['id'])?>;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative;">
      <span style="font-size:3rem;font-weight:800;color:rgba(255,255,255,0.95);letter-spacing:2px;text-shadow:0 2px 8px rgba(0,0,0,0.2);"><?=mb_substr($featured['title'],0,2)?></span>
      <div style="position:absolute;bottom:14px;left:0;right:0;text-align:center;">
        <div style="font-size:0.85rem;font-weight:700;color:rgba(255,255,255,0.95);letter-spacing:1px;">DLK引流工具站</div>
        <div style="font-size:0.65rem;color:rgba(255,255,255,0.7);margin-top:2px;">www.adlkwl.com</div>
      </div>
    </div>
    <div style="padding:28px;display:flex;flex-direction:column;justify-content:center;">
      <div style="display:inline-block;background:linear-gradient(135deg,#8358FF,#18D2C9);color:#fff;padding:4px 12px;border-radius:50px;font-size:0.7rem;font-weight:600;margin-bottom:12px;width:fit-content;">热门推荐</div>
      <h3 style="font-size:1.3rem;font-weight:800;margin-bottom:10px;line-height:1.4;"><?=e($featured['title'])?></h3>
      <p style="color:rgba(255,255,255,0.6);font-size:0.88rem;line-height:1.7;margin-bottom:14px;"><?=e(mb_substr(strip_tags($featured['content']),0,100))?>...</p>
      <div style="font-size:0.78rem;color:rgba(255,255,255,0.4);"><?=date('Y-m-d',strtotime($featured['created_at']))?> &nbsp; <?=$featured['views']?> 阅读</div>
    </div>
  </div>
</a>
<?php endif; ?>

<?php if (!empty($rest)): ?>
<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:14px;">
<?php foreach($rest as $a): ?>
<a href="/article.php?slug=<?=$a['slug']?>" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;overflow:hidden;display:block;transition:all 0.3s;text-decoration:none;color:#fff;">
  <div style="display:flex;min-height:130px;">
    <div style="width:120px;flex-shrink:0;background:<?=coverBg($a['id'])?>;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative;">
      <span style="font-size:1.6rem;font-weight:800;color:rgba(255,255,255,0.95);text-shadow:0 1px 4px rgba(0,0,0,0.15);"><?=mb_substr($a['title'],0,2)?></span>
      <div style="position:absolute;bottom:8px;left:0;right:0;text-align:center;">
        <div style="font-size:0.6rem;font-weight:700;color:rgba(255,255,255,0.9);">DLK引流工具站</div>
        <div style="font-size:0.5rem;color:rgba(255,255,255,0.65);">adlkwl.com</div>
      </div>
    </div>
    <div style="padding:16px;flex:1;display:flex;flex-direction:column;justify-content:space-between;">
      <div>
        <h3 style="font-size:0.95rem;font-weight:700;margin-bottom:8px;line-height:1.4;"><?=e(mb_substr($a['title'],0,32))?>...</h3>
        <p style="color:rgba(255,255,255,0.5);font-size:0.78rem;line-height:1.6;"><?=e(mb_substr(strip_tags($a['content']),0,45))?>...</p>
      </div>
      <div style="font-size:0.72rem;color:rgba(255,255,255,0.35);"><?=date('Y-m-d',strtotime($a['created_at']))?> &nbsp; <?=$a['views']?> 阅读</div>
    </div>
  </div>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if($totalPages > 1): ?>
<div style="display:flex;justify-content:center;align-items:center;gap:8px;margin-top:32px;flex-wrap:wrap;">
<?php if($page > 1): ?>
<a href="/blog.php?page=<?=$page-1?>" style="padding:8px 16px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;text-decoration:none;font-size:0.85rem;">上一页</a>
<?php endif; ?>
<?php
$start = max(1, $page - 2);
$end = min($totalPages, $page + 2);
if($start > 1) echo '<a href="/blog.php?page=1" style="padding:8px 14px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;text-decoration:none;font-size:0.85rem;">1</a>';
if($start > 2) echo '<span style="color:rgba(255,255,255,0.3);">...</span>';
for($i = $start; $i <= $end; $i++):
?>
<a href="/blog.php?page=<?=$i?>" style="padding:8px 14px;<?=($i==$page)?'background:linear-gradient(135deg,#8358FF,#18D2C9);color:#fff;':'background:rgba(255,255,255,0.06);color:#fff;'?>border:1px solid rgba(255,255,255,0.1);border-radius:8px;text-decoration:none;font-size:0.85rem;"><?=$i?></a>
<?php endfor; ?>
<?php if($end < $totalPages - 1) echo '<span style="color:rgba(255,255,255,0.3);">...</span>'; ?>
<?php if($end < $totalPages): ?>
<a href="/blog.php?page=<?=$totalPages?>" style="padding:8px 14px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;text-decoration:none;font-size:0.85rem;"><?=$totalPages?></a>
<?php endif; ?>
<?php if($page < $totalPages): ?>
<a href="/blog.php?page=<?=$page+1?>" style="padding:8px 16px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;text-decoration:none;font-size:0.85rem;">下一页</a>
<?php endif; ?>
</div>
<?php endif; ?>

<?php if(empty($articles)): ?>
<div style="text-align:center;padding:60px 0;color:rgba(255,255,255,0.6);">文章正在更新中，敬请期待</div>
<?php endif; ?>

</div>
</section>
<?php include __DIR__ . "/includes/footer.php"; ?>
