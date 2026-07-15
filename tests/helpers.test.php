<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';

check(e('<b>"x"</b>') === '&lt;b&gt;&quot;x&quot;&lt;/b&gt;', 'e() meng-escape HTML');
check(e(null) === '', 'e(null) aman');
check(format_angka(1234567) === '1.234.567', 'format_angka pakai titik ribuan');
check(format_rupiah(5000) === 'Rp 5.000', 'format_rupiah');
check(format_tanggal('2026-07-15') === '15 Jul 2026', 'format_tanggal Indonesia');
check(format_tanggal(null) === '-', 'format_tanggal null');
check(err(['nama' => 'Wajib diisi'], 'nama') === '<div class="field-error">Wajib diisi</div>', 'err() render error');
check(err([], 'nama') === '', 'err() kosong tanpa error');
check(url('auth/login.php') === BASE_URL . '/auth/login.php', 'url() gabung BASE_URL');
