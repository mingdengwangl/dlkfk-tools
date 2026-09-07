<?php
$pageTitle = '导入卡密';
include __DIR__ . '/header.php';

$products = db()->fetchAll("SELECT id, name FROM vk_products WHERE status=1 ORDER BY sort_order, id DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/card_import.php'); }
    $productId = (int)($_POST['product_id'] ?? 0);
    if (!$productId) { $_SESSION['flash_error'] = '请选择商品'; redirect('/admin/card_import.php'); }

    $cardsText = '';
    if (!empty($_FILES['file']['tmp_name']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $cardsText = file_get_contents($_FILES['file']['tmp_name']);
    } elseif (!empty($_POST['cards_text'])) {
        $cardsText = $_POST['cards_text'];
    }

    if (!trim($cardsText)) { $_SESSION['flash_error'] = '请输入或上传卡密数据'; redirect('/admin/card_import.php'); }

    $result = import_cards($productId, $cardsText);
    $_SESSION['flash_success'] = "导入完成：成功 {$result['success']} 条，重复 {$result['duplicate']} 条，总计 {$result['total']} 条";
    redirect('/admin/card_import.php');
}
?>

<div class="card">
  <div class="card-title">批量导入卡密</div>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
      <label>选择商品 *</label>
      <select name="product_id" class="form-control" required>
        <option value="">-- 请选择商品 --</option>
        <?php foreach ($products as $p): ?>
        <option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row">
      <label>粘贴卡密（每行一条）</label>
      <textarea name="cards_text" class="form-control" style="min-height:200px;font-family:monospace" placeholder="每行一条卡密&#10;格式示例：&#10;account----password&#10;或直接粘贴卡密/激活码"></textarea>
      <div class="hint">每行一条卡密，支持 account----password 格式，系统自动去重</div>
    </div>
    <div class="form-row">
      <label>或上传文件 (TXT/CSV)</label>
      <input type="file" name="file" class="form-control" accept=".txt,.csv">
    </div>
    <button type="submit" class="btn btn-primary">开始导入</button>
  </form>
</div>

  </main>
</div>
</body>
</html>
