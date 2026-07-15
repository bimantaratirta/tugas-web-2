<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$stmt = db()->prepare('SELECT m.*, b.kode_barang, b.nama AS barang, b.satuan,
                              s.nama AS supplier, u.nama AS petugas
                       FROM barang_masuk m
                       JOIN barang b   ON b.id = m.barang_id
                       JOIN supplier s ON s.id = m.supplier_id
                       JOIN users u    ON u.id = m.user_id
                       WHERE m.tanggal BETWEEN ? AND ?
                       ORDER BY m.tanggal, m.kode_transaksi');
$stmt->execute([$dari, $sampai]);
$rows = $stmt->fetchAll();

$totalJumlah = array_sum(array_column($rows, 'jumlah'));

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-barang-masuk-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Transaksi', 'Tanggal', 'Kode Barang', 'Barang', 'Satuan', 'Supplier', 'Petugas', 'Keterangan', 'Jumlah'], ',', '"', '\\');
    foreach ($rows as $r) {
        fputcsv($out, [csv_cell($r['kode_transaksi']), csv_cell($r['tanggal']), csv_cell($r['kode_barang']), csv_cell($r['barang']), csv_cell($r['satuan']),
                       csv_cell($r['supplier']), csv_cell($r['petugas']), csv_cell($r['keterangan']), csv_cell($r['jumlah'])], ',', '"', '\\');
    }
    fclose($out);
    exit;
}

$pageTitle  = 'Laporan Barang Masuk';
$printTitle = 'Laporan Barang Masuk ' . format_tanggal($dari) . ' — ' . format_tanggal($sampai);
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
require __DIR__ . '/../partials/print-header.php';
?>
<div class="toolbar no-print">
  <form class="toolbar-left" method="get">
    <input type="date" name="dari" value="<?= e($dari) ?>">
    <input type="date" name="sampai" value="<?= e($sampai) ?>">
    <button class="btn btn-ghost" type="submit">Terapkan</button>
  </form>
  <div>
    <a class="btn btn-ghost" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>">⬇ Export CSV</a>
    <button class="btn btn-primary" type="button" data-print>🖨 Cetak / PDF</button>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Kode Transaksi</th><th>Tanggal</th><th>Barang</th><th>Supplier</th>
        <th>Petugas</th><th>Keterangan</th><th class="num">Jumlah</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['kode_transaksi']) ?></td>
          <td><?= format_tanggal($r['tanggal']) ?></td>
          <td><?= e($r['kode_barang']) ?> — <?= e($r['barang']) ?></td>
          <td><?= e($r['supplier']) ?></td>
          <td><?= e($r['petugas']) ?></td>
          <td><?= e($r['keterangan']) ?></td>
          <td class="num"><strong><?= format_angka($r['jumlah']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="6" style="text-align:right">Total Jumlah Masuk (<?= count($rows) ?> transaksi)</th>
            <th class="num"><?= format_angka($totalJumlah) ?></th></tr>
      </tfoot>
    </table>
  </div>
</div>
<div class="print-only print-sign">Mengetahui,<div class="line"></div></div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
