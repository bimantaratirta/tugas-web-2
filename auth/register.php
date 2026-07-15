<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

if (current_user()) redirect('index.php');

$errors = [];
$old = ['nama' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['nama']  = trim($_POST['nama'] ?? '');
    $old['email'] = strtolower(trim($_POST['email'] ?? ''));
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi'] ?? '';

    if ($old['nama'] === '')                                  $errors['nama'] = 'Nama wajib diisi.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))    $errors['email'] = 'Format email tidak valid.';
    if (strlen($password) < 8)                                $errors['password'] = 'Password minimal 8 karakter.';
    if ($password !== $konfirmasi)                            $errors['konfirmasi'] = 'Konfirmasi password tidak sama.';
    if (!captcha_check($_POST['captcha'] ?? ''))              $errors['captcha'] = 'Kode captcha salah.';

    $userId = null;
    if (!$errors) {
        $stmt = db()->prepare('SELECT id, is_verified FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        $existing = $stmt->fetch();

        if ($existing && $existing['is_verified']) {
            $errors['email'] = 'Email sudah terdaftar. Silakan login.';
        } elseif ($existing) {
            db()->prepare('UPDATE users SET nama = ?, password_hash = ? WHERE id = ?')
                ->execute([$old['nama'], password_hash($password, PASSWORD_DEFAULT), $existing['id']]);
            $userId = (int) $existing['id'];
        } else {
            db()->prepare("INSERT INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, 'gudang')")
                ->execute([$old['nama'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) db()->lastInsertId();
        }
    }

    if (!$errors && $userId) {
        $code = otp_create($userId, 'register');
        [$ok, $err] = send_otp_email($old['email'], $old['nama'], $code, 'Verifikasi Akun');
        $_SESSION['otp_flow'] = ['user_id' => $userId, 'purpose' => 'register', 'email' => $old['email']];
        log_activity($userId, 'register', 'Registrasi akun: ' . $old['email']);
        if (!$ok) flash_set('error', $err);
        redirect('auth/verify-otp.php');
    }
}

$pageTitle = 'Daftar Akun';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Buat akun baru</h1>
<p class="auth-sub">Akun baru otomatis berperan sebagai Pengelola Gudang.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Nama Lengkap</label>
    <input type="text" name="nama" value="<?= e($old['nama']) ?>" required>
    <?= err($errors, 'nama') ?>
  </div>
  <div class="field">
    <label>Email</label>
    <input type="email" name="email" value="<?= e($old['email']) ?>" required>
    <?= err($errors, 'email') ?>
  </div>
  <div class="field">
    <label>Password</label>
    <input type="password" name="password" required>
    <div class="field-hint">Minimal 8 karakter.</div>
    <?= err($errors, 'password') ?>
  </div>
  <div class="field">
    <label>Konfirmasi Password</label>
    <input type="password" name="konfirmasi" required>
    <?= err($errors, 'konfirmasi') ?>
  </div>
  <div class="field">
    <label>Captcha — ketik kode pada gambar</label>
    <div class="captcha-row">
      <img src="<?= url('auth/captcha.php') ?>" alt="captcha" id="captcha-img">
      <a href="#" data-reload-captcha title="Ganti gambar">Ganti kode</a>
    </div>
    <input type="text" name="captcha" autocomplete="off" required>
    <?= err($errors, 'captcha') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Daftar &amp; Kirim OTP</button>
</form>
<div class="auth-alt">Sudah punya akun? <a href="<?= url('auth/login.php') ?>">Masuk</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
