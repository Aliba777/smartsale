<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$product = null;
if ($id > 0) {
    $st = $db->prepare('SELECT * FROM products WHERE id=?');
    $st->execute([$id]);
    $product = $st->fetch();
    if (!$product) redirect('/admin/products/');
}

$cats   = $db->query('SELECT id,name FROM categories WHERE is_active=1 ORDER BY name')->fetchAll();
$brands = $db->query('SELECT id,name FROM brands WHERE is_active=1 ORDER BY name')->fetchAll();

$errors = [];
$vals   = $product ?: [
    'name'=>'','short_desc'=>'','description'=>'','price'=>'',
    'old_price'=>'','stock_qty'=>0,'sku'=>'','category_id'=>0,
    'brand_id'=>'','is_active'=>1,'is_featured'=>0,'image_main'=>''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $vals = [
        'name'        => trim($_POST['name']        ?? ''),
        'short_desc'  => trim($_POST['short_desc']  ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price'       => str_replace([' ',','],['','.'], $_POST['price']     ?? ''),
        'old_price'   => str_replace([' ',','],['','.'], $_POST['old_price'] ?? ''),
        'stock_qty'   => max(0,(int)($_POST['stock_qty'] ?? 0)),
        'sku'         => trim($_POST['sku']          ?? ''),
        'category_id' => (int)($_POST['category_id'] ?? 0),
        'brand_id'    => (int)($_POST['brand_id']    ?? 0) ?: null,
        'is_active'   => isset($_POST['is_active'])   ? 1 : 0,
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'image_main'  => $product['image_main'] ?? '',
    ];

    if (mb_strlen($vals['name']) < 2)              $errors['name']        = 'Атауы міндетті.';
    if (!is_numeric($vals['price']) || $vals['price'] <= 0) $errors['price'] = 'Дұрыс баға енгізіңіз.';
    if (!$vals['category_id'])                     $errors['category_id'] = 'Санатты таңдаңыз.';

    if (empty($errors)) {
        // Генерируем slug из названия
        $slug = mb_strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $vals['name']));
        $slug = trim($slug, '-') ?: 'product-' . time();

        // Уникальность slug
        $stSlug = $db->prepare('SELECT id FROM products WHERE slug=? AND id != ?');
        $stSlug->execute([$slug, $id ?: 0]);
        if ($stSlug->fetchColumn()) $slug .= '-' . ($id ?: time());

        if ($id > 0) {
            $db->prepare('UPDATE products SET
                name=?,short_desc=?,description=?,price=?,old_price=?,
                stock_qty=?,sku=?,category_id=?,brand_id=?,
                is_active=?,is_featured=?,slug=?,updated_at=NOW()
                WHERE id=?
            ')->execute([
                $vals['name'], $vals['short_desc'], $vals['description'],
                $vals['price'], $vals['old_price'] ?: null,
                $vals['stock_qty'], $vals['sku'] ?: null,
                $vals['category_id'], $vals['brand_id'],
                $vals['is_active'], $vals['is_featured'], $slug, $id
            ]);
        } else {
            $db->prepare('INSERT INTO products
                (name,short_desc,description,price,old_price,
                 stock_qty,sku,category_id,brand_id,is_active,is_featured,slug)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ')->execute([
                $vals['name'], $vals['short_desc'], $vals['description'],
                $vals['price'], $vals['old_price'] ?: null,
                $vals['stock_qty'], $vals['sku'] ?: null,
                $vals['category_id'], $vals['brand_id'],
                $vals['is_active'], $vals['is_featured'], $slug
            ]);
        }
        redirect('/admin/products/?saved=1');
    }
}

$pageTitle = ($id ? 'Өңдеу' : 'Тауар қосу') . ' — Админ';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="container" style="padding:28px 20px 48px">
  <div class="admin-layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="admin-main">

      <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px">
        <a href="<?= APP_URL ?>/admin/products/" class="btn btn-outline btn-sm">← Артқа</a>
        <h1><?= $id ? 'Тауарды өңдеу' : 'Жаңа тауар қосу' ?></h1>
      </div>

      <div class="account-card">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

          <div class="form-row">
            <div class="form-group" style="flex:2">
              <label class="form-label">Атауы *</label>
              <input type="text" name="name" class="form-control <?= isset($errors['name'])?'is-error':'' ?>"
                     value="<?= e($vals['name']) ?>" required>
              <?php if (isset($errors['name'])): ?><div class="form-error"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Артикул (SKU)</label>
              <input type="text" name="sku" class="form-control" value="<?= e($vals['sku']) ?>">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Қысқаша сипаттама</label>
            <input type="text" name="short_desc" class="form-control"
                   value="<?= e($vals['short_desc']) ?>" maxlength="500">
          </div>

          <div class="form-group">
            <label class="form-label">Толық сипаттама</label>
            <textarea name="description" class="form-control" rows="5"><?= e($vals['description']) ?></textarea>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Баға (₸) *</label>
              <input type="number" name="price" class="form-control <?= isset($errors['price'])?'is-error':'' ?>"
                     value="<?= e($vals['price']) ?>" step="0.01" min="1" required>
              <?php if (isset($errors['price'])): ?><div class="form-error"><?= e($errors['price']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Ескі баға (₸) <span style="color:var(--text-muted);font-weight:400">— зачёркнутая</span></label>
              <input type="number" name="old_price" class="form-control"
                     value="<?= e($vals['old_price']) ?>" step="0.01" min="0">
            </div>
            <div class="form-group">
              <label class="form-label">Қоймада (дана)</label>
              <input type="number" name="stock_qty" class="form-control"
                     value="<?= (int)$vals['stock_qty'] ?>" min="0">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Санат *</label>
              <select name="category_id" class="form-control <?= isset($errors['category_id'])?'is-error':'' ?>">
                <option value="">— Таңдаңыз —</option>
                <?php foreach ($cats as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= (int)$vals['category_id']===(int)$c['id']?'selected':'' ?>>
                    <?= e($c['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors['category_id'])): ?><div class="form-error"><?= e($errors['category_id']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Бренд</label>
              <select name="brand_id" class="form-control">
                <option value="">— Таңдаңыз —</option>
                <?php foreach ($brands as $b): ?>
                  <option value="<?= (int)$b['id'] ?>" <?= (int)$vals['brand_id']===(int)$b['id']?'selected':'' ?>>
                    <?= e($b['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div style="display:flex;gap:24px;margin-bottom:24px;padding:14px;background:var(--bg);border-radius:var(--radius)">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
              <input type="checkbox" name="is_active" <?= $vals['is_active']?'checked':'' ?> style="accent-color:var(--blue);width:16px;height:16px">
              Белсенді (сайтта көрінеді)
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
              <input type="checkbox" name="is_featured" <?= $vals['is_featured']?'checked':'' ?> style="accent-color:var(--blue);width:16px;height:16px">
              Басты бетте көрсету
            </label>
          </div>

          <?php if ($id && !empty($vals['image_main'])): ?>
            <div class="form-group">
              <label class="form-label">Қазіргі сурет</label>
              <img src="<?= APP_URL ?>/assets/images/products/<?= e($vals['image_main']) ?>"
                   style="max-width:160px;border:1px solid var(--border);border-radius:var(--radius);padding:4px">
            </div>
          <?php endif; ?>

          <div style="display:flex;gap:10px;padding-top:8px;border-top:1px solid var(--border)">
            <button type="submit" class="btn btn-primary">💾 Сақтау</button>
            <a href="<?= APP_URL ?>/admin/products/" class="btn btn-outline">Бас тарту</a>
            <?php if ($id): ?>
              <a href="<?= APP_URL ?>/catalog/product.php?id=<?= $id ?>" target="_blank"
                 class="btn btn-outline" style="margin-left:auto">Сайтта көру ↗</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
