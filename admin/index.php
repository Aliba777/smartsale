<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();

$stats = $db->query('SELECT
    (SELECT COUNT(*) FROM users WHERE role_id=2)        AS users,
    (SELECT COUNT(*) FROM products WHERE is_active=1)   AS products,
    (SELECT COUNT(*) FROM orders)                       AS orders,
    (SELECT COUNT(*) FROM orders WHERE status="new")    AS new_orders,
    (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != "cancelled") AS revenue
')->fetch();

$lastOrders = $db->query('SELECT o.*, u.name AS uname
    FROM orders o LEFT JOIN users u ON u.id=o.user_id
    ORDER BY o.created_at DESC LIMIT 8')->fetchAll();

$topProducts = $db->query('SELECT p.name, p.purchase_count, p.price, b.name AS brand_name
    FROM products p LEFT JOIN brands b ON b.id=p.brand_id
    ORDER BY p.purchase_count DESC LIMIT 5')->fetchAll();

$statusLabel = [
    'new'=>'Жаңа','processing'=>'Өңделуде',
    'shipped'=>'Жіберілді','delivered'=>'Жеткізілді','cancelled'=>'Бас тартылды'
];

$pageTitle = 'Дашборд — Админ';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding:28px 20px 48px">
  <div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <div class="admin-main">

      <h1 style="margin-bottom:24px">Дашборд</h1>

      <div class="admin-stats">
        <div class="admin-stat-card">
          <div class="admin-stat-num"><?= number_format((int)$stats['users']) ?></div>
          <div class="admin-stat-label">Пайдаланушылар</div>
        </div>
        <div class="admin-stat-card">
          <div class="admin-stat-num"><?= number_format((int)$stats['products']) ?></div>
          <div class="admin-stat-label">Тауарлар</div>
        </div>
        <div class="admin-stat-card">
          <div class="admin-stat-num"><?= number_format((int)$stats['orders']) ?></div>
          <div class="admin-stat-label">Тапсырыстар</div>
        </div>
        <div class="admin-stat-card admin-stat-card--accent">
          <div class="admin-stat-num"><?= (int)$stats['new_orders'] ?></div>
          <div class="admin-stat-label">Жаңа тапсырыстар</div>
        </div>
        <div class="admin-stat-card">
          <div class="admin-stat-num" style="font-size:1.1rem"><?= price((float)$stats['revenue']) ?></div>
          <div class="admin-stat-label">Жалпы түсім</div>
        </div>
      </div>

      <div class="admin-two-col">
        <div class="account-card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h2 style="font-size:1rem">Соңғы тапсырыстар</h2>
            <a href="<?= APP_URL ?>/admin/orders/" class="btn btn-outline btn-xs">Барлығы</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Сатып алушы</th><th>Сомасы</th><th>Күйі</th></tr></thead>
              <tbody>
                <?php foreach ($lastOrders as $ord): ?>
                  <tr>
                    <td><a href="<?= APP_URL ?>/admin/orders/?id=<?= (int)$ord['id'] ?>">#<?= (int)$ord['id'] ?></a></td>
                    <td><?= e($ord['uname'] ?? $ord['delivery_name']) ?></td>
                    <td><?= price((float)$ord['total_amount']) ?></td>
                    <td><span class="status status-<?= e($ord['status']) ?>"><?= $statusLabel[$ord['status']] ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="account-card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h2 style="font-size:1rem">Үздік тауарлар</h2>
            <a href="<?= APP_URL ?>/admin/products/" class="btn btn-outline btn-xs">Барлығы</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Тауар</th><th>Сатылды</th><th>Баға</th></tr></thead>
              <tbody>
                <?php foreach ($topProducts as $p): ?>
                  <tr>
                    <td>
                      <div style="font-size:11px;color:var(--text-light)"><?= e($p['brand_name']??'') ?></div>
                      <?= e(mb_substr($p['name'],0,38)) ?>
                    </td>
                    <td><?= (int)$p['purchase_count'] ?></td>
                    <td><?= price((float)$p['price']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
