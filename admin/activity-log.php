<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
require_role('admin');

$uid = (int) ($_GET['user_id'] ?? 0);
$where = ''; $params = [];
if ($uid > 0) { $where = 'WHERE l.user_id = ?'; $params[] = $uid; }

$p = paginate("SELECT COUNT(*) FROM activity_log l {$where}", $params, 15);
$stmt = db()->prepare("SELECT l.*, u.nama AS pelaku
                       FROM activity_log l LEFT JOIN users u ON u.id = l.user_id
                       {$where} ORDER BY l.id DESC
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$listUser = db()->query('SELECT id, nama FROM users ORDER BY nama')->fetchAll();

$pageTitle = 'Log Aktivitas';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<div class="toolbar">
  <form class="toolbar-left" method="get">
    <select name="user_id" onchange="this.form.submit()">
      <option value="0">Semua Pengguna</option>
      <?php foreach ($listUser as $u): ?>
      <option value="<?= $u['id'] ?>" <?= $uid === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($uid > 0): ?><a class="btn btn-ghost" href="activity-log.php">Reset</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th></tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="4">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Belum ada aktivitas yang tercatat.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td>
          <td><?= e($r['pelaku'] ?? '(user terhapus)') ?></td>
          <td><span class="badge badge-gray"><?= e($r['aksi']) ?></span></td>
          <td><?= e($r['detail'] ?? '-') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?= render_pagination($p) ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
