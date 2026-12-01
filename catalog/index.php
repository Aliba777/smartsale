<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// ── Параметры фильтра и сортировки ───────────────────────
$search   = trim($_GET['q']          ?? '');
$catId    = (int)($_GET['category']  ?? 0);
$brandId  = (int)($_GET['brand']     ?? 0);
$priceMin = (int)($_GET['price_min'] ?? 0);
$priceMax = (int)($_GET['price_max'] ?? 0);
$sort     = $_GET['sort'] ?? 'popular';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = PRODUCTS_PER_PAGE;

// Допустимые значения сортировки
$sortOptions = [
    'popular' => 'p.purchase_count DESC, p.view_count DESC',
    'new'     => 'p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating'  => 'p.avg_rating DESC',
];
$orderBy = $sortOptions[$sort] ?? $sortOptions['popular'];

// ── Строим WHERE ──────────────────────────────────────────
$where  = ['p.is_active = 1', 'p.stock_qty > 0'];
$params = [];

if ($search !== '') {
    $where[]  = '(p.name LIKE ? OR p.short_desc LIKE ? OR b.name LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";

    // Логируем поиск
    try {
        $uid = isLoggedIn() ? (int)$_SESSION['user']['id'] : null;
        $sid = session_id();
        $stLog = $db->prepare('INSERT INTO search_history (user_id, session_id, query) VALUES (?,?,?)');
        $stLog->execute([$uid, $sid, $search]);
    } catch (Exception $e) {}
}

if ($catId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $catId;
}
if ($brandId > 0) {
    $where[]  = 'p.brand_id = ?';
    $params[] = $brandId;
}
if ($priceMin > 0) {
    $where[]  = 'p.price >= ?';
    $params[] = $priceMin;
}
if ($priceMax > 0) {
    $where[]  = 'p.price <= ?';
    $params[] = $priceMax;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

// ── Общее количество ──────────────────────────────────────
$countSql = "SELECT COUNT(*) FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             $whereSql";
$stCount = $db->prepare($countSql);
$stCount->execute($params);
$total = (int)$stCount->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);

// ── Сами товары ───────────────────────────────────────────
$offset  = ($page - 1) * $perPage;
$sql = "SELECT p.*, b.name AS brand_name, c.name AS cat_name
        FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        LEFT JOIN categories c ON c.id = p.category_id
        $whereSql
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset";
$stProd = $db->prepare($sql);
$stProd->execute($params);
$products = $stProd->fetchAll();

// ── Список категорий для фильтра ──────────────────────────
$allCats = $db->query(
    'SELECT c.id, c.name, COUNT(p.id) AS cnt
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     WHERE c.is_active = 1
     GROUP BY c.id ORDER BY c.sort_order'
)->fetchAll();

// ── Список брендов для фильтра ────────────────────────────
$allBrands = $db->query(
    'SELECT b.id, b.name, COUNT(p.id) AS cnt
     FROM brands b
     LEFT JOIN products p ON p.brand_id = b.id AND p.is_active = 1
     WHERE b.is_active = 1
     GROUP BY b.id ORDER BY b.name'
)->fetchAll();

// ── Текущая категория ─────────────────────────────────────
$currentCat = null;
if ($catId > 0) {
    $stCat = $db->prepare('SELECT * FROM categories WHERE id = ?');
    $stCat->execute([$catId]);
    $currentCat = $stCat->fetch();
}

// ── Строим URL для пагинации ──────────────────────────────
function buildUrl(array $overrides = []): string {
    $params = array_merge($_GET, $overrides);
    unset($params['page']);
    if (isset($overrides['page'])) $params['page'] = $overrides['page'];
    return '?' . http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== '0' && $v !== 0));
}

$pageTitle = $currentCat ? e($currentCat['name']) . ' — SmartSale AI' : ($search ? 'Іздеу: ' . e($search) : 'Каталог — SmartSale AI');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Басты бет</a>
    <span class="breadcrumb-sep">/</span>
    <?php if ($currentCat): ?>
      <a href="<?= APP_URL ?>/catalog/">Каталог</a>
      <span class="breadcrumb-sep">/</span>
      <span class="current"><?= e($currentCat['name']) ?></span>
    <?php elseif ($search): ?>
      <a href="<?= APP_URL ?>/catalog/">Каталог</a>
      <span class="breadcrumb-sep">/</span>
      <span class="current">Іздеу: «<?= e($search) ?>»</span>
    <?php else: ?>
      <span class="current">Каталог</span>
    <?php endif; ?>
  </nav>
</div>

<div class="container" style="padding-bottom: 48px">
  <div class="catalog-layout">

    <!-- ═══ ФИЛЬТР БОКОВАЯ ПАНЕЛЬ ═══ -->
    <aside class="catalog-sidebar">
      <form method="GET" action="">
        <?php if ($search): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>

        <div class="filter-block">
          <div class="filter-title">Санат</div>
          <ul class="filter-list">
            <li>
              <a href="<?= APP_URL ?>/catalog/<?= $search ? '?q=' . urlencode($search) : '' ?>"
                 class="filter-link <?= $catId === 0 ? 'active' : '' ?>">
                Барлығы
              </a>
            </li>
            <?php foreach ($allCats as $cat): ?>
              <li>
                <a href="<?= buildUrl(['category' => $cat['id']]) ?>"
                   class="filter-link <?= $catId === (int)$cat['id'] ? 'active' : '' ?>">
                  <?= e($cat['name']) ?>
                  <span class="filter-count"><?= (int)$cat['cnt'] ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="filter-block">
          <div class="filter-title">Баға, ₸</div>
          <div class="price-range">
            <input type="number" name="price_min" class="form-control" placeholder="Бастап"
                   value="<?= $priceMin ?: '' ?>" min="0">
            <span>—</span>
            <input type="number" name="price_max" class="form-control" placeholder="Дейін"
                   value="<?= $priceMax ?: '' ?>" min="0">
          </div>
        </div>

        <div class="filter-block">
          <div class="filter-title">Бренд</div>
          <ul class="filter-list">
            <?php foreach ($allBrands as $brand): ?>
              <li>
                <label class="filter-check">
                  <input type="radio" name="brand"
                         value="<?= (int)$brand['id'] ?>"
                         <?= $brandId === (int)$brand['id'] ? 'checked' : '' ?>>
                  <?= e($brand['name']) ?>
                  <span class="filter-count"><?= (int)$brand['cnt'] ?></span>
                </label>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <?php if ($catId): ?><input type="hidden" name="category" value="<?= $catId ?>"><?php endif; ?>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">

        <button type="submit" class="btn btn-primary btn-block">Сүзгілеу</button>
        <?php if ($catId || $brandId || $priceMin || $priceMax): ?>
          <a href="<?= APP_URL ?>/catalog/<?= $search ? '?q=' . urlencode($search) : '' ?>"
             class="btn btn-outline btn-block" style="margin-top:8px">Тазалау</a>
        <?php endif; ?>
      </form>
    </aside>

    <!-- ═══ ОСНОВНОЙ КОНТЕНТ ═══ -->
    <div class="catalog-main">

      <!-- Шапка с сортировкой -->
      <div class="catalog-head">
        <div class="catalog-count">
          <?php if ($search): ?>
            «<?= e($search) ?>» бойынша <?= $total ?> тауар табылды
          <?php else: ?>
            <?= $total ?> тауар
          <?php endif; ?>
        </div>
        <div class="catalog-sort">
          <span>Сұрыптау:</span>
          <?php
          $sortLabels = [
              'popular'    => 'Танымал',
              'new'        => 'Жаңасы',
              'price_asc'  => 'Арзан алдымен',
              'price_desc' => 'Қымбат алдымен',
              'rating'     => 'Рейтинг',
          ];
          foreach ($sortLabels as $key => $label): ?>
            <a href="<?= buildUrl(['sort' => $key]) ?>"
               class="sort-link <?= $sort === $key ? 'active' : '' ?>">
              <?= $label ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Товары -->
      <?php if (empty($products)): ?>
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <p>Тауар табылмады</p>
          <a href="<?= APP_URL ?>/catalog/" class="btn btn-outline btn-sm">Сүзгіні тазалау</a>
        </div>
      <?php else: ?>
        <div class="products-grid">
          <?php foreach ($products as $p): echo renderCatalogCard($p); endforeach; ?>
        </div>

        <!-- Пагинация -->
        <?php if ($pages > 1): ?>
          <div class="pagination">
            <?php if ($page > 1): ?>
              <a href="<?= buildUrl(['page' => $page - 1]) ?>" class="page-btn">&laquo;</a>
            <?php endif; ?>
            <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
              <a href="<?= buildUrl(['page' => $i]) ?>"
                 class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?>
              <a href="<?= buildUrl(['page' => $page + 1]) ?>" class="page-btn">&raquo;</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
function renderCatalogCard(array $p): string {
    $url      = APP_URL . '/catalog/product.php?id=' . (int)$p['id'];
    $name     = htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');
    $brand    = htmlspecialchars($p['brand_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $priceCur = number_format((float)$p['price'], 0, '.', ' ') . ' ₸';
    $priceOld = !empty($p['old_price']) ? number_format((float)$p['old_price'], 0, '.', ' ') . ' ₸' : '';
    $rating   = (float)($p['avg_rating'] ?? 0);
    $reviews  = (int)($p['review_count'] ?? 0);
    $pid      = (int)$p['id'];
    $stock    = (int)$p['stock_qty'];

    $badgeHtml = '';
    if (!empty($p['old_price']) && (float)$p['old_price'] > (float)$p['price']) {
        $disc = round((1 - (float)$p['price'] / (float)$p['old_price']) * 100);
        $badgeHtml = "<span class=\"pcard__badge pcard__badge--sale\">-{$disc}%</span>";
    }

    $stars = '';
    if ($rating > 0) {
        $full = (int)floor($rating); $half = ($rating - $full) >= 0.5 ? 1 : 0; $empty = 5 - $full - $half;
        $stars .= str_repeat('★', $full) . ($half ? '★' : '') . str_repeat('☆', $empty);
    }
    $ratingHtml = $rating > 0
        ? "<div class=\"pcard__rating\"><span class=\"stars\">{$stars}</span><span>({$reviews})</span></div>"
        : '';
    $oldHtml = $priceOld ? "<span class=\"pcard__price-old\">{$priceOld}</span>" : '';

    $imgHtml = '<div class="pcard__placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>';
    if (!empty($p['image_main'])) {
        $src = htmlspecialchars(APP_URL . '/assets/images/products/' . $p['image_main'], ENT_QUOTES, 'UTF-8');
        $imgHtml = "<img src=\"{$src}\" alt=\"{$name}\" loading=\"lazy\">";
    }

    $stockHtml = $stock <= 5 ? "<span class=\"stock-low\">Аз қалды: {$stock} дана</span>" : '';

    return <<<HTML
<div class="pcard">
  <div class="pcard__img">
    <a href="{$url}">{$imgHtml}</a>
    {$badgeHtml}
    <button class="pcard__fav" data-action="toggle-fav" data-id="{$pid}" title="Таңдаулыға қосу">
      <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
    </button>
  </div>
  <div class="pcard__body">
    <div class="pcard__brand">{$brand}</div>
    <div class="pcard__name"><a href="{$url}">{$name}</a></div>
    {$ratingHtml}
    {$stockHtml}
    <div class="pcard__price">
      <span class="pcard__price-cur">{$priceCur}</span>
      {$oldHtml}
    </div>
    <button class="pcard__btn" data-action="add-to-cart" data-id="{$pid}">Себетке қосу</button>
  </div>
</div>
HTML;
}
?>
