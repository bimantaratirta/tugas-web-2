<?php
if (php_sapi_name() !== 'cli') exit('CLI only');
require __DIR__ . '/../includes/mailer.php';
[$ok, $err] = send_mail(SMTP_USER, 'Tes SMTP ERP Gudang', '<p>Konfigurasi SMTP berfungsi ✓</p>');
echo $ok ? "TERKIRIM — cek inbox " . SMTP_USER . "\n" : "GAGAL: {$err}\n";
