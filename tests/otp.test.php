<?php
require_once __DIR__ . '/../includes/otp.php';

$ok = true;
for ($i = 0; $i < 25; $i++) {
    $c = otp_generate();
    if (!preg_match('/^\d{6}$/', $c)) $ok = false;
}
check($ok, 'otp_generate selalu 6 digit angka (termasuk leading zero)');
check(otp_is_expired('2026-07-15 10:00:00', strtotime('2026-07-15 10:00:01')), 'expired 1 detik setelah batas');
check(!otp_is_expired('2026-07-15 10:00:00', strtotime('2026-07-15 09:59:59')), 'belum expired sebelum batas');
