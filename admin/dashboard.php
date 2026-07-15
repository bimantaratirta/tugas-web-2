<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$hitung = db()->query("SELECT
    (SELECT COUNT(*) FROM barang)   AS barang,
    (SELECT COUNT(*) FROM kategori) AS kategori,
    (SELECT COUNT(*) FROM supplier) AS supplier,
    (SELECT COUNT(*) FROM users)    AS pengguna")->fetch();

$menipis = db()->query('SELECT b.kode_barang, b.nama, b.stok, b.stok_minimum, b.satuan
                        FROM barang b WHERE b.stok <= b.stok_minimum
                        ORDER BY (b.stok - b.stok_minimum) LIMIT 5')->fetchAll();

$aktivitas = db()->query('SELECT l.*, u.nama AS pelaku
                          FROM activity_log l LEFT JOIN users u ON u.id = l.user_id
                          ORDER BY l.id DESC LIMIT 8')->fetchAll();

$labels = []; $dataMasuk = []; $dataKeluar = [];
$bulanID = [1 => 'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-{$i} months"));
    $labels[$key] = $bulanID[(int) date('n', strtotime($key . '-01'))] . ' ' . date('y', strtotime($key . '-01'));
    $dataMasuk[$key] = 0; $dataKeluar[$key] = 0;
}
$sejak = array_key_first($labels) . '-01';

$stmt = db()->prepare("SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, SUM(jumlah) AS total
                       FROM barang_masuk WHERE tanggal >= ? GROUP BY bulan");
$stmt->execute([$sejak]);
foreach ($stmt->fetchAll() as $r) {
    if (isset($dataMasuk[$r['bulan']])) $dataMasuk[$r['bulan']] = (int) $r['total'];
}

$stmt = db()->prepare("SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, SUM(jumlah) AS total
                       FROM barang_keluar WHERE tanggal >= ? GROUP BY bulan");
$stmt->execute([$sejak]);
foreach ($stmt->fetchAll() as $r) {
    if (isset($dataKeluar[$r['bulan']])) $dataKeluar[$r['bulan']] = (int) $r['total'];
}

$pageTitle = 'Dashboard';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<div class="stats">
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7 12 3 4 7l8 4 8-4Z"/><path d="M4 7v10l8 4 8-4V7"/><path d="M12 11v10"/></svg></div>
    <div><div class="stat-label">Total Barang</div><div class="stat-value"><?= format_angka($hitung['barang']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></div>
    <div><div class="stat-label">Kategori</div><div class="stat-value"><?= format_angka($hitung['kategori']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9h18"/><path d="M3 5h18v14H3Z"/><path d="M8 13h3"/></svg></div>
    <div><div class="stat-label">Supplier</div><div class="stat-value"><?= format_angka($hitung['supplier']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></div>
    <div><div class="stat-label">Pengguna</div><div class="stat-value"><?= format_angka($hitung['pengguna']) ?></div></div>
  </div>
</div>

<div class="card card-pad section-gap">
  <div class="card-title">Barang Masuk vs Keluar — 6 Bulan Terakhir</div>
  <canvas id="grafik" height="90"></canvas>
</div>

<div class="section-gap" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
  <div class="card card-pad">
    <div class="card-title">Stok Menipis / Habis</div>
    <?php if (!$menipis): ?><div class="empty">Semua stok aman ✓</div><?php endif; ?>
    <table class="data"><tbody>
    <?php foreach ($menipis as $b): ?>
      <tr>
        <td><span class="cell-main"><?= e($b['nama']) ?></span><br>
            <span class="cell-sub"><?= e($b['kode_barang']) ?></span></td>
        <td class="num"><?= format_angka($b['stok']) ?> / min <?= format_angka($b['stok_minimum']) ?></td>
        <td><?= stok_badge((int) $b['stok'], (int) $b['stok_minimum']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card card-pad">
    <div class="card-title">Aktivitas Terakhir</div>
    <table class="data"><tbody>
    <?php foreach ($aktivitas as $a): ?>
      <tr>
        <td><span class="cell-main"><?= e($a['pelaku'] ?? '(user terhapus)') ?></span><br>
            <span class="cell-sub"><?= e($a['aksi']) ?> — <?= e($a['detail'] ?? '') ?></span></td>
        <td class="num cell-sub"><?= date('d/m H:i', strtotime($a['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
</div>

<?php
$pageScript = '<script src="' . url('assets/js/chart.umd.min.js') . '"></script>
<script>
new Chart(document.getElementById("grafik"), {
  type: "bar",
  data: {
    labels: ' . json_encode(array_values($labels)) . ',
    datasets: [
      { label: "Masuk",  data: ' . json_encode(array_values($dataMasuk)) . ',  backgroundColor: "#4318FF", borderRadius: 8, maxBarThickness: 22 },
      { label: "Keluar", data: ' . json_encode(array_values($dataKeluar)) . ', backgroundColor: "#6AD2FF", borderRadius: 8, maxBarThickness: 22 }
    ]
  },
  options: { scales: { y: { beginAtZero: true } }, plugins: { legend: { position: "bottom" } } }
});
</script>';
require __DIR__ . '/../partials/footer.php';
?>
