<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/users/index.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);

if ($id === current_user()['id']) {
    flash_set('error', 'Tidak bisa menghapus akun sendiri.');
    redirect('admin/users/index.php');
}

$stmt = db()->prepare('SELECT nama FROM users WHERE id = ?');
$stmt->execute([$id]);
$nama = $stmt->fetchColumn();
if (!$nama) { flash_set('error', 'Pengguna tidak ditemukan.'); redirect('admin/users/index.php'); }

$stmt = db()->prepare('SELECT (SELECT COUNT(*) FROM barang_masuk WHERE user_id = ?) +
                              (SELECT COUNT(*) FROM barang_keluar WHERE user_id = ?)');
$stmt->execute([$id, $id]);
$jumlah = (int) $stmt->fetchColumn();

if ($jumlah > 0) {
    flash_set('error', "Pengguna '{$nama}' tercatat di {$jumlah} transaksi — nonaktifkan saja, jangan dihapus.");
} else {
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    log_activity(current_user()['id'], 'delete-user', $nama);
    flash_set('success', "Pengguna '{$nama}' dihapus.");
}
redirect('admin/users/index.php');
