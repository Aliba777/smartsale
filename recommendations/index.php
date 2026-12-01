<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// Popularity baseline — top products by combined score
$popular = $db->query(
    'SELECT p.*, b.name AS brand_name,
            (p.purchase_count * 3 + p.cart_count * 2 + p.view_count) AS score
     FROM products p
     LEFT JOIN brands b ON b.id = p.brand_id
     WHERE p.is_active = 1 AND p.stock_qty > 0
     ORDER BY score DESC LIMIT 16'
)->fetchAll();

// Personal recommendations if logged in
$personal = [];
$reason   = '';
if (isLoggedIn()) {
    $uid = (int)$_SESSION['user']['id'];
    $st  = $db->prepare(
        'SELECT p.category_id, COUNT(*) AS cnt
         FROM product_interactions pi
         JOIN products p ON p.id = pi.product_id
         WHERE pi.user_id = ? AND pi.event_type IN ("product_view","add_to_cart","purchase","add_to_favorites")
         GROUP BY p.category_id ORDER BY cnt DESC LIMIT 3'
    );
    $st->execute([$uid]);
    $catIds = $st->fetchAll(PDO::FETCH_COLUMN, 0);

    if ($catIds) {
        $in = implode(',', array_fill(0, count($catIds), '?'));
        $st2 = $db->prepare(
            "SELECT p.*, b.name AS brand_name
             FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.is_active = 1 AND p.stock_qty > 0
               AND p.category_id IN ($in)
               AND p.id NOT IN (
                   SELECT COALESCE(product_id,0) FROM product_interactions
                   WHERE user_id = ? AND product_id IS NOT NULL
               )
             ORDER BY p.purchase_count DESC LIMIT 8"
        );
        $st2->execute(array_merge($catIds, [$uid]));
        $personal = $st2->fetchAll();
        $reason   = 'Сіздің қараған санаттарыңызға негізделген';
    }
}

$pageTitle = 'Ұсынымдар — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';

function recCard(array $p): string {
    $url  = APP_URL . '/catalog/product.php?id=' . (int)$p['id'];
    $name = htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');
    $brand= htmlspecialchars($p['brand_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $prc  = number_format((float)$p['price'], 0, '.', ' ') . ' ₸';
    $oprc = !empty($p['old_price']) ? number_format((float)$p['old_price'], 0, '.', ' ') . ' ₸' : '';
    $pid  = (int)$p['id'];
    $badgeHtml = '';
    if (!empty($p['old_price']) && (float)$p['old_price'] > (float)$p['price']) {
        $d = round((1-(float)$p['price']/(float)$p['old_price'])*100);
        $badgeHtml = "<span class=\"pcard__badge pcard__badge--sale\">-{$d}%</span>";
    }
    $imgHtml = '<div class="pcard__placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>';
    if (!empty($p['image_main'])) {
        $src = htmlspecialchars(APP_URL.'/assets/images/products/'.$p['image_main'], ENT_QUOTES,'UTF-8');
        $imgHtml = "<img src=\"{$src}\" alt=\"{$name}\" loading=\"lazy\">";
    }
    $oldHtml = $oprc ? "<span class=\"pcard__price-old\">{$oprc}</span>" : '';
    return <<<HTML
<div class="pcard">
  <div class="pcard__img">
    <a href="{$url}">{$imgHtml}</a>
    {$badgeHtml}
    <button class="pcard__fav" data-action="toggle-fav" data-id="{$pid}" title="Таңдаулыға">
      <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
    </button>
  </div>
  <div class="pcard__body">
    <div class="pcard__brand">{$brand}</div>
    <div class="pcard__name"><a href="{$url}">{$name}</a></div>
    <div class="pcard__price"><span class="pcard__price-cur">{$prc}</span>{$oldHtml}</div>
    <button class="pcard__btn" data-action="add-to-cart" data-id="{$pid}">Себетке қосу</button>
  </div>
</div>
HTML;
}
?>

<div class="container" style="padding:32px 20px 48px">

  <?php if (!empty($personal)): ?>
    <div class="section-head" style="margin-bottom:16px">
      <h1>Сізге арнайы ұсынымдар</h1>
    </div>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px"><?= e($reason) ?></p>
    <div class="products-grid" style="margin-bottom:48px">
      <?php foreach ($personal as $p): echo recCard($p); endforeach; ?>
    </div>
  <?php else: ?>
    <h1 style="margin-bottom:8px">Ұсынымдар</h1>
    <p style="font-size:14px;color:var(--text-muted);margin-bottom:28px">
      Жеке ұсынымдар алу үшін <a href="<?= APP_URL ?>/auth/login.php">кіріңіз</a> және тауарларды қараңыз.
    </p>
  <?php endif; ?>

  <div class="section-head" style="margin-bottom:16px">
    <h2>Танымал тауарлар</h2>
  </div>
  <div class="products-grid">
    <?php foreach ($popular as $p): echo recCard($p); endforeach; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
