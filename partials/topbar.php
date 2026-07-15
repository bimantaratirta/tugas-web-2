<?php
$u = current_user();
$inisial = strtoupper(mb_substr(trim($u['nama']), 0, 1));
?>
<header class="topbar no-print">
  <div>
    <div class="crumb">Halaman / <?= e($pageTitle ?? '') ?></div>
    <h1><?= e($pageTitle ?? '') ?></h1>
  </div>
  <div class="topbar-user">
    <div class="user-chip">
      <div class="name"><?= e($u['nama']) ?></div>
      <div class="role"><?= $u['role'] === 'admin' ? 'Administrator' : 'Pengelola Gudang' ?></div>
    </div>
    <div class="avatar"><?= e($inisial) ?></div>
    <form method="post" action="<?= url('auth/logout.php') ?>">
      <?= csrf_field() ?>
      <button class="btn btn-ghost btn-sm" type="submit">Keluar</button>
    </form>
  </div>
</header>
<main class="content">
<?php if ($f = flash_get()): ?>
  <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endif; ?>
