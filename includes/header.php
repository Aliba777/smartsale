<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$cartQty = cartCount();
$favQty  = favCount();
$user    = currentUser();

$db = getDB();
$navCats = $db->query(
    'SELECT id, name, slug FROM categories WHERE parent_id IS NULL AND is_active = 1 ORDER BY sort_order LIMIT 8'
)->fetchAll();

$currentUri = $_SERVER['REQUEST_URI'] ?? '/';
?>
<!DOCTYPE html>
<html lang="kk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? APP_NAME) ?></title>
  <meta name="description" content="<?= e($pageDesc ?? 'SmartSale AI — ақылды ұсынымдары бар интернет-дүкен') ?>">
  <meta name="csrf-token" content="<?= e($_SESSION['csrf_token'] ?? '') ?>">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<header class="site-header">
  <div class="container">
    <div class="header-top">

      <!-- Логотип -->
      <a href="<?= APP_URL ?>/" class="logo">
        <div class="logo-mark">
          <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        </div>
        SmartSale<span style="color:var(--blue)">AI</span>
      </a>

      <!-- Поиск -->
      <form class="search-form" action="<?= APP_URL ?>/catalog/search.php" method="GET">
        <input
          class="search-input"
          type="text"
          name="q"
          placeholder="Тауар іздеу..."
          value="<?= e($_GET['q'] ?? '') ?>"
          autocomplete="off"
        >
        <button class="search-btn" type="submit">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        </button>
      </form>

      <!-- Действия в шапке -->
      <div class="header-actions">

        <?php if ($user): ?>
          <a href="<?= APP_URL ?>/account/" class="hbtn">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <?= e(explode(' ', $user['name'])[0]) ?>
          </a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/auth/login.php" class="hbtn">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Кіру
          </a>
        <?php endif; ?>

        <a href="<?= APP_URL ?>/account/favorites.php" class="hbtn">
          <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          Таңдаулы
          <?php if ($favQty > 0): ?>
            <span class="hbtn-badge"><?= $favQty ?></span>
          <?php endif; ?>
        </a>

        <a href="<?= APP_URL ?>/cart/" class="hbtn">
          <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
          Себет
          <?php if ($cartQty > 0): ?>
            <span class="hbtn-badge"><?= $cartQty ?></span>
          <?php endif; ?>
        </a>

        <?php if (isAdmin()): ?>
          <a href="<?= APP_URL ?>/admin/" class="hbtn hbtn-admin">
            <svg viewBox="0 0 24 24"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
            Админ
          </a>
        <?php endif; ?>

      </div>
    </div>
  </div>

  <!-- Навигация по категориям -->
  <nav class="main-nav">
    <div class="container">
      <ul class="nav-list">
        <li>
          <a href="<?= APP_URL ?>/"
             class="<?= (rtrim($currentUri, '/') === '/smartsale' || rtrim($currentUri, '/') === '') ? 'active' : '' ?>">
            Басты бет
          </a>
        </li>
        <li>
          <a href="<?= APP_URL ?>/catalog/"
             class="<?= (strpos($currentUri, '/catalog/') !== false && strpos($currentUri, 'product') === false) ? 'active' : '' ?>">
            Каталог
          </a>
        </li>
        <?php foreach ($navCats as $cat): ?>
          <li>
            <a href="<?= APP_URL ?>/catalog/?category=<?= (int)$cat['id'] ?>"
               class="<?= (($_GET['category'] ?? '') == $cat['id']) ? 'active' : '' ?>">
              <?= e($cat['name']) ?>
            </a>
          </li>
        <?php endforeach; ?>
        <li>
          <a href="<?= APP_URL ?>/chatbot/"
             class="<?= (strpos($currentUri, '/chatbot/') !== false) ? 'active' : '' ?>">
            AI-кеңесші
          </a>
        </li>
      </ul>
    </div>
  </nav>
</header>

<main>
