<?php

// ============ 工具函数 ============

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * 展示/记录用 IP。会参考 X-Forwarded-For，可能被伪造，
 * 因此只用于日志展示，不可用于任何安全判断。
 */
function get_ip() {
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', $_SERVER[$key])[0];
            if (filter_var(trim($ip), FILTER_VALIDATE_IP)) return trim($ip);
        }
    }
    return '0.0.0.0';
}

/**
 * 安全判断用 IP。只取 REMOTE_ADDR，不可伪造。
 * 限流、防爆破一律用这个，否则攻击者改个请求头就能绕过。
 */
function get_real_ip() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function generate_order_no() {
    return 'VK' . date('YmdHis') . str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
}

function random_str($len = 16) {
    return bin2hex(random_bytes($len / 2));
}

function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function format_price($price) {
    // 站内标价为人民币
    return '¥' . number_format((float)$price, 2);
}

/**
 * 取商品当前生效的档位列表
 * 只返回 enable_x=1 且价格 > 0 的档位，按周期从短到长排列
 */
function product_tiers($p) {
    $defs = [
        ['key' => 'day',     'label' => '天卡',  'price' => 'price_day',     'enable' => 'enable_day'],
        ['key' => 'month',   'label' => '月卡',  'price' => 'price_month',   'enable' => 'enable_month'],
        ['key' => 'year',    'label' => '年卡',  'price' => 'price_year',    'enable' => 'enable_year'],
        ['key' => 'forever', 'label' => '永久',  'price' => 'price_forever', 'enable' => 'enable_forever'],
    ];
    $out = [];
    foreach ($defs as $d) {
        if (empty($p[$d['enable']])) continue;
        $price = (float)($p[$d['price']] ?? 0);
        if ($price <= 0) continue;
        $out[] = ['key' => $d['key'], 'label' => $d['label'], 'price' => $price];
    }
    return $out;
}

function format_time($time) {
    return $time ? date('Y-m-d H:i', strtotime($time)) : '-';
}

/**
 * 生成URL友好的slug
 * 中文名会提取其中的ASCII字符，不足时用随机hex补足，避免全是---
 */
function make_slug($text, $suffix = '') {
    // 提取字母、数字、连字符
    $ascii = preg_replace('/[^a-zA-Z0-9-]+/', '-', strtolower(trim($text)));
    $ascii = trim($ascii, '-');
    // 连续多个-合并为一个
    $ascii = preg_replace('/-+/', '-', $ascii);
    // 如果ASCII部分太短（中文名情况），用随机hex补足
    if (mb_strlen($ascii) < 3) {
        $ascii = substr(md5($text . microtime()), 0, 8);
    }
    // 限制长度
    $ascii = substr($ascii, 0, 60);
    if ($suffix) $ascii .= '-' . $suffix;
    return $ascii;
}

// ============ 设置 ============

function get_setting($key, $default = '') {
    static $settings = null;
    if ($settings === null) {
        try {
            $rows = db()->fetchAll("SELECT skey, svalue FROM vk_settings");
            $settings = [];
            foreach ($rows as $r) $settings[$r['skey']] = $r['svalue'];
        } catch (Exception $e) {
            $settings = [];
            return $default;
        }
    }
    return $settings[$key] ?? $default;
}

function update_setting($key, $value) {
    $exists = db()->fetchColumn("SELECT COUNT(*) FROM vk_settings WHERE skey=?", [$key]);
    if ($exists) {
        db()->update('vk_settings', ['svalue' => $value], "skey=?", [$key]);
    } else {
        db()->insert('vk_settings', ['skey' => $key, 'svalue' => $value]);
    }
}

// ============ 认证 ============

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

function verify_csrf() {
    $token = $_POST['_token'] ?? '';
    return $token && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ============ 限流（文件存储，防止清 session 绕过） ============

/**
 * 检查并累加限流计数
 * @param string $action  动作标识，如 'login' / 'query'
 * @param int    $max     窗口内最大次数
 * @param int    $window  时间窗口（秒）
 * @param string $extra   附加标识（如用户名），与IP共同构成key
 * @return array ['allowed'=>bool, 'remain'=>int, 'retry_after'=>int]
 */
function rate_limit($action, $max = 5, $window = 900, $extra = '') {
    $dir = ROOT_PATH . '/data/ratelimit';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);

    // 用 get_real_ip()：X-Forwarded-For 可伪造，用它做限流等于没限流
    $key = $action . '_' . md5(get_real_ip() . '|' . $extra);
    $file = $dir . '/' . $key . '.json';
    $now = time();

    $rec = ['n' => 0, 'start' => $now];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $tmp = $raw ? json_decode($raw, true) : null;
        if (is_array($tmp) && isset($tmp['n'], $tmp['start'])) {
            // 窗口未过期则沿用，否则重置
            if ($now - (int)$tmp['start'] < $window) {
                $rec = ['n' => (int)$tmp['n'], 'start' => (int)$tmp['start']];
            }
        }
    }

    $rec['n']++;
    @file_put_contents($file, json_encode($rec), LOCK_EX);

    // 顺手清理过期文件（10%概率触发，避免每次都扫）
    if (mt_rand(1, 10) === 1) {
        foreach (glob($dir . '/*.json') as $f) {
            if ($now - @filemtime($f) > 86400) @unlink($f);
        }
    }

    $allowed = $rec['n'] <= $max;
    return [
        'allowed'     => $allowed,
        'remain'      => max(0, $max - $rec['n']),
        'retry_after' => max(0, $window - ($now - $rec['start'])),
    ];
}

/**
 * 成功后清除该动作的限流计数
 */
function rate_limit_clear($action, $extra = '') {
    $dir = ROOT_PATH . '/data/ratelimit';
    $file = $dir . '/' . $action . '_' . md5(get_real_ip() . '|' . $extra) . '.json';
    if (is_file($file)) @unlink($file);
}

function current_admin() {
    return $_SESSION['admin'] ?? null;
}

function require_admin() {
    if (!current_admin()) redirect('/admin/login.php');
}

// ============ 订单 ============

function create_order($productId, $quantity, $email, $contact = '', $tierKey = '') {
    $product = db()->fetchOne("SELECT * FROM vk_products WHERE id=? AND status=1", [$productId]);
    if (!$product) return ['error' => '商品不存在或已下架'];

    $stock = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards WHERE product_id=? AND status=0", [$productId]);
    if ($stock < $quantity) return ['error' => '库存不足，当前库存: ' . $stock];

    // 档位定价：只接受后台已启用的档位，价格一律以数据库为准，不信任前端传值
    $tiers = product_tiers($product);
    $tier = null;
    if ($tiers) {
        foreach ($tiers as $t) {
            if ($tierKey !== '' && $t['key'] === $tierKey) { $tier = $t; break; }
        }
        // 未指定或指定了未开放的档位 -> 落到第一个已启用档位
        if ($tier === null) $tier = $tiers[0];
    }

    $unitPrice = $tier ? $tier['price'] : (float)$product['price'];
    $productName = $tier ? $product['name'] . ' · ' . $tier['label'] : $product['name'];

    $amount = $unitPrice * $quantity;
    $orderNo = generate_order_no();
    $timeout = (int)get_setting('order_timeout', 1800);

    $orderId = db()->insert('vk_orders', [
        'order_no' => $orderNo,
        'product_id' => $productId,
        'product_name' => $productName,
        'quantity' => $quantity,
        'amount' => $amount,
        'email' => $email,
        'contact' => $contact,
        'auto_deliver' => 1,
        'unit_price' => $unitPrice,
        'buyer_ip' => get_ip(),
        'expire_at' => date('Y-m-d H:i:s', time() + $timeout)
    ]);

    return [
        'order_id' => $orderId, 'order_no' => $orderNo, 'amount' => $amount,
        'product' => $product, 'product_name' => $productName,
        'tier' => $tier ? $tier['label'] : '',
    ];
}

function pay_success($orderNo, $payType, $tradeNo = '', $txHash = '') {
    $order = db()->fetchOne("SELECT * FROM vk_orders WHERE order_no=? AND status='pending'", [$orderNo]);
    if (!$order) return false;

    db()->beginTransaction();
    try {
        db()->update('vk_orders', [
            'status' => 'paid',
            'pay_type' => $payType,
            'pay_trade_no' => $tradeNo,
            'paid_at' => date('Y-m-d H:i:s')
        ], "id=?", [$order['id']]);

        db()->insert('vk_payments', [
            'order_id' => $order['id'],
            'order_no' => $orderNo,
            'pay_type' => $payType,
            'amount' => $order['amount'],
            'trade_no' => $tradeNo,
            'tx_hash' => $txHash
        ]);

        if ($order['auto_deliver']) {
            deliver_order($order['id']);
        }

        db()->query("UPDATE vk_products SET sales = sales + ? WHERE id=?", [$order['quantity'], $order['product_id']]);

        if ($order['email'] && get_setting('email_notify')) {
            send_order_email($order['id']);
        }

        db()->commit();
        return true;
    } catch (Exception $e) {
        db()->rollBack();
        return false;
    }
}

function deliver_order($orderId) {
    $order = db()->fetchOne("SELECT * FROM vk_orders WHERE id=?", [$orderId]);
    if (!$order) return false;

    $cards = db()->fetchAll(
        "SELECT id FROM vk_cards WHERE product_id=? AND status=0 ORDER BY id ASC LIMIT ?",
        [$order['product_id'], $order['quantity']]
    );

    if (count($cards) < $order['quantity']) return false;

    $ids = array_column($cards, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    db()->query(
        "UPDATE vk_cards SET status=1, order_id=?, sold_at=NOW() WHERE id IN ($placeholders)",
        array_merge([$orderId], $ids)
    );

    db()->update('vk_orders', [
        'status' => 'delivered',
        'delivered_at' => date('Y-m-d H:i:s')
    ], "id=?", [$orderId]);

    update_stock($order['product_id']);
    return true;
}

function get_order_cards($orderId) {
    return db()->fetchAll("SELECT * FROM vk_cards WHERE order_id=? ORDER BY id", [$orderId]);
}

function update_stock($productId) {
    $stock = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards WHERE product_id=? AND status=0", [$productId]);
    db()->update('vk_products', ['stock' => $stock], "id=?", [$productId]);
    if ($stock == 0) {
        db()->update('vk_products', ['status' => 2], "id=? AND status=1", [$productId]);
    }
}

function import_cards($productId, $cardsText, $batch = '') {
    $lines = array_filter(array_map('trim', explode("\n", $cardsText)));
    $success = 0;
    $duplicate = 0;

    if (!$batch) $batch = 'B' . date('YmdHis');

    foreach ($lines as $line) {
        if (empty($line)) continue;
        $hash = md5($line);
        $exists = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards WHERE md5_hash=?", [$hash]);
        if ($exists) { $duplicate++; continue; }

        db()->insert('vk_cards', [
            'product_id' => $productId,
            'card_data' => $line,
            'md5_hash' => $hash,
            'batch' => $batch
        ]);
        $success++;
    }

    update_stock($productId);
    return ['success' => $success, 'duplicate' => $duplicate, 'total' => count($lines)];
}

// ============ 客户评价 ============

/**
 * 取已通过审核的评价。表不存在时返回空数组，不报错。
 * @param int|null $productId 指定商品；null=取首页精选
 * @param int      $limit
 */
function get_reviews($productId = null, $limit = 3) {
    $limit = max(1, min(50, (int)$limit));
    try {
        if ($productId === null) {
            return db()->fetchAll(
                "SELECT * FROM vk_reviews WHERE status=1 AND is_featured=1
                 ORDER BY id DESC LIMIT $limit"
            );
        }
        return db()->fetchAll(
            "SELECT * FROM vk_reviews WHERE status=1 AND product_id=?
             ORDER BY is_featured DESC, id DESC LIMIT $limit",
            [$productId]
        );
    } catch (Exception $e) {
        // vk_reviews 尚未建表
        return [];
    }
}

function get_review_stats($productId = null) {
    try {
        if ($productId === null) {
            $row = db()->fetchOne("SELECT COUNT(*) n, AVG(rating) avg FROM vk_reviews WHERE status=1");
        } else {
            $row = db()->fetchOne("SELECT COUNT(*) n, AVG(rating) avg FROM vk_reviews WHERE status=1 AND product_id=?", [$productId]);
        }
        return ['count' => (int)($row['n'] ?? 0), 'avg' => round((float)($row['avg'] ?? 0), 1)];
    } catch (Exception $e) {
        return ['count' => 0, 'avg' => 0];
    }
}

// ============ 支付 ============

function epay_build_url($orderNo, $amount, $productName, $payType = '') {
    $apiUrl = get_setting('epay_api_url');
    $pid = get_setting('epay_pid');
    $key = get_setting('epay_key');
    if (!$apiUrl || !$pid || !$key) return '';

    if (!$payType) $payType = get_setting('epay_pay_type', 'alipay');

    $params = [
        'pid' => $pid,
        'type' => $payType,
        'out_trade_no' => $orderNo,
        'notify_url' => SITE_URL . '/api/epay_notify.php',
        'return_url' => SITE_URL . '/api/epay_return.php',
        'name' => $productName,
        'money' => sprintf('%.2f', $amount),
    ];

    ksort($params);
    $signStr = urldecode(http_build_query($params)) . $key;
    $params['sign'] = md5($signStr);
    $params['sign_type'] = 'MD5';

    return $apiUrl . '/submit.php?' . http_build_query($params);
}

function epay_verify_sign($params) {
    $key = get_setting('epay_key');
    $sign = $params['sign'] ?? '';
    unset($params['sign'], $params['sign_type']);
    ksort($params);
    $signStr = urldecode(http_build_query($params)) . $key;
    // 用 hash_equals 做定时安全比较，防止时序攻击
    return hash_equals(md5($signStr), (string)$sign);
}

function epay_handle_notify($params) {
    if (!epay_verify_sign($params)) return 'fail: sign error';
    if (($params['trade_status'] ?? '') !== 'TRADE_SUCCESS') return 'fail: not success';

    $orderNo = $params['out_trade_no'] ?? '';
    $order = db()->fetchOne("SELECT * FROM vk_orders WHERE order_no=?", [$orderNo]);
    if (!$order) return 'fail: order not found';
    if ($order['status'] !== 'pending') return 'success';

    if (abs($order['amount'] - $params['money']) > 0.01) return 'fail: amount mismatch';

    $result = pay_success($orderNo, 'epay', $params['trade_no'] ?? '');
    return $result ? 'success' : 'fail: process error';
}

// ============ 邮件 ============

function send_order_email($orderId) {
    $order = db()->fetchOne("SELECT * FROM vk_orders WHERE id=?", [$orderId]);
    if (!$order || !$order['email']) return false;

    $cards = get_order_cards($orderId);
    $siteName = get_setting('site_name');

    $cardHtml = '';
    foreach ($cards as $c) {
        $cardHtml .= '<div style="background:#f3f4f6;padding:10px;margin:5px 0;border-radius:4px;font-family:monospace">'
            . htmlspecialchars($c['card_data']) . '</div>';
    }

    $subject = "[$siteName] 订单 {$order['order_no']} - 卡密发货通知";
    $priceStr = format_price($order['amount']);
    $body = <<<HTML
<div style="max-width:600px;margin:0 auto;font-family:-apple-system,sans-serif">
<h2 style="color:#6366f1">$siteName</h2>
<p>您的订单已完成，以下是您购买的卡密信息：</p>
<p><strong>订单号：</strong>{$order['order_no']}</p>
<p><strong>商品：</strong>{$order['product_name']}</p>
<p><strong>数量：</strong>{$order['quantity']}</p>
<p><strong>金额：</strong>$priceStr</p>
<h3>卡密信息</h3>
$cardHtml
<p style="color:#999;font-size:12px;margin-top:20px">请妥善保管以上信息。如有问题请联系客服。</p>
</div>
HTML;

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: $siteName <" . get_setting('admin_email') . ">\r\n";

    $subjectEnc = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return @mail($order['email'], $subjectEnc, $body, $headers);
}

// ============ 蜘蛛检测 ============

function detect_spider() {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $spiders = [
        'Googlebot' => 'googlebot',
        'Bingbot' => 'bingbot',
        'BingPreview' => 'bingpreview',
        'adidxbot' => 'adidxbot',
        'YandexBot' => 'yandex',
        'DuckDuckBot' => 'duckduckbot',
        'Baiduspider' => 'baiduspider',
        'Sogou' => 'sogou',
        '360Spider' => '360spider',
        'SemrushBot' => 'semrush',
        'AhrefsBot' => 'ahrefs',
        'PetalBot' => 'petal',
        'Google-InspectionTool' => 'google-inspectiontool',
        'MJ12bot' => 'mj12bot',
        'DotBot' => 'dotbot',
    ];
    foreach ($spiders as $name => $needle) {
        if (stripos($ua, $needle) !== false) return $name;
    }
    return null;
}

function log_spider() {
    if (!get_setting('spider_log')) return;
    $spider = detect_spider();
    if (!$spider) return;

    db()->insert('vk_spider_logs', [
        'spider' => $spider,
        'ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'ip' => get_ip(),
        'url' => $_SERVER['REQUEST_URI'] ?? '',
        'referer' => $_SERVER['HTTP_REFERER'] ?? '',
    ]);
}

// ============ SEO ============

function canonical_url($path = '') {
    $base = rtrim(get_setting('site_url', SITE_URL), '/');
    // 去掉查询参数，只保留路径部分
    $path = parse_url($path, PHP_URL_PATH) ?: $path;
    return $base . '/' . ltrim($path, '/');
}

/**
 * 商品/文章链接生成
 * 伪静态规则未生效前统一走 ?slug= 形式，避免 canonical 与 sitemap 指向 404。
 * 服务器配置好 nginx 伪静态后，把 pretty_url 设为 1 即可整站切换。
 */
function product_url($slug, $absolute = false) {
    $base = $absolute ? rtrim(get_setting('site_url', SITE_URL), '/') : '';
    return get_setting('pretty_url')
        ? $base . '/product/' . $slug . '.html'
        : $base . '/product.php?slug=' . urlencode($slug);
}

function article_url($slug, $absolute = false) {
    $base = $absolute ? rtrim(get_setting('site_url', SITE_URL), '/') : '';
    return get_setting('pretty_url')
        ? $base . '/article/' . $slug . '.html'
        : $base . '/article.php?slug=' . urlencode($slug);
}

function build_sitemap_xml() {
    $base = rtrim(get_setting('site_url', SITE_URL), '/');
    $today = date('Y-m-d');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    $xml .= "<url><loc>$base/</loc><lastmod>$today</lastmod><changefreq>daily</changefreq><priority>1.0</priority></url>\n";
    $xml .= "<url><loc>$base/products.php</loc><lastmod>$today</lastmod><changefreq>daily</changefreq><priority>0.9</priority></url>\n";

    // 分类页
    $cats = db()->fetchAll("SELECT slug FROM vk_categories WHERE status=1 ORDER BY sort_order");
    foreach ($cats as $c) {
        $loc = "$base/products.php?cat=" . urlencode($c['slug']);
        $xml .= "<url><loc>" . htmlspecialchars($loc, ENT_QUOTES, 'UTF-8') . "</loc><lastmod>$today</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>\n";
    }

    // 商品页：售罄(status=2)也保留索引，避免已收录页面掉出索引
    $products = db()->fetchAll("SELECT slug, updated_at FROM vk_products WHERE status IN (1,2) ORDER BY sort_order");
    foreach ($products as $p) {
        $loc = product_url($p['slug'], true);
        $mod = $p['updated_at'] ? date('Y-m-d', strtotime($p['updated_at'])) : $today;
        $xml .= "<url><loc>" . htmlspecialchars($loc, ENT_QUOTES, 'UTF-8') . "</loc><lastmod>$mod</lastmod><changefreq>weekly</changefreq><priority>0.9</priority></url>\n";
    }

    if (get_setting('blog_enabled')) {
        $xml .= "<url><loc>$base/blog.php</loc><lastmod>$today</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>\n";
        $acats = db()->fetchAll("SELECT slug FROM vk_article_cats WHERE status=1 ORDER BY sort_order");
        foreach ($acats as $c) {
            $loc = "$base/blog.php?cat=" . urlencode($c['slug']);
            $xml .= "<url><loc>" . htmlspecialchars($loc, ENT_QUOTES, 'UTF-8') . "</loc><lastmod>$today</lastmod><changefreq>weekly</changefreq><priority>0.6</priority></url>\n";
        }
        $articles = db()->fetchAll("SELECT slug, updated_at FROM vk_articles WHERE status=1 ORDER BY id DESC");
        foreach ($articles as $a) {
            $loc = article_url($a['slug'], true);
            $mod = $a['updated_at'] ? date('Y-m-d', strtotime($a['updated_at'])) : $today;
            $xml .= "<url><loc>" . htmlspecialchars($loc, ENT_QUOTES, 'UTF-8') . "</loc><lastmod>$mod</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>\n";
        }
    }

    $xml .= "</urlset>\n";
    return $xml;
}

function generate_sitemap() {
    $xml = build_sitemap_xml();
    return @file_put_contents(ROOT_PATH . '/sitemap.xml', $xml) !== false;
}

// ============ 邮件 ============
