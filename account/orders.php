<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db  = getDB();
$uid = (int)$_SESSION['user']['id'];

$statusLabel = [
    'new'        => 'Жаңа',
    'processing' => 'Өңделуде',
    'shipped'    => 'Жіберілді',
    'delivered'  => 'Жеткізілді',
    'cancelled'  => 'Бас тартылды',
];

// Детальный просмотр заказа
$viewId = (int)($_GET['id'] ?? 0);
$order  = null;
$orderItems = [];

if ($viewId > 0) {
    $stO = $db->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
    $stO->execute([$viewId, $uid]);
    $order = $stO->fetch();
    if ($order) {
        $stI = $db->prepare(
            'SELECT oi.*, p.image_main, p.slug
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?'
        );
        $stI->execute([$viewId]);
        $orderItems = $stI->fetchAll();
    }
}

// Список заказов
$orders = $db->prepare(
    'SELECT o.*, COUNT(oi.id) AS item_count
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.user_id = ?
     GROUP BY o.id
     ORDER BY o.created_at DESC'
);
$orders->execute([$uid]);
$orders = $orders->fetchAll();

$pageTitle = 'Тапсырыстарым — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding:32px 20px 48px">
  <div class="account-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="account-main">

      <?php if ($order): ?>
        <!-- ══ Детали заказа ══ -->
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px">
          <a href="<?= APP_URL ?>/account/orders.php" class="btn btn-outline btn-sm">← Артқа</a>
          <h1>Тапсырыс №<?= (int)$order['id'] ?></h1>
          <span class="status status-<?= e($order['status']) ?>"><?= $statusLabel[$order['status']] ?? $order['status'] ?></span>
        </div>

        <div class="account-card" style="margin-bottom:16px">
          <div class="order-detail-grid">
            <div>
              <div class="order-detail-label">Күні</div>
              <div><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></div>
            </div>
            <div>
              <div class="order-detail-label">Төлем</div>
              <div><?= $order['payment_method'] === 'cash' ? 'Қолма-қол' : 'Жеткізуде картамен' ?></div>
            </div>
            <div>
              <div class="order-detail-label">Жеткізу мекенжайы</div>
              <div><?= e($order['delivery_city']) ?>, <?= e($order['delivery_street']) ?><?= $order['delivery_apt'] ? ', ' . e($order['delivery_apt']) : '' ?></div>
            </div>
            <div>
              <div class="order-detail-label">Алушы</div>
              <div><?= e($order['delivery_name']) ?>, <?= e($order['delivery_phone']) ?></div>
            </div>
          </div>
        </div>

        <div class="account-card">
          <h2 style="margin-bottom:16px;font-size:1rem">Тауарлар</h2>
          <div class="order-items-list">
            <?php foreach ($orderItems as $item): ?>
              <div class="order-item-row">
                <div class="order-item-img">
                  <?php if ($item['image_main']): ?>
                    <img src="<?= APP_URL ?>/assets/images/products/<?= e($item['image_main']) ?>" alt="">
                  <?php else: ?>
                    <div class="order-item-no-img"></div>
                  <?php endif; ?>
                </div>
                <div class="order-item-name">
                  <?php if ($item['product_id']): ?>
                    <a href="<?= APP_URL ?>/catalog/product.php?id=<?= (int)$item['product_id'] ?>"><?= e($item['product_name']) ?></a>
                  <?php else: ?>
                    <?= e($item['product_name']) ?>
                  <?php endif; ?>
                </div>
                <div class="order-item-qty"><?= (int)$item['quantity'] ?> дана</div>
                <div class="order-item-price"><?= price((float)$item['price_snap'] * (int)$item['quantity']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="order-total-row">
            <span>Барлығы:</span>
            <strong><?= price((float)$order['total_amount']) ?></strong>
          </div>
        </div>

      <?php else: ?>
        <!-- ══ Список заказов ══ -->
        <h1 style="margin-bottom:24px">Тапсырыстарым</h1>

        <?php if (empty($orders)): ?>
          <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="2"/></svg>
            <p>Тапсырыстар жоқ</p>
            <a href="<?= APP_URL ?>/catalog/" class="btn btn-primary">Сатып алуға өту</a>
          </div>
        <?php else: ?>
          <div class="account-card">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>№</th>
                    <th>Күні</th>
                    <th>Тауарлар</th>
                    <th>Сомасы</th>
                    <th>Күйі</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($orders as $ord): ?>
                    <tr>
                      <td><strong>#<?= (int)$ord['id'] ?></strong></td>
                      <td><?= date('d.m.Y', strtotime($ord['created_at'])) ?></td>
                      <td><?= (int)$ord['item_count'] ?> дана</td>
                      <td><strong><?= price((float)$ord['total_amount']) ?></strong></td>
                      <td><span class="status status-<?= e($ord['status']) ?>"><?= $statusLabel[$ord['status']] ?? $ord['status'] ?></span></td>
                      <td><a href="?id=<?= (int)$ord['id'] ?>" class="btn btn-outline btn-xs">Көру</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
