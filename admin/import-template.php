<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template-import-barang.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['kode_barang', 'nama', 'kategori', 'satuan', 'harga', 'stok', 'stok_minimum'], ',', '"', '\\');
fputcsv($out, ['BRG-1001', 'Contoh Barang A', 'ATK', 'pcs', '15000', '20', '5'], ',', '"', '\\');
fputcsv($out, ['BRG-1002', 'Contoh Barang B', 'Elektronik', 'unit', '250000', '3', '2'], ',', '"', '\\');
fclose($out);
