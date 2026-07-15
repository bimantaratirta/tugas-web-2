<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['nama' => '', 'telepon' => '', 'email' => '', 'alamat' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM supplier WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['nama']    = trim($_POST['nama'] ?? '');
    $row['telepon'] = trim($_POST['telepon'] ?? '');
    $row['email']   = trim($_POST['email'] ?? '');
    $row['alamat']  = trim($_POST['alamat'] ?? '');

    if ($row['nama'] === '') $errors['nama'] = 'Nama supplier wajib diisi.';
    if ($row['email'] !== '' && !filter_var($row['email'], FILTER_VALIDATE_EMAIL))
        $errors['email'] = 'Format email tidak valid.';

    if (!$errors) {
        if ($id) {
            db()->prepare('UPDATE supplier SET nama = ?, telepon = ?, email = ?, alamat = ? WHERE id = ?')
                ->execute([$row['nama'], $row['telepon'] ?: null, $row['email'] ?: null, $row['alamat'] ?: null, $id]);
            log_activity(current_user()['id'], 'update-supplier', $row['nama']);
            flash_set('success', 'Supplier berhasil diperbarui.');
        } else {
            db()->prepare('INSERT INTO supplier (nama, telepon, email, alamat) VALUES (?, ?, ?, ?)')
                ->execute([$row['nama'], $row['telepon'] ?: null, $row['email'] ?: null, $row['alamat'] ?: null]);
            log_activity(current_user()['id'], 'create-supplier', $row['nama']);
            flash_set('success', 'Supplier berhasil ditambahkan.');
        }
        redirect('admin/supplier/index.php');
    }
}

$pageTitle = $id ? 'Ubah Supplier' : 'Tambah Supplier';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div class="field">
      <label>Nama Supplier</label>
      <input type="text" name="nama" value="<?= e($row['nama']) ?>" required>
      <?= err($errors, 'nama') ?>
    </div>
    <div class="field">
      <label>Telepon <span class="text-muted">(opsional)</span></label>
      <input type="text" name="telepon" value="<?= e($row['telepon']) ?>">
    </div>
    <div class="field">
      <label>Email <span class="text-muted">(opsional)</span></label>
      <input type="text" name="email" value="<?= e($row['email']) ?>">
      <?= err($errors, 'email') ?>
    </div>
    <div class="field">
      <label>Alamat <span class="text-muted">(opsional)</span></label>
      <textarea name="alamat" rows="2"><?= e($row['alamat']) ?></textarea>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
