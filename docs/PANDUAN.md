# Panduan ERP Gudang

## Menjalankan aplikasi

**Cara A — PHP built-in (dev/Mac):**
1. `mysql -u root < database.sql`
2. Salin `config/config.example.php` → `config/config.php`, isi SMTP.
3. `php -S localhost:8000` di folder project → buka http://localhost:8000

**Cara B — XAMPP (Windows/demo kampus):** salin folder ke `htdocs/erp-gudang`,
import `database.sql` via phpMyAdmin, ubah `BASE_URL` menjadi
`http://localhost/erp-gudang`, sesuaikan `DB_USER`/`DB_PASS` di
`config/config.php`.

## Konfigurasi Gmail App Password (wajib untuk OTP)

1. Google Account → Security → aktifkan **2-Step Verification**.
2. Security → **App passwords** → pilih Mail → salin 16 karakter.
3. Isi `SMTP_USER` (alamat Gmail) dan `SMTP_PASS` (app password) di `config/config.php`.
4. Tes: `php scripts/test-mail.php` → harus tercetak `TERKIRIM`.

## Akun demo

| Role | Email | Password |
|---|---|---|
| Administrator | bimantarats+admin@gmail.com | admin123 |
| Pengelola Gudang | bimantarats+gudang@gmail.com | gudang123 |

Kedua alamat memakai alias `+` dari `bimantarats@gmail.com`, jadi semua email
OTP untuk kedua akun bermuara ke satu inbox (`bimantarats@gmail.com`) — cukup
buka inbox itu saat demo untuk mengambil kode OTP siapa pun yang login.

## Strategi hari demo (WAJIB — login bergantung email)

1. **Sebelum kelas**: login kedua akun (admin & gudang) di dua profil browser
   berbeda dan biarkan sesi tetap terbuka. Kalau SMTP bermasalah saat demo,
   seluruh fitur CRUD/laporan/dashboard tetap bisa didemokan dari sesi yang
   sudah login; sisakan satu percobaan login+OTP live untuk ditunjukkan
   terpisah (bukan sebagai syarat membuka fitur lain).
2. **H-1**: jalankan `php scripts/test-mail.php` lalu lakukan satu putaran
   login penuh (password → OTP → dashboard) untuk memastikan SMTP masih
   berfungsi menjelang hari-H.
3. Bawa **hotspot HP** sebagai cadangan — WiFi kampus sering memblokir port
   SMTP 587 sehingga email OTP gagal terkirim dari jaringan kampus.
4. Ada tombol "Kirim ulang OTP" (aktif setelah jeda 60 detik) bila email
   lambat masuk — pakai ini alih-alih mengulang dari awal.

## Cara kerja tiap fitur (bahan tanya-jawab)

- **Login**: password dicek dengan `password_verify` (bcrypt) → jika benar,
  OTP 6 digit dibuat (`otp_create`), hash-nya (`password_hash`) disimpan di
  tabel `otp_codes` dengan `expires_at` 10 menit ke depan → email OTP dikirim
  via PHPMailer/SMTP → di `auth/verify-otp.php` kode dicocokkan dengan
  `password_verify` dan langsung ditandai `used_at` (sekali pakai) →
  `login_user()` menyimpan data user ke session dan memanggil
  `session_regenerate_id(true)`. Password salah 5× berturut-turut menaikkan
  `failed_attempts` dan mengunci akun 15 menit lewat kolom `locked_until`;
  login sukses mereset kedua kolom itu ke 0/NULL.
- **Captcha**: gambar PNG dibuat langsung dengan PHP GD (`auth/captcha.php`,
  garis dan noise pixel acak agar sulit di-OCR), teks jawabannya disimpan di
  `$_SESSION['captcha_text']`. Saat submit, `captcha_check()` di
  `includes/helpers.php` membandingkan input dengan sesi lalu menghapus
  sesi tersebut sehingga captcha yang sama tidak bisa dipakai ulang.
- **RBAC**: setiap halaman terproteksi memanggil `require_role('admin')`
  atau `require_role('gudang')` di baris-baris pertama (setelah require
  `includes/auth.php`) — fungsi ini memastikan user login lalu mencocokkan
  role di session; kalau tidak cocok, langsung `http_response_code(403)` dan
  render `errors/403.php`. Menu di `partials/sidebar.php` juga dirender
  berbeda sesuai role sehingga menu yang tidak relevan tidak ditampilkan.
- **Stok**: nilai `stok` di tabel `barang` hanya pernah diubah lewat fungsi
  di `includes/stok.php`. Penambahan (`stok_tambah`) memakai
  `UPDATE barang SET stok = stok + ? WHERE id = ?`; pengurangan
  (`stok_kurang`) memakai UPDATE atomik satu langkah
  `... SET stok = stok - ? WHERE id = ? AND stok >= ?` — pengecekan cukup/
  tidaknya stok dan pengurangannya terjadi dalam satu query sehingga tidak
  ada celah race condition. Form barang masuk/keluar membungkus
  insert/update transaksi plus penyesuaian stok dalam satu
  `db()->beginTransaction()` ... `commit()`/`rollBack()`, termasuk saat
  transaksi lama diedit (stok lama dikembalikan dulu sebelum stok baru
  diterapkan).
- **Find**: setiap halaman `index.php` menerima parameter pencarian/filter
  dari `$_GET`, membangun klausa `WHERE ... LIKE ?` (dan filter relasi/
  tanggal bila ada) memakai prepared statement, lalu meneruskan seluruh
  parameter itu ke query string tautan pagination — sehingga pencarian dan
  filter tetap aktif ketika pindah halaman.
- **Relasi**: delapan tabel terhubung lewat foreign key sungguhan di
  `database.sql` (mis. `barang.kategori_id → kategori.id`,
  `barang_masuk.supplier_id → supplier.id`). Daftar (list) menampilkan hasil
  `JOIN` sehingga yang muncul adalah nama kategori/supplier/barang, bukan id
  mentah. Sebelum menghapus baris yang masih dirujuk, `delete.php` melakukan
  `SELECT COUNT(*)` ke tabel anak; jika `> 0`, penghapusan ditolak dan
  ditampilkan pesan ramah lewat flash message, bukan error database.
- **Import**: `admin/import.php` dua langkah (upload → preview → confirm).
  `includes/csv.php` membaca file dengan `fgetcsv`, mendeteksi delimiter
  `;` atau `,` dari baris header (`csv_detect_delimiter`), dan membuang BOM
  UTF-8 bila ada (`csv_strip_bom`). Tiap baris divalidasi sendiri-sendiri
  (`import_validate_row`) — baris valid dan tidak valid sama-sama tampil di
  preview lengkap dengan pesan errornya, tetapi hanya baris valid yang
  disimpan ke tabel `barang` (dalam satu transaction) setelah pengguna
  menekan konfirmasi.
- **Report**: setiap halaman di `laporan/` membangun query terfilter lewat
  parameter `$_GET` (kategori, status, rentang tanggal, dsb). Tampilan yang
  sama dipakai untuk cetak — `assets/css/print.css` menyembunyikan sidebar/
  topbar/toolbar via `@media print`-friendly class `no-print` sehingga
  browser "Print → Save as PDF" menghasilkan halaman rapi. Tombol Export CSV
  menjalankan query yang sama lalu menstream hasilnya dengan `fputcsv`,
  membawa filter yang sedang aktif di URL.
