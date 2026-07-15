# ERP Gudang

ERP Gudang adalah aplikasi manajemen inventori berbasis web untuk mencatat
kategori, supplier, barang, serta transaksi barang masuk dan barang keluar
dengan stok yang selalu konsisten. Aplikasi membedakan dua peran pengguna —
Administrator (mengelola master data: kategori, supplier, barang, dan akun
pengguna) dan Pengelola Gudang (mencatat transaksi barang masuk/keluar serta
memantau stok) — dan menyediakan dashboard ringkasan, log aktivitas, import
data barang dari CSV, serta laporan stok/barang masuk/barang keluar yang bisa
dicetak maupun diekspor ke CSV.

Dari sisi teknis, aplikasi dibangun dengan PHP native (tanpa framework,
tanpa Composer) di atas MySQL melalui PDO, dengan keamanan login berlapis:
captcha buatan sendiri (PHP GD), verifikasi dua langkah via kode OTP yang
dikirim email (PHPMailer/SMTP), penguncian akun setelah 5 kali salah
password, dan proteksi CSRF di setiap form. Tampilan mengikuti gaya
Horizon UI dengan warna aksen `#4318FF` dan font DM Sans yang di-vendor
lokal (tanpa CDN). Lihat **[docs/PANDUAN.md](docs/PANDUAN.md)** untuk cara
menjalankan aplikasi, konfigurasi Gmail App Password, akun demo, dan
strategi hari demo.

## Pemetaan indikator rubrik

| Indikator | Bukti di aplikasi |
|---|---|
| Create | `*/form.php` semua modul (barang, kategori, supplier, users, transaksi) |
| Read | `*/index.php` + pagination + JOIN |
| Update | `*/form.php?id=` (transaksi ikut koreksi stok) |
| Delete | `*/delete.php` POST + CSRF + guard referensi |
| Login | `auth/login.php` (captcha, lockout, OTP 2FA), `auth/register.php`, `auth/forgot-password.php` |
| Desain | `assets/css/app.css` — mengikuti Horizon UI (brand `#4318FF`, DM Sans lokal) |
| Find | toolbar cari + filter di semua `index.php` |
| Relasi | `database.sql` (FK), list ber-JOIN |
| Import | `admin/import.php` + `includes/csv.php` |
| Report | `laporan/*.php` + `assets/css/print.css` |
