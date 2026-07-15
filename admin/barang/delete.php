<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/barang/index.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT nama FROM barang WHERE id = ?');
$stmt->execute([$id]);
$nama = $stmt->fetchColumn();
if (!$nama) { flash_set('error', 'Barang tidak ditemukan.'); redirect('admin/barang/index.php'); }

$stmt = db()->prepare('SELECT (SELECT COUNT(*) FROM barang_masuk WHERE barang_id = ?) +
                              (SELECT COUNT(*) FROM barang_keluar WHERE barang_id = ?)');
$stmt->execute([$id, $id]);
$dipakai = (int) $stmt->fetchColumn();

if ($dipakai > 0) {
    flash_set('error', "Barang '{$nama}' punya {$dipakai} transaksi — tidak bisa dihapus.");
} else {
    db()->prepare('DELETE FROM barang WHERE id = ?')->execute([$id]);
    log_activity(current_user()['id'], 'delete-barang', $nama);
    flash_set('success', "Barang '{$nama}' dihapus.");
}
redirect('admin/barang/index.php');
