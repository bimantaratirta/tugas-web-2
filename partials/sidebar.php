<?php
$u = current_user();
function nav_active(string $needle): string
{
    return str_contains($_SERVER['PHP_SELF'], $needle) ? ' active' : '';
}
?>
<aside class="sidebar no-print">
  <div class="brand">
    <div class="brand-mark">G</div>
    <div><span class="brand-name">ERP Gudang</span><span class="brand-sub">Inventori &amp; Stok</span></div>
  </div>
  <div class="hsep"></div>
  <nav>
  <?php if ($u['role'] === 'admin'): ?>
    <div class="nav-label">Menu</div>
    <a class="nav-link<?= nav_active('/admin/dashboard') ?>" href="<?= url('admin/dashboard.php') ?>">Dashboard</a>
    <div class="nav-label">Master Data</div>
    <a class="nav-link<?= nav_active('/admin/barang/') ?>" href="<?= url('admin/barang/index.php') ?>">Barang</a>
    <a class="nav-link<?= nav_active('/admin/kategori/') ?>" href="<?= url('admin/kategori/index.php') ?>">Kategori</a>
    <a class="nav-link<?= nav_active('/admin/supplier/') ?>" href="<?= url('admin/supplier/index.php') ?>">Supplier</a>
    <div class="nav-label">Data</div>
    <a class="nav-link<?= nav_active('/admin/import') ?>" href="<?= url('admin/import.php') ?>">Import CSV</a>
    <a class="nav-link<?= nav_active('/admin/users/') ?>" href="<?= url('admin/users/index.php') ?>">Pengguna</a>
    <a class="nav-link<?= nav_active('/admin/activity-log') ?>" href="<?= url('admin/activity-log.php') ?>">Log Aktivitas</a>
  <?php else: ?>
    <div class="nav-label">Menu</div>
    <a class="nav-link<?= nav_active('/gudang/dashboard') ?>" href="<?= url('gudang/dashboard.php') ?>">Dashboard</a>
    <div class="nav-label">Transaksi</div>
    <a class="nav-link<?= nav_active('/gudang/barang-masuk/') ?>" href="<?= url('gudang/barang-masuk/index.php') ?>">Barang Masuk</a>
    <a class="nav-link<?= nav_active('/gudang/barang-keluar/') ?>" href="<?= url('gudang/barang-keluar/index.php') ?>">Barang Keluar</a>
    <a class="nav-link<?= nav_active('/gudang/stok') ?>" href="<?= url('gudang/stok.php') ?>">Stok Barang</a>
  <?php endif; ?>
    <div class="nav-label">Laporan</div>
    <a class="nav-link<?= nav_active('/laporan/stok') ?>" href="<?= url('laporan/stok.php') ?>">Laporan Stok</a>
    <a class="nav-link<?= nav_active('/laporan/barang-masuk') ?>" href="<?= url('laporan/barang-masuk.php') ?>">Laporan Masuk</a>
    <a class="nav-link<?= nav_active('/laporan/barang-keluar') ?>" href="<?= url('laporan/barang-keluar.php') ?>">Laporan Keluar</a>
  </nav>
</aside>
<div class="main">
