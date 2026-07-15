<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/stok.php';
require_role('gudang');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('gudang/barang-keluar/index.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM barang_keluar WHERE id = ?');
$stmt->execute([$id]);
$trx = $stmt->fetch();
if (!$trx) { flash_set('error', 'Transaksi tidak ditemukan.'); redirect('gudang/barang-keluar/index.php'); }

db()->beginTransaction();
stok_tambah((int) $trx['barang_id'], (int) $trx['jumlah']);
db()->prepare('DELETE FROM barang_keluar WHERE id = ?')->execute([$id]);
db()->commit();
log_activity(current_user()['id'], 'delete-barang-keluar', $trx['kode_transaksi']);
flash_set('success', "Transaksi {$trx['kode_transaksi']} dihapus, stok dikembalikan.");
redirect('gudang/barang-keluar/index.php');
