<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('gudang');

$q      = trim($_GET['q'] ?? '');
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$conds  = []; $params = [];
if ($q !== '') {
    $conds[] = '(t.kode_transaksi LIKE ? OR b.nama LIKE ? OR b.kode_barang LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($dari !== '')   { $conds[] = 't.tanggal >= ?'; $params[] = $dari; }
if ($sampai !== '') { $conds[] = 't.tanggal <= ?'; $params[] = $sampai; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$joins = 'FROM barang_keluar t
          JOIN barang b ON b.id = t.barang_id
          JOIN users u  ON u.id = t.user_id';
$p = paginate("SELECT COUNT(*) {$joins} {$where}", $params);
$stmt = db()->prepare("SELECT t.*, b.nama AS barang, b.kode_barang, b.satuan, u.nama AS petugas
                       {$joins} {$where}
                       ORDER BY t.tanggal DESC, t.id DESC
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Barang Keluar';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="toolbar">
  <form class="toolbar-left" method="get">
    <div class="search-box">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kode transaksi / barang…">
    </div>
    <input type="date" name="dari" value="<?= e($dari) ?>">
    <input type="date" name="sampai" value="<?= e($sampai) ?>">
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?><a class="btn btn-ghost" href="index.php">Reset</a><?php endif; ?>
  </form>
  <a class="btn btn-primary" href="form.php">+ Catat Barang Keluar</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Kode Transaksi</th><th>Tanggal</th><th>Barang</th><th>Tujuan</th>
          <th class="num">Jumlah</th><th>Petugas</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="7">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci atau rentang tanggal.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['kode_transaksi']) ?></td>
          <td><?= format_tanggal($r['tanggal']) ?></td>
          <td><?= e($r['barang']) ?><div class="cell-sub"><?= e($r['kode_barang']) ?></div></td>
          <td><?= e($r['tujuan']) ?></td>
          <td class="num"><?= format_angka($r['jumlah']) . ' ' . e($r['satuan']) ?></td>
          <td><?= e($r['petugas']) ?></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
            <form method="post" action="delete.php"
                  data-confirm="Hapus transaksi <?= e($r['kode_transaksi']) ?>? Stok barang akan dikembalikan.">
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
