<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

$flow = $_SESSION['otp_flow'] ?? null;
if (!$flow) redirect('auth/login.php');

$labels = ['register' => 'Verifikasi Akun', 'login' => 'Login', 'reset' => 'Reset Password'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (($_POST['action'] ?? '') === 'resend') {
        $wait = otp_seconds_until_resend($flow['user_id'], $flow['purpose']);
        if ($wait > 0) {
            flash_set('error', "Tunggu {$wait} detik sebelum kirim ulang.");
        } else {
            $code = otp_create($flow['user_id'], $flow['purpose']);
            [$ok, $err] = send_otp_email($flow['email'], '', $code, $labels[$flow['purpose']]);
            flash_set($ok ? 'success' : 'error', $ok ? 'Kode OTP baru telah dikirim.' : $err);
        }
        $_SESSION['otp_flow']['attempts'] = 0;
        redirect('auth/verify-otp.php');
    }

    $code = trim($_POST['kode'] ?? '');
    if (!preg_match('/^\d{6}$/', $code)) {
        $errors['kode'] = 'Masukkan 6 digit kode OTP.';
    } elseif (!otp_verify($flow['user_id'], $flow['purpose'], $code)) {
        $_SESSION['otp_flow']['attempts'] = ($_SESSION['otp_flow']['attempts'] ?? 0) + 1;
        if ($_SESSION['otp_flow']['attempts'] >= 5) {
            unset($_SESSION['otp_flow']);
            flash_set('error', 'Terlalu banyak percobaan OTP salah. Silakan mulai ulang.');
            redirect('auth/login.php');
        }
        $errors['kode'] = 'Kode OTP salah atau sudah kedaluwarsa.';
    } else {
        unset($_SESSION['otp_flow']);
        if ($flow['purpose'] === 'register') {
            db()->prepare('UPDATE users SET is_verified = 1 WHERE id = ?')->execute([$flow['user_id']]);
            log_activity($flow['user_id'], 'verifikasi-email', 'Akun terverifikasi via OTP');
            flash_set('success', 'Akun terverifikasi. Silakan login.');
            redirect('auth/login.php');
        }
        if ($flow['purpose'] === 'login') {
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$flow['user_id']]);
            $user = $stmt->fetch();
            if (!$user || (int) $user['is_active'] === 0) {
                unset($_SESSION['otp_flow']);
                flash_set('error', 'Akun tidak aktif atau tidak ditemukan.');
                redirect('auth/login.php');
            }
            login_user($user);
            log_activity($flow['user_id'], 'login', 'Login berhasil (2FA OTP)');
            redirect('index.php');
        }
        $_SESSION['reset_user_id'] = $flow['user_id'];
        redirect('auth/reset-password.php');
    }
}

$pageTitle = 'Verifikasi OTP';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Masukkan kode OTP</h1>
<p class="auth-sub">Kode untuk <strong><?= e($labels[$flow['purpose']]) ?></strong> telah dikirim ke
<strong><?= e(mask_email($flow['email'])) ?></strong>. Berlaku 10 menit.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <input class="otp-input" type="text" name="kode" maxlength="6" inputmode="numeric"
           autocomplete="one-time-code" autofocus required>
    <?= err($errors, 'kode') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Verifikasi</button>
</form>
<form method="post" class="auth-alt">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="resend">
  Tidak menerima email?
  <button class="btn btn-ghost btn-sm" type="submit">Kirim ulang OTP</button>
</form>
<div class="auth-alt"><a href="<?= url('auth/login.php') ?>">Kembali ke login</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
