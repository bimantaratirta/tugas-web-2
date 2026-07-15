<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/stok.php';
require_role('gudang');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['barang_id' => 0, 'jumlah' => '', 'tanggal' => date('Y-m-d'), 'tujuan' => ''];
$old = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM barang_keluar WHERE id = ?');
    $stmt->execute([$id]);
    $old = $stmt->fetch();
    if (!$old) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
    $row = $old;
}
$listBarang = db()->query('SELECT id, kode_barang, nama, satuan, stok FROM barang ORDER BY nama')->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['barang_id'] = (int) ($_POST['barang_id'] ?? 0);
    $row['jumlah']    = $_POST['jumlah'] ?? '';
    $row['tanggal']   = $_POST['tanggal'] ?? '';
    $row['tujuan']    = trim($_POST['tujuan'] ?? '');

    if ($row['barang_id'] <= 0) $errors['barang_id'] = 'Pilih barang.';
    if (!ctype_digit((string) $row['jumlah']) || (int) $row['jumlah'] < 1)
        $errors['jumlah'] = 'Jumlah harus bilangan bulat ≥ 1.';
    if (!strtotime((string) $row['tanggal'])) $errors['tanggal'] = 'Tanggal tidak valid.';
    if ($row['tujuan'] === '') $errors['tujuan'] = 'Tujuan wajib diisi.';

    if (!$errors) {
        $jumlah = (int) $row['jumlah'];
        db()->beginTransaction();
        try {
            if ($id) {
                stok_tambah((int) $old['barang_id'], (int) $old['jumlah']);
                if (!stok_kurang($row['barang_id'], $jumlah)) {
                    throw new RuntimeException('Stok tidak cukup untuk jumlah baru.');
                }
                db()->prepare('UPDATE barang_keluar SET barang_id = ?, jumlah = ?, tanggal = ?, tujuan = ? WHERE id = ?')
                    ->execute([$row['barang_id'], $jumlah, $row['tanggal'], $row['tujuan'], $id]);
                log_activity(current_user()['id'], 'update-barang-keluar', $old['kode_transaksi']);
                flash_set('success', 'Transaksi barang keluar diperbarui, stok terkoreksi.');
            } else {
                if (!stok_kurang($row['barang_id'], $jumlah)) {
                    $stmt = db()->prepare('SELECT stok FROM barang WHERE id = ?');
                    $stmt->execute([$row['barang_id']]);
                    throw new RuntimeException('Stok tidak cukup. Sisa stok saat ini: ' . (int) $stmt->fetchColumn() . '.');
                }
                $kode = next_kode_transaksi('TRX-OUT', 'barang_keluar', $row['tanggal']);
                db()->prepare('INSERT INTO barang_keluar (kode_transaksi, barang_id, jumlah, tanggal, tujuan, user_id)
                               VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$kode, $row['barang_id'], $jumlah, $row['tanggal'], $row['tujuan'], current_user()['id']]);
                log_activity(current_user()['id'], 'create-barang-keluar', "{$kode} (-{$jumlah})");
                flash_set('success', "Barang keluar {$kode} tercatat, stok berkurang {$jumlah}.");
            }
            db()->commit();
            redirect('gudang/barang-keluar/index.php');
        } catch (RuntimeException $ex) {
            db()->rollBack();
            $errors['jumlah'] = $ex->getMessage();
        } catch (Throwable $ex) {
            db()->rollBack();
            $errors['jumlah'] = 'Terjadi kesalahan sistem. Coba lagi.';
        }
    }
}

$pageTitle = $id ? 'Ubah Barang Keluar' : 'Catat Barang Keluar';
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
    <div class="field"><label>Tanggal</label>
      <input type="date" name="tanggal" value="<?= e($row['tanggal']) ?>" required>
      <?= err($errors, 'tanggal') ?>
    </div>
    <div class="field"><label>Jumlah</label>
      <input type="number" name="jumlah" min="1" value="<?= e((string) $row['jumlah']) ?>" required>
      <?= err($errors, 'jumlah') ?>
    </div>
    <div class="field full"><label>Tujuan</label>
      <input type="text" name="tujuan" value="<?= e($row['tujuan'] ?? '') ?>" required>
      <?= err($errors, 'tujuan') ?>
    </div>
    <div class="form-actions full">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
