<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db  = getDB();
$uid = (int)$_SESSION['user']['id'];

$favs = $db->prepare(
    'SELECT p.*, b.name AS brand_name, f.added_at
     FROM favorites f
     JOIN products p ON p.id = f.product_id
     LEFT JOIN brands b ON b.id = p.brand_id
     WHERE f.user_id = ?
     ORDER BY f.added_at DESC'
);
$favs->execute([$uid]);
$favs = $favs->fetchAll();

$pageTitle = 'Таңдаулылар — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding:32px 20px 48px">
  <div class="account-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="account-main">
      <h1 style="margin-bottom:24px">Таңдаулылар</h1>

      <?php if (empty($favs)): ?>
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          <p>Таңдаулылар тізімі бос</p>
          <a href="<?= APP_URL ?>/catalog/" class="btn btn-primary">Каталогқа өту</a>
        </div>
      <?php else: ?>
        <div class="products-grid">
          <?php foreach ($favs as $p):
            $url      = APP_URL . '/catalog/product.php?id=' . (int)$p['id'];
            $name     = e($p['name']);
            $brand    = e($p['brand_name'] ?? '');
            $pid      = (int)$p['id'];
            $priceCur = price((float)$p['price']);
            $priceOld = !empty($p['old_price']) ? price((float)$p['old_price']) : '';
          ?>
            <div class="pcard" id="fav-card-<?= $pid ?>">
              <div class="pcard__img">
                <a href="<?= $url ?>">
                  <?php if ($p['image_main']): ?>
                    <img src="<?= APP_URL ?>/assets/images/products/<?= e($p['image_main']) ?>" alt="<?= $name ?>" loading="lazy">
                  <?php else: ?>
                    <div class="pcard__placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
                  <?php endif; ?>
                </a>
                <button class="pcard__fav active" data-action="toggle-fav" data-id="<?= $pid ?>"
                        onclick="removeFav(<?= $pid ?>)"
                        title="Таңдаулыдан алып тастау">
                  <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
              </div>
              <div class="pcard__body">
                <div class="pcard__brand"><?= $brand ?></div>
                <div class="pcard__name"><a href="<?= $url ?>"><?= $name ?></a></div>
                <div class="pcard__price">
                  <span class="pcard__price-cur"><?= $priceCur ?></span>
                  <?php if ($priceOld): ?><span class="pcard__price-old"><?= $priceOld ?></span><?php endif; ?>
                </div>
                <button class="pcard__btn" data-action="add-to-cart" data-id="<?= $pid ?>">Себетке қосу</button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
function removeFav(pid) {
  fetch('/smartsale/api/favorites.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({product_id: pid, csrf_token: CSRF})
  })
  .then(r => r.json())
  .then(d => {
    if (d.success && !d.is_favorite) {
      const card = document.getElementById('fav-card-' + pid);
      if (card) { card.style.opacity='0'; card.style.transition='opacity .3s'; setTimeout(()=>card.remove(),300); }
    }
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
