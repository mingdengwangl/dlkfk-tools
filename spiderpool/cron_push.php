<?php
require_once __DIR__ . '/config.php';

$dataDir = __DIR__ . '/data';
$settingsFile = $dataDir . '/settings.json';
$logFile = $dataDir . '/push_log.json';

$settings = [];
if (file_exists($settingsFile)) {
    $settings = json_decode(file_get_contents($settingsFile), true) ?: [];
}
$indexNowKey = $settings['indexnow_key'] ?? '';
if (!$indexNowKey) { echo "No IndexNow key\n"; exit(1); }

$allSubs = $GLOBALS['subdomains'];
// 支持三个域名轮推
$pushDomains = ['dlkseo.com', 'yinliutools.com'];
$pushLog = file_exists($logFile) ? (json_decode(file_get_contents($logFile), true) ?: []) : [];

// 核心子站（每天推送）- 主打产品相关
$coreSubs = ['douyin','xiaohongshu','kuaishou','bilibili','dysixin','dyjuzhen','xhsbiji','xhsjuzhen','jieliu','yinliu','huoke','pinglun','sixin','qunkong','ai'];
// 长尾子站（每3天轮推一批）
$longtailSubs = array_diff(array_keys($allSubs), $coreSubs);

// 计算今天推哪些长尾子站（分3批）
$dayOfCycle = date('z') % 3;
$batchSize = ceil(count($longtailSubs) / 3);
$todayLongtail = array_slice($longtailSubs, $dayOfCycle * $batchSize, $batchSize);

// 今天要推送的子站 = 核心 + 本批长尾
$todaySubs = array_unique(array_merge($coreSubs, $todayLongtail));

$totalPushed = 0;
$failCount = 0;
$successSubs = 0;

foreach ($pushDomains as $domain) {
foreach ($todaySubs as $slug) {
    if (!isset($allSubs[$slug])) continue;
    $kws = get_keywords($slug);
    $urls = ['https://' . $slug . '.' . $domain . '/'];
    foreach ($kws as $kw) {
        $urls[] = 'https://' . $slug . '.' . $domain . '/' . urlencode($kw) . '.html';
    }

    $postData = json_encode([
        'host' => $slug . '.' . $domain,
        'key' => $indexNowKey,
        'keyLocation' => 'https://' . $slug . '.' . $domain . '/' . $indexNowKey . '.txt',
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
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (in_array($code, [200, 202])) {
        $totalPushed += count($urls);
        $successSubs++;
    } else {
        $failCount++;
    }
    // 避免请求过快
    usleep(300000);
}
}

// Google已废弃sitemap ping(2023年起)，改用Search Console自动抓取
// 保留sitemap.xml供Google自然爬取，robots.txt中已声明

$logEntry = [
    'time' => date('Y-m-d H:i:s'),
    'type' => 'auto_push',
    'core_subs' => count($coreSubs),
    'longtail_batch' => count($todayLongtail),
    'total_subs' => count($todaySubs),
    'domains' => count($pushDomains),
    'urls' => $totalPushed,
    'success_subs' => $successSubs,
    'failed_subs' => $failCount,
    'status' => $totalPushed > 0 ? 'success' : 'failed',
];
array_unshift($pushLog, $logEntry);
$pushLog = array_slice($pushLog, 0, 100);
file_put_contents($logFile, json_encode($pushLog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo date('Y-m-d H:i:s') . " Push done: " . count($pushDomains) . " domains, core=" . count($coreSubs) . " + longtail=" . count($todayLongtail) . " subs, {$totalPushed} URLs, {$successSubs} success, {$failCount} failed\n";
