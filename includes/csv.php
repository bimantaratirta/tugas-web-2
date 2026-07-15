<?php

function csv_detect_delimiter(string $line): string
{
    return substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
}

function csv_strip_bom(string $s): string
{
    return str_starts_with($s, "\xEF\xBB\xBF") ? substr($s, 3) : $s;
}

function csv_read(string $filePath): array
{
    $h = fopen($filePath, 'r');
    if (!$h) return [[], []];
    $first   = csv_strip_bom((string) fgets($h));
    $delim   = csv_detect_delimiter($first);
    $headers = str_getcsv(trim($first), $delim, '"', '');
    $rows    = [];
    while (($r = fgetcsv($h, 0, $delim, '"', '')) !== false) {
        if (count($r) === 1 && trim((string) $r[0]) === '') continue;
        $rows[] = $r;
    }
    fclose($h);
    return [$headers, $rows];
}

function import_validate_row(array $row, array $ctx): array
{
    $gagal = fn(string $pesan) => ['ok' => false, 'error' => $pesan, 'data' => []];
    [$kode, $nama, $kategori, $satuan, $harga, $stok, $stokMin] =
        array_map(fn($v) => trim((string) $v), array_pad($row, 7, ''));

    if ($kode === '' || !preg_match('/^[A-Za-z0-9\-]+$/', $kode)) {
        return $gagal('Kode barang kosong atau berkarakter tidak valid.');
    }
    $kode = strtoupper($kode);
    if (isset($ctx['kode_db'][$kode]))   return $gagal('Kode sudah ada di database.');
    if (isset($ctx['kode_file'][$kode])) return $gagal('Kode duplikat di dalam file.');
    if ($nama === '')                    return $gagal('Nama barang kosong.');
    $kategoriId = $ctx['kategori'][mb_strtolower($kategori)] ?? null;
    if (!$kategoriId)                    return $gagal("Kategori '{$kategori}' tidak ditemukan.");
    if ($satuan === '')                  return $gagal('Satuan kosong.');
    if (!is_numeric($harga) || (float) $harga < 0) return $gagal('Harga harus angka ≥ 0.');
    if (!ctype_digit($stok))             return $gagal('Stok harus bilangan bulat ≥ 0.');
    if (!ctype_digit($stokMin))          return $gagal('Stok minimum harus bilangan bulat ≥ 0.');

    return ['ok' => true, 'error' => '', 'data' => [
        'kode_barang' => $kode, 'nama' => $nama, 'kategori_id' => (int) $kategoriId,
        'satuan' => $satuan, 'harga' => (float) $harga,
        'stok' => (int) $stok, 'stok_minimum' => (int) $stokMin,
    ]];
}
