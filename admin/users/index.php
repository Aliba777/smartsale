<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$db  = getDB();
$msg = '';

if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    if ($tid !== (int)$_SESSION['user']['id']) {
        $db->prepare('UPDATE users SET is_active=1-is_active WHERE id=?')->execute([$tid]);
        $msg = 'Пайдаланушы күйі өзгертілді.';
    }
}

$q    = trim($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page'] ?? 1));
$per  = 20;
$where = ['1=1']; $params = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%";
}
$w = 'WHERE '.implode(' AND ',$where);
$stC = $db->prepare("SELECT COUNT(*) FROM users u $w");
$stC->execute($params);
$total = (int)$stC->fetchColumn();
$pages = max(1,(int)ceil($total/$per));
$stU = $db->prepare("SELECT u.*,r.label AS role_label
    FROM users u JOIN roles r ON r.id=u.role_id
    $w ORDER BY u.created_at DESC
    LIMIT $per OFFSET ".(($page-1)*$per));
$stU->execute($params);
$users = $stU->fetchAll();

$pageTitle = 'Пайдаланушылар — Админ';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="container" style="padding:28px 20px 48px">
  <div class="admin-layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="admin-main">

      <h1 style="margin-bottom:20px">Пайдаланушылар <span style="font-size:1rem;font-weight:400;color:var(--text-muted)">(<?= $total ?>)</span></h1>
      <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

      <form method="GET" style="display:flex;gap:8px;margin-bottom:16px">
        <input type="text" name="q" class="form-control" placeholder="Аты немесе email бойынша іздеу..."
               value="<?= e($q) ?>" style="max-width:300px">
        <button class="btn btn-outline btn-sm">Іздеу</button>
        <?php if ($q): ?><a href="?" class="btn btn-outline btn-sm">×</a><?php endif; ?>
      </form>

      <div class="account-card" style="padding:0;overflow:hidden">
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>ID</th><th>Аты-жөні</th><th>Email</th><th>Телефон</th><th>Рөл</th><th>Тіркелген</th><th>Күй</th><th></th></tr>
            </thead>
            <tbody>
              <?php if (empty($users)): ?>
                <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-muted)">Пайдаланушы табылмады</td></tr>
              <?php endif; ?>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td style="color:var(--text-muted);font-size:12px"><?= (int)$u['id'] ?></td>
                  <td style="font-weight:500"><?= e($u['name']) ?></td>
                  <td style="font-size:13px"><?= e($u['email']) ?></td>
                  <td style="font-size:13px"><?= e($u['phone'] ?? '—') ?></td>
                  <td><span style="font-size:12px;padding:2px 8px;background:var(--bg);border-radius:3px"><?= e($u['role_label']) ?></span></td>
                  <td style="font-size:13px"><?= date('d.m.Y',strtotime($u['created_at'])) ?></td>
                  <td>
                    <?= $u['is_active']
                      ? '<span class="status status-delivered">Белсенді</span>'
                      : '<span class="status status-cancelled">Бұғатталған</span>' ?>
                  </td>
                  <td>
                    <?php if ((int)$u['id'] !== (int)$_SESSION['user']['id']): ?>
                      <a href="?toggle=<?= (int)$u['id'] ?>&q=<?= urlencode($q) ?>&page=<?= $page ?>"
                         class="btn btn-outline btn-xs"
                         onclick="return confirm('Күйді өзгерту?')">
                        <?= $u['is_active'] ? 'Бұғаттау' : 'Ашу' ?>
                      </a>
                    <?php else: ?>
                      <span style="font-size:12px;color:var(--text-muted)">Сіз</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($pages>1): ?>
          <div class="pagination" style="margin:16px">
            <?php for ($i=1;$i<=$pages;$i++): ?>
              <a href="?page=<?=$i?>&q=<?=urlencode($q)?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
            <?php endfor; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
