<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/stok.php';
require_role('gudang');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['barang_id' => 0, 'supplier_id' => 0, 'jumlah' => '', 'tanggal' => date('Y-m-d'), 'keterangan' => ''];
$old = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM barang_masuk WHERE id = ?');
    $stmt->execute([$id]);
    $old = $stmt->fetch();
    if (!$old) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
    $row = $old;
}
$listBarang   = db()->query('SELECT id, kode_barang, nama, satuan, stok FROM barang ORDER BY nama')->fetchAll();
$listSupplier = db()->query('SELECT id, nama FROM supplier ORDER BY nama')->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['barang_id']   = (int) ($_POST['barang_id'] ?? 0);
    $row['supplier_id'] = (int) ($_POST['supplier_id'] ?? 0);
    $row['jumlah']      = $_POST['jumlah'] ?? '';
    $row['tanggal']     = $_POST['tanggal'] ?? '';
    $row['keterangan']  = trim($_POST['keterangan'] ?? '');

    if ($row['barang_id'] <= 0)   $errors['barang_id'] = 'Pilih barang.';
    if ($row['supplier_id'] <= 0) $errors['supplier_id'] = 'Pilih supplier.';
    if (!ctype_digit((string) $row['jumlah']) || (int) $row['jumlah'] < 1)
        $errors['jumlah'] = 'Jumlah harus bilangan bulat ≥ 1.';
    if (!strtotime((string) $row['tanggal'])) $errors['tanggal'] = 'Tanggal tidak valid.';

    if (!$errors) {
        $jumlah = (int) $row['jumlah'];
        db()->beginTransaction();
        try {
            if ($id) {
                if (!stok_kurang((int) $old['barang_id'], (int) $old['jumlah'])) {
                    throw new RuntimeException(
                        'Stok barang lama sudah terpakai transaksi lain — koreksi akan membuat stok negatif.');
                }
                stok_tambah($row['barang_id'], $jumlah);
                db()->prepare('UPDATE barang_masuk SET barang_id = ?, supplier_id = ?, jumlah = ?,
                               tanggal = ?, keterangan = ? WHERE id = ?')
                    ->execute([$row['barang_id'], $row['supplier_id'], $jumlah,
                               $row['tanggal'], $row['keterangan'] ?: null, $id]);
                log_activity(current_user()['id'], 'update-barang-masuk', $old['kode_transaksi']);
                flash_set('success', 'Transaksi barang masuk diperbarui, stok terkoreksi.');
            } else {
                $kode = next_kode_transaksi('TRX-IN', 'barang_masuk', $row['tanggal']);
                db()->prepare('INSERT INTO barang_masuk
                               (kode_transaksi, barang_id, supplier_id, jumlah, tanggal, keterangan, user_id)
                               VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$kode, $row['barang_id'], $row['supplier_id'], $jumlah,
                               $row['tanggal'], $row['keterangan'] ?: null, current_user()['id']]);
                stok_tambah($row['barang_id'], $jumlah);
                log_activity(current_user()['id'], 'create-barang-masuk', "{$kode} (+{$jumlah})");
                flash_set('success', "Barang masuk {$kode} tercatat, stok bertambah {$jumlah}.");
            }
            db()->commit();
            redirect('gudang/barang-masuk/index.php');
        } catch (RuntimeException $ex) {
            db()->rollBack();
            $errors['jumlah'] = $ex->getMessage();
        } catch (Throwable $ex) {
            db()->rollBack();
            $errors['jumlah'] = 'Terjadi kesalahan sistem. Coba lagi.';
        }
    }
}

$pageTitle = $id ? 'Ubah Barang Masuk' : 'Catat Barang Masuk';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <?php if ($id): ?><p class="text-muted">Kode transaksi: <strong><?= e($old['kode_transaksi']) ?></strong>
    — mengubah transaksi otomatis mengoreksi stok.</p><?php endif; ?>
  <form method="post" class="form-grid cols-2">
    <?= csrf_field() ?>
    <div class="field full"><label>Barang</label>
      <select name="barang_id" required>
        <option value="">— Pilih Barang —</option>
        <?php foreach ($listBarang as $b): ?>
        <option value="<?= $b['id'] ?>" <?= (int) $row['barang_id'] === (int) $b['id'] ? 'selected' : '' ?>>
          <?= e($b['kode_barang'] . ' — ' . $b['nama'] . ' (stok: ' . $b['stok'] . ' ' . $b['satuan'] . ')') ?>
        </option>
        <?php endforeach; ?>
      </select>
      <?= err($errors, 'barang_id') ?>
    </div>
    <div class="field"><label>Supplier</label>
      <select name="supplier_id" required>
        <option value="">— Pilih Supplier —</option>
        <?php foreach ($listSupplier as $s): ?>
        <option value="<?= $s['id'] ?>" <?= (int) $row['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>>
          <?= e($s['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= err($errors, 'supplier_id') ?>
    </div>
    <div class="field"><label>Tanggal</label>
      <input type="date" name="tanggal" value="<?= e($row['tanggal']) ?>" required>
      <?= err($errors, 'tanggal') ?>
    </div>
    <div class="field"><label>Jumlah</label>
      <input type="number" name="jumlah" min="1" value="<?= e((string) $row['jumlah']) ?>" required>
      <?= err($errors, 'jumlah') ?>
    </div>
    <div class="field"><label>Keterangan <span class="text-muted">(opsional)</span></label>
      <input type="text" name="keterangan" value="<?= e($row['keterangan'] ?? '') ?>">
    </div>
    <div class="form-actions full">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
