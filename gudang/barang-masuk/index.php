<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('gudang');

$q      = trim($_GET['q'] ?? '');
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$conds  = []; $params = [];
if ($q !== '') {
    $conds[] = '(m.kode_transaksi LIKE ? OR b.nama LIKE ? OR b.kode_barang LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($dari !== '')   { $conds[] = 'm.tanggal >= ?'; $params[] = $dari; }
if ($sampai !== '') { $conds[] = 'm.tanggal <= ?'; $params[] = $sampai; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$joins = 'FROM barang_masuk m
          JOIN barang b   ON b.id = m.barang_id
          JOIN supplier s ON s.id = m.supplier_id
          JOIN users u    ON u.id = m.user_id';
$p = paginate("SELECT COUNT(*) {$joins} {$where}", $params);
$stmt = db()->prepare("SELECT m.*, b.nama AS barang, b.kode_barang, b.satuan,
                              s.nama AS supplier, u.nama AS petugas
                       {$joins} {$where}
                       ORDER BY m.tanggal DESC, m.id DESC
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Barang Masuk';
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
  <a class="btn btn-primary" href="form.php">+ Catat Barang Masuk</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Kode Transaksi</th><th>Tanggal</th><th>Barang</th><th>Supplier</th>
          <th class="num">Jumlah</th><th>Petugas</th><th>Keterangan</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="8">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci atau rentang tanggal.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['kode_transaksi']) ?></td>
          <td><?= format_tanggal($r['tanggal']) ?></td>
          <td><?= e($r['barang']) ?><div class="cell-sub"><?= e($r['kode_barang']) ?></div></td>
          <td><?= e($r['supplier']) ?></td>
          <td class="num"><?= format_angka($r['jumlah']) . ' ' . e($r['satuan']) ?></td>
          <td><?= e($r['petugas']) ?></td>
          <td><?= e($r['keterangan'] ?: '-') ?></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
            <form method="post" action="delete.php"
                  data-confirm="Hapus transaksi <?= e($r['kode_transaksi']) ?>? Stok barang akan dikurangi kembali.">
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
