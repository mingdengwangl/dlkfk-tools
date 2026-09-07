<?php
$pageTitle = '蜘蛛统计';
include __DIR__ . '/header.php';

// 基础统计
$today = date('Y-m-d');
$todayCount = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE DATE(created_at)=?", [$today]);
$weekCount = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$monthCount = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$totalCount = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs");

// Google/Bing单独统计（海外SEO重点）
$googleToday = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE spider='Googlebot' AND DATE(created_at)=?", [$today]);
$bingToday = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE spider='Bingbot' AND DATE(created_at)=?", [$today]);
$googleWeek = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE spider='Googlebot' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$bingWeek = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE spider='Bingbot' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");

// 404统计
$notFoundCount = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE status_code=404");
$notFoundWeek = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE status_code=404 AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");

// 筛选
$spiderFilter = $_GET['spider'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = "1=1"; $params = [];
if ($spiderFilter) { $where .= " AND spider=?"; $params[] = $spiderFilter; }

$sql = "SELECT * FROM vk_spider_logs WHERE $where ORDER BY id DESC";
$result = db()->paginate($sql, $params, $page, 30);

// 蜘蛛分布（7天）
$distribution = db()->fetchAll(
    "SELECT spider, COUNT(*) as cnt FROM vk_spider_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY spider ORDER BY cnt DESC"
);
$distTotal = array_sum(array_column($distribution, 'cnt')) ?: 1;

// 7日趋势
$dailyStats = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $cnt = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE DATE(created_at)=?", [$d]);
    $googleCnt = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE spider='Googlebot' AND DATE(created_at)=?", [$d]);
    $bingCnt = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE spider='Bingbot' AND DATE(created_at)=?", [$d]);
    $dailyStats[] = ['date' => date('m/d', strtotime($d)), 'count' => $cnt, 'google' => $googleCnt, 'bing' => $bingCnt];
}
$maxDaily = max(array_column($dailyStats, 'count')) ?: 1;

// 热门抓取URL TOP10
$topUrls = db()->fetchAll(
    "SELECT url, COUNT(*) as cnt, spider FROM vk_spider_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY url ORDER BY cnt DESC LIMIT 10"
);

// 404页面列表
$notFoundUrls = db()->fetchAll(
    "SELECT url, COUNT(*) as cnt, MAX(created_at) as last_time FROM vk_spider_logs WHERE status_code=404 GROUP BY url ORDER BY cnt DESC LIMIT 10"
);

// 蜘蛛类型分类
$searchEngines = ['Googlebot', 'Bingbot', 'YandexBot', 'DuckDuckBot', 'Baiduspider', 'Sogou spider', '360Spider'];
$seoTools = ['MJ12bot', 'DotBot', 'AhrefsBot', 'SemrushBot', 'SEOkicks', 'Rogerbot'];
?>

<!-- 统计卡片 -->
<div class="stat-grid" style="margin-bottom:16px">
  <div class="stat-card"><div class="icon icon-green">🕷️</div><div class="info"><div class="num"><?= $todayCount ?></div><div class="label">今日抓取</div></div></div>
  <div class="stat-card"><div class="icon icon-blue">📊</div><div class="info"><div class="num"><?= $weekCount ?></div><div class="label">7日抓取</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">📈</div><div class="info"><div class="num"><?= $monthCount ?></div><div class="label">30日抓取</div></div></div>
  <div class="stat-card"><div class="icon icon-amber">🔍</div><div class="info"><div class="num"><?= $totalCount ?></div><div class="label">总记录</div></div></div>
</div>

<!-- Google/Bing重点统计（海外SEO核心） -->
<div class="stat-grid" style="margin-bottom:16px">
  <div class="stat-card" style="border-left:3px solid #4285f4">
    <div class="icon" style="background:#e8f0fe;color:#4285f4">G</div>
    <div class="info">
      <div class="num" style="color:#4285f4"><?= $googleToday ?></div>
      <div class="label">Google今日 / 7日 <?= $googleWeek ?></div>
    </div>
  </div>
  <div class="stat-card" style="border-left:3px solid #008373">
    <div class="icon" style="background:#e0f2f1;color:#008373">B</div>
    <div class="info">
      <div class="num" style="color:#008373"><?= $bingToday ?></div>
      <div class="label">Bing今日 / 7日 <?= $bingWeek ?></div>
    </div>
  </div>
  <div class="stat-card" style="border-left:3px solid #f59e0b">
    <div class="icon" style="background:#fef3c7;color:#f59e0b">⚠️</div>
    <div class="info">
      <div class="num" style="color:#f59e0b"><?= $notFoundWeek ?></div>
      <div class="label">7日404 / 总计 <?= $notFoundCount ?></div>
    </div>
  </div>
  <div class="stat-card" style="border-left:3px solid #8b5cf6">
    <div class="icon" style="background:#f3e8ff;color:#8b5cf6">🌍</div>
    <div class="info">
      <div class="num" style="color:#8b5cf6"><?= count($distribution) ?></div>
      <div class="label">蜘蛛种类（7日）</div>
    </div>
  </div>
</div>

<!-- 趋势图 + 蜘蛛分布 -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px">
  <div class="card">
    <div class="card-title">7日抓取趋势（含Google/Bing）</div>
    <div style="display:flex;align-items:flex-end;gap:8px;height:160px">
      <?php foreach ($dailyStats as $d): ?>
      <div style="flex:1;text-align:center">
        <div style="font-size:.7rem;color:#64748b;margin-bottom:4px"><?= $d['count'] ?></div>
        <div style="position:relative;height:120px">
          <!-- 总量 -->
          <div style="position:absolute;bottom:0;left:20%;right:20%;height:<?= round($d['count']/$maxDaily*110) ?>px;background:linear-gradient(135deg,#22c55e,#16a34a);border-radius:4px 4px 0 0;min-height:4px"></div>
          <!-- Google -->
          <?php if ($d['google'] > 0): ?>
          <div style="position:absolute;bottom:0;left:5%;width:25%;height:<?= round($d['google']/$maxDaily*110) ?>px;background:#4285f4;border-radius:4px 4px 0 0;min-height:3px" title="Google: <?= $d['google'] ?>"></div>
          <?php endif; ?>
          <!-- Bing -->
          <?php if ($d['bing'] > 0): ?>
          <div style="position:absolute;bottom:0;right:5%;width:25%;height:<?= round($d['bing']/$maxDaily*110) ?>px;background:#008373;border-radius:4px 4px 0 0;min-height:3px" title="Bing: <?= $d['bing'] ?>"></div>
          <?php endif; ?>
        </div>
        <div style="font-size:.7rem;color:#94a3b8;margin-top:4px"><?= $d['date'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:16px;margin-top:10px;font-size:.75rem;color:#64748b">
      <span><span style="display:inline-block;width:10px;height:10px;background:#22c55e;border-radius:2px;vertical-align:middle;margin-right:4px"></span>总量</span>
      <span><span style="display:inline-block;width:10px;height:10px;background:#4285f4;border-radius:2px;vertical-align:middle;margin-right:4px"></span>Google</span>
      <span><span style="display:inline-block;width:10px;height:10px;background:#008373;border-radius:2px;vertical-align:middle;margin-right:4px"></span>Bing</span>
    </div>
  </div>
  <div class="card">
    <div class="card-title">蜘蛛分布（7日）</div>
    <?php foreach ($distribution as $s): $pct = round($s['cnt']/$distTotal*100); 
      $isEngine = in_array($s['spider'], $searchEngines);
      $color = $isEngine ? '#4285f4' : '#8b5cf6';
    ?>
    <div style="margin-bottom:10px">
      <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:3px">
        <a href="?spider=<?= e($s['spider']) ?>" style="color:<?= $color ?>;font-weight:600"><?= e($s['spider']) ?><?= $isEngine ? ' 🔍' : ' 🔧' ?></a>
        <span style="color:#64748b"><?= $s['cnt'] ?>次 (<?= $pct ?>%)</span>
      </div>
      <div style="height:6px;background:#f1f5f9;border-radius:3px"><div style="height:100%;width:<?= $pct ?>%;background:<?= $color ?>;border-radius:3px"></div></div>
    </div>
    <?php endforeach; ?>
    <?php if (!$distribution): ?><p style="color:#94a3b8;font-size:.85rem">暂无数据</p><?php endif; ?>
  </div>
</div>

<!-- 热门URL + 404监控 -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">
  <div class="card">
    <div class="card-title">🔥 热门抓取URL TOP10（7日）</div>
    <table>
      <thead><tr><th style="width:40px">#</th><th>URL</th><th style="width:60px">次数</th></tr></thead>
      <tbody>
      <?php foreach ($topUrls as $i => $u): ?>
      <tr>
        <td style="text-align:center;color:#94a3b8"><?= $i+1 ?></td>
        <td class="truncate" style="max-width:280px;font-size:.8rem" title="<?= e($u['url']) ?>"><?= e($u['url']) ?></td>
        <td style="text-align:center"><span class="badge badge-info"><?= $u['cnt'] ?></span></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$topUrls): ?><tr><td colspan="3" style="text-align:center;color:#94a3b8">暂无数据</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card">
    <div class="card-title" style="color:#f59e0b">⚠️ 404死链监控（蜘蛛抓取）</div>
    <?php if ($notFoundUrls): ?>
    <table>
      <thead><tr><th>URL</th><th style="width:60px">次数</th><th style="width:90px">最近时间</th></tr></thead>
      <tbody>
      <?php foreach ($notFoundUrls as $u): ?>
      <tr style="background:#fffbeb">
        <td class="truncate" style="max-width:220px;font-size:.8rem;color:#dc2626" title="<?= e($u['url']) ?>"><?= e($u['url']) ?></td>
        <td style="text-align:center"><span class="badge badge-danger"><?= $u['cnt'] ?></span></td>
        <td style="font-size:.75rem;color:#94a3b8"><?= date('m/d H:i', strtotime($u['last_time'])) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div style="margin-top:10px;padding:10px;background:#fef3c7;border-radius:8px;font-size:.8rem;color:#92400e">
      💡 建议：修复以上404链接，或设置301重定向到相关页面，避免影响SEO收录。
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:30px;color:#22c55e">
      <div style="font-size:2rem;margin-bottom:8px">✅</div>
      <div style="font-size:.9rem">暂无404死链，网站状态良好！</div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- 详细日志 -->
<div class="card">
  <div class="card-title">
    <form class="form-inline" method="get">
      <select name="spider" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="">全部蜘蛛</option>
        <optgroup label="搜索引擎">
          <?php foreach ($searchEngines as $sp): ?>
          <option value="<?= $sp ?>" <?= $spiderFilter===$sp?'selected':'' ?>><?= $sp ?></option>
          <?php endforeach; ?>
        </optgroup>
        <optgroup label="SEO工具">
          <?php foreach ($seoTools as $sp): ?>
          <option value="<?= $sp ?>" <?= $spiderFilter===$sp?'selected':'' ?>><?= $sp ?></option>
          <?php endforeach; ?>
        </optgroup>
      </select>
    </form>
    <span style="font-size:.8rem;color:#94a3b8">共 <?= $result['total'] ?> 条记录</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>时间</th><th>蜘蛛类型</th><th>IP</th><th>访问URL</th><th>状态码</th><th>来源</th></tr></thead>
      <tbody>
      <?php foreach ($result['data'] as $log): 
        $isEngine = in_array($log['spider'], $searchEngines);
        $statusClass = $log['status_code'] == 200 ? 'badge-success' : ($log['status_code'] == 404 ? 'badge-danger' : 'badge-warning');
      ?>
      <tr>
        <td style="white-space:nowrap;font-size:.8rem"><?= format_time($log['created_at']) ?></td>
        <td><span class="badge <?= $isEngine ? 'badge-info' : 'badge-secondary' ?>"><?= e($log['spider']) ?><?= $isEngine ? ' 🔍' : '' ?></span></td>
        <td style="font-size:.8rem;font-family:monospace"><?= e($log['ip']) ?></td>
        <td class="truncate" style="max-width:280px;font-size:.8rem" title="<?= e($log['url']) ?>"><?= e($log['url']) ?></td>
        <td style="text-align:center"><span class="badge <?= $statusClass ?>"><?= $log['status_code'] ?></span></td>
        <td class="truncate" style="max-width:150px;font-size:.8rem;color:#94a3b8"><?= e($log['referer'] ?: '-') ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$result['data']): ?><tr><td colspan="6" style="text-align:center;color:#94a3b8">暂无记录</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($result['pages'] > 1): ?>
  <div class="pagination">
    <?php if ($result['page'] > 1): ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $result['page']-1])) ?>">上一页</a><?php endif; ?>
    <?php for ($i = max(1,$result['page']-3); $i <= min($result['pages'],$result['page']+3); $i++): ?>
      <?php if ($i == $result['page']): ?><span class="current"><?= $i ?></span>
      <?php else: ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($result['page'] < $result['pages']): ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $result['page']+1])) ?>">下一页</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

  </main>
</div>
</body>
</html>
