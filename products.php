<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = '全平台引流工具列表_抖音/小红书/快手防封软件';
$pageDescription = '2026最新防封引流工具大全，抖音/小红书/快手/B站/视频号全自动引流获客软件，评论截流、私信群发、AI养号，秒发卡密送教程。';
$robots = 'index, follow';

// 分类筛选
$category = isset($_GET['cat']) ? trim($_GET['cat']) : '';
$where = "WHERE status IN (1,2)";
$params = [];
if ($category) {
    $where .= " AND name LIKE :cat";
    $params[':cat'] = "%{$category}%";
}
$products = db()->fetchAll("SELECT * FROM vk_products {$where} ORDER BY sales DESC", $params);
include __DIR__ . '/includes/header.php';
?>

<section style="padding:40px 0 60px;">
  <div class="container">
    <div style="text-align:center; margin-bottom:40px;">
      <h1 style="font-size:2.5rem; font-weight:900; margin-bottom:12px;">全平台<span style="background:linear-gradient(135deg, var(--primary), var(--secondary)); -webkit-background-clip:text; -webkit-text-fill-color:transparent;">引流工具库</span></h1>
      <p style="color:var(--text-muted); max-width:600px; margin:0 auto;">所有工具均为正版授权，永久免费更新，购买即送全套防封教程+话术模板</p>
    </div>

    <!-- 分类筛选栏 -->
    <div style="display:flex; gap:12px; flex-wrap:wrap; justify-content:center; margin-bottom:40px;">
      <a href="/products.php" style="padding:10px 20px; border-radius:50px; <?= !$category ? 'background:linear-gradient(135deg, var(--primary), var(--secondary)); color:#fff;' : 'background:var(--card); border:1px solid var(--border); color:var(--text-muted);' ?> text-decoration:none; font-weight:500; font-size:0.9rem; transition:all 0.2s;">全部工具</a>
      <a href="?cat=抖音" style="padding:10px 20px; border-radius:50px; <?= $category == '抖音' ? 'background:linear-gradient(135deg, var(--primary), var(--secondary)); color:#fff;' : 'background:var(--card); border:1px solid var(--border); color:var(--text-muted);' ?> text-decoration:none; font-weight:500; font-size:0.9rem;">🎵 抖音/TikTok</a>
      <a href="?cat=小红书" style="padding:10px 20px; border-radius:50px; <?= $category == '小红书' ? 'background:linear-gradient(135deg, var(--primary), var(--secondary)); color:#fff;' : 'background:var(--card); border:1px solid var(--border); color:var(--text-muted);' ?> text-decoration:none; font-weight:500; font-size:0.9rem;">📕 小红书</a>
      <a href="?cat=快手" style="padding:10px 20px; border-radius:50px; <?= $category == '快手' ? 'background:linear-gradient(135deg, var(--primary), var(--secondary)); color:#fff;' : 'background:var(--card); border:1px solid var(--border); color:var(--text-muted);' ?> text-decoration:none; font-weight:500; font-size:0.9rem;">🎬 快手</a>
      <a href="?cat=B站" style="padding:10px 20px; border-radius:50px; <?= $category == 'B站' ? 'background:linear-gradient(135deg, var(--primary), var(--secondary)); color:#fff;' : 'background:var(--card); border:1px solid var(--border); color:var(--text-muted);' ?> text-decoration:none; font-weight:500; font-size:0.9rem;">📺 B站/视频号</a>
      <a href="?cat=Telegram" style="padding:10px 20px; border-radius:50px; <?= $category == 'Telegram' ? 'background:linear-gradient(135deg, var(--primary), var(--secondary)); color:#fff;' : 'background:var(--card); border:1px solid var(--border); color:var(--text-muted);' ?> text-decoration:none; font-weight:500; font-size:0.9rem;">✈️ Telegram</a>
    </div>

    <!-- 产品网格 -->
    <div class="products-grid" style="margin-top:20px;">
      <?php if (empty($products)): ?>
      <div style="grid-column:1/-1; text-align:center; padding:80px 0; color:var(--text-muted);">
        <div style="font-size:4rem; margin-bottom:16px;">🔍</div>
        <p>暂无该分类产品，看看其他分类吧</p>
      </div>
      <?php endif; ?>
      <?php foreach ($products as $p): 
      $tiers = product_tiers($p);
      $minPrice = $tiers ? min(array_column($tiers, 'price')) : (float)$p['price'];
      $usd = round($minPrice / 7.2, 2);
      $icon = '🚀';
      $bg = 'linear-gradient(135deg, rgba(131,88,255,0.2), rgba(24,210,201,0.2))';
      $tag = '';
      if (mb_strpos($p['name'], '抖音') !== false || mb_strpos($p['name'], 'TikTok') !== false) {
        $icon = '🎵';
        $bg = 'linear-gradient(135deg, rgba(37,244,238,0.15), rgba(254,44,85,0.15))';
        if ($p['sales'] > 1000) $tag = '<span class="nft-tag">🔥 热销1w+</span>';
      } else if (mb_strpos($p['name'], '小紅書') !== false || mb_strpos($p['name'], '小红书') !== false) {
        $icon = '📕';
        $bg = 'linear-gradient(135deg, rgba(254,44,85,0.15), rgba(255,122,156,0.15))';
        $tag = '<span class="nft-tag">⭐ 新款</span>';
      } else if (mb_strpos($p['name'], '快手') !== false) {
        $icon = '🎬';
        $bg = 'linear-gradient(135deg, rgba(255,73,6,0.15), rgba(255,184,0,0.15))';
      } else if (mb_strpos($p['name'], 'B站') !== false || mb_strpos($p['name'], 'bilibili') !== false || mb_strpos($p['name'], '视频号') !== false) {
        $icon = '📺';
        $bg = 'linear-gradient(135deg, rgba(0,161,214,0.15), rgba(252,113,99,0.15))';
      } else if (mb_strpos($p['name'], 'Telegram') !== false || mb_strpos($p['name'], 'TG') !== false) {
        $icon = '✈️';
        $bg = 'linear-gradient(135deg, rgba(0,136,204,0.15), rgba(59,130,246,0.15))';
      }
      ?>
      <div class="nft-card">
        <a href="/product.php?slug=<?= $p['slug'] ?>">
          <div class="nft-image" style="background:<?= $bg ?>;overflow:hidden;position:relative;">
            <?= $tag ?>
            <?php if (!empty($p['image'])): ?>
              <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
            <?php else: ?>
              <?= $icon ?>
            <?php endif; ?>
          </div>
        </a>
        <div class="nft-body">
          <div class="nft-title"><?= e($p['name']) ?></div>
          <div style="font-size:0.8rem; color:var(--text-muted); margin-bottom:14px; line-height:1.5;"><?= e(mb_substr($p['description'] ?? '全自动化运行，防封稳定，新手当天上手，永久免费更新，送教程', 0, 40)) ?>...</div>
          <div class="nft-meta">
            <div>
              <div class="nft-price-label">价格</div>
              <div class="nft-price price-cny">¥<?= number_format($minPrice,0) ?> <small>起</small></div>
              <div class="nft-price price-usd" style="display:none;">$<?= number_format($usd,2) ?> <small>起</small></div>
            </div>
            <div class="nft-stats">
              ⭐ 4.9分<br>已售<?= $p['sales'] ?>单
            </div>
          </div>
        </div>
        <div class="nft-footer">
          <div class="nft-author">
            <div class="author-avatar">正</div>
            <span>正版更新</span>
          </div>
          <button class="buy-btn" onclick="location.href='/product.php?slug=<?= $p['slug'] ?>'">立即购买</button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- 信任说明 -->
    <div style="margin-top:60px; background:var(--card); border:1px solid var(--border); border-radius:20px; padding:32px; display:grid; grid-template-columns: repeat(4,1fr); gap:24px; text-align:center;">
      <div>
        <div style="font-size:2rem; margin-bottom:8px;">⚡</div>
        <h4 style="font-weight:700; margin-bottom:4px;">秒发卡密</h4>
        <p style="color:var(--text-muted); font-size:0.85rem;">付款即发卡，无需等待</p>
      </div>
      <div>
        <div style="font-size:2rem; margin-bottom:8px;">🛡️</div>
        <h4 style="font-weight:700; margin-bottom:4px;">正版保障</h4>
        <p style="color:var(--text-muted); font-size:0.85rem;">永久免费更新，永久售后</p>
      </div>
      <div>
        <div style="font-size:2rem; margin-bottom:8px;">🎁</div>
        <h4 style="font-weight:700; margin-bottom:4px;">买一送五</h4>
        <p style="color:var(--text-muted); font-size:0.85rem;">送防封教程+话术+代理IP渠道</p>
      </div>
      <div>
        <div style="font-size:2rem; margin-bottom:8px;">💯</div>
        <h4 style="font-weight:700; margin-bottom:4px;">7天退款</h4>
        <p style="color:var(--text-muted); font-size:0.85rem;">用不了全额退款，无风险</p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
