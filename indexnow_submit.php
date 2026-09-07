<?php
/**
 * Bing IndexNow 自动提交脚本
 * 用法：php indexnow_submit.php 或通过浏览器访问
 */
require_once __DIR__ . '/includes/config.php';

$key = get_setting('bing_indexnow_key', '');
if (!$key) { die("IndexNow Key 未配置"); }

$host = parse_url(get_setting('site_url', 'https://www.adlkwl.com'), PHP_URL_HOST);
$urls = [];

// 首页和列表页
$urls[] = "https://www.adlkwl.com/";
$urls[] = "https://www.adlkwl.com/products.php";
$urls[] = "https://www.adlkwl.com/blog.php";

// 产品页
$products = db()->fetchAll("SELECT slug FROM vk_products WHERE status IN (1,2)");
foreach ($products as $p) {
    $urls[] = "https://www.adlkwl.com/product/" . $p['slug'] . ".html";
}

// 文章页
$articles = db()->fetchAll("SELECT slug FROM vk_articles WHERE status=1");
foreach ($articles as $a) {
    $urls[] = "https://www.adlkwl.com/article/" . $a['slug'] . ".html";
}

// 调用 IndexNow API
$data = [
    'host' => $host,
    'key' => $key,
    'keyLocation' => "https://$host/$key.txt",
    'urlList' => $urls
];

$ch = curl_init('https://api.indexnow.org/IndexNow');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "提交URL数量: " . count($urls) . "\n";
echo "HTTP状态码: $httpCode\n";
echo "响应: $response\n";

if ($httpCode == 200) {
    echo "\n✅ Bing IndexNow 提交成功！\n";
} else {
    echo "\n❌ 提交失败，请检查配置\n";
}
