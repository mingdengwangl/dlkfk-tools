<?php
$pageTitle = '蜘蛛池 - SEO推送';
include __DIR__ . '/header.php';
require_once __DIR__ . '/../spiderpool/config.php';
if (!function_exists('sp_e')) { function sp_e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); } }

$subs = $GLOBALS['subdomains'];
$pushDomains = ['dlkseo.com', 'yinliutools.com'];

$dataDir = __DIR__ . '/../spiderpool/data';
$settingsFile = $dataDir . '/settings.json';
$logFile = $dataDir . '/push_log.json';

$settings = [];
if (file_exists($settingsFile)) {
    $settings = json_decode(file_get_contents($settingsFile), true) ?: [];
}
if (empty($settings['indexnow_key'])) {
    $settings['indexnow_key'] = bin2hex(random_bytes(16));
    file_put_contents(__DIR__ . '/../spiderpool/' . $settings['indexnow_key'] . '.txt', $settings['indexnow_key']);
    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
$indexNowKey = $settings['indexnow_key'];

$pushLog = file_exists($logFile) ? (json_decode(file_get_contents($logFile), true) ?: []) : [];
$lastPush = !empty($pushLog) ? $pushLog[0]['time'] : '从未推送';
$results = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'bing_push') {
        $pushSub = $_POST['push_sub'] ?? 'all';
        $targetSubs = ($pushSub === 'all') ? array_keys($subs) : [$pushSub];
        $totalPushed = 0;
        $pushResults = [];
        foreach ($pushDomains as $domain) {
        foreach ($targetSubs as $slug) {
            if (!isset($subs[$slug])) continue;
            $kws = get_keywords($slug);
            $urls = ['https://' . $slug . '.' . $domain . '/'];
            foreach ($kws as $kw) { $urls[] = 'https://' . $slug . '.' . $domain . '/' . urlencode($kw) . '.html'; }
            $postData = json_encode(['host' => $slug . '.' . $domain, 'key' => $indexNowKey, 'keyLocation' => 'https://' . $slug . '.' . $domain . '/' . $indexNowKey . '.txt', 'urlList' => $urls]);
            $ch = curl_init('https://api.indexnow.org/indexnow');
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $postData, CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 10]);
            curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $ok = in_array($code, [200, 202]);
            if ($ok) $totalPushed += count($urls);
            $pushResults[] = ['sub' => $slug, 'domain' => $domain, 'name' => $subs[$slug][0], 'urls' => count($urls), 'code' => $code, 'ok' => $ok];
            usleep(200000);
        }
        }
        $logEntry = ['time' => date('Y-m-d H:i:s'), 'type' => 'bing_indexnow', 'subs' => count($targetSubs), 'domains' => count($pushDomains), 'urls' => $totalPushed, 'status' => $totalPushed > 0 ? 'success' : 'failed'];
        array_unshift($pushLog, $logEntry);
        $pushLog = array_slice($pushLog, 0, 50);
        file_put_contents($logFile, json_encode($pushLog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $lastPush = $logEntry['time'];
        $results = ['type' => 'bing', 'data' => $pushResults, 'total' => $totalPushed];
    }
}

$totalUrls = 0;
$subUrlCounts = [];
foreach ($subs as $slug => $cfg) {
    $cnt = count(get_keywords($slug)) + 1;
    $subUrlCounts[$slug] = $cnt;
    $totalUrls += $cnt;
}
$totalUrls *= count($pushDomains);
?>

<div class="stat-grid">
  <div class="stat-card"><div class="icon icon-blue">🌐</div><div class="info"><div class="num"><?= count($subs) ?></div><div class="label">子站数量</div></div></div>
  <div class="stat-card"><div class="icon icon-green">🔗</div><div class="info"><div class="num"><?= $totalUrls ?></div><div class="label">总URL数（2域名）</div></div></div>
  <div class="stat-card"><div class="icon icon-purple">🕐</div><div class="info"><div class="num" style="font-size:1rem"><?= sp_e($lastPush) ?></div><div class="label">上次推送</div></div></div>
  <div class="stat-card"><div class="icon icon-amber">🔑</div><div class="info"><div class="num" style="font-size:.7rem;word-break:break-all"><?= sp_e($indexNowKey) ?></div><div class="label">IndexNow Key</div></div></div>
</div>

<?php if (!empty($results)): ?>
<div class="card">
  <div class="card-title">🔍 Bing IndexNow 推送结果</div>
  <div class="alert <?= $results['total'] > 0 ? 'alert-success' : 'alert-error' ?>">共推送 <?= $results['total'] ?> 个URL到Bing IndexNow（<?= count($pushDomains) ?>个域名）</div>
  <div class="table-wrap"><table><thead><tr><th>子站</th><th>域名</th><th>URL数</th><th>状态码</th><th>结果</th></tr></thead><tbody>
  <?php foreach ($results['data'] as $r): ?>
  <tr><td><code><?= sp_e($r['sub']) ?></code></td><td><?= sp_e($r['domain']) ?></td><td><?= $r['urls'] ?></td><td><?= $r['code'] ?></td><td><?= $r['ok'] ? '<span class="badge badge-success">成功</span>' : '<span class="badge badge-danger">失败</span>' ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-title">🚀 Bing IndexNow 推送</div>
  <p style="font-size:.85rem;color:#64748b;margin-bottom:16px">通过IndexNow协议向Bing/Yandex批量推送URL，加速搜索引擎收录。自动推送dlkseo.com和yinliutools.com两个域名。</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="bing_push">
    <div class="form-row"><label>推送范围</label>
      <select name="push_sub" class="form-control" style="max-width:400px">
        <option value="all">全部子站（<?= count($subs) ?>个，<?= $totalUrls ?>条URL）</option>
        <?php foreach ($subs as $slug => $cfg): ?>
        <option value="<?= sp_e($slug) ?>"><?= sp_e($slug) ?> — <?= sp_e($cfg[0]) ?>（<?= $subUrlCounts[$slug] ?>条/域名）</option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary" onclick="return confirm('确定推送到Bing IndexNow？将推送2个域名。')">推送到Bing</button>
  </form>
</div>

<div class="card">
  <div class="card-title">📋 推送日志</div>
  <div class="table-wrap"><table><thead><tr><th>时间</th><th>类型</th><th>子站数</th><th>域名数</th><th>URL数</th><th>状态</th></tr></thead><tbody>
  <?php if (empty($pushLog)): ?>
  <tr><td colspan="6" style="text-align:center;color:#94a3b8">暂无推送记录</td></tr>
  <?php else: foreach ($pushLog as $log): ?>
  <tr>
    <td><?= sp_e($log['time']) ?></td>
    <td><?php
      if ($log['type'] === 'bing_indexnow') echo '<span class="badge badge-info">Bing手动</span>';
      elseif ($log['type'] === 'auto_push') echo '<span class="badge badge-warning">自动</span>';
      else echo '<span class="badge badge-secondary">' . sp_e($log['type']) . '</span>';
    ?></td>
    <td><?= $log['subs'] ?? '-' ?></td>
    <td><?= $log['domains'] ?? '1' ?></td>
    <td><?= $log['urls'] ?? 0 ?></td>
    <td><?= ($log['status'] ?? '') === 'success' ? '<span class="badge badge-success">成功</span>' : '<span class="badge badge-danger">失败</span>' ?></td>
  </tr>
  <?php endforeach; endif; ?>
  </tbody></table></div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
