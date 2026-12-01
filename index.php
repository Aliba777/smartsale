<?php
$pageTitle = 'SmartSale AI — Ақылды ұсынымдары бар интернет-дүкен';
$pageDesc  = 'Электроника, киім және техниканы AI ұсынымдарымен сатып алыңыз';

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product_card.php';

$db = getDB();

// Танымал тауарлар
$featured = $db->query(
    'SELECT p.*, b.name AS brand_name
     FROM products p
     LEFT JOIN brands b ON b.id = p.brand_id
     WHERE p.is_active = 1 AND p.is_featured = 1 AND p.stock_qty > 0
     ORDER BY p.purchase_count DESC, p.view_count DESC
     LIMIT 8'
)->fetchAll();

// Жаңа тауарлар
$newest = $db->query(
    'SELECT p.*, b.name AS brand_name
     FROM products p
     LEFT JOIN brands b ON b.id = p.brand_id
     WHERE p.is_active = 1 AND p.stock_qty > 0
     ORDER BY p.id DESC
     LIMIT 8'
)->fetchAll();

// Жеке ұсынымдар (авторизацияланған пайдаланушы үшін)
$personal = [];
if (isLoggedIn()) {
    $uid = (int)$_SESSION['user']['id'];
    $topCats = $db->prepare(
        'SELECT p.category_id, COUNT(*) AS cnt
         FROM product_interactions pi
         JOIN products p ON p.id = pi.product_id
         WHERE pi.user_id = ? AND pi.event_type IN ("product_view","add_to_cart","purchase")
         GROUP BY p.category_id ORDER BY cnt DESC LIMIT 3'
    );
    $topCats->execute([$uid]);
    $catIds = $topCats->fetchAll(PDO::FETCH_COLUMN, 0);

    if ($catIds) {
        $in = implode(',', array_fill(0, count($catIds), '?'));
        $st = $db->prepare(
            "SELECT p.*, b.name AS brand_name
             FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.is_active = 1 AND p.stock_qty > 0
               AND p.category_id IN ($in)
               AND p.id NOT IN (
                   SELECT COALESCE(product_id,0)
                   FROM product_interactions
                   WHERE user_id = ? AND product_id IS NOT NULL
               )
             ORDER BY p.purchase_count DESC LIMIT 8"
        );
        $st->execute(array_merge($catIds, [$uid]));
        $personal = $st->fetchAll();
    }
}

// Категориялар санымен
$categories = $db->query(
    'SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     WHERE c.parent_id IS NULL AND c.is_active = 1
     GROUP BY c.id ORDER BY c.sort_order LIMIT 8'
)->fetchAll();

// Жалпы статистика (герой үшін)
$stats = $db->query(
    'SELECT
       (SELECT COUNT(*) FROM products WHERE is_active=1) AS products_count,
       (SELECT COUNT(*) FROM users WHERE role_id=2)      AS users_count,
       (SELECT COUNT(*) FROM orders)                     AS orders_count'
)->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<!-- ══════════════════════════════════════
     ГЕРОЙ
     ══════════════════════════════════════ -->
<section class="hero">
  <div class="container">
    <div class="hero-inner">
      <div class="hero-text">
        <p class="hero-eyebrow">AI · Смарт ұсынымдар · Жылдам жеткізу</p>
        <h1>Қажет тауарды ақылды іздеу арқылы тап</h1>
        <p>SmartSale AI сіздің қызығушылықтарыңызға сәйкес тауарларды ұсынады. Каталогтан іздеңіз немесе AI-кеңесшімізге сұрақ қойыңыз.</p>
        <div class="hero-btns">
          <a href="<?= APP_URL ?>/catalog/" class="btn btn-white">Каталогқа өту</a>
          <a href="<?= APP_URL ?>/chatbot/" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.5)">AI-кеңесші</a>
        </div>
      </div>

      <div class="hero-stat">
        <div class="stat-item">
          <div class="stat-num"><?= number_format((int)$stats['products_count']) ?></div>
          <div class="stat-label">Тауар</div>
        </div>
        <div class="stat-item">
          <div class="stat-num"><?= number_format((int)$stats['users_count']) ?>+</div>
          <div class="stat-label">Пайдаланушы</div>
        </div>
        <div class="stat-item">
          <div class="stat-num"><?= number_format((int)$stats['orders_count']) ?>+</div>
          <div class="stat-label">Тапсырыс</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════
     АРТЫҚШЫЛЫҚТАР ЖОЛАҒЫ
     ══════════════════════════════════════ -->
<div class="features-bar">
  <div class="container">
    <div class="features-list">
      <div class="feature-item">
        <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        <span><strong>Жылдам жеткізу</strong> — 1–3 күн ішінде</span>
      </div>
      <div class="feature-item">
        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        <span><strong>Сапа кепілдігі</strong> — тек түпнұсқа тауарлар</span>
      </div>
      <div class="feature-item">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
        <span><strong>14 күн ішінде қайтару</strong> — қосымша сұрақсыз</span>
      </div>
      <div class="feature-item">
        <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.41 2 2 0 0 1 3.6 1.21h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6 6l.95-.95a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 16.92z"/></svg>
        <span><strong>Тәулік бойы қолдау</strong> — 7/24</span>
      </div>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════
     САНАТТАР
     ══════════════════════════════════════ -->
<section class="section" style="padding-bottom: 0">
  <div class="container">
    <div class="section-head">
      <h2>Тауар санаттары</h2>
      <a href="<?= APP_URL ?>/catalog/">Барлық тауарлар &rarr;</a>
    </div>
    <div class="categories-row">
      <?php
      // SVG иконки для категорий
      $catSvg = [
        'electronics'     => '<path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>',
        'smartphones'     => '<rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12" y2="18"/>',
        'laptops'         => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="2" y1="20" x2="22" y2="20"/>',
        'audio'           => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
        'appliances'      => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'sport'           => '<circle cx="12" cy="12" r="10"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/><line x1="2" y1="12" x2="22" y2="12"/>',
        'clothing'        => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.57a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.57a2 2 0 0 0-1.34-2.23z"/>',
        'beauty'          => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
      ];
      ?>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= APP_URL ?>/catalog/?category=<?= (int)$cat['id'] ?>" class="cat-card">
          <div class="cat-icon-wrap">
            <svg viewBox="0 0 24 24"><?= $catSvg[$cat['slug']] ?? '<rect x="2" y="2" width="20" height="20" rx="2"/>' ?></svg>
          </div>
          <div class="cat-name"><?= e($cat['name']) ?></div>
          <div class="cat-count"><?= (int)$cat['product_count'] ?> тауар</div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════
     ТАНЫМАЛ ТАУАРЛАР
     ══════════════════════════════════════ -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Танымал тауарлар</h2>
      <a href="<?= APP_URL ?>/catalog/?sort=popular">Барлығын көру &rarr;</a>
    </div>
    <div class="products-grid">
      <?php foreach ($featured as $p): echo renderProductCard($p); endforeach; ?>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════
     AI КЕҢЕСШІ БАННЕРІ
     ══════════════════════════════════════ -->
<div class="container">
  <div class="advisor-banner">
    <div class="advisor-banner__left">
      <h2>Не таңдарыңызды білмей жатырсыз ба?</h2>
      <p>AI-кеңесшімізге бюджетіңіз бен қажеттілігіңізді айтыңыз — ол каталогтан ең қолайлы нұсқаны табады.</p>
      <a href="<?= APP_URL ?>/chatbot/" class="btn btn-primary">AI-кеңесшімен сөйлесу</a>
    </div>
    <div class="advisor-banner__icon">
      <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════
     ЖЕКЕ ҰСЫНЫМДАР (авторизацияланған)
     ══════════════════════════════════════ -->
<?php if (!empty($personal)): ?>
<section class="section-personal">
  <div class="container">
    <div class="section-head">
      <h2>Сізге арнайы ұсынымдар</h2>
      <a href="<?= APP_URL ?>/recommendations/">Барлық ұсынымдар &rarr;</a>
    </div>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px">
      Сіз қараған тауарлар санаттарына негізделген
    </p>
    <div class="products-grid">
      <?php foreach ($personal as $p): echo renderProductCard($p); endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════════
     ЖАҢА ТАУАРЛАР
     ══════════════════════════════════════ -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Жаңа тауарлар</h2>
      <a href="<?= APP_URL ?>/catalog/?sort=new">Барлығын көру &rarr;</a>
    </div>
    <div class="products-grid">
      <?php foreach ($newest as $p): echo renderProductCard($p, 'new'); endforeach; ?>
    </div>
  </div>
</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
    $url      = APP_URL . '/catalog/product.php?id=' . (int)$p['id'];
