# Spec: ERP Gudang — Aplikasi Inventori dengan RBAC

**Tanggal:** 15 Juli 2026
**Matkul:** Web 2 (SMT 4)
**Stack:** PHP native (tanpa framework) + MySQL + PDO
**Lokasi:** `web2/erp-gudang`

## 1. Tujuan

Aplikasi ERP modul inventori gudang untuk tugas besar Web 2. Dua role dengan
otoritas berbeda (RBAC): **Admin** dan **Pengelola Gudang**. Dinilai lewat
rubrik 10 indikator, masing-masing dinilai dari dua sisi: hasil project (Pro)
dan pemahaman saat tanya-jawab (Ph). Karena itu seluruh kode harus bisa
dijelaskan baris-per-baris — tanpa framework, tanpa library black-box, semua
asset lokal.

## 2. Pemetaan rubrik

| # | Indikator | Dipenuhi oleh |
|---|-----------|---------------|
| A1–A2 | Create | Form tambah di 6 modul (user, barang, kategori, supplier, barang masuk, barang keluar) |
| A3–A4 | Read | List ber-JOIN + pagination + halaman detail |
| A5–A6 | Update | Form edit di semua modul; edit transaksi mengoreksi stok |
| A7–A8 | Delete | Hapus dengan modal konfirmasi; hapus transaksi mengoreksi stok |
| B1 | Login | Login + captcha + OTP 2FA, register + verifikasi email OTP, lupa password via OTP, session, lockout |
| B2 | Desain | Custom design system CSS (bukan template), layout sidebar, komponen konsisten |
| B3 | Find | Pencarian + filter server-side di setiap list (SQL LIKE, filter relasi, filter tanggal) |
| B4 | Relasi | Foreign key nyata antar 8 tabel; list menampilkan data JOIN |
| B5 | Import | Import barang CSV: template → upload → preview + validasi per baris → simpan |
| B6 | Report | Laporan stok & transaksi per periode; cetak (print CSS) + export CSV |

## 3. Role & otoritas (RBAC)

Pembagian "master vs operasional":

| Fitur | Admin | Pengelola Gudang |
|-------|:-----:|:----------------:|
| Dashboard (versi masing-masing) | ✓ | ✓ |
| CRUD user + ubah role/status | ✓ | – |
| CRUD barang, kategori, supplier | ✓ | – |
| Import barang (CSV) | ✓ | – |
| CRUD barang masuk / barang keluar | – | ✓ |
| Lihat + cari stok barang | ✓ (via list barang) | ✓ (halaman stok sendiri) |
| Laporan stok | ✓ | ✓ |
| Laporan barang masuk/keluar | ✓ | ✓ |
| Activity log | ✓ | – |

Penegakan di kode: setiap halaman diawali `require_login()` dan
`require_role('admin')` / `require_role('gudang')` dari `includes/auth.php`.
Akses role yang salah → halaman 403. Menu sidebar dirender sesuai role.

Kelola user (admin): admin dapat **membuat user baru langsung terverifikasi**
(pilih role, tanpa OTP — jadi "Create Account" terdemokan dua arah: register
publik ber-OTP dan pembuatan oleh admin), mengubah role/status, dan menghapus.
User yang sudah tercatat di transaksi tidak bisa dihapus (pesan: nonaktifkan
saja). User `is_active=0` ditolak saat login dengan pesan yang jelas.

## 4. Skema database (8 tabel)

Database: `erp_gudang`. Semua FK pakai constraint sungguhan.

```
users          id, nama, email UNIQUE, password_hash, role ENUM('admin','gudang'),
               is_verified TINYINT, is_active TINYINT, failed_attempts INT,
               locked_until DATETIME NULL, created_at, updated_at
otp_codes      id, user_id FK→users, code_hash, purpose ENUM('register','login','reset'),
               expires_at, used_at NULL, created_at
kategori       id, nama, deskripsi, created_at
supplier       id, nama, telepon, email, alamat, created_at
barang         id, kode_barang UNIQUE (BRG-0001), nama, kategori_id FK→kategori,
               satuan, harga, stok INT, stok_minimum INT, created_at, updated_at
barang_masuk   id, kode_transaksi UNIQUE (TRX-IN-YYYYMMDD-###), barang_id FK→barang,
               supplier_id FK→supplier, jumlah, tanggal, keterangan, user_id FK→users,
               created_at
barang_keluar  id, kode_transaksi UNIQUE (TRX-OUT-...), barang_id FK→barang, jumlah,
               tanggal, tujuan, user_id FK→users, created_at
activity_log   id, user_id FK→users, aksi, detail, created_at
```

Aturan stok (selalu dalam `BEGIN TRANSACTION … COMMIT`):

- Tambah barang masuk → `stok += jumlah`.
- Pengurangan stok (barang keluar, atau koreksi lain yang menurunkan stok)
  memakai satu UPDATE atomik — bukan pola "SELECT dulu baru UPDATE" yang
  rawan race condition:
  `UPDATE barang SET stok = stok - :jumlah WHERE id = :id AND stok >= :jumlah`
  → jika baris yang berubah = 0, berarti stok tidak cukup → rollback + pesan
  error. Pengecekan dan pengurangan terjadi dalam satu operasi di database.
- Edit transaksi → stok dikoreksi sebesar selisihnya (delta), dengan guard
  atomik yang sama bila delta menurunkan stok.
- Hapus transaksi → efek stoknya dibalik. Hapus barang keluar mengembalikan
  stok; hapus barang masuk menurunkan stok (ditolak jika membuat stok negatif).
- Data yang masih dirujuk tidak boleh dihapus: kategori/supplier yang dipakai
  barang/transaksi, barang yang punya transaksi, user yang tercatat di
  transaksi — semua dicek dulu dan ditolak dengan pesan yang jelas, bukan
  error SQL mentah. Khusus `activity_log.user_id` memakai `ON DELETE SET
  NULL` supaya jejak audit tetap utuh walau user-nya dihapus.

`otp_codes` satu tabel untuk tiga alur (register, login 2FA, reset password),
dibedakan kolom `purpose`. Kode disimpan sebagai hash, bukan plaintext.

## 5. Alur autentikasi

- **Register** (publik): nama + email + password + konfirmasi + captcha →
  user tersimpan `is_verified=0`, role default `gudang` → OTP 6 digit dikirim
  ke email → halaman verifikasi → benar & belum expired → `is_verified=1` →
  arahkan ke login. Jika email sudah terdaftar tapi **belum terverifikasi**,
  daftar ulang tidak error UNIQUE — data user diperbarui dan OTP dikirim
  ulang.
- **Login**: email + password + captcha → cocok → OTP 2FA dikirim ke email →
  verifikasi → session dibuat (`user_id`, `role`) → redirect ke dashboard
  sesuai role.
- **Lupa password**: masukkan email → OTP dikirim → verifikasi → form password
  baru → semua OTP reset user itu ditandai terpakai.
- **Aturan OTP**: 6 digit, expired 10 menit, sekali pakai, resend cooldown
  60 detik, disimpan sebagai hash. Expiry dihitung **dan** dibandingkan di
  PHP (timezone `Asia/Jakarta` di-set satu kali di `config.php`) — tidak
  membandingkan jam PHP dengan jam MySQL, supaya tidak ada bug selisih zona
  waktu.
- **Anti brute-force**: 5 kali gagal login → akun terkunci 15 menit. Dicatat
  di kolom `failed_attempts` + `locked_until` pada tabel `users`; reset ke 0
  saat login berhasil.
- **Captcha**: gambar buatan sendiri dengan PHP GD (string acak terdistorsi,
  jawaban di session, regenerate tiap dipakai).
- **Email**: PHPMailer + Gmail SMTP (App Password), kredensial di
  `config/config.php` yang di-gitignore; ada `config.example.php`. PHPMailer
  di-vendor manual (salin 3 file class-nya ke `includes/phpmailer/`, di-require
  langsung) — **tanpa Composer**, konsisten dengan prinsip tanpa black box.
- **Keamanan dasar**: `password_hash()`/`password_verify()` (bcrypt), PDO
  prepared statements di semua query, token CSRF di semua form POST,
  `session_regenerate_id()` setelah login, output di-escape dengan helper
  `e()` (htmlspecialchars).

## 6. Struktur folder

```
erp-gudang/
├─ config/        db.php (PDO), config.php (kredensial, gitignored), config.example.php
├─ includes/      auth.php (guard), helpers.php, csrf.php, mailer.php, otp.php, flash.php
├─ partials/      head.php, sidebar.php, topbar.php, footer.php
├─ auth/          login.php, register.php, verify-otp.php, forgot-password.php,
│                 reset-password.php, captcha.php, logout.php
├─ admin/         dashboard.php, users/, barang/, kategori/, supplier/,
│                 import.php, laporan/, activity-log.php
├─ gudang/        dashboard.php, barang-masuk/, barang-keluar/, stok.php, laporan/
├─ assets/        css/ (design system), js/ (chart.js lokal, app.js), img/
├─ docs/          spec & plan
├─ database.sql   schema + seeder
└─ index.php      redirect ke login / dashboard sesuai session
```

Setiap modul CRUD berpola sama: `index.php` (list + find + pagination),
`create.php`, `edit.php`, `delete.php` (POST + CSRF). URL = lokasi file,
tanpa router.

## 7. Fitur per modul

- **Dashboard admin**: kartu statistik (total barang/kategori/supplier/user),
  grafik barang masuk vs keluar per bulan (Chart.js lokal), daftar stok
  menipis (stok ≤ stok_minimum), aktivitas terakhir.
- **Dashboard gudang**: kartu transaksi hari ini & bulan ini, stok menipis,
  transaksi terakhir milik semua user gudang.
- **Find (B3)**: di setiap list — input pencarian (LIKE pada kode/nama),
  dropdown filter relasi (kategori/supplier), filter rentang tanggal untuk
  transaksi, semuanya server-side + pagination; parameter tersimpan di URL.
- **Import (B5)**: hanya admin, untuk data barang. Alur: unduh template CSV →
  upload → preview tabel dengan status per baris (OK / error: kode duplikat,
  kategori tidak ditemukan, angka tidak valid) → hanya baris valid yang
  disimpan setelah konfirmasi → ringkasan hasil. Parser tahan terhadap CSV
  keluaran Excel locale Indonesia: **auto-deteksi delimiter `;` vs `,`** dan
  strip BOM UTF-8 di awal file.
- **Report (B6)**: laporan stok (semua barang + nilai stok + status), laporan
  barang masuk & keluar dengan filter periode. Tombol **Cetak** membuka
  tampilan print-friendly (`@media print`, kop laporan, tanda tangan) untuk
  save-as-PDF dari browser; tombol **Export CSV** mengunduh data terfilter.
- **Activity log**: mencatat login, register, CRUD penting, import; tampil
  untuk admin.

## 8. Arah desain UI (B2)

Custom design system CSS tanpa framework: layout sidebar + topbar, satu warna
aksen khas, tipografi & spacing konsisten via CSS custom properties, komponen
seragam (tabel data, badge status stok, modal konfirmasi, toast, empty state,
form dengan error per-field). Halaman auth pakai layout berbeda (split/card).
Seluruh asset lokal — aplikasi berfungsi penuh tanpa internet kecuali
pengiriman email. Detail visual ditentukan dengan skill frontend-design saat
implementasi.

## 9. Error handling

Validasi server-side di semua form dengan pesan per-field Bahasa Indonesia;
form repopulate saat gagal. Flash message untuk hasil aksi. Halaman 403 untuk
salah role, 404 untuk data tidak ditemukan. Kegagalan SMTP ditampilkan sebagai
pesan ramah ("gagal mengirim email, coba lagi") + dicatat di error log PHP —
tidak pernah menampilkan stack trace/SQL error mentah.

## 10. Pengujian & verifikasi

- `database.sql` berisi schema + seeder: 1 admin, 1 pengelola gudang, ±10
  kategori, ±8 supplier, ±30 barang, transaksi contoh 2 bulan. **Penting:**
  karena login memakai OTP 2FA via email sungguhan, akun demo harus memakai
  alamat email asli yang inbox-nya bisa kamu buka saat presentasi (mis.
  `bimantarats+admin@gmail.com` untuk admin + satu alamat lagi/alias `+gudang` untuk
  pengelola gudang).
- Checklist uji manual per indikator rubrik (login penuh dengan OTP asli,
  CRUD tiap modul, find, import file valid & rusak, report + cetak + CSV,
  akses silang role → 403) dijalankan via browser sebelum dinyatakan selesai.
- File `docs/PANDUAN.md`: cara setup (XAMPP/MAMP), konfigurasi Gmail App
  Password, akun demo, dan ringkasan "cara kerja tiap fitur" sebagai bahan
  belajar presentasi.

## 11. Risiko demo & mitigasi

Karena OTP memakai Gmail SMTP sungguhan **tanpa fallback** (keputusan sadar),
seluruh demo tersandera keberhasilan kirim email: jika SMTP gagal, login tidak
bisa → CRUD/Find/Import/Report ikut tak terdemokan. Mitigasi (didokumentasikan
di PANDUAN, wajib dilakukan):

1. **Sebelum kelas**: login kedua akun (admin & gudang) di dua profil browser
   berbeda — session tetap hidup, sehingga demo fitur non-login aman walau
   SMTP bermasalah; alur login+OTP tetap didemokan live sebagai atraksi utama.
2. **H-1**: tes kirim OTP end-to-end; cek kuota/lock Gmail App Password.
3. **Cadangan koneksi**: siapkan hotspot HP — WiFi kampus sering memblokir
   port SMTP (587).
4. Tombol **kirim ulang OTP** selalu tersedia (cooldown 60 detik) dan
   kegagalan SMTP menampilkan pesan yang bisa ditindak, bukan halaman kosong.

## Di luar scope

Purchase order/purchasing, stock opname, multi-gudang, REST API, upload foto
barang, notifikasi real-time. Tidak dikerjakan agar fokus ke 10 indikator.
