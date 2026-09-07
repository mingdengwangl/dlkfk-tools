<?php
require_once __DIR__ . '/config.php';

$sub = get_current_sub();
$subConfig = $GLOBALS['subdomains'][$sub];
$siteName = $subConfig[0];
$domain = SPIDER_DOMAIN;
$keywords = get_keywords($sub);
$date = date('r');
$year = date('Y');

header('Content-Type: application/rss+xml; charset=utf-8');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title><?= htmlspecialchars($siteName) ?></title>
  <link>https://<?= $sub ?>.<?= $domain ?>/</link>
  <description><?= htmlspecialchars($subConfig[3]) ?></description>
  <language>zh-CN</language>
  <lastBuildDate><?= $date ?></lastBuildDate>
  <atom:link href="https://<?= $sub ?>.<?= $domain ?>/feed.xml" rel="self" type="application/rss+xml"/>
<?php foreach (array_slice($keywords, 0, 30) as $kw):
  $kwEnc = urlencode($kw);
  $kwSafe = htmlspecialchars($kw);
  $link = "https://{$sub}.{$domain}/{$kwEnc}.html";
?>
  <item>
    <title><?= $kwSafe ?> - <?= $year ?>年最新攻略</title>
    <link><?= $link ?></link>
    <guid><?= $link ?></guid>
    <description>详细介绍<?= $kwSafe ?>的工具选择、操作方法和注意事项。<?= $year ?>年最新实操攻略。</description>
    <pubDate><?= date('r', abs(crc32($kw . $sub)) % 86400 + strtotime('-7 days')) ?></pubDate>
  </item>
<?php endforeach; ?>
</channel>
</rss>
