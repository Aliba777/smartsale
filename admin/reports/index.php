<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$db = getDB();

// Продажи по месяцам (последние 6)
$salesByMonth = $db->query(
    "SELECT DATE_FORMAT(created_at,'%Y-%m') AS month,
            COUNT(*) AS order_count,
            SUM(total_amount) AS revenue
     FROM orders WHERE status != 'cancelled'
     GROUP BY month ORDER BY month DESC LIMIT 6"
)->fetchAll();
$salesByMonth = array_reverse($salesByMonth);

// Топ категории
$topCats = $db->query(
    "SELECT c.name, SUM(oi.quantity) AS sold, SUM(oi.quantity*oi.price_snap) AS revenue
     FROM order_items oi
     JOIN products p ON p.id=oi.product_id
     JOIN categories c ON c.id=p.category_id
     JOIN orders o ON o.id=oi.order_id AND o.status != 'cancelled'
     GROUP BY c.id ORDER BY sold DESC LIMIT 8"
)->fetchAll();

// Топ товаров
$topProds = $db->query(
    "SELECT p.name, b.name AS brand, p.purchase_count,
            SUM(oi.quantity*oi.price_snap) AS revenue
     FROM products p
     LEFT JOIN brands b ON b.id=p.brand_id
     LEFT JOIN order_items oi ON oi.product_id=p.id
     LEFT JOIN orders o ON o.id=oi.order_id AND o.status != 'cancelled'
     GROUP BY p.id ORDER BY p.purchase_count DESC LIMIT 10"
)->fetchAll();

// Общий итог
$total = $db->query(
    "SELECT SUM(total_amount) AS revenue, COUNT(*) AS cnt
     FROM orders WHERE status != 'cancelled'"
)->fetch();

$pageTitle = 'Аналитика — Админ';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="container" style="padding:32px 20px 48px">
  <div class="admin-layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="admin-main">

      <h1 style="margin-bottom:24px">Аналитика</h1>

      <!-- Итоги -->
      <div class="admin-stats" style="margin-bottom:32px">
        <div class="admin-stat-card">
          <div class="admin-stat-num"><?= price((float)($total['revenue']??0)) ?></div>
          <div class="admin-stat-label">Жалпы түсім</div>
        </div>
        <div class="admin-stat-card">
          <div class="admin-stat-num"><?= (int)($total['cnt']??0) ?></div>
          <div class="admin-stat-label">Аяқталған тапсырыстар</div>
        </div>
        <?php if ($total['cnt'] > 0): ?>
        <div class="admin-stat-card">
          <div class="admin-stat-num"><?= price((float)$total['revenue'] / (int)$total['cnt']) ?></div>
          <div class="admin-stat-label">Орташа тапсырыс</div>
        </div>
        <?php endif; ?>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">

        <!-- По месяцам -->
        <div class="account-card">
          <h2 style="font-size:.95rem;margin-bottom:16px">Айлар бойынша сатылым</h2>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Ай</th><th>Тапсырыстар</th><th>Түсім</th></tr></thead>
              <tbody>
                <?php foreach ($salesByMonth as $row): ?>
                  <tr>
                    <td><?= e($row['month']) ?></td>
                    <td><?= (int)$row['order_count'] ?></td>
                    <td><?= price((float)$row['revenue']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if(empty($salesByMonth)): ?>
                  <tr><td colspan="3" style="text-align:center;color:var(--text-muted)">Деректер жоқ</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Топ категории -->
        <div class="account-card">
          <h2 style="font-size:.95rem;margin-bottom:16px">Санаттар бойынша сатылым</h2>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Санат</th><th>Дана</th><th>Түсім</th></tr></thead>
              <tbody>
                <?php foreach ($topCats as $row): ?>
                  <tr>
                    <td><?= e($row['name']) ?></td>
                    <td><?= (int)$row['sold'] ?></td>
                    <td><?= price((float)$row['revenue']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if(empty($topCats)): ?>
                  <tr><td colspan="3" style="text-align:center;color:var(--text-muted)">Деректер жоқ</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Топ товаров -->
      <div class="account-card">
        <h2 style="font-size:.95rem;margin-bottom:16px">Үздік тауарлар (сатылым бойынша)</h2>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Тауар</th><th>Бренд</th><th>Сатылды (дана)</th><th>Түсім</th></tr></thead>
            <tbody>
              <?php foreach ($topProds as $p): ?>
                <tr>
                  <td><?= e(mb_substr($p['name'],0,45)) ?></td>
                  <td><?= e($p['brand'] ?? '—') ?></td>
                  <td><?= (int)$p['purchase_count'] ?></td>
                  <td><?= price((float)($p['revenue']??0)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
