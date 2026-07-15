<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csv.php';
require_role('admin');

$preview = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $step = $_POST['step'] ?? '';

    if ($step === 'upload') {
        if (empty($_FILES['file']['tmp_name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            flash_set('error', 'Pilih file CSV terlebih dahulu.');
            redirect('admin/import.php');
        }
        [$headers, $rows] = csv_read($_FILES['file']['tmp_name']);
        if (count($rows) === 0) {
            flash_set('error', 'File kosong atau bukan CSV yang valid.');
            redirect('admin/import.php');
        }
        $ctx = ['kategori' => [], 'kode_db' => [], 'kode_file' => []];
        foreach (db()->query('SELECT id, nama FROM kategori') as $k) {
            $ctx['kategori'][mb_strtolower($k['nama'])] = (int) $k['id'];
        }
        foreach (db()->query('SELECT kode_barang FROM barang') as $b) {
            $ctx['kode_db'][strtoupper($b['kode_barang'])] = true;
        }

        $preview = [];
        $valid   = [];
        foreach ($rows as $r) {
            $hasil = import_validate_row($r, $ctx);
            if ($hasil['ok']) {
                $ctx['kode_file'][$hasil['data']['kode_barang']] = true;
                $valid[] = $hasil['data'];
            }
            $preview[] = ['row' => $r, 'ok' => $hasil['ok'], 'error' => $hasil['error']];
        }
        $_SESSION['import_rows'] = $valid;
    }

    if ($step === 'confirm') {
        $valid = $_SESSION['import_rows'] ?? [];
        if (!$valid) {
            flash_set('error', 'Tidak ada baris valid untuk disimpan. Upload ulang file.');
            redirect('admin/import.php');
        }
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('INSERT INTO barang (kode_barang, nama, kategori_id, satuan, harga, stok, stok_minimum)
                                   VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($valid as $d) {
                $stmt->execute([$d['kode_barang'], $d['nama'], $d['kategori_id'], $d['satuan'],
                                $d['harga'], $d['stok'], $d['stok_minimum']]);
            }
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            flash_set('error', 'Import gagal: terjadi kesalahan sistem.');
            redirect('admin/import.php');
        }
        unset($_SESSION['import_rows']);
        log_activity(current_user()['id'], 'import-barang', count($valid) . ' barang dari CSV');
        flash_set('success', count($valid) . ' barang berhasil diimport.');
        redirect('admin/barang/index.php');
    }
}

$pageTitle = 'Import Barang (CSV)';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<?php if ($preview === null): ?>
<div class="card card-pad" style="max-width:640px">
  <p>Import data barang secara massal dari file CSV. Delimiter koma atau titik-koma
     terdeteksi otomatis (aman untuk file dari Excel).</p>
  <ol class="text-muted">
    <li>Unduh template, isi data barang.</li>
    <li>Kolom <strong>kategori</strong> diisi <em>nama kategori</em> yang sudah ada.</li>
    <li>Upload — sistem menampilkan preview &amp; validasi per baris dulu, belum langsung disimpan.</li>
  </ol>
  <p><a class="btn btn-ghost" href="<?= url('admin/import-template.php') ?>">⬇ Unduh Template CSV</a></p>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="step" value="upload">
    <div class="field">
      <label>File CSV</label>
      <input type="file" name="file" accept=".csv,text/csv" required>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Upload &amp; Preview</button>
    </div>
  </form>
</div>
<?php else: ?>
<?php $jumlahValid = count($_SESSION['import_rows'] ?? []); ?>
<div class="alert <?= $jumlahValid ? 'alert-success' : 'alert-error' ?>">
  <?= $jumlahValid ?> baris valid akan disimpan, <?= count($preview) - $jumlahValid ?> baris dilewati.
</div>
<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>#</th><th>Kode</th><th>Nama</th><th>Kategori</th><th>Satuan</th>
        <th class="num">Harga</th><th class="num">Stok</th><th class="num">Min</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($preview as $i => $p): $r = array_pad($p['row'], 7, ''); ?>
        <tr>
          <td class="cell-sub"><?= $i + 1 ?></td>
          <?php for ($c = 0; $c < 7; $c++): ?>
            <td class="<?= $c >= 4 ? 'num' : '' ?>"><?= e((string) $r[$c]) ?></td>
          <?php endfor; ?>
          <td><?= $p['ok']
                ? '<span class="badge badge-green">OK</span>'
                : '<span class="badge badge-red">' . e($p['error']) . '</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<form method="post" class="form-actions section-gap">
  <?= csrf_field() ?>
  <input type="hidden" name="step" value="confirm">
  <button class="btn btn-primary" type="submit" <?= $jumlahValid ? '' : 'disabled' ?>>
    Simpan <?= $jumlahValid ?> Barang</button>
  <a class="btn btn-ghost" href="import.php">Batal / Upload Ulang</a>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
