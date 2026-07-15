<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_verify();

if (current_user()) {
    log_activity(current_user()['id'], 'logout', 'Keluar dari aplikasi');
}
logout_user();
session_start();
flash_set('success', 'Anda telah keluar.');
redirect('auth/login.php');
