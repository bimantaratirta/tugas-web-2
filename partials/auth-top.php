<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — ERP Gudang</title>
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<div class="auth-wrap">
  <section class="auth-hero">
    <div class="brand">
      <div class="brand-mark">G</div>
      <div><span class="brand-name">ERP Gudang</span><span class="brand-sub">Inventori &amp; Stok</span></div>
    </div>
    <div class="auth-hero-body">
      <h2>Kendali penuh atas stok gudang Anda.</h2>
      <p>Pencatatan barang masuk-keluar, pemantauan stok, dan laporan dalam satu aplikasi.</p>
      <ul class="auth-points">
        <li>Dua peran: Administrator &amp; Pengelola Gudang</li>
        <li>Login aman dengan OTP email &amp; captcha</li>
        <li>Import data dan laporan siap cetak</li>
      </ul>
    </div>
    <div class="auth-hero-foot">Tugas Besar Web 2 — <?= date('Y') ?></div>
  </section>
  <section class="auth-panel">
    <div class="auth-card">
      <?php if ($f = flash_get()): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endif; ?>
