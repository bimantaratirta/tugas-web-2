<?php
require_once __DIR__ . '/../config/db.php';

const OTP_TTL_DETIK     = 600;
const OTP_RESEND_DETIK  = 60;

function otp_generate(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function otp_is_expired(string $expiresAt, ?int $now = null): bool
{
    return ($now ?? time()) > strtotime($expiresAt);
}

function otp_create(int $userId, string $purpose): string
{
    db()->prepare('UPDATE otp_codes SET used_at = ? WHERE user_id = ? AND purpose = ? AND used_at IS NULL')
        ->execute([date('Y-m-d H:i:s'), $userId, $purpose]);

    $code = otp_generate();
    db()->prepare('INSERT INTO otp_codes (user_id, code_hash, purpose, expires_at, created_at)
                   VALUES (?, ?, ?, ?, ?)')
        ->execute([
            $userId,
            password_hash($code, PASSWORD_DEFAULT),
            $purpose,
            date('Y-m-d H:i:s', time() + OTP_TTL_DETIK),
            date('Y-m-d H:i:s'),
        ]);
    return $code;
}

function otp_verify(int $userId, string $purpose, string $code): bool
{
    $stmt = db()->prepare('SELECT * FROM otp_codes
                           WHERE user_id = ? AND purpose = ? AND used_at IS NULL
                           ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId, $purpose]);
    $row = $stmt->fetch();

    if (!$row || otp_is_expired($row['expires_at']) || !password_verify($code, $row['code_hash'])) {
        return false;
    }
    db()->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s'), $row['id']]);
    return true;
}

function otp_seconds_until_resend(int $userId, string $purpose): int
{
    $stmt = db()->prepare('SELECT created_at FROM otp_codes WHERE user_id = ? AND purpose = ?
                           ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId, $purpose]);
    $last = $stmt->fetchColumn();
    if (!$last) return 0;
    return max(0, OTP_RESEND_DETIK - (time() - strtotime($last)));
}
