<?php
$pageTitle = '商品管理';
include __DIR__ . '/header.php';

$categories = db()->fetchAll("SELECT * FROM vk_categories WHERE status=1 ORDER BY sort_order");

// 删除
if (isset($_GET['delete'])) {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/products.php'); }
    $id = (int)$_GET['delete'];
    $cards = db()->fetchColumn("SELECT COUNT(*) FROM vk_cards WHERE product_id=? AND status!=0", [$id]);
    if ($cards > 0) {
        $_SESSION['flash_error'] = '该商品有已售卡密，无法删除';
    } else {
        db()->delete('vk_cards', "product_id=? AND status=0", [$id]);
        db()->delete('vk_products', "id=?", [$id]);
        $_SESSION['flash_success'] = '商品已删除';
    }
    redirect('/admin/products.php');
}

// 保存
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $_SESSION['flash_error'] = '安全验证失败'; redirect('/admin/products.php'); }
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
        'price' => (float)($_POST['price'] ?? 0),
        'original_price' => (float)($_POST['original_price'] ?? 0) ?: null,
        'short_desc' => trim($_POST['short_desc'] ?? ''),
        'description' => $_POST['description'] ?? '',
        'is_hot' => isset($_POST['is_hot']) ? 1 : 0,
        'is_recommend' => isset($_POST['is_recommend']) ? 1 : 0,
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'status' => (int)($_POST['status'] ?? 1),
        'seo_title' => trim($_POST['seo_title'] ?? ''),
        'seo_keywords' => trim($_POST['seo_keywords'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
        // 四档授权价格 + 启用开关
        'price_day' => (float)($_POST['price_day'] ?? 0),
        'price_month' => (float)($_POST['price_month'] ?? 0),
        'price_year' => (float)($_POST['price_year'] ?? 0),
        'price_forever' => (float)($_POST['price_forever'] ?? 0),
        'enable_day' => isset($_POST['enable_day']) ? 1 : 0,
        'enable_month' => isset($_POST['enable_month']) ? 1 : 0,
        'enable_year' => isset($_POST['enable_year']) ? 1 : 0,
        'enable_forever' => isset($_POST['enable_forever']) ? 1 : 0,
        'guarantee' => trim($_POST['guarantee'] ?? ''),
        'gift' => trim($_POST['gift'] ?? ''),
    ];

    // 图片列自适应：仅当 vk_products 存在 image 列时才写入（列未加时自动跳过，不报错）
    static $__hasImageCol = null;
    if ($__hasImageCol === null) {
        try { $__hasImageCol = (bool)db()->fetchOne("SHOW COLUMNS FROM vk_products LIKE 'image'"); }
        catch (Exception $e) { $__hasImageCol = false; }
    }
    if ($__hasImageCol) {
        $imgVal = trim($_POST['image'] ?? '');
        // 只接受站内 /uploads/ 路径，防外链/注入
        $data['image'] = ($imgVal && preg_match('#^/uploads/[A-Za-z0-9_./-]+$#', $imgVal) && strpos($imgVal,'..')===false) ? $imgVal : null;
    }

    // 展示价 price 跟随最低启用档位，保证列表页/商品页标价一致
    $tierPairs = [
        ['enable_day', 'price_day'], ['enable_month', 'price_month'],
        ['enable_year', 'price_year'], ['enable_forever', 'price_forever'],
    ];
    foreach ($tierPairs as $tp) {
        if ($data[$tp[0]] && $data[$tp[1]] > 0) { $data['price'] = $data[$tp[1]]; break; }
    }

    // slug 生成 + 唯一化：空则按名生成；若已被占用则加数字后缀，避免撞唯一索引导致保存失败
    $baseSlug = $data['slug'] ?: make_slug($data['name']);
    if ($baseSlug === '' || $baseSlug === '-') $baseSlug = 'product';
    $slug = $baseSlug; $n = 1;
    while (true) {
        $dupe = db()->fetchOne("SELECT id FROM vk_products WHERE slug=? AND id<>? LIMIT 1", [$slug, (int)$id]);
        if (!$dupe) break;
        $n++; $slug = $baseSlug . '-' . $n;
    }
    $data['slug'] = $slug;

    if ($id) {
        db()->update('vk_products', $data, "id=?", [$id]);
        $_SESSION['flash_success'] = '商品已更新';
    } else {
        db()->insert('vk_products', $data);
        $_SESSION['flash_success'] = '商品已添加';
    }
    redirect('/admin/products.php');
}

// 编辑
$editing = null;
if (isset($_GET['edit'])) {
    $editing = db()->fetchOne("SELECT * FROM vk_products WHERE id=?", [(int)$_GET['edit']]);
}

// 列表
$catFilter = $_GET['cat'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($catFilter) { $where .= " AND p.category_id=?"; $params[] = (int)$catFilter; }
if ($search) { $where .= " AND (p.name LIKE ? OR p.slug LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = "SELECT p.*, c.name as cat_name, (SELECT COUNT(*) FROM vk_cards WHERE product_id=p.id AND status=0) as real_stock
        FROM vk_products p LEFT JOIN vk_categories c ON p.category_id=c.id WHERE $where ORDER BY p.sort_order, p.id DESC";
$result = db()->paginate($sql, $params, $page, 20);
?>

<?php if ($editing || isset($_GET['add'])): ?>
<?php $p = $editing ?: []; ?>
<div class="card">
  <div class="card-title"><?= $editing ? '编辑商品' : '添加商品' ?></div>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $p['id'] ?? '' ?>">
    <div class="form-grid">
      <div class="form-row"><label>商品名称 *</label><input type="text" name="name" class="form-control" value="<?= e($p['name'] ?? '') ?>" required></div>
      <div class="form-row"><label>URL Slug</label><input type="text" name="slug" class="form-control" value="<?= e($p['slug'] ?? '') ?>" placeholder="留空自动生成"></div>
      <div class="form-row"><label>分类</label>
        <select name="category_id" class="form-control">
          <option value="">未分类</option>
          <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($p['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row"><label>状态</label>
        <select name="status" class="form-control">
          <option value="1" <?= ($p['status'] ?? 1) == 1 ? 'selected' : '' ?>>上架</option>
          <option value="0" <?= ($p['status'] ?? 1) == 0 ? 'selected' : '' ?>>下架</option>
          <option value="2" <?= ($p['status'] ?? 1) == 2 ? 'selected' : '' ?>>售罄</option>
        </select>
      </div>
      <div class="form-row"><label>展示售价 (¥) *</label><input type="number" name="price" class="form-control" step="0.01" value="<?= $p['price'] ?? '' ?>" required><small style="color:#94a3b8">保存时会自动同步为最低启用档位价格</small></div>
      <div class="form-row"><label>原价 / 划线价 (¥)</label><input type="number" name="original_price" class="form-control" step="0.01" value="<?= $p['original_price'] ?? '' ?>"></div>
      <div class="form-row"><label>排序</label><input type="number" name="sort_order" class="form-control" value="<?= $p['sort_order'] ?? 0 ?>"></div>
      <div class="form-row" style="display:flex;gap:20px;align-items:end">
        <label class="form-check"><input type="checkbox" name="is_hot" <?= !empty($p['is_hot']) ? 'checked' : '' ?>> 热销</label>
        <label class="form-check"><input type="checkbox" name="is_recommend" <?= !empty($p['is_recommend']) ? 'checked' : '' ?>> 推荐</label>
      </div>
    </div>
    <div class="card" style="background:rgba(99,102,241,.05);border:1px solid rgba(99,102,241,.2);padding:16px;margin:16px 0">
      <div style="font-weight:600;margin-bottom:4px">授权档位定价</div>
      <div style="font-size:.82rem;color:#94a3b8;margin-bottom:14px">
        勾选“启用”的档位才会在前台显示并可下单。价格填 0 或不勾选即视为未开放。
      </div>
      <div class="form-grid">
        <?php
        $tierFields = [
          ['day', '天卡'], ['month', '月卡'], ['year', '年卡'], ['forever', '永久'],
        ];
        foreach ($tierFields as $tf):
          $pk = 'price_' . $tf[0]; $ek = 'enable_' . $tf[0];
        ?>
        <div class="form-row">
          <label><?= $tf[1] ?>价格 (¥)</label>
          <input type="number" name="<?= $pk ?>" class="form-control" step="0.01" value="<?= $p[$pk] ?? '' ?>" placeholder="0.00">
          <label class="form-check" style="margin-top:6px">
            <input type="checkbox" name="<?= $ek ?>" <?= !empty($p[$ek]) ? 'checked' : '' ?>> 启用<?= $tf[1] ?>
          </label>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="form-grid" style="margin-top:8px">
        <div class="form-row"><label>售后保障文案</label><input type="text" name="guarantee" class="form-control" value="<?= e($p['guarantee'] ?? '') ?>" placeholder="如：7天无效退款"></div>
        <div class="form-row"><label>赠品 / 附加价值</label><input type="text" name="gift" class="form-control" value="<?= e($p['gift'] ?? '') ?>" placeholder="如：赠送实操教程 + 售后群"></div>
      </div>
    </div>

    <div class="form-row"><label>简短描述</label><input type="text" name="short_desc" class="form-control" value="<?= e($p['short_desc'] ?? '') ?>"></div>
    <div class="form-row"><label>详细描述 (HTML)</label><textarea name="description" class="form-control" style="min-height:200px"><?= e($p['description'] ?? '') ?></textarea></div>
    <div class="form-row"><label>商品图片</label>
      <?php $curImg = function_exists('product_image_url') ? product_image_url($p ?? []) : (($p['image'] ?? '') ?: null); ?>
      <div id="imgPreviewWrap" style="margin-bottom:8px;<?= $curImg ? '' : 'display:none' ?>">
        <img id="imgPreview" src="<?= e($curImg ?? '') ?>" style="max-width:160px;max-height:160px;border-radius:8px;border:1px solid #e5e7eb">
      </div>
      <input type="hidden" name="image" id="imageField" value="<?= e($curImg ?? '') ?>">
      <input type="file" id="imageFile" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control">
      <div id="imgUploadMsg" style="font-size:.85rem;color:#64748b;margin-top:4px">支持 JPG/PNG/GIF/WebP，≤3MB。不传则用默认占位图。</div>
      <script>
      (function(){
        var f=document.getElementById('imageFile'), msg=document.getElementById('imgUploadMsg');
        if(!f) return;
        f.addEventListener('change',function(){
          if(!f.files.length) return;
          var fd=new FormData(); fd.append('image',f.files[0]);
          fd.append('_token',document.querySelector('input[name=_token]').value);
          msg.textContent='上传中…';
          fetch('/admin/upload.php',{method:'POST',body:fd}).then(function(r){return r.json()}).then(function(j){
            if(j.ok){
              document.getElementById('imageField').value=j.url;
              document.getElementById('imgPreview').src=j.url;
              document.getElementById('imgPreviewWrap').style.display='';
              msg.textContent='已上传，保存商品后生效';
            } else { msg.textContent='上传失败：'+(j.msg||'未知错误'); }
          }).catch(function(){ msg.textContent='上传请求失败'; });
        });
      })();
      </script>
      </div>
    <div class="form-grid" style="margin-top:16px">
      <div class="form-row"><label>SEO标题</label><input type="text" name="seo_title" class="form-control" value="<?= e($p['seo_title'] ?? '') ?>"></div>
      <div class="form-row"><label>SEO关键词</label><input type="text" name="seo_keywords" class="form-control" value="<?= e($p['seo_keywords'] ?? '') ?>"></div>
    </div>
    <div class="form-row"><label>SEO描述</label><textarea name="seo_description" class="form-control" style="min-height:60px"><?= e($p['seo_description'] ?? '') ?></textarea></div>
    <div style="display:flex;gap:8px;margin-top:16px">
      <button type="submit" class="btn btn-primary"><?= $editing ? '保存修改' : '添加商品' ?></button>
      <a href="/admin/products.php" class="btn btn-outline">取消</a>
    </div>
  </form>
</div>

<?php else: ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <div class="form-inline">
    <form class="form-inline" method="get">
      <select name="cat" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="">全部分类</option>
        <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $catFilter == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="q" class="form-control" style="width:200px" placeholder="搜索商品..." value="<?= e($search) ?>">
      <button type="submit" class="btn btn-outline">搜索</button>
    </form>
  </div>
  <a href="/admin/products.php?add=1" class="btn btn-primary">+ 添加商品</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>商品名称</th><th>分类</th><th>价格</th><th>库存</th><th>销量</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($result['data'] as $p):
        $statusLabels = [0 => ['下架','badge-gray'], 1 => ['上架','badge-success'], 2 => ['售罄','badge-warning']];
        $sl = $statusLabels[$p['status']] ?? ['未知','badge-gray'];
      ?>
      <tr>
        <td><?= $p['id'] ?></td>
        <td><?= e($p['name']) ?></td>
        <td><?= e($p['cat_name'] ?? '-') ?></td>
        <td>¥<?= $p['price'] ?></td>
        <td><?= $p['real_stock'] ?></td>
        <td><?= $p['sales'] ?></td>
        <td><span class="badge <?= $sl[1] ?>"><?= $sl[0] ?></span></td>
        <td>
          <a href="?edit=<?= $p['id'] ?>" class="btn btn-outline btn-sm">编辑</a>
          <a href="/admin/cards.php?product_id=<?= $p['id'] ?>" class="btn btn-outline btn-sm">卡密</a>
          <form method="post" action="?delete=<?= $p['id'] ?>" style="display:inline" onsubmit="return confirm('确定删除？')"><?= csrf_field() ?><button type="submit" class="btn btn-danger btn-sm">删除</button></form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$result['data']): ?><tr><td colspan="8" style="text-align:center;color:#94a3b8">暂无商品</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($result['pages'] > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
      <?php if ($i == $result['page']): ?><span class="current"><?= $i ?></span>
      <?php else: ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

  </main>
</div>
</body>
</html>
