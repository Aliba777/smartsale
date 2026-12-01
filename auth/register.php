<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) { redirect('/'); }

$errors = [];
$vals   = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password']         ?? '';
    $pass2 = $_POST['password_confirm'] ?? '';

    $vals = compact('name', 'email', 'phone');

    if (mb_strlen($name) < 2)             $errors['name']  = 'Аты-жөніңізді енгізіңіз (кемінде 2 таңба).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email дұрыс форматта емес.';
    if (mb_strlen($pass) < 6)             $errors['password'] = 'Құпия сөз кемінде 6 таңбадан тұруы керек.';
    if ($pass !== $pass2)                 $errors['password_confirm'] = 'Құпия сөздер сәйкес келмейді.';

    if (empty($errors)) {
        $db = getDB();
        $stCheck = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stCheck->execute([$email]);
        if ($stCheck->fetchColumn()) {
            $errors['email'] = 'Бұл email тіркелген.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $db->prepare(
                'INSERT INTO users (role_id, name, email, password_hash, phone) VALUES (?,?,?,?,?)'
            )->execute([ROLE_CUSTOMER, $name, $email, $hash, $phone ?: null]);

            $uid = $db->lastInsertId();

            // Сразу логиним
            $_SESSION['user'] = [
                'id'      => $uid,
                'name'    => $name,
                'email'   => $email,
                'role_id' => ROLE_CUSTOMER,
            ];

            redirect('/');
        }
    }
}

$pageTitle = 'Тіркелу — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
  <h1>Тіркелу</h1>
  <p class="subtitle">Есептік жазба жасаңыз</p>

  <form method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <div class="form-group">
      <label class="form-label" for="name">Аты-жөні *</label>
      <input type="text" class="form-control <?= isset($errors['name']) ? 'is-error' : '' ?>"
             id="name" name="name" value="<?= e($vals['name']) ?>" required autocomplete="name">
      <?php if (isset($errors['name'])): ?>
        <div class="form-error"><?= e($errors['name']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="email">Email *</label>
      <input type="email" class="form-control <?= isset($errors['email']) ? 'is-error' : '' ?>"
             id="email" name="email" value="<?= e($vals['email']) ?>" required autocomplete="email">
      <?php if (isset($errors['email'])): ?>
        <div class="form-error"><?= e($errors['email']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="phone">Телефон</label>
      <input type="tel" class="form-control"
             id="phone" name="phone" value="<?= e($vals['phone']) ?>"
             placeholder="+7 700 000 0000" autocomplete="tel">
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Құпия сөз *</label>
      <input type="password" class="form-control <?= isset($errors['password']) ? 'is-error' : '' ?>"
             id="password" name="password" required autocomplete="new-password">
      <?php if (isset($errors['password'])): ?>
        <div class="form-error"><?= e($errors['password']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="password_confirm">Құпия сөзді растаңыз *</label>
      <input type="password" class="form-control <?= isset($errors['password_confirm']) ? 'is-error' : '' ?>"
             id="password_confirm" name="password_confirm" required autocomplete="new-password">
      <?php if (isset($errors['password_confirm'])): ?>
        <div class="form-error"><?= e($errors['password_confirm']) ?></div>
      <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Тіркелу</button>
  </form>

  <div class="divider">немесе</div>
  <p style="text-align:center;font-size:14px">
    Есептік жазбаңыз бар ма? <a href="<?= APP_URL ?>/auth/login.php">Кіру</a>
  </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
