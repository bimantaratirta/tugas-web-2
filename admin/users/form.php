<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id     = (int) ($_GET['id'] ?? 0);
$isSelf = $id === current_user()['id'];
$row    = ['nama' => '', 'email' => '', 'role' => 'gudang', 'is_active' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['nama']  = trim($_POST['nama'] ?? '');
    $row['email'] = strtolower(trim($_POST['email'] ?? ''));
    $password     = $_POST['password'] ?? '';
    if (!$isSelf) {
        $row['role']      = in_array($_POST['role'] ?? '', ['admin', 'gudang'], true) ? $_POST['role'] : 'gudang';
        $row['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    }

    if ($row['nama'] === '')                               $errors['nama'] = 'Nama wajib diisi.';
    if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid.';
    if (!$id && strlen($password) < 8)                     $errors['password'] = 'Password minimal 8 karakter.';
    if ($id && $password !== '' && strlen($password) < 8)  $errors['password'] = 'Password baru minimal 8 karakter.';
    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$row['email'], $id]);
        if ($stmt->fetchColumn() > 0) $errors['email'] = 'Email sudah dipakai akun lain.';
    }

    if (!$errors) {
        if ($id) {
            $sql = 'UPDATE users SET nama = ?, email = ?, role = ?, is_active = ?';
            $params = [$row['nama'], $row['email'], $row['role'], $row['is_active']];
            if ($password !== '') { $sql .= ', password_hash = ?'; $params[] = password_hash($password, PASSWORD_DEFAULT); }
            $sql .= ' WHERE id = ?'; $params[] = $id;
            db()->prepare($sql)->execute($params);
            log_activity(current_user()['id'], 'update-user', $row['email']);
            flash_set('success', 'Data pengguna diperbarui.');
        } else {
            db()->prepare('INSERT INTO users (nama, email, password_hash, role, is_verified, is_active)
                           VALUES (?, ?, ?, ?, 1, ?)')
                ->execute([$row['nama'], $row['email'], password_hash($password, PASSWORD_DEFAULT),
                           $row['role'], $row['is_active']]);
            log_activity(current_user()['id'], 'create-user', $row['email'] . ' (' . $row['role'] . ')');
            flash_set('success', 'Pengguna baru berhasil dibuat.');
        }
        redirect('admin/users/index.php');
    }
}

$pageTitle = $id ? 'Ubah Pengguna' : 'Tambah Pengguna';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <?php if ($isSelf): ?><div class="alert alert-error">Ini akun Anda sendiri — role dan status tidak bisa diubah.</div><?php endif; ?>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div class="field"><label>Nama Lengkap</label>
      <input type="text" name="nama" value="<?= e($row['nama']) ?>" required>
      <?= err($errors, 'nama') ?>
    </div>
    <div class="field"><label>Email</label>
      <input type="email" name="email" value="<?= e($row['email']) ?>" required>
      <?= err($errors, 'email') ?>
    </div>
    <div class="field"><label>Password <?= $id ? '<span class="text-muted">(kosongkan jika tidak diganti)</span>' : '' ?></label>
      <input type="password" name="password" <?= $id ? '' : 'required' ?>>
      <?= err($errors, 'password') ?>
    </div>
    <div class="field"><label>Role</label>
      <select name="role" <?= $isSelf ? 'disabled' : '' ?>>
        <option value="gudang" <?= $row['role'] === 'gudang' ? 'selected' : '' ?>>Pengelola Gudang</option>
        <option value="admin"  <?= $row['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
      </select>
    </div>
    <div class="field"><label>
      <input type="checkbox" name="is_active" <?= $row['is_active'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
      Akun aktif (boleh login)</label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
