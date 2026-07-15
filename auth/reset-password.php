<?php
require_once __DIR__ . '/../includes/auth.php';

$userId = $_SESSION['reset_user_id'] ?? null;
if (!$userId) redirect('auth/login.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (strlen($password) < 8)       $errors['password'] = 'Password minimal 8 karakter.';
    if ($password !== $konfirmasi)   $errors['konfirmasi'] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
        log_activity((int) $userId, 'reset-password', 'Password diubah via lupa password');
        unset($_SESSION['reset_user_id']);
        flash_set('success', 'Password berhasil diubah. Silakan login dengan password baru.');
        redirect('auth/login.php');
    }
}

$pageTitle = 'Password Baru';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Atur password baru</h1>
<p class="auth-sub">OTP terverifikasi. Masukkan password baru untuk akun Anda.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Password Baru</label>
    <input type="password" name="password" required>
    <div class="field-hint">Minimal 8 karakter.</div>
    <?= err($errors, 'password') ?>
  </div>
  <div class="field">
    <label>Konfirmasi Password Baru</label>
    <input type="password" name="konfirmasi" required>
    <?= err($errors, 'konfirmasi') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Simpan Password</button>
</form>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
