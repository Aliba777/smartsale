<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db   = getDB();
$uid  = (int)$_SESSION['user']['id'];
$user = $db->prepare('SELECT * FROM users WHERE id = ?');
$user->execute([$uid]);
$user = $user->fetch();

$success = '';
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $name  = trim($_POST['name']  ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['new_password']     ?? '';
    $pass2 = $_POST['confirm_password'] ?? '';

    if (mb_strlen($name) < 2) $errors['name'] = 'Аты-жөні кемінде 2 таңба.';

    if ($pass !== '') {
        if (mb_strlen($pass) < 6) $errors['pass'] = 'Жаңа құпия сөз кемінде 6 таңба.';
        elseif ($pass !== $pass2) $errors['pass'] = 'Құпия сөздер сәйкес келмейді.';
    }

    if (empty($errors)) {
        if ($pass !== '') {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $db->prepare('UPDATE users SET name=?, phone=?, password_hash=?, updated_at=NOW() WHERE id=?')
               ->execute([$name, $phone ?: null, $hash, $uid]);
        } else {
            $db->prepare('UPDATE users SET name=?, phone=?, updated_at=NOW() WHERE id=?')
               ->execute([$name, $phone ?: null, $uid]);
        }
        $_SESSION['user']['name'] = $name;
        $user['name']  = $name;
        $user['phone'] = $phone;
        $success = 'Деректер сәтті сақталды.';
    }
}

// Статистика
$statsQ = $db->prepare(
    'SELECT
       (SELECT COUNT(*) FROM orders WHERE user_id=?) AS orders_count,
       (SELECT COUNT(*) FROM favorites WHERE user_id=?) AS fav_count,
       (SELECT COUNT(*) FROM reviews WHERE user_id=?) AS review_count'
);
$statsQ->execute([$uid, $uid, $uid]);
$stats = $statsQ->fetch();

$pageTitle = 'Жеке кабинет — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding:32px 20px 48px">
  <div class="account-layout">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="account-main">
      <h1 style="margin-bottom:24px">Жеке кабинет</h1>

      <!-- Статистика -->
      <div class="account-stats">
        <a href="<?= APP_URL ?>/account/orders.php" class="stat-card">
          <div class="stat-card__num"><?= (int)$stats['orders_count'] ?></div>
          <div class="stat-card__label">Тапсырыс</div>
        </a>
        <a href="<?= APP_URL ?>/account/favorites.php" class="stat-card">
          <div class="stat-card__num"><?= (int)$stats['fav_count'] ?></div>
          <div class="stat-card__label">Таңдаулы</div>
        </a>
        <div class="stat-card">
          <div class="stat-card__num"><?= (int)$stats['review_count'] ?></div>
          <div class="stat-card__label">Пікір</div>
        </div>
      </div>

      <!-- Форма редактирования -->
      <div class="account-card">
        <h2 style="margin-bottom:20px">Деректерді өңдеу</h2>

        <?php if ($success): ?>
          <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Аты-жөні *</label>
              <input type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-error' : '' ?>"
                     value="<?= e($user['name']) ?>" required>
              <?php if (isset($errors['name'])): ?><div class="form-error"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Телефон</label>
              <input type="tel" name="phone" class="form-control"
                     value="<?= e($user['phone'] ?? '') ?>" placeholder="+7 700 000 0000">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Email (өзгертуге болмайды)</label>
            <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
          </div>

          <hr style="border:none;border-top:1px solid var(--border);margin:20px 0">
          <h3 style="margin-bottom:16px;font-size:1rem">Құпия сөзді өзгерту</h3>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Жаңа құпия сөз</label>
              <input type="password" name="new_password"
                     class="form-control <?= isset($errors['pass']) ? 'is-error' : '' ?>"
                     autocomplete="new-password">
              <?php if (isset($errors['pass'])): ?><div class="form-error"><?= e($errors['pass']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Растау</label>
              <input type="password" name="confirm_password" class="form-control" autocomplete="new-password">
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Сақтау</button>
        </form>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
