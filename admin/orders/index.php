<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$db  = getDB();
$msg = '';

$statusLabel = [
    'new'=>'Жаңа','processing'=>'Өңделуде',
    'shipped'=>'Жіберілді','delivered'=>'Жеткізілді','cancelled'=>'Бас тартылды'
];

// Смена статуса
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['change_status'])) {
    checkCsrf();
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['status'] ?? '';
    if (array_key_exists($status, $statusLabel)) {
        $db->prepare('UPDATE orders SET status=?,updated_at=NOW() WHERE id=?')->execute([$status,$oid]);
        $msg = 'Күй өзгертілді.';
    }
}

// Просмотр одного заказа
$viewId = (int)($_GET['id'] ?? 0);
$order  = null;
$orderItems = [];
if ($viewId > 0) {
    $stO = $db->prepare('SELECT o.*,u.name AS uname,u.email AS uemail
        FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?');
    $stO->execute([$viewId]);
    $order = $stO->fetch();
    if ($order) {
        $stI = $db->prepare('SELECT oi.*,p.image_main
            FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id
            WHERE oi.order_id=?');
        $stI->execute([$viewId]);
        $orderItems = $stI->fetchAll();
    }
}

// Список с фильтром
$filterStatus = $_GET['status'] ?? '';
$page  = max(1,(int)($_GET['page'] ?? 1));
$per   = 20;
$where = ['1=1']; $params = [];
if ($filterStatus && array_key_exists($filterStatus,$statusLabel)) {
    $where[] = 'o.status=?'; $params[] = $filterStatus;
}
$w = 'WHERE '.implode(' AND ',$where);
$stC = $db->prepare("SELECT COUNT(*) FROM orders o $w");
$stC->execute($params);
$total = (int)$stC->fetchColumn();
$pages = max(1,(int)ceil($total/$per));
$stO2  = $db->prepare("SELECT o.*,u.name AS uname
    FROM orders o LEFT JOIN users u ON u.id=o.user_id
    $w ORDER BY o.created_at DESC
    LIMIT $per OFFSET ".(($page-1)*$per));
$stO2->execute($params);
$orders = $stO2->fetchAll();

$pageTitle = 'Тапсырыстар — Админ';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="container" style="padding:28px 20px 48px">
  <div class="admin-layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="admin-main">

      <?php if ($order): ?>
        <!-- ══ Детали заказа ══ -->
        <div style="display:flex;gap:12px;align-items:center;margin-bottom:20px">
          <a href="<?= APP_URL ?>/admin/orders/" class="btn btn-outline btn-sm">← Артқа</a>
          <h1>Тапсырыс #<?= (int)$order['id'] ?></h1>
          <span class="status status-<?= e($order['status']) ?>"><?= $statusLabel[$order['status']] ?></span>
        </div>
        <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
          <div class="account-card">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:10px">Сатып алушы</div>
            <p style="font-weight:600"><?= e($order['uname'] ?? 'Қонақ') ?></p>
            <?php if ($order['uemail']): ?><p style="color:var(--text-muted);font-size:13px"><?= e($order['uemail']) ?></p><?php endif; ?>
            <p style="margin-top:4px"><?= e($order['delivery_name']) ?></p>
            <p><?= e($order['delivery_phone']) ?></p>
          </div>
          <div class="account-card">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:10px">Жеткізу</div>
            <p><?= e($order['delivery_city']) ?>, <?= e($order['delivery_street']) ?>
               <?= $order['delivery_apt'] ? ', кв. '.e($order['delivery_apt']) : '' ?></p>
            <p style="margin-top:4px">Төлем: <?= $order['payment_method']==='cash' ? 'Қолма-қол' : 'Картамен' ?></p>
            <p style="font-size:12px;color:var(--text-muted)"><?= date('d.m.Y H:i',strtotime($order['created_at'])) ?></p>
            <?php if ($order['comment']): ?>
              <p style="margin-top:6px;padding:8px;background:var(--bg);border-radius:4px;font-size:13px"><?= e($order['comment']) ?></p>
            <?php endif; ?>
          </div>
        </div>

        <div class="account-card" style="margin-bottom:16px">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:12px">Тауарлар</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Тауар</th><th>Дана</th><th>Баға</th><th>Сомасы</th></tr></thead>
              <tbody>
                <?php foreach ($orderItems as $oi): ?>
                  <tr>
                    <td><?= e($oi['product_name']) ?></td>
                    <td><?= (int)$oi['quantity'] ?></td>
                    <td><?= price((float)$oi['price_snap']) ?></td>
                    <td><strong><?= price((float)$oi['price_snap']*(int)$oi['quantity']) ?></strong></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="text-align:right;padding:12px 0 0;font-size:1rem;font-weight:700;border-top:1px solid var(--border)">
            Барлығы: <?= price((float)$order['total_amount']) ?>
          </div>
        </div>

        <div class="account-card">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:12px">Күйді өзгерту</div>
          <form method="POST" style="display:flex;gap:10px;align-items:center">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
            <select name="status" class="form-control" style="max-width:220px">
              <?php foreach ($statusLabel as $val=>$lbl): ?>
                <option value="<?= $val ?>" <?= $order['status']===$val?'selected':'' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
            <button name="change_status" class="btn btn-primary">Сақтау</button>
          </form>
        </div>

      <?php else: ?>
        <!-- ══ Список заказов ══ -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:10px">
          <h1>Тапсырыстар <span style="font-size:1rem;font-weight:400;color:var(--text-muted)">(<?= $total ?>)</span></h1>
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            <a href="?" class="btn btn-sm <?= !$filterStatus?'btn-primary':'btn-outline' ?>">Барлығы</a>
            <?php foreach ($statusLabel as $val=>$lbl): ?>
              <a href="?status=<?= $val ?>" class="btn btn-sm <?= $filterStatus===$val?'btn-primary':'btn-outline' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

        <div class="account-card" style="padding:0;overflow:hidden">
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Күні</th><th>Сатып алушы</th><th>Сомасы</th><th>Күйі</th><th></th></tr></thead>
              <tbody>
                <?php if (empty($orders)): ?>
                  <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-muted)">Тапсырыс жоқ</td></tr>
                <?php endif; ?>
                <?php foreach ($orders as $ord): ?>
                  <tr>
                    <td><strong>#<?= (int)$ord['id'] ?></strong></td>
                    <td style="font-size:13px"><?= date('d.m.Y H:i',strtotime($ord['created_at'])) ?></td>
                    <td><?= e($ord['uname'] ?? $ord['delivery_name']) ?></td>
                    <td><strong><?= price((float)$ord['total_amount']) ?></strong></td>
                    <td><span class="status status-<?= e($ord['status']) ?>"><?= $statusLabel[$ord['status']] ?></span></td>
                    <td><a href="?id=<?= (int)$ord['id'] ?>" class="btn btn-outline btn-xs">Көру / Өзгерту</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if ($pages>1): ?>
            <div class="pagination" style="margin:16px">
              <?php for ($i=1;$i<=$pages;$i++): ?>
                <a href="?page=<?=$i?>&status=<?=urlencode($filterStatus)?>"
                   class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
