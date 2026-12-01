<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$db  = getDB();
$pid = (int)($_GET['id'] ?? 0);
if ($pid <= 0) { header('Location: ' . APP_URL . '/catalog/'); exit; }

$st = $db->prepare(
    'SELECT p.*, b.name AS brand_name, c.name AS cat_name, c.id AS cat_id
     FROM products p
     LEFT JOIN brands b ON b.id = p.brand_id
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1'
);
$st->execute([$pid]);
$product = $st->fetch();
if (!$product) { header('Location: ' . APP_URL . '/catalog/'); exit; }

// Логируем просмотр
logInteraction($pid, 'product_view');
// Инкрементируем счётчик просмотров
$db->prepare('UPDATE products SET view_count = view_count + 1 WHERE id = ?')->execute([$pid]);

// Похожие товары (та же категория, не этот товар)
$similar = $db->prepare(
    'SELECT p.*, b.name AS brand_name
     FROM products p
     LEFT JOIN brands b ON b.id = p.brand_id
     WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 AND p.stock_qty > 0
     ORDER BY p.purchase_count DESC LIMIT 4'
);
$similar->execute([(int)$product['category_id'], $pid]);
$similar = $similar->fetchAll();

// Отзывы
$reviews = $db->prepare(
    'SELECT r.*, u.name AS user_name
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ? AND r.is_approved = 1
     ORDER BY r.created_at DESC'
);
$reviews->execute([$pid]);
$reviews = $reviews->fetchAll();

// Уже в избранном?
$isFav = false;
if (isLoggedIn()) {
    $stFav = $db->prepare('SELECT id FROM favorites WHERE user_id = ? AND product_id = ?');
    $stFav->execute([(int)$_SESSION['user']['id'], $pid]);
    $isFav = (bool)$stFav->fetchColumn();
}

// Уже оставил отзыв?
$hasReview = false;
if (isLoggedIn()) {
    $stRev = $db->prepare('SELECT id FROM reviews WHERE user_id = ? AND product_id = ?');
    $stRev->execute([(int)$_SESSION['user']['id'], $pid]);
    $hasReview = (bool)$stRev->fetchColumn();
}

// Обработка отправки отзыва
$reviewError = '';
$reviewSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'review') {
    if (!isLoggedIn()) { redirect('/auth/login.php'); }
    checkCsrf();
    if ($hasReview) {
        $reviewError = 'Сіз бұл тауарға бұрын пікір қалдырдыңыз.';
    } else {
        $rating = (int)($_POST['rating'] ?? 0);
        $title  = trim($_POST['title'] ?? '');
        $body   = trim($_POST['body']  ?? '');
        if ($rating < 1 || $rating > 5) {
            $reviewError = 'Бағаны таңдаңыз (1–5).';
        } else {
            $uid = (int)$_SESSION['user']['id'];
            $db->prepare(
                'INSERT INTO reviews (product_id, user_id, rating, title, body) VALUES (?,?,?,?,?)'
            )->execute([$pid, $uid, $rating, $title ?: null, $body ?: null]);

            // Пересчитываем avg_rating
            $db->prepare(
                'UPDATE products SET
                   avg_rating   = (SELECT AVG(rating) FROM reviews WHERE product_id = ? AND is_approved=1),
                   review_count = (SELECT COUNT(*) FROM reviews WHERE product_id = ? AND is_approved=1)
                 WHERE id = ?'
            )->execute([$pid, $pid, $pid]);

            $reviewSuccess = 'Пікіріңіз сәтті қосылды!';
            $hasReview = true;
            header("Location: {$_SERVER['REQUEST_URI']}#reviews");
            exit;
        }
    }
}

$pageTitle = e($product['name']) . ' — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Басты бет</a>
    <span class="breadcrumb-sep">/</span>
    <a href="<?= APP_URL ?>/catalog/">Каталог</a>
    <span class="breadcrumb-sep">/</span>
    <a href="<?= APP_URL ?>/catalog/?category=<?= (int)$product['cat_id'] ?>"><?= e($product['cat_name']) ?></a>
    <span class="breadcrumb-sep">/</span>
    <span class="current"><?= e($product['name']) ?></span>
  </nav>
</div>

<div class="container" style="padding-bottom:48px">

  <!-- ═══ ОСНОВНОЙ БЛОК ТОВАРА ═══ -->
  <div class="product-layout">

    <!-- Изображение -->
    <div class="product-gallery">
      <div class="product-img-main">
        <?php if (!empty($product['image_main'])): ?>
          <img src="<?= APP_URL ?>/assets/images/products/<?= e($product['image_main']) ?>"
               alt="<?= e($product['name']) ?>">
        <?php else: ?>
          <div class="product-img-placeholder">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
          </div>
        <?php endif; ?>
      </div>
      <?php if (!empty($product['old_price']) && $product['old_price'] > $product['price']): ?>
        <?php $disc = round((1 - $product['price'] / $product['old_price']) * 100); ?>
        <span class="product-badge-sale">-<?= $disc ?>%</span>
      <?php endif; ?>
    </div>

    <!-- Информация -->
    <div class="product-info">
      <div class="product-brand"><?= e($product['brand_name'] ?? '') ?></div>
      <h1 class="product-name"><?= e($product['name']) ?></h1>

      <?php if ($product['avg_rating']): ?>
        <div class="product-rating">
          <span class="stars">
            <?php
            $r = (float)$product['avg_rating'];
            $f = (int)floor($r); $h = ($r - $f) >= 0.5 ? 1 : 0; $e = 5 - $f - $h;
            echo str_repeat('★', $f) . ($h ? '★' : '') . str_repeat('☆', $e);
            ?>
          </span>
          <span><?= number_format($product['avg_rating'], 1) ?></span>
          <a href="#reviews">(<?= (int)$product['review_count'] ?> пікір)</a>
        </div>
      <?php endif; ?>

      <?php if ($product['short_desc']): ?>
        <p class="product-short-desc"><?= e($product['short_desc']) ?></p>
      <?php endif; ?>

      <!-- Цена -->
      <div class="product-price-block">
        <span class="product-price"><?= price((float)$product['price']) ?></span>
        <?php if (!empty($product['old_price'])): ?>
          <span class="product-price-old"><?= price((float)$product['old_price']) ?></span>
        <?php endif; ?>
      </div>

      <!-- Склад -->
      <div class="product-stock <?= $product['stock_qty'] > 0 ? 'in-stock' : 'out-stock' ?>">
        <?php if ($product['stock_qty'] > 5): ?>
          ✓ Қоймада бар
        <?php elseif ($product['stock_qty'] > 0): ?>
          ⚠ Аз қалды: <?= (int)$product['stock_qty'] ?> дана
        <?php else: ?>
          ✕ Қоймада жоқ
        <?php endif; ?>
      </div>

      <!-- Действия -->
      <?php if ($product['stock_qty'] > 0): ?>
        <div class="product-actions">
          <div class="qty-wrap">
            <button class="qty-btn" data-dir="-1">−</button>
            <input type="number" class="qty-input" id="qty" value="1" min="1" max="<?= (int)$product['stock_qty'] ?>">
            <button class="qty-btn" data-dir="1">+</button>
          </div>
          <button class="btn btn-primary btn-lg"
                  data-action="add-to-cart"
                  data-id="<?= $pid ?>"
                  data-qty-source="qty">
            Себетке қосу
          </button>
          <button class="btn <?= $isFav ? 'btn-danger' : 'btn-outline' ?> product-fav-btn"
                  data-action="toggle-fav"
                  data-id="<?= $pid ?>">
            <?= $isFav ? '♥ Таңдаулыда' : '♡ Таңдаулыға' ?>
          </button>
        </div>
      <?php else: ?>
        <div class="alert alert-warning">Бұл тауар қазір қоймада жоқ</div>
      <?php endif; ?>

      <!-- Мета -->
      <div class="product-meta">
        <?php if ($product['sku']): ?>
          <div><span>Артикул:</span> <?= e($product['sku']) ?></div>
        <?php endif; ?>
        <div><span>Санат:</span> <a href="<?= APP_URL ?>/catalog/?category=<?= (int)$product['cat_id'] ?>"><?= e($product['cat_name']) ?></a></div>
        <?php if ($product['brand_name']): ?>
          <div><span>Бренд:</span> <?= e($product['brand_name']) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ═══ ОПИСАНИЕ ═══ -->
  <?php if ($product['description']): ?>
    <div class="product-desc-block">
      <h2>Сипаттама</h2>
      <div class="product-desc"><?= nl2br(e($product['description'])) ?></div>
    </div>
  <?php endif; ?>

  <!-- ═══ ОТЗЫВЫ ═══ -->
  <div class="reviews-block" id="reviews">
    <h2>Пікірлер <?php if ($reviews): ?><span class="reviews-count">(<?= count($reviews) ?>)</span><?php endif; ?></h2>

    <?php if ($reviewError): ?>
      <div class="alert alert-danger"><?= e($reviewError) ?></div>
    <?php endif; ?>

    <?php if ($reviews): ?>
      <div class="reviews-list">
        <?php foreach ($reviews as $rev): ?>
          <div class="review-item">
            <div class="review-head">
              <strong><?= e($rev['user_name']) ?></strong>
              <span class="stars">
                <?php
                $rr = (int)$rev['rating'];
                echo str_repeat('★', $rr) . str_repeat('☆', 5 - $rr);
                ?>
              </span>
              <span class="review-date"><?= date('d.m.Y', strtotime($rev['created_at'])) ?></span>
            </div>
            <?php if ($rev['title']): ?>
              <div class="review-title"><?= e($rev['title']) ?></div>
            <?php endif; ?>
            <?php if ($rev['body']): ?>
              <div class="review-body"><?= e($rev['body']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-muted" style="margin-bottom:24px">Әзірше пікірлер жоқ. Бірінші болыңыз!</p>
    <?php endif; ?>

    <!-- Форма отзыва -->
    <?php if (isLoggedIn() && !$hasReview): ?>
      <div class="review-form-block">
        <h3>Пікір қалдыру</h3>
        <form method="POST">
          <input type="hidden" name="action" value="review">
          <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
          <div class="form-group">
            <label class="form-label">Баға</label>
            <div class="star-picker">
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>">
                <label for="star<?= $i ?>">★</label>
              <?php endfor; ?>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="rev-title">Тақырып (міндетті емес)</label>
            <input type="text" class="form-control" id="rev-title" name="title" maxlength="200">
          </div>
          <div class="form-group">
            <label class="form-label" for="rev-body">Пікір мәтіні</label>
            <textarea class="form-control" id="rev-body" name="body" rows="4"></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Жіберу</button>
        </form>
      </div>
    <?php elseif (!isLoggedIn()): ?>
      <p class="text-muted"><a href="<?= APP_URL ?>/auth/login.php">Кіріңіз</a> — пікір қалдыру үшін авторизация қажет.</p>
    <?php endif; ?>
  </div>

  <!-- ═══ ПОХОЖИЕ ТОВАРЫ ═══ -->
  <?php if ($similar): ?>
    <div class="similar-block">
      <h2>Ұқсас тауарлар</h2>
      <div class="products-grid" style="grid-template-columns: repeat(4,1fr)">
        <?php foreach ($similar as $s): ?>
          <?php
          $su  = APP_URL . '/catalog/product.php?id=' . (int)$s['id'];
          $sn  = e($s['name']);
          $sb  = e($s['brand_name'] ?? '');
          $sp  = number_format((float)$s['price'], 0, '.', ' ') . ' ₸';
          $sop = !empty($s['old_price']) ? number_format((float)$s['old_price'], 0, '.', ' ') . ' ₸' : '';
          $sid2 = (int)$s['id'];
          ?>
          <div class="pcard">
            <div class="pcard__img">
              <a href="<?= $su ?>">
                <?php if (!empty($s['image_main'])): ?>
                  <img src="<?= APP_URL ?>/assets/images/products/<?= e($s['image_main']) ?>" alt="<?= $sn ?>" loading="lazy">
                <?php else: ?>
                  <div class="pcard__placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
                <?php endif; ?>
              </a>
            </div>
            <div class="pcard__body">
              <div class="pcard__brand"><?= $sb ?></div>
              <div class="pcard__name"><a href="<?= $su ?>"><?= $sn ?></a></div>
              <div class="pcard__price">
                <span class="pcard__price-cur"><?= $sp ?></span>
                <?php if ($sop): ?><span class="pcard__price-old"><?= $sop ?></span><?php endif; ?>
              </div>
              <button class="pcard__btn" data-action="add-to-cart" data-id="<?= $sid2 ?>">Себетке қосу</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
