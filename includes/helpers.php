<?php

function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function format_angka($n): string
{
    return number_format((float) $n, 0, ',', '.');
}

function format_rupiah($n): string
{
    return 'Rp ' . format_angka($n);
}

function format_tanggal(?string $date): string
{
    if (!$date) return '-';
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
              'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function err(array $errors, string $field): string
{
    if (empty($errors[$field])) return '';
    return '<div class="field-error">' . e($errors[$field]) . '</div>';
}

function captcha_check(string $input): bool
{
    $expected = $_SESSION['captcha_text'] ?? '';
    unset($_SESSION['captcha_text']);
    return $expected !== '' && strtoupper(trim($input)) === $expected;
}

function mask_email(string $email): string
{
    [$local, $domain] = explode('@', $email, 2) + ['', ''];
    $keep = min(2, strlen($local));
    return substr($local, 0, $keep)
        . str_repeat('•', max(3, strlen($local) - $keep))
        . '@' . $domain;
}

function stok_badge(int $stok, int $min): string
{
    if ($stok <= 0)    return '<span class="badge badge-red">Habis</span>';
    if ($stok <= $min) return '<span class="badge badge-amber">Menipis</span>';
    return '<span class="badge badge-green">Aman</span>';
}

function csv_cell($v): string
{
    $s = (string) $v;
    return (isset($s[0]) && strpos('=+-@', $s[0]) !== false) ? "'" . $s : $s;
}
