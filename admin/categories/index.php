<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$db  = getDB();
$msg = '';
$errors = [];
$edit = null;

if (isset($_GET['edit'])) {
    $st = $db->prepare('SELECT * FROM categories WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
if (isset($_GET['toggle'])) {
    $db->prepare('UPDATE categories SET is_active=1-is_active WHERE id=?')->execute([(int)$_GET['toggle']]);
    $msg = 'Санат күйі өзгертілді.';
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkCsrf();
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $eid  = (int)($_POST['edit_id'] ?? 0);
    if (mb_strlen($name) < 2) $errors['name'] = 'Атауы міндетті.';
    if (empty($errors)) {
        $slug = mb_strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/','-',$name),'-'));
        if ($eid > 0) {
            $db->prepare('UPDATE categories SET name=?,description=?,slug=? WHERE id=?')
               ->execute([$name, $desc?:null, $slug, $eid]);
            $msg = 'Санат сақталды.';
        } else {
            $db->prepare('INSERT INTO categories (name,description,slug) VALUES (?,?,?)')
               ->execute([$name, $desc?:null, $slug]);
            $msg = 'Санат қосылды.';
        }
        $edit = null;
    }
}

$cats = $db->query('SELECT c.*,COUNT(p.id) AS cnt
    FROM categories c
    LEFT JOIN products p ON p.category_id=c.id AND p.is_active=1
    GROUP BY c.id ORDER BY c.sort_order,c.name')->fetchAll();

$pageTitle = 'Санаттар — Админ';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="container" style="padding:28px 20px 48px">
  <div class="admin-layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="admin-main">

      <h1 style="margin-bottom:20px">Санаттар</h1>
      <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">

        <div class="account-card" style="padding:0;overflow:hidden">
          <div class="table-wrap">
            <table>
              <thead><tr><th>ID</th><th>Атауы</th><th>Тауарлар</th><th>Күй</th><th>Әрекет</th></tr></thead>
              <tbody>
                <?php foreach ($cats as $cat): ?>
                  <tr>
                    <td style="color:var(--text-muted);font-size:12px"><?= (int)$cat['id'] ?></td>
                    <td style="font-weight:500"><?= e($cat['name']) ?></td>
                    <td><?= (int)$cat['cnt'] ?></td>
                    <td><?= $cat['is_active']
                      ? '<span class="status status-delivered">Белсенді</span>'
                      : '<span class="status status-cancelled">Өшірілген</span>' ?></td>
                    <td style="display:flex;gap:6px">
                      <a href="?edit=<?= (int)$cat['id'] ?>" class="btn btn-outline btn-xs">Өңдеу</a>
                      <a href="?toggle=<?= (int)$cat['id'] ?>"
                         class="btn btn-xs" style="background:var(--bg);border:1px solid var(--border-dark);border-radius:4px"
                         onclick="return confirm('Күйді өзгерту?')">
                        <?= $cat['is_active']?'Өшіру':'Қосу' ?>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="account-card">
          <h2 style="font-size:.95rem;margin-bottom:16px"><?= $edit ? 'Санатты өңдеу' : 'Жаңа санат қосу' ?></h2>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <?php if ($edit): ?><input type="hidden" name="edit_id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
            <div class="form-group">
              <label class="form-label">Атауы *</label>
              <input type="text" name="name" class="form-control <?= isset($errors['name'])?'is-error':'' ?>"
                     value="<?= e($edit['name'] ?? '') ?>" required>
              <?php if (isset($errors['name'])): ?><div class="form-error"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Сипаттама</label>
              <textarea name="description" class="form-control" rows="3"><?= e($edit['description'] ?? '') ?></textarea>
            </div>
            <div style="display:flex;gap:8px">
              <button type="submit" class="btn btn-primary btn-sm">Сақтау</button>
              <?php if ($edit): ?>
                <a href="<?= APP_URL ?>/admin/categories/" class="btn btn-outline btn-sm">Бас тарту</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
