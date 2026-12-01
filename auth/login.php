<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) { redirect('/'); }

$error = '';
$email = '';
$next  = $_GET['next'] ?? '/';
// Только внутренние редиректы
if (!str_starts_with($next, '/')) $next = '/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $email = trim($_POST['email']    ?? '');
    $pass  = trim($_POST['password'] ?? '');

    if (!$email || !$pass) {
        $error = 'Email мен құпия сөзді енгізіңіз.';
    } else {
        $db = getDB();
        $st = $db->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $st->execute([$email]);
        $user = $st->fetch();

        if ($user && password_verify($pass, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'      => (int)$user['id'],
                'name'    => $user['name'],
                'email'   => $user['email'],
                'role_id' => (int)$user['role_id'],
            ];
            header('Location: ' . APP_URL . $next);
            exit;
        } else {
            $error = 'Email немесе құпия сөз қате.';
        }
    }
}

$pageTitle = 'Кіру — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
  <h1>Кіру</h1>
  <p class="subtitle">Есептік жазбаңызға кіріңіз</p>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <div class="form-group">
      <label class="form-label" for="email">Email</label>
      <input type="email" class="form-control" id="email" name="email"
             value="<?= e($email) ?>" required autocomplete="email">
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Құпия сөз</label>
      <input type="password" class="form-control" id="password" name="password"
             required autocomplete="current-password">
    </div>

    <button type="submit" class="btn btn-primary btn-block">Кіру</button>
  </form>

  <div class="divider">немесе</div>
  <p style="text-align:center;font-size:14px">
    Есептік жазбаңыз жоқ па? <a href="<?= APP_URL ?>/auth/register.php">Тіркелу</a>
  </p>

  <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted)">
    <strong>Демо аккаунттар:</strong><br>
    admin@smartsale.kz / admin123 (Админ)<br>
    aigerkm@example.kz / customer1 (Сатып алушы)
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
