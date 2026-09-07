<?php
require_once dirname(__DIR__) . '/includes/config.php';

$logDir = ROOT_PATH . '/logs';
if (!is_dir($logDir)) mkdir($logDir, 0755, true);
$logFile = $logDir . '/epay_notify_' . date('Ymd') . '.log';
file_put_contents($logFile, date('Y-m-d H:i:s') . ' ' . json_encode($_REQUEST) . "\n", FILE_APPEND);

$params = $_REQUEST;
$result = epay_handle_notify($params);
echo $result;
