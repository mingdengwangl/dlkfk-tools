<?php
/**
 * 商品图片上传处理器
 * 安全：登录校验 + CSRF + 真实MIME白名单 + 大小限制 + 随机文件名 + 仅存 /uploads/products/
 * 配合 nginx: location ~ /uploads/.*\.php$ { deny all; }
 */
require_once dirname(__DIR__) . '/includes/config.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['ok'=>false,'msg'=>'非法请求']); exit; }
if (!verify_csrf()) { echo json_encode(['ok'=>false,'msg'=>'安全验证失败']); exit; }
if (empty($_FILES['image']['tmp_name']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
    echo json_encode(['ok'=>false,'msg'=>'未收到文件']); exit;
}
$f = $_FILES['image'];
if ($f['error'] !== UPLOAD_ERR_OK) { echo json_encode(['ok'=>false,'msg'=>'上传出错 code='.$f['error']]); exit; }
if ($f['size'] > 3*1024*1024) { echo json_encode(['ok'=>false,'msg'=>'图片超过 3MB']); exit; }
// 用 getimagesize 按真实内容判定类型（不依赖 fileinfo 扩展）
$info = @getimagesize($f['tmp_name']);
if ($info === false || empty($info['mime'])) { echo json_encode(['ok'=>false,'msg'=>'文件不是有效图片']); exit; }
$mime = $info['mime'];
$allow = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
if (!isset($allow[$mime])) { echo json_encode(['ok'=>false,'msg'=>'仅支持 JPG/PNG/GIF/WebP']); exit; }
$ext = $allow[$mime];
$name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
$destDir = dirname(__DIR__) . '/uploads/products';
if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
$dest = $destDir . '/' . $name;
if (!move_uploaded_file($f['tmp_name'], $dest)) { echo json_encode(['ok'=>false,'msg'=>'保存失败，检查目录权限']); exit; }
@chmod($dest, 0644);
echo json_encode(['ok'=>true,'url'=>'/uploads/products/'.$name]);
