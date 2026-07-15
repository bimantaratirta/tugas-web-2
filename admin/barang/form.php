<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['kode_barang' => '', 'nama' => '', 'kategori_id' => 0, 'satuan' => '',
        'harga' => '', 'stok' => 0, 'stok_minimum' => 0];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM barang WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
}
$listKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['nama']         = trim($_POST['nama'] ?? '');
    $row['kategori_id']  = (int) ($_POST['kategori_id'] ?? 0);
    $row['satuan']       = trim($_POST['satuan'] ?? '');
    $row['harga']        = $_POST['harga'] ?? '';
    $row['stok_minimum'] = $_POST['stok_minimum'] ?? '0';
    if (!$id) $row['stok'] = $_POST['stok'] ?? '0';

    if ($row['nama'] === '')                                          $errors['nama'] = 'Nama barang wajib diisi.';
    if ($row['kategori_id'] <= 0)                                     $errors['kategori_id'] = 'Pilih kategori.';
    if ($row['satuan'] === '')                                        $errors['satuan'] = 'Satuan wajib diisi (mis. pcs, box, roll).';
    if (!is_numeric($row['harga']) || $row['harga'] < 0)              $errors['harga'] = 'Harga harus angka ≥ 0.';
    if (!ctype_digit((string) $row['stok_minimum']))                  $errors['stok_minimum'] = 'Stok minimum harus bilangan bulat ≥ 0.';
    if (!$id && !ctype_digit((string) $row['stok']))                  $errors['stok'] = 'Stok awal harus bilangan bulat ≥ 0.';

    if (!$errors) {
        if ($id) {
            db()->prepare('UPDATE barang SET nama = ?, kategori_id = ?, satuan = ?, harga = ?, stok_minimum = ?
                           WHERE id = ?')
                ->execute([$row['nama'], $row['kategori_id'], $row['satuan'],
                           $row['harga'], $row['stok_minimum'], $id]);
            log_activity(current_user()['id'], 'update-barang', $row['kode_barang'] . ' ' . $row['nama']);
            flash_set('success', 'Barang berhasil diperbarui.');
        } else {
            $next = (int) db()->query('SELECT COALESCE(MAX(id), 0) + 1 FROM barang')->fetchColumn();
            $kode = 'BRG-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            db()->prepare('INSERT INTO barang (kode_barang, nama, kategori_id, satuan, harga, stok, stok_minimum)
                           VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$kode, $row['nama'], $row['kategori_id'], $row['satuan'],
                           $row['harga'], $row['stok'], $row['stok_minimum']]);
            log_activity(current_user()['id'], 'create-barang', $kode . ' ' . $row['nama']);
            flash_set('success', "Barang {$kode} berhasil ditambahkan.");
        }
        redirect('admin/barang/index.php');
    }
}

$pageTitle = $id ? 'Ubah Barang' : 'Tambah Barang';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <form method="post" class="form-grid cols-2">
    <?= csrf_field() ?>
    <?php if ($id): ?>
    <div class="field"><label>Kode Barang</label>
      <input type="text" value="<?= e($row['kode_barang']) ?>" disabled>
      <div class="field-hint">Kode dibuat otomatis dan tidak bisa diubah.</div>
    </div>
    <?php endif; ?>
    <div class="field <?= $id ? '' : 'full' ?>"><label>Nama Barang</label>
      <input type="text" name="nama" value="<?= e($row['nama']) ?>" required>
      <?= err($errors, 'nama') ?>
    </div>
    <div class="field"><label>Kategori</label>
      <select name="kategori_id" required>
        <option value="">— Pilih Kategori —</option>
        <?php foreach ($listKategori as $k): ?>
        <option value="<?= $k['id'] ?>" <?= (int) $row['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>>
          <?= e($k['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= err($errors, 'kategori_id') ?>
    </div>
    <div class="field"><label>Satuan</label>
      <input type="text" name="satuan" value="<?= e($row['satuan']) ?>" placeholder="pcs / box / roll" required>
      <?= err($errors, 'satuan') ?>
    </div>
    <div class="field"><label>Harga Satuan (Rp)</label>
      <input type="number" name="harga" min="0" value="<?= e((string) $row['harga']) ?>" required>
      <?= err($errors, 'harga') ?>
    </div>
    <div class="field"><label><?= $id ? 'Stok Saat Ini' : 'Stok Awal' ?></label>
      <?php if ($id): ?>
        <input type="number" value="<?= e((string) $row['stok']) ?>" disabled>
        <div class="field-hint">Stok hanya berubah lewat transaksi barang masuk/keluar.</div>
      <?php else: ?>
        <input type="number" name="stok" min="0" value="<?= e((string) $row['stok']) ?>" required>
        <?= err($errors, 'stok') ?>
      <?php endif; ?>
    </div>
    <div class="field"><label>Stok Minimum</label>
      <input type="number" name="stok_minimum" min="0" value="<?= e((string) $row['stok_minimum']) ?>" required>
      <div class="field-hint">Barang berstatus "Menipis" bila stok ≤ nilai ini.</div>
      <?= err($errors, 'stok_minimum') ?>
    </div>
    <div class="form-actions full">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
