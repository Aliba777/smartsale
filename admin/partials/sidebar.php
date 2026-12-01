<?php
$_cur = str_replace('\\','/',$_SERVER['PHP_SELF']);
$_adminLinks = [
    '/smartsale/admin/index.php'            => 'Дашборд',
    '/smartsale/admin/products/index.php'   => 'Тауарлар',
    '/smartsale/admin/categories/index.php' => 'Санаттар',
    '/smartsale/admin/orders/index.php'     => 'Тапсырыстар',
    '/smartsale/admin/users/index.php'      => 'Пайдаланушылар',
    '/smartsale/admin/reports/index.php'    => 'Аналитика',
];
?>
<aside class="admin-sidebar">
  <div class="admin-sidebar-title">Администратор</div>
  <nav class="admin-nav">
    <?php foreach ($_adminLinks as $href => $label):
        $active = (strpos($_cur, $href) !== false) ? 'active' : '';
    ?>
      <a href="<?= APP_URL . str_replace('/smartsale','',$href) ?>" class="admin-nav-link <?= $active ?>"><?= $label ?></a>
    <?php endforeach; ?>
    <div style="border-top:1px solid var(--border);margin-top:12px;padding-top:12px">
      <a href="<?= APP_URL ?>/" class="admin-nav-link">← Сайтқа оралу</a>
      <a href="<?= APP_URL ?>/auth/logout.php" class="admin-nav-link" style="color:var(--red)">Шығу</a>
    </div>
  </nav>
</aside>
