<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = '全平台短视频引流工具_抖音截流_小红书获客_快手B站引流 - 引流工具站';
$pageDesc = '专业短视频AI引流系统，支持抖音截流、小红书获客、快手引流、B站截流，提供矩阵营销、AI创作、评论监控、直播间采集，帮助海外华人高效运营国内社媒，精准获取私域流量。';
$pageKeywords = '抖音截流,小红书获客,快手引流,B站截流,私域流量,矩阵营销,AI创作,精准粉引流,短视频SEO,营销自动化,引流脚本软件,矩阵批量发布工具,AI克隆搬运软件,群控系统';
$robots = 'index, follow';
$products = db()->fetchAll("SELECT * FROM vk_products WHERE status IN (1,2) ORDER BY sales DESC LIMIT 8");
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container">
    <div class="hero-badge">2026 全新版本・海外华人专用</div>
    <h1>全平台短视频AI引流获客系统<br><span>抖音截流 · 小红书获客 · 快手引流 · B站截流</span></h1>
    <p>覆盖抖音、小红书、快手、B站四大平台，评论截流、私信触达、AI养号、矩阵发布，帮助海外华人高效运营国内社媒，精准获取私域流量。专业团队技术维护，持续更新适配平台规则。</p>
    <div class="hero-buttons">
      <a href="/products.php" class="btn btn-primary btn-lg">立即体验</a>
      <a href="/products.php" class="btn btn-outline btn-lg">查看全部工具</a>
    </div>
    <div class="hero-stats">
      <div class="stat-item">
        <div class="num">1.2w+</div>
        <div class="label">专业用户信赖</div>
      </div>
      <div class="stat-item">
        <div class="num">98%</div>
        <div class="label">稳定运行率</div>
      </div>
      <div class="stat-item">
        <div class="num">500+</div>
        <div class="label">日均精准触达</div>
      </div>
      <div class="stat-item">
        <div class="num">24h</div>
        <div class="label">技术支持响应</div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header" style="text-align:center;">
      <h2 class="section-title">覆盖<span>全网主流平台</span></h2>
    </div>
    <div class="categories-grid" style="grid-template-columns: repeat(4, 1fr);">
      <div class="category-card">
        <div class="category-icon">🎵</div>
        <div class="category-name">抖音</div>
      </div>
      <div class="category-card">
        <div class="category-icon">📕</div>
        <div class="category-name">小红书</div>
      </div>
      <div class="category-card">
        <div class="category-icon">🎬</div>
        <div class="category-name">快手</div>
      </div>
      <div class="category-card">
        <div class="category-icon">📺</div>
        <div class="category-name">B站</div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header" style="display:flex; justify-content:space-between; align-items:center; text-align:left;">
      <div>
        <h2 class="section-title" style="text-align:left;">精选<span>工具库</span></h2>
        <p style="color:var(--text-muted); margin-top:8px; font-size:1rem;">每款工具经过实测验证，功能完整，持续更新</p>
      </div>
      <a href="/products.php" class="section-link">查看全部工具 →</a>
    </div>
    <div class="products-grid">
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
        if ($p['sales'] > 1000) $tag = '<span class="nft-tag">🔥 热销</span>';
      } else if (mb_strpos($p['name'], '小红书') !== false) {
        $icon = '📕';
        $bg = 'linear-gradient(135deg, rgba(254,44,85,0.15), rgba(255,122,156,0.15))';
      } else if (mb_strpos($p['name'], '快手') !== false) {
        $icon = '🎬';
        $bg = 'linear-gradient(135deg, rgba(255,73,6,0.15), rgba(255,184,0,0.15))';
      } else if (mb_strpos($p['name'], 'B站') !== false || mb_strpos($p['name'], '视频号') !== false) {
        $icon = '📺';
        $bg = 'linear-gradient(135deg, rgba(0,161,214,0.15), rgba(252,113,99,0.15))';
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
          <div class="nft-meta">
            <div>
              <div class="nft-price-label">价格</div>
              <div class="nft-price price-cny">¥<?= number_format($minPrice,0) ?></div>
              <div class="nft-price price-usd" style="display:none;">$<?= number_format($usd,2) ?></div>
            </div>
            <div class="nft-stats">
              ⭐ 4.9<br><?= $p['sales'] ?> 已售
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
  </div>
</section>

<section class="section" style="padding-top:10px;">
  <div class="container">
    <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:14px;">
      <div style="background:var(--card); border:1px solid var(--border); border-radius:16px; padding:20px 16px; text-align:center; transition:all 0.3s;">
        <div style="font-size:1.8rem; margin-bottom:8px;">⚡</div>
        <h4 style="font-weight:700; margin-bottom:8px; font-size:1.1rem;">自动发货</h4>
        <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;">购买后系统自动发货，售后QQ3639780070，无需等待</p>
      </div>
      <div style="background:var(--card); border:1px solid var(--border); border-radius:16px; padding:20px 16px; text-align:center; transition:all 0.3s;">
        <div style="font-size:1.8rem; margin-bottom:8px;">🛡️</div>
        <h4 style="font-weight:700; margin-bottom:8px; font-size:1.1rem;">持续更新</h4>
        <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;">永久免费升级，同步平台最新规则，技术团队持续维护</p>
      </div>
      <div style="background:var(--card); border:1px solid var(--border); border-radius:16px; padding:20px 16px; text-align:center; transition:all 0.3s;">
        <div style="font-size:1.8rem; margin-bottom:8px;">📞</div>
        <h4 style="font-weight:700; margin-bottom:8px; font-size:1.1rem;">专业售后</h4>
        <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;">一对一技术指导，全程使用保障，问题快速响应</p>
      </div>
      <div style="background:var(--card); border:1px solid var(--border); border-radius:16px; padding:20px 16px; text-align:center; transition:all 0.3s;">
        <div style="font-size:1.8rem; margin-bottom:8px;">🔧</div>
        <h4 style="font-weight:700; margin-bottom:8px; font-size:1.1rem;">全平台覆盖</h4>
        <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;">抖音、小红书、快手、B站、视频号，主流平台一站式解决</p>
      </div>
    </div>
  </div>
</section>

<section id="tutorials" class="section">
  <div class="container">
    <div class="section-header" style="display:flex; justify-content:space-between; align-items:center; text-align:left;">
      <div>
        <h2 class="section-title" style="text-align:left;">引流<span>干货教程</span></h2>
        <p style="color:var(--text-muted); margin-top:8px; font-size:1rem;">最新平台玩法、防封技巧、引流攻略</p>
      </div>
      <a href="/blog.php" class="section-link">查看全部教程 →</a>
    </div>
    <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:16px;">
      <?php $articles = db()->fetchAll("SELECT * FROM vk_articles WHERE status=1 ORDER BY id DESC LIMIT 3"); ?>
      <?php foreach ($articles as $art): ?>
      <?php
        $coverGs = array("linear-gradient(135deg,#667eea,#764ba2)","linear-gradient(135deg,#f093fb,#f5576c)","linear-gradient(135deg,#4facfe,#00f2fe)","linear-gradient(135deg,#43e97b,#38f9d7)","linear-gradient(135deg,#fa709a,#fee140)","linear-gradient(135deg,#30cfd0,#330867)","linear-gradient(135deg,#a8edea,#fed6e3)","linear-gradient(135deg,#ff9a9e,#fecfef)","linear-gradient(135deg,#ffecd2,#fcb69f)","linear-gradient(135deg,#84fab0,#8fd3f4)","linear-gradient(135deg,#a1c4fd,#c2e9fb)","linear-gradient(135deg,#d299c2,#fef9d7)");
        $coverBg = $coverGs[$art['id'] % count($coverGs)];
        ?>
      <a href="/article.php?slug=<?= $art['slug'] ?>" style="background:var(--card); border:1px solid var(--border); border-radius:16px; overflow:hidden; display:block; transition:all 0.3s; text-decoration:none; color:#fff;">
        <div style="height:160px; background:<?=$coverBg?>; display:flex; flex-direction:column; align-items:center; justify-content:center; position:relative;">
          <span style="font-size:2.2rem; font-weight:800; color:rgba(255,255,255,0.95); text-shadow:0 2px 8px rgba(0,0,0,0.2);"><?= mb_substr($art['title'], 0, 2) ?></span>
          <div style="position:absolute; bottom:10px; left:0; right:0; text-align:center;">
            <div style="font-size:0.7rem; font-weight:700; color:rgba(255,255,255,0.95);">DLK引流工具站</div>
            <div style="font-size:0.55rem; color:rgba(255,255,255,0.7);">www.adlkwl.com</div>
          </div>
        </div>
        <div style="padding:16px;">
          <div style="font-size:0.8rem; color:var(--secondary); margin-bottom:8px;"><?= date('Y-m-d', strtotime($art['created_at'])) ?> · <?= $art['views'] ?> 阅读</div>
          <h3 style="font-size:1.05rem; font-weight:700; margin-bottom:8px; line-height:1.4;"><?= e(mb_substr($art['title'], 0, 30)) ?>...</h3>
          <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;"><?= e(mb_substr(strip_tags($art['content']), 0, 60)) ?>...</p>
        </div>
      </a>
      <?php endforeach; ?>
      <?php if (count($articles) == 0): ?>
      <a href="/blog.php" style="background:var(--card); border:1px solid var(--border); border-radius:16px; overflow:hidden; display:block; transition:all 0.3s; text-decoration:none; color:#fff;">
        <div style="height:160px; background:linear-gradient(135deg, rgba(131,88,255,0.2), rgba(24,210,201,0.2)); display:flex; align-items:center; justify-content:center; font-size:3rem;">🎯</div>
        <div style="padding:16px;">
          <div style="font-size:0.8rem; color:var(--secondary); margin-bottom:8px;">2026-09-01</div>
          <h3 style="font-size:1.05rem; font-weight:700; margin-bottom:8px; line-height:1.4;">2026抖音最新防封技巧</h3>
          <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;">详解2026抖音最新风控规则，从IP环境、养号流程做到零封号...</p>
        </div>
      </a>
      <a href="/blog.php" style="background:var(--card); border:1px solid var(--border); border-radius:16px; overflow:hidden; display:block; transition:all 0.3s; text-decoration:none; color:#fff;">
        <div style="height:160px; background:linear-gradient(135deg, rgba(254,44,85,0.15), rgba(255,122,156,0.15)); display:flex; align-items:center; justify-content:center; font-size:3rem;">📕</div>
        <div style="padding:16px;">
          <div style="font-size:0.8rem; color:var(--secondary); margin-bottom:8px;">2026-08-28</div>
          <h3 style="font-size:1.05rem; font-weight:700; margin-bottom:8px; line-height:1.4;">小红书7天上热门玩法</h3>
          <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;">独家小红书最新算法玩法，7天做出万赞笔记...</p>
        </div>
      </a>
      <a href="/blog.php" style="background:var(--card); border:1px solid var(--border); border-radius:16px; overflow:hidden; display:block; transition:all 0.3s; text-decoration:none; color:#fff;">
        <div style="height:160px; background:linear-gradient(135deg, rgba(255,73,6,0.15), rgba(255,184,0,0.15)); display:flex; align-items:center; justify-content:center; font-size:3rem;">💰</div>
        <div style="padding:16px;">
          <div style="font-size:0.8rem; color:var(--secondary); margin-bottom:8px;">2026-08-25</div>
          <h3 style="font-size:1.05rem; font-weight:700; margin-bottom:8px; line-height:1.4;">新手当天变现3000+案例</h3>
          <p style="color:var(--text-muted); font-size:0.85rem; line-height:1.6;">0基础新手用工具当天引流变现3000+完整流程...</p>
        </div>
      </a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section style="padding:10px 0 30px;">
  <div class="container">
    <div style="background:var(--card); border:1px solid var(--border); border-radius:24px; padding:32px 24px; text-align:center;">
      <h2 style="font-size:1.6rem;font-weight:800;margin-bottom:14px;">DLK 全平台引流系统</h2>
      <p style="color:var(--text-muted); max-width:700px; margin:0 auto; line-height:1.8; font-size:1rem;">
        DLK 全平台引流系统，专注于社交媒体自动化获客工具的研发与维护。我们的工具覆盖抖音、小红书、快手、B 站等主流平台，为运营团队和个人创业者提供稳定、高效的流量获取解决方案。
      </p>
    </div>
  </div>
</section>

<div class="sales-notify">
  <div class="sales-avatar">U</div>
  <div><b>美国用户</b> 2分钟前购买了抖音引流工具</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
