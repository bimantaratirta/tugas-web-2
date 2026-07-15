<?php
require_once __DIR__ . '/../includes/csv.php';

check(csv_detect_delimiter('a;b;c') === ';', 'deteksi delimiter titik-koma (Excel Indonesia)');
check(csv_detect_delimiter('a,b,c') === ',', 'deteksi delimiter koma');
check(csv_strip_bom("\xEF\xBB\xBFkode") === 'kode', 'strip BOM UTF-8');
check(csv_strip_bom('kode') === 'kode', 'tanpa BOM tidak berubah');

$ctx = [
    'kategori'  => ['atk' => 2, 'elektronik' => 1],
    'kode_db'   => ['BRG-0001' => true],
    'kode_file' => [],
];
$ok = import_validate_row(['BRG-2001', 'Spidol', 'ATK', 'pcs', '9000', '10', '3'], $ctx);
check($ok['ok'] && $ok['data']['kategori_id'] === 2, 'baris valid: kategori dipetakan ke id');
check(!import_validate_row(['BRG-0001', 'X', 'ATK', 'pcs', '1', '1', '1'], $ctx)['ok'], 'tolak kode yang sudah ada di DB');
check(!import_validate_row(['BRG-2002', 'Y', 'Mainan', 'pcs', '1', '1', '1'], $ctx)['ok'], 'tolak kategori tak dikenal');
check(!import_validate_row(['BRG-2003', 'Z', 'ATK', 'pcs', 'abc', '1', '1'], $ctx)['ok'], 'tolak harga bukan angka');
check(!import_validate_row(['', 'Z', 'ATK', 'pcs', '1', '1', '1'], $ctx)['ok'], 'tolak kode kosong');
