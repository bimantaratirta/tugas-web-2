<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$kid    = (int) ($_GET['kategori_id'] ?? 0);
$status = $_GET['status'] ?? '';
$conds  = []; $params = [];
if ($kid > 0)              { $conds[] = 'b.kategori_id = ?'; $params[] = $kid; }
if ($status === 'menipis') { $conds[] = 'b.stok <= b.stok_minimum AND b.stok > 0'; }
if ($status === 'habis')   { $conds[] = 'b.stok = 0'; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$stmt = db()->prepare("SELECT b.*, k.nama AS kategori
                       FROM barang b JOIN kategori k ON k.id = b.kategori_id
                       {$where} ORDER BY k.nama, b.nama");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalNilai = 0;
foreach ($rows as $r) { $totalNilai += $r['harga'] * $r['stok']; }

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-stok-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode', 'Nama', 'Kategori', 'Satuan', 'Harga', 'Stok', 'Stok Minimum', 'Nilai Stok'], ',', '"', '\\');
    foreach ($rows as $r) {
        fputcsv($out, [csv_cell($r['kode_barang']), csv_cell($r['nama']), csv_cell($r['kategori']), csv_cell($r['satuan']),
                       csv_cell($r['harga']), csv_cell($r['stok']), csv_cell($r['stok_minimum']), csv_cell($r['harga'] * $r['stok'])], ',', '"', '\\');
    }
    fclose($out);
    exit;
}

$listKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
$pageTitle  = 'Laporan Stok';
$printTitle = 'Laporan Stok Barang per ' . format_tanggal(date('Y-m-d'));
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
require __DIR__ . '/../partials/print-header.php';
?>
<div class="toolbar no-print">
  <form class="toolbar-left" method="get">
    <select name="kategori_id" onchange="this.form.submit()">
      <option value="0">Semua Kategori</option>
      <?php foreach ($listKategori as $k): ?>
      <option value="<?= $k['id'] ?>" <?= $kid === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()">
      <option value="">Semua Status</option>
      <option value="menipis" <?= $status === 'menipis' ? 'selected' : '' ?>>Menipis</option>
      <option value="habis"   <?= $status === 'habis' ? 'selected' : '' ?>>Habis</option>
    </select>
  </form>
  <div>
    <a class="btn btn-ghost" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>">⬇ Export CSV</a>
    <button class="btn btn-primary" type="button" data-print>🖨 Cetak / PDF</button>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th>
        <th class="num">Harga</th><th class="num">Stok</th><th class="num">Min</th>
        <th class="num">Nilai Stok</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['kode_barang']) ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['kategori']) ?></td>
          <td><?= e($r['satuan']) ?></td>
          <td class="num"><?= format_rupiah($r['harga']) ?></td>
          <td class="num"><strong><?= format_angka($r['stok']) ?></strong></td>
          <td class="num"><?= format_angka($r['stok_minimum']) ?></td>
          <td class="num"><?= format_rupiah($r['harga'] * $r['stok']) ?></td>
          <td><?= stok_badge((int) $r['stok'], (int) $r['stok_minimum']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="7" style="text-align:right">Total Nilai Stok (<?= count($rows) ?> barang)</th>
            <th class="num"><?= format_rupiah($totalNilai) ?></th><th></th></tr>
      </tfoot>
    </table>
  </div>
</div>
<div class="print-only print-sign">Mengetahui,<div class="line"></div></div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
