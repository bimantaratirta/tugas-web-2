<?php
if (php_sapi_name() !== 'cli') exit('CLI only');
require __DIR__ . '/../config/db.php';

$role = $argv[1] ?? 'admin';
$stmt = db()->prepare('SELECT * FROM users WHERE role = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$role]);
$user = $stmt->fetch();
if (!$user) exit("Tidak ada user role {$role}\n");

session_start();
$_SESSION['user'] = [
    'id' => (int) $user['id'], 'nama' => $user['nama'],
    'email' => $user['email'], 'role' => $user['role'],
];
session_write_close();
echo session_id(), "\n";
