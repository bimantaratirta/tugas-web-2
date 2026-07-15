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
    $password     = $_POST['password'] ?? '';

    if (!captcha_check($_POST['captcha'] ?? '')) {
        $errors['captcha'] = 'Kode captcha salah.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        $user = $stmt->fetch();

        if ($user && $user['locked_until'] && time() < strtotime($user['locked_until'])) {
            $menit = (int) ceil((strtotime($user['locked_until']) - time()) / 60);
            $errors['email'] = "Akun terkunci (5x salah password). Coba lagi dalam {$menit} menit.";
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $attempts = $user['failed_attempts'] + 1;
                $locked   = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
                db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?')
                    ->execute([$locked ? 0 : $attempts, $locked, $user['id']]);
            }
            $errors['email'] = 'Email atau password salah.';
        } elseif (!$user['is_active']) {
            $errors['email'] = 'Akun Anda dinonaktifkan. Hubungi administrator.';
        } else {
            db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')
                ->execute([$user['id']]);
            $purpose = $user['is_verified'] ? 'login' : 'register';
            $code = otp_create((int) $user['id'], $purpose);
            [$ok, $err] = send_otp_email($user['email'], $user['nama'], $code,
                                         $purpose === 'login' ? 'Login' : 'Verifikasi Akun');
            $_SESSION['otp_flow'] = ['user_id' => (int) $user['id'], 'purpose' => $purpose, 'email' => $user['email']];
            if (!$ok) flash_set('error', $err);
            redirect('auth/verify-otp.php');
        }
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Masuk ke akun Anda</h1>
<p class="auth-sub">Setelah password benar, kode OTP dikirim ke email Anda (verifikasi 2 langkah).</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Email</label>
    <input type="email" name="email" value="<?= e($old['email']) ?>" required>
    <?= err($errors, 'email') ?>
  </div>
  <div class="field">
    <label>Password</label>
    <input type="password" name="password" required>
    <?= err($errors, 'password') ?>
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
  <button class="btn btn-primary btn-block" type="submit">Masuk</button>
</form>
<div class="auth-alt"><a href="<?= url('auth/forgot-password.php') ?>">Lupa password?</a></div>
<div class="auth-alt">Belum punya akun? <a href="<?= url('auth/register.php') ?>">Daftar</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
