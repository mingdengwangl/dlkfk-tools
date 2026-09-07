<?php
$pageTitle = '支付配置';
include __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/payment.php'); }
    $fields = ['epay_enabled','epay_api_url','epay_pid','epay_key','epay_pay_type'];
    foreach ($fields as $f) {
        $val = $_POST[$f] ?? '';
        if ($f === 'epay_enabled') $val = isset($_POST[$f]) ? '1' : '0';
        update_setting($f, $val);
    }
    $_SESSION['flash_success'] = '支付配置已保存';
    redirect('/admin/payment.php');
}
?>

<form method="post">
  <?= csrf_field() ?>

  <div class="card">
    <div class="card-title">💳 EPay易支付（支付宝/微信）</div>
    <div class="form-row"><label class="form-check"><input type="checkbox" name="epay_enabled" value="1" <?= get_setting('epay_enabled') ? 'checked' : '' ?>> 启用EPay支付</label></div>
    <div class="form-grid">
      <div class="form-row"><label>API地址</label><input type="text" name="epay_api_url" class="form-control" value="<?= e(get_setting('epay_api_url')) ?>" placeholder="https://pay.example.com"></div>
      <div class="form-row"><label>商户PID</label><input type="text" name="epay_pid" class="form-control" value="<?= e(get_setting('epay_pid')) ?>"></div>
      <div class="form-row"><label>商户密钥</label><input type="text" name="epay_key" class="form-control" value="<?= e(get_setting('epay_key')) ?>"></div>
      <div class="form-row"><label>默认支付方式</label>
        <select name="epay_pay_type" class="form-control">
          <option value="alipay" <?= get_setting('epay_pay_type')==='alipay'?'selected':'' ?>>支付宝</option>
          <option value="wxpay" <?= get_setting('epay_pay_type')==='wxpay'?'selected':'' ?>>微信支付</option>
          <option value="qqpay" <?= get_setting('epay_pay_type')==='qqpay'?'selected':'' ?>>QQ钱包</option>
        </select>
      </div>
    </div>
    <div class="alert alert-info" style="margin-top:12px">
      回调地址：<code><?= e(SITE_URL) ?>/api/epay_notify.php</code><br>
      返回地址：<code><?= e(SITE_URL) ?>/api/epay_return.php</code>
    </div>
  </div>

  <button type="submit" class="btn btn-primary btn-lg">保存配置</button>
</form>

  </main>
</div>
</body>
</html>
