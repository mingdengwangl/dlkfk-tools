<?php
// admin目录入口，自动跳转到登录页或仪表盘
require_once dirname(__DIR__) . '/includes/config.php';
if (current_admin()) {
    redirect('/admin/dashboard.php');
} else {
    redirect('/admin/login.php');
}
