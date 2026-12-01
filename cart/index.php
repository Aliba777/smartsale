<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// Получаем позиции корзины
function getCartItems(PDO $db): array {
    if (isLoggedIn()) {
        $uid = (int)$_SESSION['user']['id'];
        $st = $db->prepare(
            'SELECT ci.id AS item_id, ci.quantity, ci.price_snap,
                    p.id AS product_id, p.name, p.image_main, p.price, p.stock_qty,
                    b.name AS brand_name
             FROM carts c
             JOIN cart_items ci ON ci.cart_id = c.id
             JOIN products p ON p.id = ci.product_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE c.user_id = ?
             ORDER BY ci.added_at DESC'
        );
        $st->execute([$uid]);
        return $st->fetchAll();
    }
    // Гостевая корзина из сессии
    if (empty($_SESSION['cart'])) return [];
    $items = [];
    foreach ($_SESSION['cart'] as $pid => $qty) {
        $st = $db->prepare('SELECT p.*, b.name AS brand_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id WHERE p.id=? AND p.is_active=1');
        $st->execute([$pid]);
        $p = $st->fetch();
        if ($p) {
            $p['item_id']   = 'sess_' . $pid;
            $p['quantity']  = $qty;
            $p['price_snap']= $p['price'];
            $p['product_id']= $p['id'];
            $items[] = $p;
        }
    }
    return $items;
}

$items = getCartItems($db);
$total = array_sum(array_map(fn($i) => $i['price_snap'] * $i['quantity'], $items));

$pageTitle = 'Себет — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: 32px 20px 48px">

  <h1 style="margin-bottom:24px">Себет</h1>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
        <line x1="3" y1="6" x2="21" y2="6"/>
        <path d="M16 10a4 4 0 0 1-8 0"/>
      </svg>
      <p>Себет бос</p>
      <a href="<?= APP_URL ?>/catalog/" class="btn btn-primary">Каталогқа өту</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">

      <!-- Список товаров -->
      <div class="cart-items">
        <?php foreach ($items as $item): ?>
          <div class="cart-item" id="cart-item-<?= (int)$item['product_id'] ?>">

            <!-- Фото -->
            <div class="cart-item__img">
              <a href="<?= APP_URL ?>/catalog/product.php?id=<?= (int)$item['product_id'] ?>">
                <?php if ($item['image_main']): ?>
                  <img src="<?= APP_URL ?>/assets/images/products/<?= e($item['image_main']) ?>"
                       alt="<?= e($item['name']) ?>">
                <?php else: ?>
                  <div class="cart-item__placeholder">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="3" width="18" height="18" rx="2"/></svg>
                  </div>
                <?php endif; ?>
              </a>
            </div>

            <!-- Инфо -->
            <div class="cart-item__info">
              <div class="cart-item__brand"><?= e($item['brand_name'] ?? '') ?></div>
              <a class="cart-item__name"
                 href="<?= APP_URL ?>/catalog/product.php?id=<?= (int)$item['product_id'] ?>">
                <?= e($item['name']) ?>
              </a>
              <div class="cart-item__price-unit"><?= price((float)$item['price_snap']) ?> / дана</div>
            </div>

            <!-- Количество -->
            <div class="cart-item__qty">
              <button class="qty-btn" onclick="cartQty(<?= (int)$item['product_id'] ?>, -1)">−</button>
              <span class="qty-val" id="qval-<?= (int)$item['product_id'] ?>"><?= (int)$item['quantity'] ?></span>
              <button class="qty-btn" onclick="cartQty(<?= (int)$item['product_id'] ?>, 1)">+</button>
            </div>

            <!-- Сумма -->
            <div class="cart-item__sum" id="qsum-<?= (int)$item['product_id'] ?>">
              <?= price((float)$item['price_snap'] * (int)$item['quantity']) ?>
            </div>

            <!-- Удалить -->
            <button class="cart-item__remove" onclick="cartRemove(<?= (int)$item['product_id'] ?>)" title="Жою">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Итог -->
      <div class="cart-summary">
        <h2>Тапсырыс жиынтығы</h2>
        <div class="summary-row">
          <span>Тауарлар (<?= count($items) ?>)</span>
          <span id="cart-total"><?= price($total) ?></span>
        </div>
        <div class="summary-row">
          <span>Жеткізу</span>
          <span>Тегін</span>
        </div>
        <div class="summary-row summary-row--total">
          <span>Барлығы</span>
          <span id="cart-grand"><?= price($total) ?></span>
        </div>
        <a href="<?= APP_URL ?>/checkout/" class="btn btn-primary btn-block btn-lg" style="margin-top:16px">
          Тапсырыс беру
        </a>
        <a href="<?= APP_URL ?>/catalog/" class="btn btn-outline btn-block" style="margin-top:8px">
          Сатып алуды жалғастыру
        </a>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

function cartQty(pid, dir) {
  const valEl = document.getElementById('qval-' + pid);
  const sumEl = document.getElementById('qsum-' + pid);
  const cur   = parseInt(valEl.textContent);
  const nxt   = Math.max(1, cur + dir);

  fetch('/smartsale/api/cart.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({action: 'update', product_id: pid, quantity: nxt, csrf_token: CSRF})
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      valEl.textContent = d.quantity;
      sumEl.textContent = d.item_total;
      document.getElementById('cart-total').textContent = d.cart_total;
      document.getElementById('cart-grand').textContent = d.cart_total;
    }
  });
}

function cartRemove(pid) {
  fetch('/smartsale/api/cart.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({action: 'remove', product_id: pid, csrf_token: CSRF})
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      const el = document.getElementById('cart-item-' + pid);
      if (el) el.remove();
      document.getElementById('cart-total').textContent = d.cart_total;
      document.getElementById('cart-grand').textContent = d.cart_total;
      if (d.cart_count === 0) location.reload();
    }
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
