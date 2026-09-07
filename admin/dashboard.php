<?php
$pageTitle = '仪表盘';
include __DIR__ . '/header.php';

$today = date('Y-m-d');
$todaySales = db()->fetchColumn("SELECT COALESCE(SUM(amount),0) FROM vk_orders WHERE status IN ('paid','delivered','completed') AND DATE(paid_at)=?", [$today]);
$todayOrders = db()->fetchColumn("SELECT COUNT(*) FROM vk_orders WHERE DATE(created_at)=?", [$today]);
$activeProducts = db()->fetchColumn("SELECT COUNT(*) FROM vk_products WHERE status=1");
$totalCards = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards");
$unsoldCards = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards WHERE status=0");
$todaySpiders = db()->fetchColumn("SELECT COUNT(*) FROM vk_spider_logs WHERE DATE(created_at)=?", [$today]);
$totalArticles = db()->fetchColumn("SELECT COUNT(*) FROM vk_articles WHERE status=1");
$pendingOrders = db()->fetchColumn("SELECT COUNT(*) FROM vk_orders WHERE status='pending'");

$recentOrders = db()->fetchAll("SELECT * FROM vk_orders ORDER BY id DESC LIMIT 10");

$days7 = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $cnt = db()->fetchColumn("SELECT COUNT(*) FROM vk_orders WHERE DATE(created_at)=?", [$d]);
    $amt = db()->fetchColumn("SELECT COALESCE(SUM(amount),0) FROM vk_orders WHERE status IN ('paid','delivered','completed') AND DATE(paid_at)=?", [$d]);
    $days7[] = ['date' => date('m/d', strtotime($d)), 'orders' => $cnt, 'amount' => $amt];
}
$maxOrders = max(array_column($days7, 'orders')) ?: 1;

$spiderStats = db()->fetchAll(
    "SELECT spider, COUNT(*) as cnt FROM vk_spider_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY spider ORDER BY cnt DESC"
);
$spiderTotal = array_sum(array_column($spiderStats, 'cnt')) ?: 1;
?>

<div class="stat-grid">
  <div class="stat-card"><div class="icon icon-green">💰</div><div class="info"><div class="num"><?= format_price($todaySales) ?></div><div class="label">今日销售额</div></div></div>
  <div class="stat-card"><div class="icon icon-blue">🧾</div><div class="info"><div class="num"><?= $todayOrders ?></div><div class="label">今日订单</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">📦</div><div class="info"><div class="num"><?= $activeProducts ?></div><div class="label">在售商品</div></div></div>
  <div class="stat-card"><div class="icon icon-amber">🔑</div><div class="info"><div class="num"><?= $unsoldCards ?>/<?= $totalCards ?></div><div class="label">库存/总卡密</div></div></div>
  <div class="stat-card"><div class="icon icon-red">🕷️</div><div class="info"><div class="num"><?= $todaySpiders ?></div><div class="label">今日蜘蛛</div></div></div>
  <div class="stat-card"><div class="icon icon-blue">📝</div><div class="info"><div class="num"><?= $totalArticles ?></div><div class="label">文章数</div></div></div>
</div>

<?php if ($pendingOrders > 0): ?>
<div class="alert alert-info">📌 当前有 <strong><?= $pendingOrders ?></strong> 笔待支付订单</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px">
  <div class="card">
    <div class="card-title">7日订单趋势</div>
    <div style="display:flex;align-items:flex-end;gap:8px;height:160px">
      <?php foreach ($days7 as $d): ?>
      <div style="flex:1;text-align:center">
        <div style="font-size:.7rem;color:#64748b;margin-bottom:4px"><?= $d['orders'] ?></div>
        <div style="height:<?= round($d['orders']/$maxOrders*120) ?>px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:4px 4px 0 0;min-height:4px"></div>
        <div style="font-size:.7rem;color:#94a3b8;margin-top:4px"><?= $d['date'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-title">7日蜘蛛分布</div>
    <?php foreach ($spiderStats as $s): $pct = round($s['cnt']/$spiderTotal*100); ?>
    <div style="margin-bottom:10px">
      <div style="display:flex;justify-content:space-between;font-size:.8rem;margin-bottom:2px">
        <span><?= e($s['spider']) ?></span><span><?= $s['cnt'] ?> (<?= $pct ?>%)</span>
      </div>
      <div style="height:6px;background:#f1f5f9;border-radius:3px"><div style="height:100%;width:<?= $pct ?>%;background:#6366f1;border-radius:3px"></div></div>
    </div>
    <?php endforeach; ?>
    <?php if (!$spiderStats): ?><p style="color:#94a3b8;font-size:.85rem">暂无蜘蛛访问数据</p><?php endif; ?>
  </div>
</div>

<div class="card" style="margin-top:20px">
  <div class="card-title">最新订单 <a href="/admin/orders.php" class="btn btn-outline btn-sm">查看全部</a></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>订单号</th><th>商品</th><th>金额</th><th>邮箱</th><th>状态</th><th>时间</th></tr></thead>
      <tbody>
      <?php
      $statusMap = ['pending'=>['待支付','badge-warning'],'paid'=>['已支付','badge-info'],'delivered'=>['已发货','badge-success'],'completed'=>['已完成','badge-success'],'cancelled'=>['已取消','badge-gray'],'refunded'=>['已退款','badge-danger']];
      foreach ($recentOrders as $o):
        $st = $statusMap[$o['status']] ?? ['未知','badge-gray'];
      ?>
      <tr>
        <td><code><?= e($o['order_no']) ?></code></td>
        <td class="truncate"><?= e($o['product_name']) ?></td>
        <td>$<?= $o['amount'] ?></td>
        <td class="truncate"><?= e($o['email']) ?></td>
        <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
        <td><?= format_time($o['created_at']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$recentOrders): ?><tr><td colspan="6" style="text-align:center;color:#94a3b8">暂无订单</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

  </main>
</div>
</body>
</html>
