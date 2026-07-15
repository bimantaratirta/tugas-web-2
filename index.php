<?php
require_once __DIR__ . '/includes/auth.php';

if (!current_user()) {
    redirect('auth/login.php');
}
redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'gudang/dashboard.php');
