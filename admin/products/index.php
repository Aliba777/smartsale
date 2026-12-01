<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$db  = getDB();
$msg = '';

if (isset($_GET['deactivate'])) {
    $db->prepare('UPDATE products SET is_active=0 WHERE id=?')->execute([(int)$_GET['deactivate']]);
    $msg = 'Тауар өшірілді.';
}
if (isset($_GET['activate'])) {
    $db->prepare('UPDATE products SET is_active=1 WHERE id=?')->execute([(int)$_GET['activate']]);
    $msg = 'Тауар қосылды.';
}

$q    = trim($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page'] ?? 1));
$per  = 20;

$where = ['1=1']; $params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%";
}
$w = 'WHERE '.implode(' AND ',$where);

$stC = $db->prepare("SELECT COUNT(*) FROM products p $w");
$stC->execute($params);
$total  = (int)$stC->fetchColumn();
$pages  = max(1,(int)ceil($total/$per));
$page   = min($page,$pages);
$offset = ($page-1)*$per;

$stP = $db->prepare("SELECT p.*,c.name AS cat_name,b.name AS brand_name
    FROM products p
    LEFT JOIN categories c ON c.id=p.category_id
    LEFT JOIN brands b ON b.id=p.brand_id
    $w ORDER BY p.id DESC LIMIT $per OFFSET $offset");
$stP->execute($params);
$products = $stP->fetchAll();

$pageTitle = 'Тауарлар — Админ';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="container" style="padding:28px 20px 48px">
  <div class="admin-layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="admin-main">

      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
        <h1>Тауарлар <span style="font-size:1rem;font-weight:400;color:var(--text-muted)">(<?= $total ?>)</span></h1>
        <a href="<?= APP_URL ?>/admin/products/edit.php" class="btn btn-primary btn-sm">+ Тауар қосу</a>
      </div>

      <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
      <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success">Тауар сақталды.</div><?php endif; ?>

      <form method="GET" style="display:flex;gap:8px;margin-bottom:16px">
        <input type="text" name="q" class="form-control" placeholder="Іздеу..." value="<?= e($q) ?>" style="max-width:280px">
        <button class="btn btn-outline btn-sm">Іздеу</button>
        <?php if ($q): ?><a href="?" class="btn btn-outline btn-sm">×</a><?php endif; ?>
      </form>

      <div class="account-card" style="padding:0;overflow:hidden">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th><th>Тауар</th><th>Санат</th>
                <th>Баға</th><th>Қойма</th><th>Күй</th><th>Әрекет</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted)">Тауар табылмады</td></tr>
              <?php endif; ?>
              <?php foreach ($products as $p): ?>
                <tr>
                  <td style="color:var(--text-muted);font-size:12px"><?= (int)$p['id'] ?></td>
                  <td>
                    <div style="font-size:11px;color:var(--text-light)"><?= e($p['brand_name']??'') ?></div>
                    <a href="<?= APP_URL ?>/catalog/product.php?id=<?= (int)$p['id'] ?>" target="_blank" style="font-size:13px">
                      <?= e(mb_strlen($p['name'])>45 ? mb_substr($p['name'],0,45).'…' : $p['name']) ?>
                    </a>
                  </td>
                  <td style="font-size:13px"><?= e($p['cat_name']??'—') ?></td>
                  <td style="font-weight:600;white-space:nowrap"><?= price((float)$p['price']) ?></td>
                  <td style="text-align:center"><?= (int)$p['stock_qty'] ?></td>
                  <td>
                    <?= $p['is_active']
                      ? '<span class="status status-delivered">Белсенді</span>'
                      : '<span class="status status-cancelled">Өшірілген</span>' ?>
                  </td>
                  <td>
                    <div style="display:flex;gap:4px;flex-wrap:nowrap">
                      <a href="<?= APP_URL ?>/admin/products/edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-xs">Өңдеу</a>
                      <?php if ($p['is_active']): ?>
                        <a href="?deactivate=<?= (int)$p['id'] ?>&q=<?= urlencode($q) ?>&page=<?= $page ?>"
                           class="btn btn-xs" style="background:#fef2f2;color:var(--red);border:1px solid #fecaca;border-radius:4px"
                           onclick="return confirm('Өшіруді растайсыз ба?')">Өшіру</a>
                      <?php else: ?>
                        <a href="?activate=<?= (int)$p['id'] ?>&q=<?= urlencode($q) ?>&page=<?= $page ?>"
                           class="btn btn-xs" style="background:#f0fdf4;color:var(--green);border:1px solid #bbf7d0;border-radius:4px">Қосу</a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <?php if ($pages > 1): ?>
          <div class="pagination" style="margin:16px">
            <?php if ($page>1): ?><a href="?page=<?=$page-1?>&q=<?=urlencode($q)?>" class="page-btn">&laquo;</a><?php endif; ?>
            <?php for ($i=max(1,$page-2);$i<=min($pages,$page+2);$i++): ?>
              <a href="?page=<?=$i?>&q=<?=urlencode($q)?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
            <?php endfor; ?>
            <?php if ($page<$pages): ?><a href="?page=<?=$page+1?>&q=<?=urlencode($q)?>" class="page-btn">&raquo;</a><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
