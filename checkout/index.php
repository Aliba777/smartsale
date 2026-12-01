<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db  = getDB();
$uid = (int)$_SESSION['user']['id'];

// Получаем корзину
$stCart = $db->prepare('SELECT id FROM carts WHERE user_id = ? LIMIT 1');
$stCart->execute([$uid]);
$cartId = (int)$stCart->fetchColumn();

$items = [];
if ($cartId) {
    $stItems = $db->prepare(
        'SELECT ci.*, p.name, p.stock_qty, p.image_main, b.name AS brand_name
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         LEFT JOIN brands b ON b.id = p.brand_id
         WHERE ci.cart_id = ?'
    );
    $stItems->execute([$cartId]);
    $items = $stItems->fetchAll();
}

if (empty($items)) {
    redirect('/cart/');
}

$total  = array_sum(array_map(fn($i) => $i['price_snap'] * $i['quantity'], $items));
$errors = [];
$vals   = [
    'name'    => $_SESSION['user']['name'] ?? '',
    'phone'   => '',
    'city'    => 'Астана',
    'street'  => '',
    'apt'     => '',
    'postal'  => '',
    'payment' => 'cash',
    'comment' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $vals['name']    = trim($_POST['name']    ?? '');
    $vals['phone']   = trim($_POST['phone']   ?? '');
    $vals['city']    = trim($_POST['city']    ?? '');
    $vals['street']  = trim($_POST['street']  ?? '');
    $vals['apt']     = trim($_POST['apt']     ?? '');
    $vals['postal']  = trim($_POST['postal']  ?? '');
    $vals['payment'] = in_array($_POST['payment'] ?? '', ['cash','card_on_delivery']) ? $_POST['payment'] : 'cash';
    $vals['comment'] = trim($_POST['comment'] ?? '');

    if (mb_strlen($vals['name'])   < 2)  $errors['name']   = 'Аты-жөніңізді енгізіңіз.';
    if (mb_strlen($vals['phone'])  < 7)  $errors['phone']  = 'Телефон нөмірін енгізіңіз.';
    if (mb_strlen($vals['city'])   < 2)  $errors['city']   = 'Қаланы енгізіңіз.';
    if (mb_strlen($vals['street']) < 3)  $errors['street'] = 'Мекенжайды енгізіңіз.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Создаём заказ
            $db->prepare(
                'INSERT INTO orders
                   (user_id, status, total_amount, delivery_name, delivery_phone,
                    delivery_city, delivery_street, delivery_apt, delivery_postal,
                    comment, payment_method)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $uid, 'new', $total,
                $vals['name'], $vals['phone'],
                $vals['city'], $vals['street'],
                $vals['apt'] ?: null, $vals['postal'] ?: null,
                $vals['comment'] ?: null, $vals['payment'],
            ]);
            $orderId = (int)$db->lastInsertId();

            // Позиции + обновляем stock
            foreach ($items as $item) {
                $db->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, quantity, price_snap)
                     VALUES (?,?,?,?,?)'
                )->execute([
                    $orderId, $item['product_id'], $item['name'],
                    $item['quantity'], $item['price_snap'],
                ]);
                // Уменьшаем склад
                $db->prepare(
                    'UPDATE products
                     SET stock_qty      = GREATEST(0, stock_qty - ?),
                         purchase_count = purchase_count + ?
                     WHERE id = ?'
                )->execute([$item['quantity'], $item['quantity'], $item['product_id']]);

                logInteraction((int)$item['product_id'], 'purchase');
            }

            // Очищаем корзину
            $db->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);

            $db->commit();

            redirect('/account/orders.php?id=' . $orderId . '&success=1');

        } catch (Exception $ex) {
            $db->rollBack();
            $errors['general'] = 'Қате болды. Қайта көріңіз.';
            error_log('Checkout error: ' . $ex->getMessage());
        }
    }
}

$pageTitle = 'Тапсырыс беру — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding:32px 20px 48px">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Басты бет</a>
    <span class="breadcrumb-sep">/</span>
    <a href="<?= APP_URL ?>/cart/">Себет</a>
    <span class="breadcrumb-sep">/</span>
    <span class="current">Тапсырыс беру</span>
  </nav>

  <h1 style="margin-bottom:28px">Тапсырыс беру</h1>

  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <div class="checkout-layout">

    <!-- Форма -->
    <div class="checkout-form">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <!-- Контакты -->
        <div class="checkout-section">
          <h2>Байланыс деректері</h2>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Аты-жөні *</label>
              <input type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-error':'' ?>"
                     value="<?= e($vals['name']) ?>" required>
              <?php if (isset($errors['name'])): ?><div class="form-error"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Телефон *</label>
              <input type="tel" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-error':'' ?>"
                     value="<?= e($vals['phone']) ?>" placeholder="+7 700 000 0000" required>
              <?php if (isset($errors['phone'])): ?><div class="form-error"><?= e($errors['phone']) ?></div><?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Адрес -->
        <div class="checkout-section">
          <h2>Жеткізу мекенжайы</h2>
          <div class="form-group">
            <label class="form-label">Қала *</label>
            <input type="text" name="city" class="form-control <?= isset($errors['city']) ? 'is-error':'' ?>"
                   value="<?= e($vals['city']) ?>" required>
            <?php if (isset($errors['city'])): ?><div class="form-error"><?= e($errors['city']) ?></div><?php endif; ?>
          </div>
          <div class="form-group">
            <label class="form-label">Көше, үй *</label>
            <input type="text" name="street" class="form-control <?= isset($errors['street']) ? 'is-error':'' ?>"
                   value="<?= e($vals['street']) ?>" placeholder="ул. Абай, д. 12" required>
            <?php if (isset($errors['street'])): ?><div class="form-error"><?= e($errors['street']) ?></div><?php endif; ?>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Пәтер / кеңсе</label>
              <input type="text" name="apt" class="form-control" value="<?= e($vals['apt']) ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Пошта индексі</label>
              <input type="text" name="postal" class="form-control" value="<?= e($vals['postal']) ?>">
            </div>
          </div>
        </div>

        <!-- Оплата -->
        <div class="checkout-section">
          <h2>Төлем тәсілі</h2>
          <div class="payment-options">
            <label class="payment-option <?= $vals['payment']==='cash'?'active':'' ?>">
              <input type="radio" name="payment" value="cash" <?= $vals['payment']==='cash'?'checked':'' ?>>
              <div class="payment-option__body">
                <strong>Қолма-қол ақша</strong>
                <span>Жеткізуші келгенде төлеу</span>
              </div>
            </label>
            <label class="payment-option <?= $vals['payment']==='card_on_delivery'?'active':'' ?>">
              <input type="radio" name="payment" value="card_on_delivery" <?= $vals['payment']==='card_on_delivery'?'checked':'' ?>>
              <div class="payment-option__body">
                <strong>Жеткізуде картамен</strong>
                <span>POS-терминал арқылы</span>
              </div>
            </label>
          </div>
        </div>

        <!-- Комментарий -->
        <div class="checkout-section">
          <h2>Пікір / ескерту</h2>
          <div class="form-group">
            <textarea name="comment" class="form-control" rows="3"
                      placeholder="Тапсырысқа қосымша ескертулер..."><?= e($vals['comment']) ?></textarea>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">
          Тапсырысты растау — <?= price($total) ?>
        </button>
      </form>
    </div>

    <!-- Итог -->
    <div class="checkout-summary">
      <h2>Тапсырыс жиынтығы</h2>
      <?php foreach ($items as $item): ?>
        <div class="checkout-item">
          <div class="checkout-item__img">
            <?php if ($item['image_main']): ?>
              <img src="<?= APP_URL ?>/assets/images/products/<?= e($item['image_main']) ?>" alt="">
            <?php else: ?>
              <div class="checkout-item__no-img"></div>
            <?php endif; ?>
            <span class="checkout-item__qty"><?= (int)$item['quantity'] ?></span>
          </div>
          <div class="checkout-item__name"><?= e($item['name']) ?></div>
          <div class="checkout-item__price"><?= price((float)$item['price_snap'] * (int)$item['quantity']) ?></div>
        </div>
      <?php endforeach; ?>
      <div class="checkout-total">
        <span>Барлығы</span>
        <strong><?= price($total) ?></strong>
      </div>
      <div class="checkout-delivery">
        <span>Жеткізу</span>
        <strong style="color:var(--green)">Тегін</strong>
      </div>
    </div>

  </div>
</div>

<script>
document.querySelectorAll('.payment-option input').forEach(input => {
  input.addEventListener('change', () => {
    document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('active'));
    input.closest('.payment-option').classList.add('active');
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
