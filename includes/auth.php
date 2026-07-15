<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function require_login(): void
{
    if (!current_user()) {
        flash_set('error', 'Silakan login terlebih dahulu.');
        redirect('auth/login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if (current_user()['role'] !== $role) {
        http_response_code(403);
        require __DIR__ . '/../errors/403.php';
        exit;
    }
}

function log_activity(?int $userId, string $aksi, string $detail = ''): void
{
    db()->prepare('INSERT INTO activity_log (user_id, aksi, detail, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $aksi, $detail !== '' ? $detail : null, date('Y-m-d H:i:s')]);
}
