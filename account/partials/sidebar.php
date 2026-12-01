<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$nav = [
    'index.php'     => ['Жеке кабинет',    'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
    'orders.php'    => ['Тапсырыстарым',   'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2 M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2 M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2'],
    'favorites.php' => ['Таңдаулылар',     'M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z'],
];
?>
<aside class="account-sidebar">
  <div class="account-user">
    <div class="account-avatar"><?= mb_substr($_SESSION['user']['name'], 0, 1) ?></div>
    <div>
      <div class="account-user-name"><?= e($_SESSION['user']['name']) ?></div>
      <div class="account-user-email"><?= e($_SESSION['user']['email']) ?></div>
    </div>
  </div>
  <nav class="account-nav">
    <?php foreach ($nav as $file => [$label, $path]): ?>
      <a href="<?= APP_URL ?>/account/<?= $file ?>"
         class="account-nav-link <?= $currentPage === $file ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="<?= $path ?>"/>
        </svg>
        <?= $label ?>
      </a>
    <?php endforeach; ?>
    <a href="<?= APP_URL ?>/auth/logout.php" class="account-nav-link account-nav-link--logout">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 M16 17l5-5-5-5 M21 12H9"/>
      </svg>
      Шығу
    </a>
  </nav>
</aside>
