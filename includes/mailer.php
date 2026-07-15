<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_mail(string $to, string $subject, string $html): array
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_USER, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->send();
        return [true, ''];
    } catch (Exception $e) {
        error_log('Mailer gagal: ' . $mail->ErrorInfo);
        return [false, 'Gagal mengirim email. Periksa koneksi internet lalu klik "Kirim ulang OTP".'];
    }
}

function send_otp_email(string $to, string $nama, string $code, string $keperluan): array
{
    $sapaan = $nama !== '' ? 'Halo <strong>' . htmlspecialchars($nama) . '</strong>,' : 'Halo,';
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;border:1px solid #e9edf7;border-radius:20px;padding:32px">
      <h2 style="color:#4318ff;margin:0 0 4px">ERP Gudang</h2>
      <p style="color:#a3aed0;margin:0 0 20px">Kode OTP — ' . htmlspecialchars($keperluan) . '</p>
      <p style="color:#2b3674">' . $sapaan . '</p>
      <p style="color:#2b3674">Gunakan kode berikut. Berlaku <strong>10 menit</strong> dan hanya sekali pakai:</p>
      <div style="font-size:34px;font-weight:800;letter-spacing:10px;text-align:center;color:#1b2559;
                  background:#f4f7fe;border-radius:16px;padding:18px 0;margin:16px 0">'
        . htmlspecialchars($code) . '</div>
      <p style="color:#a3aed0;font-size:13px">Abaikan email ini jika Anda tidak merasa memintanya.</p>
    </div>';
    return send_mail($to, 'Kode OTP ' . $keperluan . ' - ERP Gudang', $html);
}
