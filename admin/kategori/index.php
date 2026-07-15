<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('admin');

$q      = trim($_GET['q'] ?? '');
$where  = '';
$params = [];
if ($q !== '') {
    $where    = 'WHERE k.nama LIKE ?';
    $params[] = "%{$q}%";
}

$p = paginate("SELECT COUNT(*) FROM kategori k {$where}", $params);
$stmt = db()->prepare("SELECT k.*, COUNT(b.id) AS jumlah_barang
                       FROM kategori k
                       LEFT JOIN barang b ON b.kategori_id = k.id
                       {$where}
                       GROUP BY k.id ORDER BY k.nama
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Kategori';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="toolbar">
  <form class="toolbar-left" method="get">
    <div class="search-box">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama kategori…">
    </div>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="index.php">Reset</a><?php endif; ?>
  </form>
  <a class="btn btn-primary" href="form.php">+ Tambah Kategori</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Nama</th><th>Deskripsi</th><th class="num">Jumlah Barang</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="4">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci pencarian.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['nama']) ?></td>
          <td><?= e($r['deskripsi'] ?: '-') ?></td>
          <td class="num"><?= format_angka($r['jumlah_barang']) ?></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
            <form method="post" action="delete.php"
                  data-confirm="Hapus kategori '<?= e($r['nama']) ?>'? Tindakan ini tidak bisa dibatalkan.">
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
