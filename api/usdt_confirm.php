<?php
require_once dirname(__DIR__) . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/');

$orderNo = trim($_POST['order_no'] ?? '');
$txHash = trim($_POST['tx_hash'] ?? '');

if (!$orderNo) redirect('/query.php');

$order = db()->fetchOne("SELECT * FROM vk_orders WHERE order_no=? AND status='pending'", [$orderNo]);
if (!$order) redirect('/query.php');

if ($txHash) {
    db()->update('vk_orders', ['pay_trade_no' => $txHash, 'pay_type' => 'usdt'], "id=?", [$order['id']]);

    $logDir = ROOT_PATH . '/logs';
    if (!is_dir($logDir)) mkdir($logDir, 0755, true);
    file_put_contents(
        $logDir . '/usdt_confirm_' . date('Ymd') . '.log',
        date('Y-m-d H:i:s') . " order=$orderNo tx=$txHash ip=" . get_ip() . "\n",
        FILE_APPEND
    );
}

$_SESSION['flash_info'] = '支付确认已提交，管理员将在核实后完成发货。如长时间未到账请联系客服。';
redirect('/query.php?order_no=' . urlencode($orderNo) . '&email=' . urlencode($order['email']));
