<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/kategori/index.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT nama FROM kategori WHERE id = ?');
$stmt->execute([$id]);
$nama = $stmt->fetchColumn();
if (!$nama) { flash_set('error', 'Kategori tidak ditemukan.'); redirect('admin/kategori/index.php'); }

$stmt = db()->prepare('SELECT COUNT(*) FROM barang WHERE kategori_id = ?');
$stmt->execute([$id]);
$dipakai = (int) $stmt->fetchColumn();

if ($dipakai > 0) {
    flash_set('error', "Kategori '{$nama}' dipakai {$dipakai} barang — tidak bisa dihapus.");
} else {
    db()->prepare('DELETE FROM kategori WHERE id = ?')->execute([$id]);
    log_activity(current_user()['id'], 'delete-kategori', $nama);
    flash_set('success', "Kategori '{$nama}' dihapus.");
}
redirect('admin/kategori/index.php');
