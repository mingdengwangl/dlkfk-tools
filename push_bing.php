<?php
// 主站Bing IndexNow自动推送
$pdo = new PDO("mysql:host=localhost;dbname=adlkwl88;charset=utf8mb4", "adlkwl88", "adlkwl88");
$key = "19b32f8bf2834fa99b9c287384ba28c40f2af18f26de48bd";
$host = "www.adlkwl.com";

// 收集要推送的URL
$urls = array(
    "https://www.adlkwl.com/",
    "https://www.adlkwl.com/products.php",
    "https://www.adlkwl.com/blog.php",
);

// 产品页
$products = $pdo->query("SELECT slug FROM vk_products WHERE status=1")->fetchAll(PDO::FETCH_COLUMN);
foreach ($products as $slug) {
    $urls[] = "https://www.adlkwl.com/product.php?slug=" . $slug;
}

// 文章页（最新20篇）
$articles = $pdo->query("SELECT slug FROM vk_articles WHERE status=1 ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
foreach ($articles as $slug) {
    $urls[] = "https://www.adlkwl.com/article.php?slug=" . $slug;
}

// 推送到Bing IndexNow
$postData = json_encode(array(
    "host" => $host,
    "key" => $key,
    "keyLocation" => "https://" . $host . "/" . $key . ".txt",
    "urlList" => $urls,
));

$ch = curl_init("https://api.indexnow.org/indexnow");
curl_setopt_array($ch, array(
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $postData,
    CURLOPT_HTTPHEADER => array("Content-Type: application/json; charset=utf-8"),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
));
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo date("Y-m-d H:i:s") . " 主站推送: " . count($urls) . "个URL, Bing返回HTTP " . $code . "\n";

// 记录日志
$logFile = __DIR__ . "/data/main_push_log.json";
$log = file_exists($logFile) ? json_decode(file_get_contents($logFile), true) : array();
array_unshift($log, array("time" => date("Y-m-d H:i:s"), "urls" => count($urls), "http_code" => $code));
$log = array_slice($log, 0, 50);
file_put_contents($logFile, json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
?>
