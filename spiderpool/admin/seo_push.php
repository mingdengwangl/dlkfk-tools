<?php
$pageTitle = 'SEO推送';
include __DIR__ . '/header.php';

$subs = $GLOBALS['subdomains'];
$dataDir = dirname(__DIR__) . '/data';
$settingsFile = $dataDir . '/settings.json';
$logFile = $dataDir . '/push_log.json';

$settings = [];
if (file_exists($settingsFile)) {
    $settings = json_decode(file_get_contents($settingsFile), true) ?: [];
}
if (empty($settings['indexnow_key'])) {
    $settings['indexnow_key'] = bin2hex(random_bytes(16));
    if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);
    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $keyFile = dirname(__DIR__) . '/' . $settings['indexnow_key'] . '.txt';
    file_put_contents($keyFile, $settings['indexnow_key']);
}
$indexNowKey = $settings['indexnow_key'];

$totalUrls = 0;
$subUrlCounts = [];
foreach ($subs as $slug => $cfg) {
    $kws = get_keywords($slug);
    $count = 1 + count($kws);
    $subUrlCounts[$slug] = $count;
    $totalUrls += $count;
}

$pushLog = [];
if (file_exists($logFile)) {
    $pushLog = json_decode(file_get_contents($logFile), true) ?: [];
}
$lastPush = !empty($pushLog) ? $pushLog[0]['time'] : '从未推送';

$results = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!sp_verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; header('Location: seo_push.php'); exit; }
    $action = $_POST['action'] ?? '';

    if ($action === 'bing_push') {
        $pushSubs = $_POST['push_sub'] ?? 'all';
        $targetSubs = ($pushSubs === 'all') ? array_keys($subs) : [$pushSubs];
        $totalPushed = 0;
        $pushResults = [];

        foreach ($targetSubs as $slug) {
            if (!isset($subs[$slug])) continue;
            $kws = get_keywords($slug);
            $urls = ['https://' . $slug . '.' . SPIDER_DOMAIN . '/'];
            foreach ($kws as $kw) {
                $urls[] = 'https://' . $slug . '.' . SPIDER_DOMAIN . '/' . urlencode($kw) . '.html';
            }

            $postData = json_encode([
                'host' => $slug . '.' . SPIDER_DOMAIN,
                'key' => $indexNowKey,
                'keyLocation' => 'https://' . $slug . '.' . SPIDER_DOMAIN . '/' . $indexNowKey . '.txt',
                'urlList' => $urls,
            ]);

            $ch = curl_init('https://api.indexnow.org/indexnow');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 10,
            ]);
            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            $ok = in_array($httpCode, [200, 202]);
            $pushResults[] = [
                'sub' => $slug,
                'name' => $subs[$slug][0],
                'urls' => count($urls),
                'code' => $httpCode,
                'ok' => $ok,
                'error' => $err,
            ];
            if ($ok) $totalPushed += count($urls);
        }

        $logEntry = [
            'time' => date('Y-m-d H:i:s'),
            'type' => 'bing_indexnow',
            'subs' => count($targetSubs),
            'urls' => $totalPushed,
            'status' => $totalPushed > 0 ? 'success' : 'failed',
        ];
        array_unshift($pushLog, $logEntry);
        $pushLog = array_slice($pushLog, 0, 50);
        file_put_contents($logFile, json_encode($pushLog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $results = ['type' => 'bing', 'data' => $pushResults, 'total' => $totalPushed];
    }

    if ($action === 'google_ping') {
        $pingResults = [];
        $okCount = 0;
        foreach (array_keys($subs) as $slug) {
            $sitemapUrl = 'https://' . $slug . '.' . SPIDER_DOMAIN . '/sitemap.xml';
            $pingUrl = 'https://www.google.com/ping?sitemap=' . urlencode($sitemapUrl);

            $ch = curl_init($pingUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => true,
            ]);
            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $ok = ($httpCode === 200);
            $pingResults[] = ['sub' => $slug, 'code' => $httpCode, 'ok' => $ok];
            if ($ok) $okCount++;
        }

        $logEntry = [
            'time' => date('Y-m-d H:i:s'),
            'type' => 'google_ping',
            'subs' => count($subs),
            'urls' => $okCount,
            'status' => $okCount > 0 ? 'success' : 'failed',
        ];
        array_unshift($pushLog, $logEntry);
        $pushLog = array_slice($pushLog, 0, 50);
        file_put_contents($logFile, json_encode($pushLog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $results = ['type' => 'google', 'data' => $pingResults, 'ok' => $okCount];
    }
}
?>

<div class="stat-grid">
  <div class="stat-card"><div class="ic ic-blue">🌐</div><div><div class="num"><?= count($subs) ?></div><div class="label">子站数量</div></div></div>
  <div class="stat-card"><div class="ic ic-green">🔗</div><div><div class="num"><?= $totalUrls ?></div><div class="label">总URL数</div></div></div>
  <div class="stat-card"><div class="ic ic-purple">🕐</div><div><div class="num" style="font-size:1rem"><?= sp_e($lastPush) ?></div><div class="label">上次推送</div></div></div>
  <div class="stat-card"><div class="ic ic-amber">🔑</div><div><div class="num" style="font-size:.75rem;word-break:break-all"><?= sp_e($indexNowKey) ?></div><div class="label">IndexNow Key</div></div></div>
</div>

<?php if (!empty($results)): ?>
<div class="card">
  <div class="card-title"><?= $results['type'] === 'bing' ? '🔍 Bing IndexNow 推送结果' : '🔍 Google Sitemap Ping 结果' ?></div>
  <?php if ($results['type'] === 'bing'): ?>
    <div class="alert <?= $results['total'] > 0 ? 'alert-success' : 'alert-error' ?>">
      共推送 <?= $results['total'] ?> 个URL到Bing IndexNow
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>子站</th><th>名称</th><th>URL数</th><th>状态码</th><th>结果</th></tr></thead>
        <tbody>
        <?php foreach ($results['data'] as $r): ?>
        <tr>
          <td><code><?= sp_e($r['sub']) ?></code></td>
          <td><?= sp_e($r['name']) ?></td>
          <td><?= $r['urls'] ?></td>
          <td><?= $r['code'] ?></td>
          <td><?= $r['ok'] ? '<span class="badge badge-success">成功</span>' : '<span class="badge badge-danger">失败</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="alert <?= $results['ok'] > 0 ? 'alert-success' : 'alert-error' ?>">
      成功Ping <?= $results['ok'] ?> / <?= count($results['data']) ?> 个Sitemap到Google
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>子站</th><th>状态码</th><th>结果</th></tr></thead>
        <tbody>
        <?php foreach ($results['data'] as $r): ?>
        <tr>
          <td><code><?= sp_e($r['sub']) ?>.<?= SPIDER_DOMAIN ?></code></td>
          <td><?= $r['code'] ?></td>
          <td><?= $r['ok'] ? '<span class="badge badge-success">成功</span>' : '<span class="badge badge-danger">失败</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-title">🚀 Bing IndexNow 推送</div>
  <p style="font-size:.85rem;color:#64748b;margin-bottom:16px">通过IndexNow协议向Bing/Yandex批量推送URL，加速搜索引擎收录。每个子站的首页+全部关键词页面会一次性提交。</p>
  <form method="post">
    <?= sp_csrf_field() ?>
    <input type="hidden" name="action" value="bing_push">
    <div class="form-row">
      <label>推送范围</label>
      <select name="push_sub" class="form-control" style="max-width:300px">
        <option value="all">全部子站（<?= count($subs) ?>个，<?= $totalUrls ?>条URL）</option>
        <?php foreach ($subs as $slug => $cfg): ?>
        <option value="<?= sp_e($slug) ?>"><?= sp_e($slug) ?>.<?= SPIDER_DOMAIN ?> — <?= sp_e($cfg[0]) ?>（<?= $subUrlCounts[$slug] ?>条）</option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary" onclick="return confirm('确定推送到Bing IndexNow？')">推送到Bing</button>
  </form>
</div>

<div class="card">
  <div class="card-title">📡 Google Sitemap Ping</div>
  <p style="font-size:.85rem;color:#64748b;margin-bottom:16px">通知Google抓取所有子站的Sitemap。此方式作为辅助通知，Google收录还需在Search Console提交Sitemap。</p>
  <form method="post">
    <?= sp_csrf_field() ?>
    <input type="hidden" name="action" value="google_ping">
    <button type="submit" class="btn btn-success" onclick="return confirm('确定Ping全部30个Sitemap到Google？')">Ping Google</button>
  </form>
</div>

<?php if (!empty($pushLog)): ?>
<div class="card">
  <div class="card-title">📋 推送日志</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>时间</th><th>类型</th><th>子站数</th><th>URL数</th><th>状态</th></tr></thead>
      <tbody>
      <?php foreach (array_slice($pushLog, 0, 20) as $log): ?>
      <tr>
        <td><?= sp_e($log['time']) ?></td>
        <td><?= $log['type'] === 'bing_indexnow' ? '<span class="badge badge-info">Bing</span>' : '<span class="badge badge-success">Google</span>' ?></td>
        <td><?= $log['subs'] ?></td>
        <td><?= $log['urls'] ?></td>
        <td><?= $log['status'] === 'success' ? '<span class="badge badge-success">成功</span>' : '<span class="badge badge-danger">失败</span>' ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-title">📖 手动提交指引</div>
  <div style="font-size:.85rem;color:#475569;line-height:1.8">
    <h3 style="font-size:.95rem;margin-bottom:8px">Google Search Console（必做）</h3>
    <ol style="padding-left:20px;margin-bottom:16px">
      <li>访问 <a href="https://search.google.com/search-console" target="_blank">search.google.com/search-console</a></li>
      <li>点击"添加资源" → 选择"网域" → 输入 <code>dlkfk.cn</code></li>
      <li>选择DNS验证 → 在Cloudflare添加TXT记录完成验证</li>
      <li>进入资源 → 左侧"站点地图" → 提交 <code>https://tiktok.dlkfk.cn/sitemap.xml</code></li>
      <li>重复提交其他子站的sitemap</li>
    </ol>
    <h3 style="font-size:.95rem;margin-bottom:8px">Bing Webmaster Tools（推荐）</h3>
    <ol style="padding-left:20px;margin-bottom:16px">
      <li>访问 <a href="https://www.bing.com/webmasters" target="_blank">bing.com/webmasters</a></li>
      <li>可以直接从Google Search Console导入站点</li>
      <li>或手动添加 <code>dlkfk.cn</code>，用DNS验证</li>
      <li>进入站点 → 左侧"站点地图" → 提交各子站的sitemap URL</li>
    </ol>
    <h3 style="font-size:.95rem;margin-bottom:8px">主站也要提交</h3>
    <ol style="padding-left:20px">
      <li>在Google Search Console添加 <code>www.adlkwl.com</code></li>
      <li>提交 <code>https://www.adlkwl.com/sitemap.xml</code></li>
      <li>在Bing Webmaster Tools同样操作</li>
    </ol>
  </div>
</div>

  </main>
</div>
</body>
</html>
