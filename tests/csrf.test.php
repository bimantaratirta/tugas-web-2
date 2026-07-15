<?php
require_once __DIR__ . '/../includes/csrf.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$t1 = csrf_token();
check(strlen($t1) === 64, 'csrf_token 64 hex char');
check($t1 === csrf_token(), 'csrf_token stabil dalam satu session');
check(str_contains(csrf_field(), $t1), 'csrf_field memuat token');
check(str_contains(csrf_field(), 'name="csrf_token"'), 'csrf_field pakai name csrf_token');
