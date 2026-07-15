<?php
require_once __DIR__ . '/../config/db.php';

function stok_tambah(int $barangId, int $jumlah): void
{
    db()->prepare('UPDATE barang SET stok = stok + ? WHERE id = ?')
        ->execute([$jumlah, $barangId]);
}

function stok_kurang(int $barangId, int $jumlah): bool
{
    $stmt = db()->prepare('UPDATE barang SET stok = stok - ? WHERE id = ? AND stok >= ?');
    $stmt->execute([$jumlah, $barangId, $jumlah]);
    return $stmt->rowCount() === 1;
}

function next_kode_transaksi(string $prefix, string $table, string $tanggal): string
{
    if (!in_array($table, ['barang_masuk', 'barang_keluar'], true)) {
        throw new InvalidArgumentException('Tabel transaksi tidak dikenal.');
    }
    $key  = $prefix . '-' . date('Ymd', strtotime($tanggal)) . '-';
    $stmt = db()->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(kode_transaksi, -3) AS UNSIGNED)), 0)
                           FROM {$table} WHERE kode_transaksi LIKE ?");
    $stmt->execute([$key . '%']);
    return $key . str_pad((string) ((int) $stmt->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
}
