<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('gudang');

$hitung = db()->query("SELECT
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_masuk  WHERE tanggal = CURDATE())              AS masuk_hari,
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_keluar WHERE tanggal = CURDATE())              AS keluar_hari,
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_masuk  WHERE DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')) AS masuk_bulan,
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_keluar WHERE DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')) AS keluar_bulan")->fetch();

$menipis = db()->query('SELECT b.kode_barang, b.nama, b.stok, b.stok_minimum, b.satuan
                        FROM barang b WHERE b.stok <= b.stok_minimum
                        ORDER BY (b.stok - b.stok_minimum) LIMIT 5')->fetchAll();

$transaksi = db()->query("SELECT kode_transaksi, tanggal, jumlah, 'masuk' AS jenis, b.nama AS barang
                          FROM barang_masuk m JOIN barang b ON b.id = m.barang_id
                          UNION ALL
                          SELECT kode_transaksi, tanggal, jumlah, 'keluar', b.nama
                          FROM barang_keluar k JOIN barang b ON b.id = k.barang_id
                          ORDER BY tanggal DESC, kode_transaksi DESC LIMIT 8")->fetchAll();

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
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg></div>
    <div><div class="stat-label">Masuk Hari Ini</div><div class="stat-value"><?= format_angka($hitung['masuk_hari']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14"/><path d="m5 12 7 7 7-7"/></svg></div>
    <div><div class="stat-label">Keluar Hari Ini</div><div class="stat-value"><?= format_angka($hitung['keluar_hari']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg></div>
    <div><div class="stat-label">Masuk Bulan Ini</div><div class="stat-value"><?= format_angka($hitung['masuk_bulan']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M12 14v4"/><path d="m10 16 2 2 2-2"/></svg></div>
    <div><div class="stat-label">Keluar Bulan Ini</div><div class="stat-value"><?= format_angka($hitung['keluar_bulan']) ?></div></div>
  </div>
</div>

<div class="card card-pad section-gap">
  <div class="card-title">Barang Masuk vs Keluar — 6 Bulan Terakhir</div>
  <canvas id="grafik" height="90"></canvas>
</div>

<div class="section-gap" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
  <div class="card card-pad">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center">
      <span>Stok Menipis / Habis</span>
      <a href="<?= url('gudang/stok.php?status=menipis') ?>">Lihat semua</a>
    </div>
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
    <div class="card-title">Transaksi Terakhir</div>
    <?php if (!$transaksi): ?><div class="empty">Belum ada transaksi</div><?php endif; ?>
    <table class="data"><tbody>
    <?php foreach ($transaksi as $t): ?>
      <tr>
        <td><span class="cell-main"><?= e($t['barang']) ?></span><br>
            <span class="cell-sub"><?= e($t['kode_transaksi']) ?> — <?= format_tanggal($t['tanggal']) ?></span></td>
        <td class="num">
        <?php if ($t['jenis'] === 'masuk'): ?>
          <span class="badge badge-green">+<?= format_angka($t['jumlah']) ?></span>
        <?php else: ?>
          <span class="badge badge-amber">−<?= format_angka($t['jumlah']) ?></span>
        <?php endif; ?>
        </td>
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
