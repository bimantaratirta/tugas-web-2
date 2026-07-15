<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/stok.php';
require_role('gudang');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('gudang/barang-masuk/index.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM barang_masuk WHERE id = ?');
$stmt->execute([$id]);
$trx = $stmt->fetch();
if (!$trx) { flash_set('error', 'Transaksi tidak ditemukan.'); redirect('gudang/barang-masuk/index.php'); }

db()->beginTransaction();
if (!stok_kurang((int) $trx['barang_id'], (int) $trx['jumlah'])) {
    db()->rollBack();
    flash_set('error', "Tidak bisa menghapus {$trx['kode_transaksi']}: stok barang sudah terpakai transaksi lain.");
} else {
    db()->prepare('DELETE FROM barang_masuk WHERE id = ?')->execute([$id]);
    db()->commit();
    log_activity(current_user()['id'], 'delete-barang-masuk', $trx['kode_transaksi']);
    flash_set('success', "Transaksi {$trx['kode_transaksi']} dihapus, stok dikoreksi.");
}
redirect('gudang/barang-masuk/index.php');
