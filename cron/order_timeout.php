<?php
/**
 * 订单超时自动取消脚本
 * 用法：命令行执行 php cron/order_timeout.php
 * 建议：宝塔计划任务每5分钟执行一次
 */
require_once __DIR__ . '/../includes/config.php';

if (PHP_SAPI !== 'cli') {
    // 非CLI访问需要密钥，防止被恶意触发
    $key = $_GET['key'] ?? '';
    $cronKey = get_setting('cron_key', '');
    if (!$cronKey || $key !== $cronKey) {
        http_response_code(403);
        exit('Forbidden');
    }
}

$timeout = (int)get_setting('order_timeout', 1800);
$now = date('Y-m-d H:i:s');

// 查找已过期的待支付订单
$expired = db()->fetchAll(
    "SELECT id, order_no, product_id, quantity FROM vk_orders
     WHERE status='pending' AND expire_at < ?",
    [$now]
);

$cancelled = 0;
foreach ($expired as $order) {
    db()->update('vk_orders', ['status' => 'cancelled'], "id=?", [$order['id']]);
    $cancelled++;
}

// 清理过期的限流文件（超过1天的）
$rateDir = ROOT_PATH . '/data/ratelimit';
if (is_dir($rateDir)) {
    $cleaned = 0;
    foreach (glob($rateDir . '/*.json') as $f) {
        if (time() - filemtime($f) > 86400) {
            @unlink($f);
            $cleaned++;
        }
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Cancelled $cancelled expired orders.\n";
if (isset($cleaned)) echo "[" . date('Y-m-d H:i:s') . "] Cleaned $cleaned expired rate-limit files.\n";
