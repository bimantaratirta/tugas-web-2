<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/supplier/index.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT nama FROM supplier WHERE id = ?');
$stmt->execute([$id]);
$nama = $stmt->fetchColumn();
if (!$nama) { flash_set('error', 'Supplier tidak ditemukan.'); redirect('admin/supplier/index.php'); }

$stmt = db()->prepare('SELECT COUNT(*) FROM barang_masuk WHERE supplier_id = ?');
$stmt->execute([$id]);
$dipakai = (int) $stmt->fetchColumn();

if ($dipakai > 0) {
    flash_set('error', "Supplier '{$nama}' punya {$dipakai} transaksi barang masuk — tidak bisa dihapus.");
} else {
    db()->prepare('DELETE FROM supplier WHERE id = ?')->execute([$id]);
    log_activity(current_user()['id'], 'delete-supplier', $nama);
    flash_set('success', "Supplier '{$nama}' dihapus.");
}
redirect('admin/supplier/index.php');
