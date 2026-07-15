<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('admin');

$q      = trim($_GET['q'] ?? '');
$where  = '';
$params = [];
if ($q !== '') {
    $where  = 'WHERE (s.nama LIKE ? OR s.telepon LIKE ? OR s.email LIKE ?)';
    $params = ["%{$q}%", "%{$q}%", "%{$q}%"];
}

$p = paginate("SELECT COUNT(*) FROM supplier s {$where}", $params);
$stmt = db()->prepare("SELECT s.*, COUNT(m.id) AS jumlah_transaksi
                       FROM supplier s
                       LEFT JOIN barang_masuk m ON m.supplier_id = s.id
                       {$where}
                       GROUP BY s.id ORDER BY s.nama
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Supplier';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="toolbar">
  <form class="toolbar-left" method="get">
    <div class="search-box">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / telepon / email…">
    </div>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="index.php">Reset</a><?php endif; ?>
  </form>
  <a class="btn btn-primary" href="form.php">+ Tambah Supplier</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Nama</th><th>Telepon</th><th>Email</th><th class="num">Transaksi Masuk</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="5">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci pencarian.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['nama']) ?><div class="cell-sub"><?= e($r['alamat'] ?: '-') ?></div></td>
          <td><?= e($r['telepon'] ?: '-') ?></td>
          <td><?= e($r['email'] ?: '-') ?></td>
          <td class="num"><?= format_angka($r['jumlah_transaksi']) ?></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
            <form method="post" action="delete.php"
                  data-confirm="Hapus supplier '<?= e($r['nama']) ?>'? Tindakan ini tidak bisa dibatalkan.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?= render_pagination($p) ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
