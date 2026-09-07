<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/xml; charset=utf-8');

$sub = get_current_sub();
$domain = SPIDER_DOMAIN;
$date = date('Y-m-d');

// 只输出当前子站的URL
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// 首页
echo "<url><loc>https://{$sub}.{$domain}/</loc><changefreq>daily</changefreq><priority>1.0</priority><lastmod>{$date}</lastmod></url>\n";

// 当前子站的关键词页面
$keywords = get_keywords($sub);
foreach ($keywords as $kw) {
    $kwEnc = urlencode($kw);
    echo "<url><loc>https://{$sub}.{$domain}/{$kwEnc}.html</loc><changefreq>weekly</changefreq><priority>0.8</priority><lastmod>{$date}</lastmod></url>\n";
}

echo '</urlset>';
