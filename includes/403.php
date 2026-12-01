<?php
$pageTitle = '403 — Рұқсат жоқ';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container" style="padding:80px 20px;text-align:center">
  <div style="font-size:48px;margin-bottom:16px">🔒</div>
  <h1 style="margin-bottom:12px">403 — Рұқсат жоқ</h1>
  <p style="color:var(--text-muted);margin-bottom:24px">Бұл бетке кіруге рұқсатыңыз жоқ.</p>
  <a href="<?= APP_URL ?>/" class="btn btn-primary">Басты бетке оралу</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
