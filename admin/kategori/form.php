<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['nama' => '', 'deskripsi' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM kategori WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['nama']      = trim($_POST['nama'] ?? '');
    $row['deskripsi'] = trim($_POST['deskripsi'] ?? '');

    if ($row['nama'] === '') {
        $errors['nama'] = 'Nama kategori wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM kategori WHERE nama = ? AND id != ?');
        $stmt->execute([$row['nama'], $id]);
        if ($stmt->fetchColumn() > 0) $errors['nama'] = 'Nama kategori sudah dipakai.';
    }

    if (!$errors) {
        if ($id) {
            db()->prepare('UPDATE kategori SET nama = ?, deskripsi = ? WHERE id = ?')
                ->execute([$row['nama'], $row['deskripsi'] ?: null, $id]);
            log_activity(current_user()['id'], 'update-kategori', $row['nama']);
            flash_set('success', 'Kategori berhasil diperbarui.');
        } else {
            db()->prepare('INSERT INTO kategori (nama, deskripsi) VALUES (?, ?)')
                ->execute([$row['nama'], $row['deskripsi'] ?: null]);
            log_activity(current_user()['id'], 'create-kategori', $row['nama']);
            flash_set('success', 'Kategori berhasil ditambahkan.');
        }
        redirect('admin/kategori/index.php');
    }
}

$pageTitle = $id ? 'Ubah Kategori' : 'Tambah Kategori';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div class="field">
      <label>Nama Kategori</label>
      <input type="text" name="nama" value="<?= e($row['nama']) ?>" required>
      <?= err($errors, 'nama') ?>
    </div>
    <div class="field">
      <label>Deskripsi <span class="text-muted">(opsional)</span></label>
      <textarea name="deskripsi" rows="3"><?= e($row['deskripsi']) ?></textarea>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
