<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

if (current_user()) redirect('index.php');

$errors = [];
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['email'] = strtolower(trim($_POST['email'] ?? ''));

    if (!captcha_check($_POST['captcha'] ?? '')) {
        $errors['captcha'] = 'Kode captcha salah.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_verified = 1 AND is_active = 1');
        $stmt->execute([$old['email']]);
        $user = $stmt->fetch();
        if (!$user) {
            $errors['email'] = 'Email tidak terdaftar atau akun tidak aktif.';
        } else {
            $code = otp_create((int) $user['id'], 'reset');
            [$ok, $err] = send_otp_email($user['email'], $user['nama'], $code, 'Reset Password');
            $_SESSION['otp_flow'] = ['user_id' => (int) $user['id'], 'purpose' => 'reset', 'email' => $user['email']];
            if (!$ok) flash_set('error', $err);
            redirect('auth/verify-otp.php');
        }
    }
}

$pageTitle = 'Lupa Password';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Lupa password</h1>
<p class="auth-sub">Masukkan email akun Anda. Kami kirimkan kode OTP untuk mengatur password baru.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Email</label>
    <input type="email" name="email" value="<?= e($old['email']) ?>" required>
    <?= err($errors, 'email') ?>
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
  <button class="btn btn-primary btn-block" type="submit">Kirim OTP Reset</button>
</form>
<div class="auth-alt"><a href="<?= url('auth/login.php') ?>">Kembali ke login</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
