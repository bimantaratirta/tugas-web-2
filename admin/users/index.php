<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('admin');

$q    = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$conds = []; $params = [];
if ($q !== '')                          { $conds[] = '(u.nama LIKE ? OR u.email LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
if (in_array($role, ['admin','gudang'], true)) { $conds[] = 'u.role = ?'; $params[] = $role; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
$p = paginate("SELECT COUNT(*) FROM users u {$where}", $params);
$stmt = db()->prepare("SELECT u.* FROM users u {$where} ORDER BY u.role, u.nama
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Pengguna';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="toolbar">
  <form class="toolbar-left" method="get">
    <div class="search-box">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email…">
    </div>
    <select name="role" onchange="this.form.submit()">
      <option value="">Semua Role</option>
      <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option>
      <option value="gudang" <?= $role === 'gudang' ? 'selected' : '' ?>>Pengelola Gudang</option>
    </select>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== '' || $role !== ''): ?><a class="btn btn-ghost" href="index.php">Reset</a><?php endif; ?>
  </form>
  <a class="btn btn-primary" href="form.php">+ Tambah Pengguna</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Nama</th><th>Role</th><th>Status</th><th>Terdaftar</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="5">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci pencarian atau filter role.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['nama']) ?><div class="cell-sub"><?= e($r['email']) ?></div></td>
          <td><span class="badge <?= $r['role'] === 'admin' ? 'badge-gray' : 'badge-green' ?>"><?= $r['role'] === 'admin' ? 'Administrator' : 'Pengelola Gudang' ?></span></td>
          <td>
            <span class="badge <?= $r['is_active'] ? 'badge-green' : 'badge-red' ?>"><?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
            <?php if (!$r['is_verified']): ?><span class="badge badge-amber">Belum Verifikasi</span><?php endif; ?>
          </td>
          <td><?= format_tanggal($r['created_at']) ?></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
            <?php if ((int)$r['id'] !== current_user()['id']): ?>
            <form method="post" action="delete.php"
                  data-confirm="Hapus pengguna '<?= e($r['nama']) ?>'? Tindakan ini tidak bisa dibatalkan.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?= render_pagination($p) ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
