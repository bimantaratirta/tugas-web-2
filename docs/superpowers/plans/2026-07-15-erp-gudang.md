# ERP Gudang — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Aplikasi inventori gudang PHP native + MySQL dengan RBAC 2 role (admin, pengelola gudang) yang memenuhi 10 indikator rubrik Web 2.

**Architecture:** Struktur per-halaman tanpa router (URL = lokasi file). Shared includes untuk PDO, guard auth/role, CSRF, OTP, mailer, dan operasi stok. Layout via partials. Semua asset lokal.

**Tech Stack:** PHP 8+ (ext: pdo_mysql, gd), MySQL, PHPMailer (di-vendor manual, tanpa Composer), Chart.js (file lokal). Spec: `docs/superpowers/specs/2026-07-15-erp-gudang-design.md`.

## Global Constraints

- **TANPA KOMENTAR APA PUN di semua file kode** (PHP, CSS, JS, SQL): tidak ada `//`, `#`, `/* */`, `<!-- -->`, `--` SQL, maupun docblock. Blok kode di rencana ini memuat komentar sebagai penjelas UNTUK pembaca rencana — saat mengimplementasi, **hapus setiap komentar** dan hasilkan kode bersih tanpa komentar. Verifikasi tiap task: `grep -rnE '//|/\*|<!--|^\s*#|--' <file>` untuk memastikan tidak ada komentar tersisa (kecuali `//` di dalam string URL seperti `https://`).
- **Desain mengikuti Horizon UI** (admin template open-source): brand ungu `#4318FF`, latar `#F4F7FE`, kartu putih rounded-20 + shadow lembut, sidebar putih dengan indikator brand di item aktif, font DM Sans (di-vendor lokal di `assets/fonts/`). Semua ditetapkan di `assets/css/app.css` (Task 3); task lain hanya memakai nama kelas yang sudah ada.
- **Tanpa Composer, tanpa framework.** Library pihak ketiga hanya PHPMailer (3 file di `includes/phpmailer/`), Chart.js (`assets/js/chart.umd.min.js`), dan font DM Sans woff2 (`assets/fonts/`), semuanya file lokal.
- **Semua query lewat PDO prepared statements.** Tidak ada string interpolation berisi input user di SQL.
- **Semua form POST wajib `csrf_field()` + `csrf_verify()`.** Semua output user wajib `e()`.
- **Semua teks UI Bahasa Indonesia.**
- **Timezone `Asia/Jakarta`** di-set sekali di `config/config.php`; expiry OTP dihitung & dibandingkan di PHP (jangan pakai `NOW()` MySQL untuk data yang dibandingkan PHP).
- DB dev: `erp_gudang`, MySQL lokal `root` tanpa password. Server dev: `php -S localhost:8000` dari root project. `BASE_URL` dari config.
- `config/config.php` di-gitignore; `config/config.example.php` di-commit.
- Halaman admin diawali `require_role('admin')`, halaman gudang `require_role('gudang')`, laporan `require_login()`.
- Aksi penting dicatat via `log_activity()` (login, register, create/update/delete semua modul, import).
- Commit setelah tiap task, pesan Bahasa Indonesia berformat `feat:/fix:/docs:`.

## Peta File

```
erp-gudang/
├─ index.php                     redirect sesuai session/role
├─ database.sql                  schema + seeder
├─ .gitignore
├─ config/
│  ├─ config.example.php         template kredensial (di-commit)
│  ├─ config.php                 kredensial asli (gitignored)
│  └─ db.php                     function db(): PDO singleton
├─ includes/
│  ├─ helpers.php                e, url, redirect, format_*, err, captcha_check
│  ├─ flash.php                  flash_set / flash_get
│  ├─ csrf.php                   csrf_token / csrf_field / csrf_verify
│  ├─ auth.php                   session, current_user, login_user, require_login/role, log_activity
│  ├─ otp.php                    otp_generate/is_expired/create/verify/seconds_until_resend
│  ├─ mailer.php                 send_mail, send_otp_email
│  ├─ stok.php                   stok_tambah, stok_kurang (atomik), next_kode_transaksi
│  ├─ pagination.php             paginate, render_pagination
│  ├─ csv.php                    csv_detect_delimiter, csv_read, import_validate_row
│  └─ phpmailer/                 PHPMailer.php, SMTP.php, Exception.php (vendored)
├─ partials/
│  ├─ head.php  sidebar.php  topbar.php  footer.php
│  ├─ auth-top.php  auth-bottom.php     layout halaman auth (split)
│  └─ print-header.php                  kop laporan untuk cetak
├─ auth/
│  ├─ login.php  register.php  verify-otp.php
│  ├─ forgot-password.php  reset-password.php
│  ├─ captcha.php  logout.php
├─ admin/
│  ├─ dashboard.php  activity-log.php  import.php  import-template.php
│  ├─ users/     index.php  form.php  delete.php
│  ├─ barang/    index.php  form.php  delete.php
│  ├─ kategori/  index.php  form.php  delete.php
│  └─ supplier/  index.php  form.php  delete.php
├─ gudang/
│  ├─ dashboard.php  stok.php
│  ├─ barang-masuk/  index.php  form.php  delete.php
│  └─ barang-keluar/ index.php  form.php  delete.php
├─ laporan/                      diakses kedua role (require_login)
│  ├─ stok.php  barang-masuk.php  barang-keluar.php
├─ errors/  403.php  404.php
├─ assets/
│  ├─ css/app.css  css/print.css
│  ├─ js/app.js  js/chart.umd.min.js
│  ├─ fonts/  dm-sans-400.woff2  dm-sans-500.woff2  dm-sans-700.woff2
├─ scripts/
│  ├─ make-session.php           CLI-only: buat session untuk verifikasi curl
│  └─ test-mail.php              CLI-only: uji kirim email SMTP
├─ tests/
│  ├─ run.php                    runner mini (tanpa dependency)
│  ├─ helpers.test.php  otp.test.php  csv.test.php
└─ docs/  PANDUAN.md  (+ spec & plan)
```

> Catatan deviasi kecil dari spec: folder `laporan/` dibuat satu untuk kedua role (isi laporan identik; DRY) — spec menyebut laporan di bawah admin/ dan gudang/. Halaman error di `errors/`.

---

### Task 1: Cek lingkungan, skeleton project, helpers + test runner

**Files:**
- Create: `.gitignore`, `config/config.example.php`, `config/config.php`, `config/db.php`, `includes/helpers.php`, `includes/flash.php`, `index.php`, `tests/run.php`, `tests/helpers.test.php`

**Interfaces:**
- Produces: `db(): PDO` · `e(?string): string` · `url(string): string` · `redirect(string): void` (exit) · `format_angka($n): string` (1.234) · `format_rupiah($n): string` · `format_tanggal(?string): string` ("15 Jul 2026") · `flash_set(string $type, string $msg)` / `flash_get(): ?array` · `err(array $errors, string $field): string` (render pesan error per-field)

- [ ] **Step 1: Verifikasi lingkungan**

Run: `php -v && php -m | grep -E -i 'gd|pdo_mysql' && mysql -u root -e "SELECT VERSION();"`
Expected: PHP ≥ 8.0; baris `gd` dan `pdo_mysql` muncul; MySQL menjawab versi. Jika ada yang hilang, STOP dan laporkan ke user (mis. perlu `brew install php mysql` / aktifkan ekstensi).

- [ ] **Step 2: Tulis `.gitignore` dan config**

`.gitignore`:
```
config/config.php
.DS_Store
```

`config/config.example.php` (salin juga menjadi `config/config.php`):
```php
<?php
// Salin file ini menjadi config.php lalu isi nilai aslinya. config.php TIDAK di-commit.

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'erp_gudang');
define('DB_USER', 'root');
define('DB_PASS', '');

define('BASE_URL', 'http://localhost:8000'); // tanpa slash di akhir

// Gmail SMTP: aktifkan 2-Step Verification lalu buat App Password 16 karakter.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'emailkamu@gmail.com');
define('SMTP_PASS', 'xxxx xxxx xxxx xxxx');
define('MAIL_FROM_NAME', 'ERP Gudang');

date_default_timezone_set('Asia/Jakarta');
```

`config/db.php`:
```php
<?php
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
```

- [ ] **Step 3: Tulis test gagal untuk helpers**

`tests/run.php`:
```php
<?php
// Runner mini: jalankan `php tests/run.php`. Tanpa dependency.
$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;

function check(bool $cond, string $label): void
{
    if ($cond) { $GLOBALS['__pass']++; echo "  ok    {$label}\n"; }
    else       { $GLOBALS['__fail']++; echo "  GAGAL {$label}\n"; }
}

foreach (glob(__DIR__ . '/*.test.php') as $file) {
    echo basename($file), "\n";
    require $file;
}
echo "\nHasil: {$GLOBALS['__pass']} lulus, {$GLOBALS['__fail']} gagal\n";
exit($GLOBALS['__fail'] > 0 ? 1 : 0);
```

`tests/helpers.test.php`:
```php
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
```

- [ ] **Step 4: Jalankan test, pastikan GAGAL**

Run: `php tests/run.php`
Expected: fatal error / GAGAL — `includes/helpers.php` belum ada.

- [ ] **Step 5: Implementasi helpers**

`includes/helpers.php`:
```php
<?php
// Kumpulan fungsi kecil yang dipakai hampir semua halaman.

function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function format_angka($n): string
{
    return number_format((float) $n, 0, ',', '.');
}

function format_rupiah($n): string
{
    return 'Rp ' . format_angka($n);
}

function format_tanggal(?string $date): string
{
    if (!$date) return '-';
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
              'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function err(array $errors, string $field): string
{
    if (empty($errors[$field])) return '';
    return '<div class="field-error">' . e($errors[$field]) . '</div>';
}

// Verifikasi jawaban captcha; jawaban di-session oleh auth/captcha.php.
// Sekali cek langsung dihapus supaya tidak bisa dipakai ulang.
function captcha_check(string $input): bool
{
    $expected = $_SESSION['captcha_text'] ?? '';
    unset($_SESSION['captcha_text']);
    return $expected !== '' && strtoupper(trim($input)) === $expected;
}
```

`includes/flash.php`:
```php
<?php
// Pesan satu-kali antar halaman (sukses/gagal), disimpan di session.

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}
```

`index.php`:
```php
<?php
require_once __DIR__ . '/includes/auth.php'; // dibuat di Task 4; sementara boleh error

if (!current_user()) {
    redirect('auth/login.php');
}
redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'gudang/dashboard.php');
```
(Catatan: `index.php` baru berfungsi setelah Task 4; tidak apa-apa dibuat sekarang.)

- [ ] **Step 6: Jalankan test, pastikan LULUS**

Run: `php tests/run.php`
Expected: `9 lulus, 0 gagal` (exit code 0).

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -m "feat: skeleton project, config PDO, helpers + test runner"
```

---

### Task 2: Database schema + seeder

**Files:**
- Create: `database.sql`

**Interfaces:**
- Produces: database `erp_gudang` dengan 8 tabel sesuai spec §4; akun seed `bimantarats+admin@gmail.com` (admin, password `admin123`) dan `bimantarats+gudang@gmail.com` (gudang, password `gudang123`), keduanya `is_verified=1`.

- [ ] **Step 1: Tulis `database.sql`**

```sql
-- ERP Gudang — schema + seeder. Muat ulang kapan saja:
--   mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS erp_gudang
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE erp_gudang;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_log, otp_codes, barang_keluar, barang_masuk,
                     barang, supplier, kategori, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  nama            VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NOT NULL,
  role            ENUM('admin','gudang') NOT NULL DEFAULT 'gudang',
  is_verified     TINYINT(1) NOT NULL DEFAULT 0,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until    DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE otp_codes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  code_hash  VARCHAR(255) NOT NULL,
  purpose    ENUM('register','login','reset') NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  deskripsi  VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE supplier (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  telepon    VARCHAR(30)  NULL,
  email      VARCHAR(150) NULL,
  alamat     VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE barang (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  kode_barang  VARCHAR(30) NOT NULL UNIQUE,
  nama         VARCHAR(150) NOT NULL,
  kategori_id  INT NOT NULL,
  satuan       VARCHAR(20) NOT NULL,
  harga        DECIMAL(12,0) NOT NULL DEFAULT 0,
  stok         INT NOT NULL DEFAULT 0,
  stok_minimum INT NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_barang_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id)
) ENGINE=InnoDB;

CREATE TABLE barang_masuk (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
  barang_id      INT NOT NULL,
  supplier_id    INT NOT NULL,
  jumlah         INT NOT NULL,
  tanggal        DATE NOT NULL,
  keterangan     VARCHAR(255) NULL,
  user_id        INT NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_masuk_barang   FOREIGN KEY (barang_id)   REFERENCES barang(id),
  CONSTRAINT fk_masuk_supplier FOREIGN KEY (supplier_id) REFERENCES supplier(id),
  CONSTRAINT fk_masuk_user     FOREIGN KEY (user_id)     REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE barang_keluar (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
  barang_id      INT NOT NULL,
  jumlah         INT NOT NULL,
  tanggal        DATE NOT NULL,
  tujuan         VARCHAR(150) NOT NULL,
  user_id        INT NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_keluar_barang FOREIGN KEY (barang_id) REFERENCES barang(id),
  CONSTRAINT fk_keluar_user   FOREIGN KEY (user_id)   REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE activity_log (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NULL,
  aksi       VARCHAR(60) NOT NULL,
  detail     VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ===== SEEDER =====
-- Hash dibuat di Step 2 (php -r) lalu ditempel menggantikan __HASH_ADMIN__ / __HASH_GUDANG__.
INSERT INTO users (nama, email, password_hash, role, is_verified) VALUES
('Administrator', 'bimantarats+admin@gmail.com',        '__HASH_ADMIN__',  'admin',  1),
('Petugas Gudang', 'bimantarats+gudang@gmail.com', '__HASH_GUDANG__', 'gudang', 1);

INSERT INTO kategori (nama, deskripsi) VALUES
('Elektronik', 'Perangkat dan komponen elektronik'),
('ATK', 'Alat tulis kantor'),
('Sparepart', 'Suku cadang mesin dan kendaraan'),
('Kemasan', 'Kardus, plastik, dan bahan pengemasan'),
('Alat Kebersihan', 'Perlengkapan kebersihan gudang dan kantor'),
('Peralatan Listrik', 'Kabel, saklar, dan instalasi listrik'),
('Perkakas', 'Perkakas tangan dan bengkel'),
('Bahan Bangunan', 'Material konstruksi ringan'),
('Keselamatan Kerja', 'APD dan perlengkapan K3'),
('Consumable', 'Barang habis pakai operasional');

INSERT INTO supplier (nama, telepon, email, alamat) VALUES
('PT Sumber Makmur',    '021-5550101', 'sales@sumbermakmur.co.id',  'Jl. Industri Raya No. 12, Jakarta'),
('CV Tri Jaya Teknik',  '022-7301122', 'order@trijayateknik.com',   'Jl. Soekarno Hatta 45, Bandung'),
('UD Cahaya Abadi',     '024-8441133', 'cahayaabadi@gmail.com',     'Jl. Kaligawe KM 5, Semarang'),
('PT Mitra Elektrindo', '021-5550909', 'cs@mitraelektrindo.co.id',  'Kawasan Industri Pulogadung, Jakarta'),
('CV Berkah Packaging', '031-8702211', 'admin@berkahpack.id',       'Jl. Rungkut Industri 8, Surabaya'),
('PT Alfa Kimia',       '021-5551212', 'sales@alfakimia.com',       'Jl. Raya Serang KM 16, Tangerang'),
('UD Sinar Perkakas',   '0274-512344', 'sinarperkakas@gmail.com',   'Jl. Magelang KM 4, Yogyakarta'),
('PT Guna Safety',      '021-5553434', 'contact@gunasafety.co.id',  'Jl. MH Thamrin 88, Bekasi');

INSERT INTO barang (kode_barang, nama, kategori_id, satuan, harga, stok, stok_minimum) VALUES
('BRG-0001','Kabel LAN Cat6 305m',6,'roll',850000,12,3),
('BRG-0002','Mouse Wireless Logitech M185',1,'pcs',175000,25,10),
('BRG-0003','Keyboard USB Standar',1,'pcs',95000,18,8),
('BRG-0004','Kertas A4 80gsm',2,'rim',52000,140,40),
('BRG-0005','Pulpen Gel Hitam',2,'lusin',24000,60,20),
('BRG-0006','Stapler Besar',2,'pcs',38000,15,5),
('BRG-0007','Bearing 6203 SKF',3,'pcs',45000,80,25),
('BRG-0008','V-Belt A-42',3,'pcs',62000,30,10),
('BRG-0009','Filter Oli Forklift',3,'pcs',125000,8,10),
('BRG-0010','Kardus Polos 40x30x30',4,'pcs',6500,450,150),
('BRG-0011','Bubble Wrap 50m',4,'roll',85000,22,8),
('BRG-0012','Lakban Bening 48mm',4,'pcs',9500,96,30),
('BRG-0013','Sapu Lantai',5,'pcs',22000,14,5),
('BRG-0014','Cairan Pembersih Lantai 5L',5,'jerigen',68000,9,4),
('BRG-0015','Kain Majun',5,'kg',15000,35,15),
('BRG-0016','Kabel NYM 3x2.5 50m',6,'roll',720000,6,2),
('BRG-0017','MCB 2A Schneider',6,'pcs',48000,24,10),
('BRG-0018','Lampu LED 18W',6,'pcs',35000,40,15),
('BRG-0019','Obeng Set 32 in 1',7,'set',85000,11,4),
('BRG-0020','Kunci Inggris 12"',7,'pcs',95000,7,3),
('BRG-0021','Bor Listrik 13mm',7,'unit',450000,4,2),
('BRG-0022','Semen Instan 40kg',8,'sak',72000,55,20),
('BRG-0023','Cat Tembok Putih 25kg',8,'pail',385000,10,4),
('BRG-0024','Helm Proyek Putih',9,'pcs',45000,28,12),
('BRG-0025','Sarung Tangan Safety',9,'pasang',18000,5,20),
('BRG-0026','Sepatu Safety 42',9,'pasang',285000,9,6),
('BRG-0027','Rompi Reflektif',9,'pcs',35000,0,10),
('BRG-0028','Baterai AA Alkaline',10,'box',96000,17,6),
('BRG-0029','Tinta Printer Epson 664 Hitam',10,'botol',98000,13,6),
('BRG-0030','Masker Debu N95',10,'box',115000,21,10);

INSERT INTO barang_masuk (kode_transaksi, barang_id, supplier_id, jumlah, tanggal, keterangan, user_id) VALUES
('TRX-IN-20260518-001',4,1,50,'2026-05-18','Restock rutin kertas',2),
('TRX-IN-20260518-002',10,5,200,'2026-05-18','PO kardus bulanan',2),
('TRX-IN-20260521-001',2,4,15,'2026-05-21',NULL,2),
('TRX-IN-20260525-001',7,2,40,'2026-05-25','Stok sparepart line produksi',2),
('TRX-IN-20260528-001',22,3,30,'2026-05-28',NULL,2),
('TRX-IN-20260603-001',12,5,60,'2026-06-03','Lakban untuk packing',2),
('TRX-IN-20260605-001',24,8,20,'2026-06-05','Pengadaan APD',2),
('TRX-IN-20260610-001',4,1,60,'2026-06-10',NULL,2),
('TRX-IN-20260612-001',18,4,25,'2026-06-12','Penggantian lampu gudang B',2),
('TRX-IN-20260617-001',30,8,15,'2026-06-17',NULL,2),
('TRX-IN-20260622-001',10,5,150,'2026-06-22','PO kardus bulanan',2),
('TRX-IN-20260626-001',8,2,20,'2026-06-26',NULL,2),
('TRX-IN-20260701-001',28,6,10,'2026-07-01',NULL,2),
('TRX-IN-20260703-001',5,1,30,'2026-07-03','ATK triwulan',2),
('TRX-IN-20260707-001',26,8,6,'2026-07-07',NULL,2),
('TRX-IN-20260709-001',16,4,4,'2026-07-09','Proyek instalasi rak baru',2),
('TRX-IN-20260713-001',11,5,12,'2026-07-13',NULL,2),
('TRX-IN-20260714-001',29,6,8,'2026-07-14','Tinta untuk kantor gudang',2);

INSERT INTO barang_keluar (kode_transaksi, barang_id, jumlah, tanggal, tujuan, user_id) VALUES
('TRX-OUT-20260519-001',4,20,'2026-05-19','Divisi Administrasi',2),
('TRX-OUT-20260520-001',10,120,'2026-05-20','Packing pengiriman Surabaya',2),
('TRX-OUT-20260524-001',12,24,'2026-05-24','Packing pengiriman reguler',2),
('TRX-OUT-20260527-001',7,15,'2026-05-27','Maintenance mesin conveyor',2),
('TRX-OUT-20260602-001',22,18,'2026-06-02','Perbaikan lantai gudang A',2),
('TRX-OUT-20260606-001',24,8,'2026-06-06','Tim proyek lapangan',2),
('TRX-OUT-20260609-001',4,25,'2026-06-09','Divisi Keuangan',2),
('TRX-OUT-20260614-001',18,10,'2026-06-14','Penggantian lampu gudang B',2),
('TRX-OUT-20260619-001',30,6,'2026-06-19','Distribusi APD karyawan',2),
('TRX-OUT-20260623-001',10,100,'2026-06-23','Packing pengiriman Medan',2),
('TRX-OUT-20260628-001',5,12,'2026-06-28','Divisi Marketing',2),
('TRX-OUT-20260702-001',15,10,'2026-07-02','Kebersihan mesin produksi',2),
('TRX-OUT-20260706-001',12,18,'2026-07-06','Packing pengiriman reguler',2),
('TRX-OUT-20260710-001',28,4,'2026-07-10','Peralatan scanner gudang',2),
('TRX-OUT-20260714-001',4,15,'2026-07-14','Divisi Administrasi',2);
```

> Stok di tabel `barang` adalah *stok berjalan saat ini*; transaksi seed adalah riwayat (stok awal sudah ada sebelum periode itu). Konsistensi penuh mulai berlaku untuk transaksi baru lewat aplikasi.

- [ ] **Step 2: Generate hash password seed lalu tempel**

Run: `php -r "echo password_hash('admin123', PASSWORD_DEFAULT), PHP_EOL, password_hash('gudang123', PASSWORD_DEFAULT), PHP_EOL;"`
Ganti `__HASH_ADMIN__` dan `__HASH_GUDANG__` di `database.sql` dengan dua hash tersebut (urutan sama).

- [ ] **Step 3: Muat database dan verifikasi**

Run: `mysql -u root < database.sql && mysql -u root erp_gudang -e "SELECT COUNT(*) barang FROM barang; SELECT COUNT(*) masuk FROM barang_masuk; SELECT email, role FROM users;"`
Expected: barang=30, masuk=18, dua user dengan role benar. Coba juga login hash: `php -r "require 'config/db.php'; var_dump(password_verify('admin123', db()->query(\"SELECT password_hash FROM users WHERE role='admin'\")->fetchColumn()));"` → `bool(true)`.

- [ ] **Step 4: Commit**

```bash
git add database.sql
git commit -m "feat: schema database 8 tabel + seeder data demo"
```

---

### Task 3: Design system (CSS), partials layout, dan app.js

**Files:**
- Create: `assets/css/app.css`, `assets/css/print.css`, `assets/js/app.js`, `partials/head.php`, `partials/sidebar.php`, `partials/topbar.php`, `partials/footer.php`, `partials/auth-top.php`, `partials/auth-bottom.php`

**Interfaces:**
- Consumes: `e()`, `url()`, `flash_get()`, `current_user()` (auth.php dari Task 4 — partials belum bisa dirender sampai Task 4 selesai; task ini hanya menulis file + lint).
- Produces: pola halaman app — set `$pageTitle`, require `head/sidebar/topbar`, konten, require `footer`. Pola halaman auth — set `$pageTitle`, require `auth-top`, isi kartu form, require `auth-bottom`. Variabel opsional `$pageScript` (string tag `<script>`) dicetak footer. Kelas CSS kanonik yang dipakai semua task berikutnya: `card`, `card-pad`, `toolbar`, `search-box`, `table-wrap`, `num`, `badge badge-{green,amber,red,gray}`, `btn btn-{primary,ghost,danger} btn-sm`, `field`, `field-error`, `form-grid`, `form-actions`, `stats`, `stat`, `stat-label`, `stat-value`, `empty`, `pagination`, `toast toast-{success,error}`, `no-print`, `print-only`.

**Arah visual (indikator Desain):** mengikuti **Horizon UI** (admin template open-source). Latar biru-abu sangat muda `#F4F7FE`, sidebar putih dengan indikator brand di sisi kanan item aktif, kartu putih ber-`border-radius: 20px` dengan shadow lembut khas Horizon `0 18px 40px rgba(112,144,176,.12)`, warna brand ungu `#4318FF`, heading navy `#1B2559`, label abu `#A3AED0`, font **DM Sans** (di-vendor lokal agar tetap jalan offline). Mini stat card bergaya Horizon: ikon dalam lingkaran lavender di kiri, label kecil + angka navy tebal di kanan. Angka pakai `tabular-nums`.

**Catatan kelas CSS:** seluruh nama kelas (`card`, `btn-primary`, `badge-green`, `stat`, `nav-link`, dst.) TIDAK berubah dari daftar di atas — hanya nilai visualnya yang diganti ke Horizon — sehingga Task 4–19 tidak perlu disesuaikan. Kelas baru yang ditambahkan: `stat-icon`, `avatar`, `hsep`.

- [ ] **Step 1: Vendor font DM Sans (lokal, agar offline) lalu tulis `assets/css/app.css`**

```bash
mkdir -p assets/fonts
base='https://cdn.jsdelivr.net/fontsource/fonts/dm-sans@latest'
curl -fsSL "$base/latin-400-normal.woff2" -o assets/fonts/dm-sans-400.woff2
curl -fsSL "$base/latin-500-normal.woff2" -o assets/fonts/dm-sans-500.woff2
curl -fsSL "$base/latin-700-normal.woff2" -o assets/fonts/dm-sans-700.woff2
ls -l assets/fonts/   # ketiga file harus > 10 KB
```

```css
@font-face { font-family: "DM Sans"; font-weight: 400; font-display: swap;
  src: url("../fonts/dm-sans-400.woff2") format("woff2"); }
@font-face { font-family: "DM Sans"; font-weight: 500; font-display: swap;
  src: url("../fonts/dm-sans-500.woff2") format("woff2"); }
@font-face { font-family: "DM Sans"; font-weight: 700; font-display: swap;
  src: url("../fonts/dm-sans-700.woff2") format("woff2"); }

:root {
  --bg: #f4f7fe;
  --surface: #ffffff;
  --line: #e9edf7;
  --line-strong: #e0e5f2;
  --ink: #1b2559;
  --text: #2b3674;
  --muted: #a3aed0;
  --faint: #b0bbd5;
  --brand: #4318ff;
  --brand-strong: #3311db;
  --brand-soft: #f0edff;
  --brand-tint: #eef0ff;
  --green: #01b574;
  --green-soft: #e6faf1;
  --amber: #b25e09;
  --amber-soft: #fff4e0;
  --red: #ee5d50;
  --red-soft: #ffeceb;
  --radius: 20px;
  --radius-sm: 14px;
  --shadow: 0 18px 40px rgba(112, 144, 176, .12);
  --shadow-sm: 0 4px 18px rgba(112, 144, 176, .1);
  --font: "DM Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; }
body { font: 15px/1.55 var(--font); background: var(--bg); color: var(--text); -webkit-font-smoothing: antialiased; }
a { color: var(--brand); text-decoration: none; }
a:hover { text-decoration: none; opacity: .85; }
h1, h2, h3 { line-height: 1.25; margin: 0 0 4px; color: var(--ink); letter-spacing: -.02em; }

.app { min-height: 100vh; }
.sidebar {
  position: fixed; inset: 0 auto 0 0; width: 250px; overflow-y: auto;
  background: var(--surface); padding: 26px 20px; border-right: 1px solid var(--line);
}
.main { margin-left: 250px; }
.content { padding: 22px 30px 60px; max-width: 1240px; }

.brand { display: flex; align-items: center; gap: 12px; padding: 4px 8px 0; }
.brand-mark {
  width: 40px; height: 40px; border-radius: 12px; flex: none;
  background: linear-gradient(135deg, #4318ff, #868cff);
  display: grid; place-items: center; font-weight: 700; font-size: 18px; color: #fff;
}
.brand-name { font-weight: 700; font-size: 18px; color: var(--ink); letter-spacing: -.02em; }
.brand-sub { font-size: 11px; color: var(--muted); display: block; margin-top: -2px; font-weight: 500; }
.hsep { height: 1px; background: var(--line); margin: 22px 0 14px; }

.nav-label {
  font-size: 11px; text-transform: uppercase; letter-spacing: .1em;
  color: var(--muted); padding: 16px 12px 8px; font-weight: 700;
}
.nav-link {
  position: relative; display: block; padding: 11px 12px; border-radius: 12px; margin-bottom: 2px;
  color: var(--muted); font-size: 15px; font-weight: 500;
}
.nav-link:hover { color: var(--text); background: var(--bg); }
.nav-link.active { color: var(--ink); font-weight: 700; }
.nav-link.active::before {
  content: ""; position: absolute; right: -20px; top: 50%; transform: translateY(-50%);
  width: 4px; height: 34px; border-radius: 8px 0 0 8px; background: var(--brand);
}

.topbar {
  display: flex; align-items: center; justify-content: space-between; gap: 16px;
  padding: 10px 0 22px; position: sticky; top: 0; z-index: 20; background: var(--bg);
}
.topbar h1 { font-size: 26px; }
.topbar .crumb { font-size: 13px; color: var(--muted); font-weight: 500; margin-bottom: 2px; }
.topbar-user {
  display: flex; align-items: center; gap: 14px; font-size: 13.5px;
  background: var(--surface); border-radius: 999px; padding: 8px 8px 8px 18px; box-shadow: var(--shadow-sm);
}
.user-chip { text-align: right; line-height: 1.25; }
.user-chip .name { font-weight: 700; color: var(--ink); }
.user-chip .role { font-size: 11.5px; color: var(--muted); }
.avatar {
  width: 40px; height: 40px; border-radius: 999px; flex: none;
  background: linear-gradient(135deg, #4318ff, #868cff); color: #fff;
  display: grid; place-items: center; font-weight: 700; font-size: 15px;
}

.card { background: var(--surface); border-radius: var(--radius); box-shadow: var(--shadow); }
.card-pad { padding: 22px 24px; }
.card-title { font-size: 18px; font-weight: 700; color: var(--ink); margin-bottom: 14px; letter-spacing: -.02em; }
.section-gap { margin-top: 20px; }

.stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; }
.stat { display: flex; align-items: center; gap: 16px; background: var(--surface); border-radius: var(--radius); padding: 18px 20px; box-shadow: var(--shadow); }
.stat-icon {
  width: 56px; height: 56px; border-radius: 999px; flex: none;
  background: var(--brand-tint); color: var(--brand);
  display: grid; place-items: center;
}
.stat-icon svg { width: 26px; height: 26px; }
.stat-label { font-size: 13px; color: var(--muted); font-weight: 500; }
.stat-value { font-size: 26px; font-weight: 700; color: var(--ink); font-variant-numeric: tabular-nums; letter-spacing: -.02em; }
.stat-sub { font-size: 12.5px; color: var(--faint); }

.toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.toolbar-left { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
.search-box input, .toolbar select, .toolbar input[type="date"] {
  padding: 10px 16px; border: 1px solid var(--line-strong); border-radius: 999px;
  font: inherit; font-size: 14px; background: var(--surface); color: var(--text);
}
.search-box input { min-width: 240px; }

.table-wrap { overflow-x: auto; }
table.data { width: 100%; border-collapse: collapse; font-size: 14px; }
table.data th {
  text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .04em;
  color: var(--muted); padding: 14px 18px; border-bottom: 1px solid var(--line);
  white-space: nowrap; font-weight: 700;
}
table.data td { padding: 14px 18px; border-bottom: 1px solid var(--line); vertical-align: middle; color: var(--text); }
table.data tbody tr:hover { background: var(--bg); }
table.data tr:last-child td { border-bottom: 0; }
.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.cell-main { font-weight: 700; color: var(--ink); }
.cell-sub { font-size: 12.5px; color: var(--muted); }
.row-actions { white-space: nowrap; text-align: right; }
.row-actions form { display: inline; }

.badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.badge-green { background: var(--green-soft); color: var(--green); }
.badge-amber { background: var(--amber-soft); color: var(--amber); }
.badge-red { background: var(--red-soft); color: var(--red); }
.badge-gray { background: var(--brand-tint); color: var(--text); }

.btn {
  display: inline-block; padding: 11px 22px; border-radius: 14px; border: none;
  font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; text-decoration: none;
  transition: opacity .15s, box-shadow .15s;
}
.btn:hover { text-decoration: none; opacity: .92; }
.btn-primary { background: var(--brand); color: #fff; box-shadow: 0 8px 20px rgba(67, 24, 255, .28); }
.btn-primary:hover { background: var(--brand-strong); }
.btn-ghost { background: var(--surface); color: var(--text); box-shadow: inset 0 0 0 1px var(--line-strong); }
.btn-ghost:hover { background: var(--bg); }
.btn-danger { background: var(--red); color: #fff; }
.btn-sm { padding: 7px 14px; font-size: 13px; border-radius: 10px; }
.btn-block { display: block; width: 100%; text-align: center; }

.form-grid { display: grid; gap: 16px; max-width: 560px; }
.form-grid.cols-2 { grid-template-columns: 1fr 1fr; max-width: 720px; }
.form-grid .full { grid-column: 1 / -1; }
.field label { display: block; font-size: 14px; font-weight: 700; margin-bottom: 6px; color: var(--ink); }
.field input, .field select, .field textarea {
  width: 100%; padding: 12px 16px; border: 1px solid var(--line-strong); border-radius: var(--radius-sm);
  font: inherit; font-size: 14.5px; background: var(--surface); color: var(--text);
}
.field input:focus, .field select:focus, .field textarea:focus {
  outline: none; border-color: var(--brand); box-shadow: 0 0 0 3px var(--brand-soft);
}
.field-hint { font-size: 12.5px; color: var(--muted); margin-top: 5px; }
.field-error { font-size: 12.5px; color: var(--red); margin-top: 5px; font-weight: 500; }
.form-actions { display: flex; gap: 10px; margin-top: 6px; }
.captcha-row { display: flex; gap: 10px; align-items: center; }
.captcha-row img { border: 1px solid var(--line-strong); border-radius: var(--radius-sm); height: 52px; }

.alert { padding: 13px 18px; border-radius: var(--radius-sm); font-size: 14px; margin-bottom: 18px; font-weight: 500; }
.alert-success { background: var(--green-soft); color: var(--green); }
.alert-error { background: var(--red-soft); color: var(--red); }
.toast {
  position: fixed; right: 24px; bottom: 24px; z-index: 90; max-width: 360px;
  padding: 15px 20px; border-radius: var(--radius-sm); box-shadow: var(--shadow);
  font-size: 14px; font-weight: 700; color: #fff;
  animation: toast-in .25s ease; transition: opacity .4s, transform .4s;
}
.toast-success { background: var(--green); }
.toast-error { background: var(--red); }
.toast.hide { opacity: 0; transform: translateY(8px); }
@keyframes toast-in { from { opacity: 0; transform: translateY(8px); } }

.pagination { display: flex; gap: 8px; margin-top: 18px; flex-wrap: wrap; }
.page-btn {
  min-width: 38px; text-align: center; padding: 8px 12px; border-radius: 10px;
  background: var(--surface); color: var(--text); font-size: 13.5px; font-weight: 700; box-shadow: var(--shadow-sm);
}
.page-btn.active { background: var(--brand); color: #fff; }
.page-btn:hover { text-decoration: none; opacity: .9; }
.page-info { align-self: center; font-size: 13px; color: var(--muted); margin-left: 6px; }

.empty { padding: 50px 20px; text-align: center; color: var(--muted); }
.empty .empty-title { font-weight: 700; color: var(--ink); margin-bottom: 4px; }
.text-muted { color: var(--muted); }
.mb-0 { margin-bottom: 0; }
.print-only { display: none; }

.modal-backdrop {
  position: fixed; inset: 0; background: rgba(27, 37, 89, .4); z-index: 80;
  display: none; align-items: center; justify-content: center; padding: 20px;
}
.modal-backdrop.open { display: flex; }
.modal { background: var(--surface); border-radius: var(--radius); padding: 26px 28px; width: min(420px, 100%); box-shadow: var(--shadow); }
.modal h3 { font-size: 19px; }
.modal p { color: var(--muted); font-size: 14px; margin: 8px 0 20px; }
.modal-actions { display: flex; gap: 10px; justify-content: flex-end; }

.auth-wrap { min-height: 100vh; display: grid; grid-template-columns: 1fr minmax(340px, 44%); background: var(--surface); }
.auth-hero {
  background: linear-gradient(160deg, #4318ff, #7551ff 55%, #868cff);
  color: #e9e3ff; padding: 52px 56px; display: flex; flex-direction: column; justify-content: space-between;
  border-radius: 0 30px 30px 0;
}
.auth-hero .brand-name, .auth-hero .brand-sub { color: #fff; }
.auth-hero .brand-mark { background: rgba(255, 255, 255, .18); }
.auth-hero-body h2 { color: #fff; font-size: 30px; max-width: 400px; letter-spacing: -.02em; }
.auth-hero-body p { color: #d9d2ff; max-width: 360px; }
.auth-points { list-style: none; padding: 0; margin: 24px 0 0; }
.auth-points li { padding: 8px 0 8px 26px; position: relative; font-size: 15px; }
.auth-points li::before { content: "✓"; position: absolute; left: 0; color: #fff; font-weight: 700; }
.auth-hero-foot { font-size: 12.5px; color: #cbc2ff; }
.auth-panel { display: grid; place-items: center; padding: 40px 24px; }
.auth-card { width: min(420px, 100%); }
.auth-card h1 { font-size: 28px; }
.auth-card .auth-sub { color: var(--muted); font-size: 14.5px; margin: 0 0 24px; }
.auth-card .form-grid { max-width: none; }
.auth-alt { margin-top: 20px; font-size: 14px; color: var(--muted); text-align: center; }
.otp-input { letter-spacing: .5em; text-align: center; font-size: 24px !important; font-weight: 700; }

@media (max-width: 900px) {
  .auth-wrap { grid-template-columns: 1fr; }
  .auth-hero { display: none; }
  .sidebar { position: static; width: auto; border-right: none; border-bottom: 1px solid var(--line); }
  .main { margin-left: 0; }
  .content { padding-left: 18px; padding-right: 18px; }
  .nav-link.active::before { right: 0; }
}
```

- [ ] **Step 2: Tulis `assets/css/print.css`**

```css
.sidebar, .topbar, .toolbar, .pagination, .no-print, .toast, .btn { display: none !important; }
.main { margin-left: 0 !important; }
.content { padding: 0 !important; max-width: none !important; }
.card { border: 0 !important; box-shadow: none !important; }
.print-only { display: block !important; }
body { background: #fff !important; font-size: 12px; }
table.data th, table.data td { border: 1px solid #999 !important; padding: 6px 8px !important; }
table.data th { background: #eee !important; color: #000 !important; }
.print-header { display: flex; justify-content: space-between; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 14px; }
.print-header h2 { margin: 0; font-size: 16px; }
.print-header .meta { font-size: 11px; text-align: right; }
.print-sign { margin-top: 30px; width: 220px; margin-left: auto; text-align: center; font-size: 12px; }
.print-sign .line { margin-top: 60px; border-top: 1px solid #000; }
```

- [ ] **Step 3: Tulis `assets/js/app.js`**

```js
document.addEventListener('submit', function (ev) {
  var form = ev.target;
  if (!form.dataset.confirm || form.dataset.confirmed === '1') return;
  ev.preventDefault();
  var backdrop = document.getElementById('confirm-modal');
  backdrop.querySelector('.modal p').textContent = form.dataset.confirm;
  backdrop.classList.add('open');
  backdrop.querySelector('[data-yes]').onclick = function () {
    form.dataset.confirmed = '1';
    form.submit();
  };
  backdrop.querySelector('[data-no]').onclick = function () {
    backdrop.classList.remove('open');
  };
});

document.querySelectorAll('.toast').forEach(function (t) {
  setTimeout(function () { t.classList.add('hide'); }, 4000);
  setTimeout(function () { t.remove(); }, 4600);
});

document.querySelectorAll('[data-print]').forEach(function (btn) {
  btn.addEventListener('click', function () { window.print(); });
});

document.querySelectorAll('[data-reload-captcha]').forEach(function (el) {
  el.addEventListener('click', function () {
    var img = document.getElementById('captcha-img');
    img.src = img.src.split('?')[0] + '?' + Date.now();
  });
});
```

- [ ] **Step 4: Tulis partials layout aplikasi**

`partials/head.php`:
```php
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'ERP Gudang') ?> — ERP Gudang</title>
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/print.css') ?>" media="print">
</head>
<body>
<div class="app">
```

`partials/sidebar.php`:
```php
<?php
$u = current_user();
function nav_active(string $needle): string
{
    return str_contains($_SERVER['PHP_SELF'], $needle) ? ' active' : '';
}
?>
<aside class="sidebar no-print">
  <div class="brand">
    <div class="brand-mark">G</div>
    <div><span class="brand-name">ERP Gudang</span><span class="brand-sub">Inventori &amp; Stok</span></div>
  </div>
  <div class="hsep"></div>
  <nav>
  <?php if ($u['role'] === 'admin'): ?>
    <div class="nav-label">Menu</div>
    <a class="nav-link<?= nav_active('/admin/dashboard') ?>" href="<?= url('admin/dashboard.php') ?>">Dashboard</a>
    <div class="nav-label">Master Data</div>
    <a class="nav-link<?= nav_active('/admin/barang/') ?>" href="<?= url('admin/barang/index.php') ?>">Barang</a>
    <a class="nav-link<?= nav_active('/admin/kategori/') ?>" href="<?= url('admin/kategori/index.php') ?>">Kategori</a>
    <a class="nav-link<?= nav_active('/admin/supplier/') ?>" href="<?= url('admin/supplier/index.php') ?>">Supplier</a>
    <div class="nav-label">Data</div>
    <a class="nav-link<?= nav_active('/admin/import') ?>" href="<?= url('admin/import.php') ?>">Import CSV</a>
    <a class="nav-link<?= nav_active('/admin/users/') ?>" href="<?= url('admin/users/index.php') ?>">Pengguna</a>
    <a class="nav-link<?= nav_active('/admin/activity-log') ?>" href="<?= url('admin/activity-log.php') ?>">Log Aktivitas</a>
  <?php else: ?>
    <div class="nav-label">Menu</div>
    <a class="nav-link<?= nav_active('/gudang/dashboard') ?>" href="<?= url('gudang/dashboard.php') ?>">Dashboard</a>
    <div class="nav-label">Transaksi</div>
    <a class="nav-link<?= nav_active('/gudang/barang-masuk/') ?>" href="<?= url('gudang/barang-masuk/index.php') ?>">Barang Masuk</a>
    <a class="nav-link<?= nav_active('/gudang/barang-keluar/') ?>" href="<?= url('gudang/barang-keluar/index.php') ?>">Barang Keluar</a>
    <a class="nav-link<?= nav_active('/gudang/stok') ?>" href="<?= url('gudang/stok.php') ?>">Stok Barang</a>
  <?php endif; ?>
    <div class="nav-label">Laporan</div>
    <a class="nav-link<?= nav_active('/laporan/stok') ?>" href="<?= url('laporan/stok.php') ?>">Laporan Stok</a>
    <a class="nav-link<?= nav_active('/laporan/barang-masuk') ?>" href="<?= url('laporan/barang-masuk.php') ?>">Laporan Masuk</a>
    <a class="nav-link<?= nav_active('/laporan/barang-keluar') ?>" href="<?= url('laporan/barang-keluar.php') ?>">Laporan Keluar</a>
  </nav>
</aside>
<div class="main">
```

`partials/topbar.php`:
```php
<?php
$u = current_user();
$inisial = strtoupper(mb_substr(trim($u['nama']), 0, 1));
?>
<header class="topbar no-print">
  <div>
    <div class="crumb">Halaman / <?= e($pageTitle ?? '') ?></div>
    <h1><?= e($pageTitle ?? '') ?></h1>
  </div>
  <div class="topbar-user">
    <div class="user-chip">
      <div class="name"><?= e($u['nama']) ?></div>
      <div class="role"><?= $u['role'] === 'admin' ? 'Administrator' : 'Pengelola Gudang' ?></div>
    </div>
    <div class="avatar"><?= e($inisial) ?></div>
    <form method="post" action="<?= url('auth/logout.php') ?>">
      <?= csrf_field() ?>
      <button class="btn btn-ghost btn-sm" type="submit">Keluar</button>
    </form>
  </div>
</header>
<main class="content">
<?php if ($f = flash_get()): ?>
  <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endif; ?>
```

`partials/footer.php`:
```php
</main>
</div>
</div>
<div class="modal-backdrop" id="confirm-modal">
  <div class="modal">
    <h3>Konfirmasi</h3>
    <p></p>
    <div class="modal-actions">
      <button class="btn btn-ghost" type="button" data-no>Batal</button>
      <button class="btn btn-danger" type="button" data-yes>Ya, lanjutkan</button>
    </div>
  </div>
</div>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?= $pageScript ?? '' ?>
</body>
</html>
```

- [ ] **Step 5: Tulis partials layout auth**

`partials/auth-top.php`:
```php
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — ERP Gudang</title>
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<div class="auth-wrap">
  <section class="auth-hero">
    <div class="brand">
      <div class="brand-mark">G</div>
      <div><span class="brand-name">ERP Gudang</span><span class="brand-sub">Inventori &amp; Stok</span></div>
    </div>
    <div class="auth-hero-body">
      <h2>Kendali penuh atas stok gudang Anda.</h2>
      <p>Pencatatan barang masuk-keluar, pemantauan stok, dan laporan dalam satu aplikasi.</p>
      <ul class="auth-points">
        <li>Dua peran: Administrator &amp; Pengelola Gudang</li>
        <li>Login aman dengan OTP email &amp; captcha</li>
        <li>Import data dan laporan siap cetak</li>
      </ul>
    </div>
    <div class="auth-hero-foot">Tugas Besar Web 2 — <?= date('Y') ?></div>
  </section>
  <section class="auth-panel">
    <div class="auth-card">
      <?php if ($f = flash_get()): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endif; ?>
```

`partials/auth-bottom.php`:
```php
    </div>
  </section>
</div>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
```

- [ ] **Step 6: Lint semua file PHP baru**

Run: `for f in partials/*.php; do php -l "$f"; done`
Expected: `No syntax errors detected` untuk semua. (Render visual diverifikasi di Task 6 saat halaman auth pertama jadi.)

- [ ] **Step 7: Commit**

```bash
git add assets partials
git commit -m "feat: design system CSS, layout partials, dan interaksi JS dasar"
```

---

### Task 4: Primitif keamanan — session/guard, CSRF, captcha GD, halaman error

**Files:**
- Create: `includes/csrf.php`, `includes/auth.php`, `auth/captcha.php`, `errors/403.php`, `errors/404.php`, `scripts/make-session.php`, `tests/csrf.test.php`
- Modify: `includes/helpers.php` (tambah `mask_email`)

**Interfaces:**
- Consumes: `db()`, `e()`, `url()`, `redirect()`, `flash_set()`
- Produces: `csrf_token(): string` · `csrf_field(): string` · `csrf_verify(): void` (exit 400 jika token salah) · `current_user(): ?array{id,nama,email,role}` · `login_user(array $userRow): void` · `logout_user(): void` · `require_login(): void` · `require_role(string): void` · `log_activity(?int $userId, string $aksi, string $detail=''): void` · `mask_email(string): string` · endpoint `auth/captcha.php` (PNG, jawaban di `$_SESSION['captcha_text']`)

- [ ] **Step 1: Tulis test gagal CSRF**

`tests/csrf.test.php`:
```php
<?php
require_once __DIR__ . '/../includes/csrf.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$t1 = csrf_token();
check(strlen($t1) === 64, 'csrf_token 64 hex char');
check($t1 === csrf_token(), 'csrf_token stabil dalam satu session');
check(str_contains(csrf_field(), $t1), 'csrf_field memuat token');
check(str_contains(csrf_field(), 'name="csrf_token"'), 'csrf_field pakai name csrf_token');
```

Run: `php tests/run.php` → Expected: GAGAL (file csrf.php belum ada).

- [ ] **Step 2: Implementasi `includes/csrf.php`**

```php
<?php
// Perlindungan CSRF: token acak per-session, wajib di semua form POST.

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(400);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
```

Run: `php tests/run.php` → Expected: semua LULUS.

- [ ] **Step 3: Implementasi `includes/auth.php`**

```php
<?php
// Titik masuk semua halaman: session, identitas user, guard role, log aktivitas.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void
{
    session_regenerate_id(true); // cegah session fixation
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function require_login(): void
{
    if (!current_user()) {
        flash_set('error', 'Silakan login terlebih dahulu.');
        redirect('auth/login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if (current_user()['role'] !== $role) {
        http_response_code(403);
        require __DIR__ . '/../errors/403.php';
        exit;
    }
}

function log_activity(?int $userId, string $aksi, string $detail = ''): void
{
    db()->prepare('INSERT INTO activity_log (user_id, aksi, detail, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $aksi, $detail !== '' ? $detail : null, date('Y-m-d H:i:s')]);
}
```

Tambahkan di akhir `includes/helpers.php`:
```php
// Samarkan email untuk ditampilkan di halaman OTP: "bi••••@gmail.com".
function mask_email(string $email): string
{
    [$local, $domain] = explode('@', $email, 2) + ['', ''];
    $keep = min(2, strlen($local));
    return substr($local, 0, $keep)
        . str_repeat('•', max(3, strlen($local) - $keep))
        . '@' . $domain;
}
```

- [ ] **Step 4: Implementasi `auth/captcha.php` (gambar PNG via GD)**

```php
<?php
// Endpoint gambar captcha. Teks 5 karakter disimpan di session,
// dicek oleh captcha_check() (includes/helpers.php).
require_once __DIR__ . '/../includes/auth.php';

$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I yang mirip
$text  = '';
for ($i = 0; $i < 5; $i++) {
    $text .= $chars[random_int(0, strlen($chars) - 1)];
}
$_SESSION['captcha_text'] = $text;

$w = 170; $h = 52;
$img = imagecreatetruecolor($w, $h);
$bg  = imagecolorallocate($img, 244, 245, 241);
imagefill($img, 0, 0, $bg);

for ($i = 0; $i < 6; $i++) { // garis pengganggu
    $c = imagecolorallocate($img, random_int(150, 205), random_int(150, 205), random_int(150, 205));
    imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
}
for ($i = 0; $i < 5; $i++) { // karakter dengan posisi vertikal acak
    $c = imagecolorallocate($img, random_int(15, 70), random_int(60, 110), random_int(30, 75));
    imagestring($img, 5, 16 + $i * 29, random_int(6, 26), $text[$i], $c);
}
for ($i = 0; $i < 130; $i++) { // titik noise
    $c = imagecolorallocate($img, random_int(120, 220), random_int(120, 220), random_int(120, 220));
    imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
}

header('Content-Type: image/png');
header('Cache-Control: no-store');
imagepng($img);
imagedestroy($img);
```

- [ ] **Step 5: Halaman error**

`errors/403.php`:
```php
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><title>403 — Akses Ditolak</title>
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<div style="min-height:100vh;display:grid;place-items:center;text-align:center">
  <div>
    <div style="font-size:64px;font-weight:800;color:#ee5d50">403</div>
    <h1 style="font-size:20px">Akses ditolak</h1>
    <p class="text-muted">Role akun Anda tidak memiliki hak untuk membuka halaman ini.</p>
    <a class="btn btn-primary" href="<?= url('index.php') ?>">Kembali ke Dashboard</a>
  </div>
</div>
</body>
</html>
```

`errors/404.php` — sama persis strukturnya, ganti: kode `404` (warna `#ffb547`), judul `Data tidak ditemukan`, teks `Data yang Anda cari tidak ada atau sudah dihapus.` Halaman modul me-require file ini lalu `exit` saat id tidak ditemukan:
```php
<?php // pola pemakaian di halaman modul:
// $row = ...fetch by id...;
// if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
```

- [ ] **Step 6: `scripts/make-session.php` (alat verifikasi curl, CLI-only)**

```php
<?php
// CLI-only. Buat session login palsu untuk pengujian curl TANPA lewat OTP:
//   php scripts/make-session.php admin   → cetak PHPSESSID
//   curl -s -b "PHPSESSID=<id>" http://localhost:8000/admin/dashboard.php
// Bukan backdoor: hanya bisa dijalankan dari terminal server, bukan via web.
if (php_sapi_name() !== 'cli') exit('CLI only');
require __DIR__ . '/../config/db.php';

$role = $argv[1] ?? 'admin';
$stmt = db()->prepare('SELECT * FROM users WHERE role = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$role]);
$user = $stmt->fetch();
if (!$user) exit("Tidak ada user role {$role}\n");

session_start();
$_SESSION['user'] = [
    'id' => (int) $user['id'], 'nama' => $user['nama'],
    'email' => $user['email'], 'role' => $user['role'],
];
session_write_close();
echo session_id(), "\n";
```

- [ ] **Step 7: Verifikasi endpoint + guard via server dev**

```bash
php -S localhost:8000 &            # biarkan jalan untuk task-task berikutnya
sleep 1
curl -sI http://localhost:8000/auth/captcha.php | grep -i 'content-type'
curl -sI http://localhost:8000/admin/dashboard.php | head -3   # belum ada file → 404; guard diuji di Task 7
php tests/run.php
```
Expected: captcha `Content-Type: image/png`; test runner semua lulus.

- [ ] **Step 8: Commit**

```bash
git add includes auth errors scripts tests
git commit -m "feat: session+guard RBAC, CSRF, captcha GD, halaman 403/404, log aktivitas"
```

---

### Task 5: Vendor PHPMailer, mailer, dan modul OTP

**Files:**
- Create: `includes/phpmailer/{PHPMailer,SMTP,Exception}.php` (vendored), `includes/mailer.php`, `includes/otp.php`, `scripts/test-mail.php`, `tests/otp.test.php`

**Interfaces:**
- Consumes: `db()`, konstanta `SMTP_*`, `MAIL_FROM_NAME`
- Produces: `send_mail(string $to, string $subject, string $html): array{0:bool,1:string}` · `send_otp_email(string $to, string $nama, string $code, string $keperluan): array` · `otp_generate(): string` (6 digit) · `otp_is_expired(string $expiresAt, ?int $now=null): bool` · `otp_create(int $userId, string $purpose): string` (invalidasi OTP lama, simpan hash, return kode asli) · `otp_verify(int $userId, string $purpose, string $code): bool` (sekali pakai) · `otp_seconds_until_resend(int $userId, string $purpose): int`

- [ ] **Step 1: Vendor PHPMailer (3 file, tanpa Composer)**

```bash
mkdir -p includes/phpmailer
for f in PHPMailer SMTP Exception; do
  curl -fsSL "https://raw.githubusercontent.com/PHPMailer/PHPMailer/v6.9.3/src/${f}.php" \
       -o "includes/phpmailer/${f}.php"
done
php -l includes/phpmailer/PHPMailer.php && php -l includes/phpmailer/SMTP.php
```
Expected: `No syntax errors detected`. Jika tag 404, cek rilis terbaru: `curl -s https://api.github.com/repos/PHPMailer/PHPMailer/releases/latest | grep tag_name` lalu pakai tag itu.

- [ ] **Step 2: Tulis test gagal OTP (fungsi murni)**

`tests/otp.test.php`:
```php
<?php
require_once __DIR__ . '/../includes/otp.php';

$ok = true;
for ($i = 0; $i < 25; $i++) {
    $c = otp_generate();
    if (!preg_match('/^\d{6}$/', $c)) $ok = false;
}
check($ok, 'otp_generate selalu 6 digit angka (termasuk leading zero)');
check(otp_is_expired('2026-07-15 10:00:00', strtotime('2026-07-15 10:00:01')), 'expired 1 detik setelah batas');
check(!otp_is_expired('2026-07-15 10:00:00', strtotime('2026-07-15 09:59:59')), 'belum expired sebelum batas');
```

Run: `php tests/run.php` → Expected: GAGAL (otp.php belum ada).

- [ ] **Step 3: Implementasi `includes/otp.php`**

```php
<?php
// Satu sistem OTP untuk 3 keperluan: register, login (2FA), reset password.
// Kode disimpan sebagai hash; expiry dihitung & dibandingkan di PHP.
require_once __DIR__ . '/../config/db.php';

const OTP_TTL_DETIK     = 600; // 10 menit
const OTP_RESEND_DETIK  = 60;

function otp_generate(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function otp_is_expired(string $expiresAt, ?int $now = null): bool
{
    return ($now ?? time()) > strtotime($expiresAt);
}

function otp_create(int $userId, string $purpose): string
{
    // OTP lama untuk keperluan yang sama hangus — hanya kode terbaru yang berlaku.
    db()->prepare('UPDATE otp_codes SET used_at = ? WHERE user_id = ? AND purpose = ? AND used_at IS NULL')
        ->execute([date('Y-m-d H:i:s'), $userId, $purpose]);

    $code = otp_generate();
    db()->prepare('INSERT INTO otp_codes (user_id, code_hash, purpose, expires_at, created_at)
                   VALUES (?, ?, ?, ?, ?)')
        ->execute([
            $userId,
            password_hash($code, PASSWORD_DEFAULT),
            $purpose,
            date('Y-m-d H:i:s', time() + OTP_TTL_DETIK),
            date('Y-m-d H:i:s'),
        ]);
    return $code;
}

function otp_verify(int $userId, string $purpose, string $code): bool
{
    $stmt = db()->prepare('SELECT * FROM otp_codes
                           WHERE user_id = ? AND purpose = ? AND used_at IS NULL
                           ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId, $purpose]);
    $row = $stmt->fetch();

    if (!$row || otp_is_expired($row['expires_at']) || !password_verify($code, $row['code_hash'])) {
        return false;
    }
    db()->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s'), $row['id']]);
    return true;
}

function otp_seconds_until_resend(int $userId, string $purpose): int
{
    $stmt = db()->prepare('SELECT created_at FROM otp_codes WHERE user_id = ? AND purpose = ?
                           ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId, $purpose]);
    $last = $stmt->fetchColumn();
    if (!$last) return 0;
    return max(0, OTP_RESEND_DETIK - (time() - strtotime($last)));
}
```

Run: `php tests/run.php` → Expected: semua LULUS.

- [ ] **Step 4: Implementasi `includes/mailer.php`**

```php
<?php
// Pengiriman email via Gmail SMTP (PHPMailer di-vendor manual, tanpa Composer).
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_mail(string $to, string $subject, string $html): array
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_USER, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->send();
        return [true, ''];
    } catch (Exception $e) {
        error_log('Mailer gagal: ' . $mail->ErrorInfo);
        return [false, 'Gagal mengirim email. Periksa koneksi internet lalu klik "Kirim ulang OTP".'];
    }
}

function send_otp_email(string $to, string $nama, string $code, string $keperluan): array
{
    $sapaan = $nama !== '' ? 'Halo <strong>' . htmlspecialchars($nama) . '</strong>,' : 'Halo,';
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;border:1px solid #e9edf7;border-radius:20px;padding:32px">
      <h2 style="color:#4318ff;margin:0 0 4px">ERP Gudang</h2>
      <p style="color:#a3aed0;margin:0 0 20px">Kode OTP — ' . htmlspecialchars($keperluan) . '</p>
      <p style="color:#2b3674">' . $sapaan . '</p>
      <p style="color:#2b3674">Gunakan kode berikut. Berlaku <strong>10 menit</strong> dan hanya sekali pakai:</p>
      <div style="font-size:34px;font-weight:800;letter-spacing:10px;text-align:center;color:#1b2559;
                  background:#f4f7fe;border-radius:16px;padding:18px 0;margin:16px 0">'
        . htmlspecialchars($code) . '</div>
      <p style="color:#a3aed0;font-size:13px">Abaikan email ini jika Anda tidak merasa memintanya.</p>
    </div>';
    return send_mail($to, 'Kode OTP ' . $keperluan . ' - ERP Gudang', $html);
}
```

- [ ] **Step 5: Uji kirim email sungguhan — CHECKPOINT USER**

`scripts/test-mail.php`:
```php
<?php
if (php_sapi_name() !== 'cli') exit('CLI only');
require __DIR__ . '/../includes/mailer.php';
[$ok, $err] = send_mail(SMTP_USER, 'Tes SMTP ERP Gudang', '<p>Konfigurasi SMTP berfungsi ✓</p>');
echo $ok ? "TERKIRIM — cek inbox " . SMTP_USER . "\n" : "GAGAL: {$err}\n";
```

**Minta user mengisi `SMTP_USER` + `SMTP_PASS` (Gmail App Password) di `config/config.php`.**
Run: `php scripts/test-mail.php` → Expected: `TERKIRIM`, email masuk ke inbox.
Jika user belum punya App Password: lanjutkan ke task berikut, catat untuk kembali ke sini sebelum Task 6 diverifikasi end-to-end.

- [ ] **Step 6: Commit**

```bash
git add includes scripts tests
git commit -m "feat: vendor PHPMailer, modul mailer + OTP (hash, expiry, resend cooldown)"
```

---

### Task 6: Register + verifikasi OTP email

**Files:**
- Create: `auth/register.php`, `auth/verify-otp.php`

**Interfaces:**
- Consumes: semua dari Task 4-5.
- Produces: konvensi `$_SESSION['otp_flow'] = ['user_id'=>int, 'purpose'=>'register'|'login'|'reset', 'email'=>string]` — dipakai juga oleh login (Task 7) dan lupa password (Task 8). Setelah OTP `reset` benar: `$_SESSION['reset_user_id']` diset lalu redirect `auth/reset-password.php`.

- [ ] **Step 1: Implementasi `auth/register.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

if (current_user()) redirect('index.php');

$errors = [];
$old = ['nama' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['nama']  = trim($_POST['nama'] ?? '');
    $old['email'] = strtolower(trim($_POST['email'] ?? ''));
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi'] ?? '';

    if ($old['nama'] === '')                                  $errors['nama'] = 'Nama wajib diisi.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))    $errors['email'] = 'Format email tidak valid.';
    if (strlen($password) < 8)                                $errors['password'] = 'Password minimal 8 karakter.';
    if ($password !== $konfirmasi)                            $errors['konfirmasi'] = 'Konfirmasi password tidak sama.';
    if (!captcha_check($_POST['captcha'] ?? ''))              $errors['captcha'] = 'Kode captcha salah.';

    $userId = null;
    if (!$errors) {
        $stmt = db()->prepare('SELECT id, is_verified FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        $existing = $stmt->fetch();

        if ($existing && $existing['is_verified']) {
            $errors['email'] = 'Email sudah terdaftar. Silakan login.';
        } elseif ($existing) {
            // Daftar ulang sebelum sempat verifikasi: perbarui data, kirim OTP baru.
            db()->prepare('UPDATE users SET nama = ?, password_hash = ? WHERE id = ?')
                ->execute([$old['nama'], password_hash($password, PASSWORD_DEFAULT), $existing['id']]);
            $userId = (int) $existing['id'];
        } else {
            db()->prepare("INSERT INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, 'gudang')")
                ->execute([$old['nama'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) db()->lastInsertId();
        }
    }

    if (!$errors && $userId) {
        $code = otp_create($userId, 'register');
        [$ok, $err] = send_otp_email($old['email'], $old['nama'], $code, 'Verifikasi Akun');
        $_SESSION['otp_flow'] = ['user_id' => $userId, 'purpose' => 'register', 'email' => $old['email']];
        log_activity($userId, 'register', 'Registrasi akun: ' . $old['email']);
        if (!$ok) flash_set('error', $err);
        redirect('auth/verify-otp.php');
    }
}

$pageTitle = 'Daftar Akun';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Buat akun baru</h1>
<p class="auth-sub">Akun baru otomatis berperan sebagai Pengelola Gudang.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Nama Lengkap</label>
    <input type="text" name="nama" value="<?= e($old['nama']) ?>" required>
    <?= err($errors, 'nama') ?>
  </div>
  <div class="field">
    <label>Email</label>
    <input type="email" name="email" value="<?= e($old['email']) ?>" required>
    <?= err($errors, 'email') ?>
  </div>
  <div class="field">
    <label>Password</label>
    <input type="password" name="password" required>
    <div class="field-hint">Minimal 8 karakter.</div>
    <?= err($errors, 'password') ?>
  </div>
  <div class="field">
    <label>Konfirmasi Password</label>
    <input type="password" name="konfirmasi" required>
    <?= err($errors, 'konfirmasi') ?>
  </div>
  <div class="field">
    <label>Captcha — ketik kode pada gambar</label>
    <div class="captcha-row">
      <img src="<?= url('auth/captcha.php') ?>" alt="captcha" id="captcha-img">
      <a href="#" data-reload-captcha title="Ganti gambar">&#8635;</a>
    </div>
    <input type="text" name="captcha" autocomplete="off" required>
    <?= err($errors, 'captcha') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Daftar &amp; Kirim OTP</button>
</form>
<div class="auth-alt">Sudah punya akun? <a href="<?= url('auth/login.php') ?>">Masuk</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
```

- [ ] **Step 2: Implementasi `auth/verify-otp.php` (dipakai 3 alur)**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

$flow = $_SESSION['otp_flow'] ?? null;
if (!$flow) redirect('auth/login.php');

$labels = ['register' => 'Verifikasi Akun', 'login' => 'Login', 'reset' => 'Reset Password'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (($_POST['action'] ?? '') === 'resend') {
        $wait = otp_seconds_until_resend($flow['user_id'], $flow['purpose']);
        if ($wait > 0) {
            flash_set('error', "Tunggu {$wait} detik sebelum kirim ulang.");
        } else {
            $code = otp_create($flow['user_id'], $flow['purpose']);
            [$ok, $err] = send_otp_email($flow['email'], '', $code, $labels[$flow['purpose']]);
            flash_set($ok ? 'success' : 'error', $ok ? 'Kode OTP baru telah dikirim.' : $err);
        }
        redirect('auth/verify-otp.php');
    }

    $code = trim($_POST['kode'] ?? '');
    if (!preg_match('/^\d{6}$/', $code)) {
        $errors['kode'] = 'Masukkan 6 digit kode OTP.';
    } elseif (!otp_verify($flow['user_id'], $flow['purpose'], $code)) {
        $errors['kode'] = 'Kode OTP salah atau sudah kedaluwarsa.';
    } else {
        unset($_SESSION['otp_flow']);
        if ($flow['purpose'] === 'register') {
            db()->prepare('UPDATE users SET is_verified = 1 WHERE id = ?')->execute([$flow['user_id']]);
            log_activity($flow['user_id'], 'verifikasi-email', 'Akun terverifikasi via OTP');
            flash_set('success', 'Akun terverifikasi. Silakan login.');
            redirect('auth/login.php');
        }
        if ($flow['purpose'] === 'login') {
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$flow['user_id']]);
            login_user($stmt->fetch());
            log_activity($flow['user_id'], 'login', 'Login berhasil (2FA OTP)');
            redirect('index.php');
        }
        $_SESSION['reset_user_id'] = $flow['user_id']; // purpose reset
        redirect('auth/reset-password.php');
    }
}

$pageTitle = 'Verifikasi OTP';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Masukkan kode OTP</h1>
<p class="auth-sub">Kode untuk <strong><?= e($labels[$flow['purpose']]) ?></strong> telah dikirim ke
<strong><?= e(mask_email($flow['email'])) ?></strong>. Berlaku 10 menit.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <input class="otp-input" type="text" name="kode" maxlength="6" inputmode="numeric"
           autocomplete="one-time-code" autofocus required>
    <?= err($errors, 'kode') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Verifikasi</button>
</form>
<form method="post" class="auth-alt">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="resend">
  Tidak menerima email?
  <button class="btn btn-ghost btn-sm" type="submit">Kirim ulang OTP</button>
</form>
<div class="auth-alt"><a href="<?= url('auth/login.php') ?>">Kembali ke login</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
```

- [ ] **Step 3: Verifikasi end-to-end (email sungguhan)**

Manual di browser (`php -S localhost:8000` masih jalan):
1. Buka `http://localhost:8000/auth/register.php` — layout split muncul rapi, captcha tampil.
2. Isi captcha salah → error "Kode captcha salah", isian nama/email tetap terisi.
3. Daftar dengan email asli (mis. `bimantarats+tes1@gmail.com`) → diarahkan ke halaman OTP, email OTP masuk inbox.
4. Masukkan kode salah → error; kode benar → flash "Akun terverifikasi", diarahkan ke login.
5. Cek DB: `mysql -u root erp_gudang -e "SELECT email,is_verified FROM users ORDER BY id DESC LIMIT 1;"` → `is_verified=1`.
6. Ulangi daftar dengan email sama → error "Email sudah terdaftar."

- [ ] **Step 4: Commit**

```bash
git add auth
git commit -m "feat: register publik + verifikasi email OTP (multi-purpose verify page)"
```

---

### Task 7: Login dengan captcha + OTP 2FA, lockout, logout

**Files:**
- Create: `auth/login.php`, `auth/logout.php`, `admin/dashboard.php` (placeholder), `gudang/dashboard.php` (placeholder)

**Interfaces:**
- Consumes: `otp_flow` convention (Task 6), `login_user()`, `captcha_check()`.
- Produces: alur login final. Placeholder dashboard di-overwrite Task 16.

- [ ] **Step 1: Implementasi `auth/login.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

if (current_user()) redirect('index.php');

$errors = [];
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['email'] = strtolower(trim($_POST['email'] ?? ''));
    $password     = $_POST['password'] ?? '';

    if (!captcha_check($_POST['captcha'] ?? '')) {
        $errors['captcha'] = 'Kode captcha salah.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        $user = $stmt->fetch();

        if ($user && $user['locked_until'] && time() < strtotime($user['locked_until'])) {
            $menit = (int) ceil((strtotime($user['locked_until']) - time()) / 60);
            $errors['email'] = "Akun terkunci (5x salah password). Coba lagi dalam {$menit} menit.";
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                // Hitung kegagalan; kunci 15 menit pada percobaan ke-5.
                $attempts = $user['failed_attempts'] + 1;
                $locked   = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
                db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?')
                    ->execute([$locked ? 0 : $attempts, $locked, $user['id']]);
            }
            $errors['email'] = 'Email atau password salah.';
        } elseif (!$user['is_active']) {
            $errors['email'] = 'Akun Anda dinonaktifkan. Hubungi administrator.';
        } else {
            db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')
                ->execute([$user['id']]);
            // Belum verifikasi email → alihkan ke OTP register, bukan 2FA login.
            $purpose = $user['is_verified'] ? 'login' : 'register';
            $code = otp_create((int) $user['id'], $purpose);
            [$ok, $err] = send_otp_email($user['email'], $user['nama'], $code,
                                         $purpose === 'login' ? 'Login' : 'Verifikasi Akun');
            $_SESSION['otp_flow'] = ['user_id' => (int) $user['id'], 'purpose' => $purpose, 'email' => $user['email']];
            if (!$ok) flash_set('error', $err);
            redirect('auth/verify-otp.php');
        }
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Masuk ke akun Anda</h1>
<p class="auth-sub">Setelah password benar, kode OTP dikirim ke email Anda (verifikasi 2 langkah).</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Email</label>
    <input type="email" name="email" value="<?= e($old['email']) ?>" required>
    <?= err($errors, 'email') ?>
  </div>
  <div class="field">
    <label>Password</label>
    <input type="password" name="password" required>
    <?= err($errors, 'password') ?>
  </div>
  <div class="field">
    <label>Captcha — ketik kode pada gambar</label>
    <div class="captcha-row">
      <img src="<?= url('auth/captcha.php') ?>" alt="captcha" id="captcha-img">
      <a href="#" data-reload-captcha title="Ganti gambar">&#8635;</a>
    </div>
    <input type="text" name="captcha" autocomplete="off" required>
    <?= err($errors, 'captcha') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Masuk</button>
</form>
<div class="auth-alt"><a href="<?= url('auth/forgot-password.php') ?>">Lupa password?</a></div>
<div class="auth-alt">Belum punya akun? <a href="<?= url('auth/register.php') ?>">Daftar</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
```

- [ ] **Step 2: Implementasi `auth/logout.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_verify();

if (current_user()) {
    log_activity(current_user()['id'], 'logout', 'Keluar dari aplikasi');
}
logout_user();
session_start(); // session baru hanya untuk pesan flash
flash_set('success', 'Anda telah keluar.');
redirect('auth/login.php');
```

- [ ] **Step 3: Placeholder dashboard (agar redirect punya tujuan; isi asli di Task 16)**

`admin/dashboard.php`:
```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Dashboard';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<div class="card card-pad"><p class="mb-0 text-muted">Dashboard admin — diisi pada task Dashboard.</p></div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
```

`gudang/dashboard.php` — identik, ganti `require_role('gudang')` dan teks `Dashboard gudang`.

- [ ] **Step 4: Verifikasi guard + alur login penuh**

```bash
# Tanpa login → redirect ke login:
curl -sI http://localhost:8000/admin/dashboard.php | grep -i location
# Expected: Location: .../auth/login.php

# Session admin via CLI, akses dashboard admin (200) dan salah role (403):
SID=$(php scripts/make-session.php admin)
curl -s -o /dev/null -w '%{http_code}\n' -b "PHPSESSID=$SID" http://localhost:8000/admin/dashboard.php   # 200
curl -s -o /dev/null -w '%{http_code}\n' -b "PHPSESSID=$SID" http://localhost:8000/gudang/dashboard.php  # 403
```

Manual di browser: login `bimantarats+admin@gmail.com` / `admin123` + captcha → email OTP masuk → verifikasi → masuk dashboard admin, topbar menampilkan nama & role. Salah password 5× → pesan akun terkunci. Tombol Keluar → kembali ke login dengan toast.

- [ ] **Step 5: Commit**

```bash
git add auth admin gudang
git commit -m "feat: login captcha + OTP 2FA, lockout 5x, logout, placeholder dashboard"
```

---

### Task 8: Lupa password + reset via OTP

**Files:**
- Create: `auth/forgot-password.php`, `auth/reset-password.php`

**Interfaces:**
- Consumes: `otp_flow` (purpose `reset`), `$_SESSION['reset_user_id']` (diset verify-otp).

- [ ] **Step 1: Implementasi `auth/forgot-password.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

if (current_user()) redirect('index.php');

$errors = [];
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['email'] = strtolower(trim($_POST['email'] ?? ''));

    if (!captcha_check($_POST['captcha'] ?? '')) {
        $errors['captcha'] = 'Kode captcha salah.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_verified = 1 AND is_active = 1');
        $stmt->execute([$old['email']]);
        $user = $stmt->fetch();
        if (!$user) {
            $errors['email'] = 'Email tidak terdaftar atau akun tidak aktif.';
        } else {
            $code = otp_create((int) $user['id'], 'reset');
            [$ok, $err] = send_otp_email($user['email'], $user['nama'], $code, 'Reset Password');
            $_SESSION['otp_flow'] = ['user_id' => (int) $user['id'], 'purpose' => 'reset', 'email' => $user['email']];
            if (!$ok) flash_set('error', $err);
            redirect('auth/verify-otp.php');
        }
    }
}

$pageTitle = 'Lupa Password';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Lupa password</h1>
<p class="auth-sub">Masukkan email akun Anda. Kami kirimkan kode OTP untuk mengatur password baru.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Email</label>
    <input type="email" name="email" value="<?= e($old['email']) ?>" required>
    <?= err($errors, 'email') ?>
  </div>
  <div class="field">
    <label>Captcha — ketik kode pada gambar</label>
    <div class="captcha-row">
      <img src="<?= url('auth/captcha.php') ?>" alt="captcha" id="captcha-img">
      <a href="#" data-reload-captcha title="Ganti gambar">&#8635;</a>
    </div>
    <input type="text" name="captcha" autocomplete="off" required>
    <?= err($errors, 'captcha') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Kirim OTP Reset</button>
</form>
<div class="auth-alt"><a href="<?= url('auth/login.php') ?>">Kembali ke login</a></div>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
```

- [ ] **Step 2: Implementasi `auth/reset-password.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';

$userId = $_SESSION['reset_user_id'] ?? null;
if (!$userId) redirect('auth/login.php'); // wajib lolos OTP reset dulu

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (strlen($password) < 8)       $errors['password'] = 'Password minimal 8 karakter.';
    if ($password !== $konfirmasi)   $errors['konfirmasi'] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
        log_activity((int) $userId, 'reset-password', 'Password diubah via lupa password');
        unset($_SESSION['reset_user_id']);
        flash_set('success', 'Password berhasil diubah. Silakan login dengan password baru.');
        redirect('auth/login.php');
    }
}

$pageTitle = 'Password Baru';
require __DIR__ . '/../partials/auth-top.php';
?>
<h1>Atur password baru</h1>
<p class="auth-sub">OTP terverifikasi. Masukkan password baru untuk akun Anda.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="field">
    <label>Password Baru</label>
    <input type="password" name="password" required>
    <div class="field-hint">Minimal 8 karakter.</div>
    <?= err($errors, 'password') ?>
  </div>
  <div class="field">
    <label>Konfirmasi Password Baru</label>
    <input type="password" name="konfirmasi" required>
    <?= err($errors, 'konfirmasi') ?>
  </div>
  <button class="btn btn-primary btn-block" type="submit">Simpan Password</button>
</form>
<?php require __DIR__ . '/../partials/auth-bottom.php'; ?>
```

- [ ] **Step 3: Verifikasi manual end-to-end**

1. Dari login → "Lupa password?" → isi email seed + captcha → email OTP masuk.
2. OTP benar → form password baru → simpan → login dengan password baru berhasil (sampai OTP 2FA).
3. Akses `auth/reset-password.php` langsung tanpa OTP → diarahkan ke login (guard `reset_user_id`).
4. Kembalikan password akun seed ke semula (ulangi alur atau `UPDATE` manual) agar akun demo konsisten.

- [ ] **Step 4: Commit**

```bash
git add auth
git commit -m "feat: lupa password + reset via OTP email"
```

---

### Task 9: Helper pagination + CRUD Kategori (modul percontohan)

Pola task ini (toolbar find → tabel → form gabungan create/edit → delete POST ber-guard) ditiru semua modul CRUD berikutnya.

**Files:**
- Create: `includes/pagination.php`, `admin/kategori/index.php`, `admin/kategori/form.php`, `admin/kategori/delete.php`

**Interfaces:**
- Produces: `paginate(string $countSql, array $params, int $perPage=10): array{page,pages,total,limit,offset}` · `render_pagination(array $p): string` (mempertahankan query string lain). Konvensi delete: hanya POST + CSRF + cek referensi + flash + redirect.

- [ ] **Step 1: Implementasi `includes/pagination.php`**

```php
<?php
// Pagination server-side. limit/offset adalah integer hasil kalkulasi sendiri
// (bukan input mentah), sehingga aman ditanam langsung di SQL.

function paginate(string $countSql, array $params, int $perPage = 10): array
{
    $stmt = db()->prepare($countSql);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'total' => $total,
            'limit' => $perPage, 'offset' => ($page - 1) * $perPage];
}

function render_pagination(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $html = '<nav class="pagination no-print">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $qs  = http_build_query(array_merge($_GET, ['page' => $i]));
        $cls = $i === $p['page'] ? 'page-btn active' : 'page-btn';
        $html .= '<a class="' . $cls . '" href="?' . e($qs) . '">' . $i . '</a>';
    }
    return $html . '<span class="page-info">' . $p['total'] . ' data</span></nav>';
}
```

- [ ] **Step 2: Implementasi `admin/kategori/index.php` (Read + Find)**

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('admin');

$q      = trim($_GET['q'] ?? '');
$where  = '';
$params = [];
if ($q !== '') {
    $where    = 'WHERE k.nama LIKE ?';
    $params[] = "%{$q}%";
}

$p = paginate("SELECT COUNT(*) FROM kategori k {$where}", $params);
$stmt = db()->prepare("SELECT k.*, COUNT(b.id) AS jumlah_barang
                       FROM kategori k
                       LEFT JOIN barang b ON b.kategori_id = k.id
                       {$where}
                       GROUP BY k.id ORDER BY k.nama
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Kategori';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="toolbar">
  <form class="toolbar-left" method="get">
    <div class="search-box">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama kategori…">
    </div>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="index.php">Reset</a><?php endif; ?>
  </form>
  <a class="btn btn-primary" href="form.php">+ Tambah Kategori</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Nama</th><th>Deskripsi</th><th class="num">Jumlah Barang</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="4">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci pencarian.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['nama']) ?></td>
          <td><?= e($r['deskripsi'] ?: '-') ?></td>
          <td class="num"><?= format_angka($r['jumlah_barang']) ?></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
            <form method="post" action="delete.php"
                  data-confirm="Hapus kategori '<?= e($r['nama']) ?>'? Tindakan ini tidak bisa dibatalkan.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?= render_pagination($p) ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
```

- [ ] **Step 3: Implementasi `admin/kategori/form.php` (Create + Update)**

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['nama' => '', 'deskripsi' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM kategori WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['nama']      = trim($_POST['nama'] ?? '');
    $row['deskripsi'] = trim($_POST['deskripsi'] ?? '');

    if ($row['nama'] === '') {
        $errors['nama'] = 'Nama kategori wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM kategori WHERE nama = ? AND id != ?');
        $stmt->execute([$row['nama'], $id]);
        if ($stmt->fetchColumn() > 0) $errors['nama'] = 'Nama kategori sudah dipakai.';
    }

    if (!$errors) {
        if ($id) {
            db()->prepare('UPDATE kategori SET nama = ?, deskripsi = ? WHERE id = ?')
                ->execute([$row['nama'], $row['deskripsi'] ?: null, $id]);
            log_activity(current_user()['id'], 'update-kategori', $row['nama']);
            flash_set('success', 'Kategori berhasil diperbarui.');
        } else {
            db()->prepare('INSERT INTO kategori (nama, deskripsi) VALUES (?, ?)')
                ->execute([$row['nama'], $row['deskripsi'] ?: null]);
            log_activity(current_user()['id'], 'create-kategori', $row['nama']);
            flash_set('success', 'Kategori berhasil ditambahkan.');
        }
        redirect('admin/kategori/index.php');
    }
}

$pageTitle = $id ? 'Ubah Kategori' : 'Tambah Kategori';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div class="field">
      <label>Nama Kategori</label>
      <input type="text" name="nama" value="<?= e($row['nama']) ?>" required>
      <?= err($errors, 'nama') ?>
    </div>
    <div class="field">
      <label>Deskripsi <span class="text-muted">(opsional)</span></label>
      <textarea name="deskripsi" rows="3"><?= e($row['deskripsi']) ?></textarea>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
```

- [ ] **Step 4: Implementasi `admin/kategori/delete.php` (Delete ber-guard)**

```php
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
```

- [ ] **Step 5: Verifikasi**

```bash
SID=$(php scripts/make-session.php admin)
curl -s -b "PHPSESSID=$SID" "http://localhost:8000/admin/kategori/index.php?q=atk" | grep -c "ATK"        # ≥1
curl -s -o /dev/null -w '%{http_code}\n' -b "PHPSESSID=$SID" http://localhost:8000/admin/kategori/form.php # 200
```
Manual: tambah kategori baru → muncul + toast; ubah; hapus kategori tanpa barang → sukses; hapus "ATK" (dipakai barang) → pesan ditolak; cari; pagination muncul saat data > 10.

- [ ] **Step 6: Commit**

```bash
git add includes admin/kategori
git commit -m "feat: pagination helper + CRUD kategori (find, guard hapus)"
```

---

### Task 10: CRUD Supplier

**Files:**
- Create: `admin/supplier/index.php`, `admin/supplier/form.php`, `admin/supplier/delete.php`

**Interfaces:** pola sama persis dengan kategori (Task 9); perbedaan di kolom & guard.

- [ ] **Step 1: `admin/supplier/index.php`** — salin pola `kategori/index.php` dengan perbedaan:

```php
// pencarian mencakup nama, telepon, dan email:
if ($q !== '') {
    $where  = 'WHERE (s.nama LIKE ? OR s.telepon LIKE ? OR s.email LIKE ?)';
    $params = ["%{$q}%", "%{$q}%", "%{$q}%"];
}
$p = paginate("SELECT COUNT(*) FROM supplier s {$where}", $params);
$stmt = db()->prepare("SELECT s.*, COUNT(m.id) AS jumlah_transaksi
                       FROM supplier s
                       LEFT JOIN barang_masuk m ON m.supplier_id = s.id
                       {$where}
                       GROUP BY s.id ORDER BY s.nama
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
```
Kolom tabel: `Nama` (cell-main + `cell-sub` alamat), `Telepon`, `Email`, `Transaksi Masuk` (num), aksi Ubah/Hapus (data-confirm sama). `$pageTitle = 'Supplier'`; placeholder pencarian `Cari nama / telepon / email…`; tombol `+ Tambah Supplier`.

- [ ] **Step 2: `admin/supplier/form.php`** — pola form kategori, field & validasi:

```php
$row = ['nama' => '', 'telepon' => '', 'email' => '', 'alamat' => ''];
// validasi POST:
if ($row['nama'] === '') $errors['nama'] = 'Nama supplier wajib diisi.';
if ($row['email'] !== '' && !filter_var($row['email'], FILTER_VALIDATE_EMAIL))
    $errors['email'] = 'Format email tidak valid.';
// simpan:
db()->prepare('INSERT INTO supplier (nama, telepon, email, alamat) VALUES (?, ?, ?, ?)')
    ->execute([$row['nama'], $row['telepon'] ?: null, $row['email'] ?: null, $row['alamat'] ?: null]);
// UPDATE serupa dengan WHERE id = ?; log_activity 'create-supplier'/'update-supplier'.
```
Markup form: field Nama (required), Telepon, Email, Alamat (textarea rows=2), tombol Simpan/Batal — struktur HTML sama dengan kategori/form.php.

- [ ] **Step 3: `admin/supplier/delete.php`** — pola delete kategori; guard:

```php
$stmt = db()->prepare('SELECT COUNT(*) FROM barang_masuk WHERE supplier_id = ?');
// > 0 → flash_set('error', "Supplier '{$nama}' punya {$dipakai} transaksi barang masuk — tidak bisa dihapus.");
```

- [ ] **Step 4: Verifikasi** — manual seperti Task 9: CRUD penuh, cari `sumber` menemukan "PT Sumber Makmur", hapus supplier ber-transaksi ditolak.

- [ ] **Step 5: Commit**

```bash
git add admin/supplier
git commit -m "feat: CRUD supplier"
```

---

### Task 11: CRUD Barang (kode otomatis, filter relasi, badge stok)

**Files:**
- Create: `admin/barang/index.php`, `admin/barang/form.php`, `admin/barang/delete.php`
- Modify: `includes/helpers.php` (tambah `stok_badge`)

**Interfaces:**
- Produces: `stok_badge(int $stok, int $min): string` — dipakai juga oleh stok gudang (Task 15), dashboard (Task 16), laporan (Task 18).
- Aturan penting: **stok hanya diisi saat create (stok awal); pada edit, stok read-only** — perubahan stok harus lewat transaksi barang masuk/keluar.

- [ ] **Step 1: Tambah `stok_badge` di `includes/helpers.php`**

```php
// Badge status stok: Habis (merah), Menipis (amber), Aman (hijau).
function stok_badge(int $stok, int $min): string
{
    if ($stok <= 0)    return '<span class="badge badge-red">Habis</span>';
    if ($stok <= $min) return '<span class="badge badge-amber">Menipis</span>';
    return '<span class="badge badge-green">Aman</span>';
}
```

- [ ] **Step 2: `admin/barang/index.php`** — pola index kategori, dengan filter ganda:

```php
$q   = trim($_GET['q'] ?? '');
$kid = (int) ($_GET['kategori_id'] ?? 0);
$conds = []; $params = [];
if ($q !== '')  { $conds[] = '(b.kode_barang LIKE ? OR b.nama LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
if ($kid > 0)   { $conds[] = 'b.kategori_id = ?'; $params[] = $kid; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$p = paginate("SELECT COUNT(*) FROM barang b {$where}", $params);
$stmt = db()->prepare("SELECT b.*, k.nama AS kategori
                       FROM barang b JOIN kategori k ON k.id = b.kategori_id
                       {$where} ORDER BY b.kode_barang
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$listKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
```

Toolbar: input `q` (placeholder `Cari kode / nama barang…`) + select kategori:
```php
<select name="kategori_id" onchange="this.form.submit()">
  <option value="0">Semua Kategori</option>
  <?php foreach ($listKategori as $k): ?>
  <option value="<?= $k['id'] ?>" <?= $kid === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
  <?php endforeach; ?>
</select>
```
Kolom: Kode (cell-main), Barang (nama + `cell-sub` kategori), Satuan, Harga (num, `format_rupiah`), Stok (num, tebal), Status (`stok_badge($r['stok'], $r['stok_minimum'])`), aksi Ubah/Hapus.

- [ ] **Step 3: `admin/barang/form.php`**

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['kode_barang' => '', 'nama' => '', 'kategori_id' => 0, 'satuan' => '',
        'harga' => '', 'stok' => 0, 'stok_minimum' => 0];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM barang WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
}
$listKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['nama']         = trim($_POST['nama'] ?? '');
    $row['kategori_id']  = (int) ($_POST['kategori_id'] ?? 0);
    $row['satuan']       = trim($_POST['satuan'] ?? '');
    $row['harga']        = $_POST['harga'] ?? '';
    $row['stok_minimum'] = $_POST['stok_minimum'] ?? '0';
    if (!$id) $row['stok'] = $_POST['stok'] ?? '0'; // stok awal hanya saat create

    if ($row['nama'] === '')                     $errors['nama'] = 'Nama barang wajib diisi.';
    if ($row['kategori_id'] <= 0)                $errors['kategori_id'] = 'Pilih kategori.';
    if ($row['satuan'] === '')                   $errors['satuan'] = 'Satuan wajib diisi (mis. pcs, box, roll).';
    if (!is_numeric($row['harga']) || $row['harga'] < 0)               $errors['harga'] = 'Harga harus angka ≥ 0.';
    if (!ctype_digit((string) $row['stok_minimum']))                   $errors['stok_minimum'] = 'Stok minimum harus bilangan bulat ≥ 0.';
    if (!$id && !ctype_digit((string) $row['stok']))                   $errors['stok'] = 'Stok awal harus bilangan bulat ≥ 0.';

    if (!$errors) {
        if ($id) {
            db()->prepare('UPDATE barang SET nama = ?, kategori_id = ?, satuan = ?, harga = ?, stok_minimum = ?
                           WHERE id = ?')
                ->execute([$row['nama'], $row['kategori_id'], $row['satuan'],
                           $row['harga'], $row['stok_minimum'], $id]);
            log_activity(current_user()['id'], 'update-barang', $row['kode_barang'] . ' ' . $row['nama']);
            flash_set('success', 'Barang berhasil diperbarui.');
        } else {
            // Kode otomatis: BRG-<id berikutnya, 4 digit>. UNIQUE constraint sebagai pengaman akhir.
            $next = (int) db()->query('SELECT COALESCE(MAX(id), 0) + 1 FROM barang')->fetchColumn();
            $kode = 'BRG-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            db()->prepare('INSERT INTO barang (kode_barang, nama, kategori_id, satuan, harga, stok, stok_minimum)
                           VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$kode, $row['nama'], $row['kategori_id'], $row['satuan'],
                           $row['harga'], $row['stok'], $row['stok_minimum']]);
            log_activity(current_user()['id'], 'create-barang', $kode . ' ' . $row['nama']);
            flash_set('success', "Barang {$kode} berhasil ditambahkan.");
        }
        redirect('admin/barang/index.php');
    }
}

$pageTitle = $id ? 'Ubah Barang' : 'Tambah Barang';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <form method="post" class="form-grid cols-2">
    <?= csrf_field() ?>
    <?php if ($id): ?>
    <div class="field"><label>Kode Barang</label>
      <input type="text" value="<?= e($row['kode_barang']) ?>" disabled>
      <div class="field-hint">Kode dibuat otomatis dan tidak bisa diubah.</div>
    </div>
    <?php endif; ?>
    <div class="field <?= $id ? '' : 'full' ?>"><label>Nama Barang</label>
      <input type="text" name="nama" value="<?= e($row['nama']) ?>" required>
      <?= err($errors, 'nama') ?>
    </div>
    <div class="field"><label>Kategori</label>
      <select name="kategori_id" required>
        <option value="">— Pilih Kategori —</option>
        <?php foreach ($listKategori as $k): ?>
        <option value="<?= $k['id'] ?>" <?= (int) $row['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>>
          <?= e($k['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= err($errors, 'kategori_id') ?>
    </div>
    <div class="field"><label>Satuan</label>
      <input type="text" name="satuan" value="<?= e($row['satuan']) ?>" placeholder="pcs / box / roll" required>
      <?= err($errors, 'satuan') ?>
    </div>
    <div class="field"><label>Harga Satuan (Rp)</label>
      <input type="number" name="harga" min="0" value="<?= e((string) $row['harga']) ?>" required>
      <?= err($errors, 'harga') ?>
    </div>
    <div class="field"><label><?= $id ? 'Stok Saat Ini' : 'Stok Awal' ?></label>
      <?php if ($id): ?>
        <input type="number" value="<?= e((string) $row['stok']) ?>" disabled>
        <div class="field-hint">Stok hanya berubah lewat transaksi barang masuk/keluar.</div>
      <?php else: ?>
        <input type="number" name="stok" min="0" value="<?= e((string) $row['stok']) ?>" required>
        <?= err($errors, 'stok') ?>
      <?php endif; ?>
    </div>
    <div class="field"><label>Stok Minimum</label>
      <input type="number" name="stok_minimum" min="0" value="<?= e((string) $row['stok_minimum']) ?>" required>
      <div class="field-hint">Barang berstatus "Menipis" bila stok ≤ nilai ini.</div>
      <?= err($errors, 'stok_minimum') ?>
    </div>
    <div class="form-actions full">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
```

- [ ] **Step 4: `admin/barang/delete.php`** — pola delete kategori; guard transaksi:

```php
$stmt = db()->prepare('SELECT (SELECT COUNT(*) FROM barang_masuk WHERE barang_id = ?) +
                              (SELECT COUNT(*) FROM barang_keluar WHERE barang_id = ?)');
$stmt->execute([$id, $id]);
$dipakai = (int) $stmt->fetchColumn();
// > 0 → flash error "Barang '{$nama}' punya {$dipakai} transaksi — tidak bisa dihapus."
// log_activity 'delete-barang'.
```

- [ ] **Step 5: Verifikasi** — manual: tambah barang → kode `BRG-0031` otomatis; filter kategori + cari bekerja bersamaan (parameter bertahan di pagination); edit tidak bisa mengubah stok; hapus `BRG-0004` (ber-transaksi) ditolak; badge: `BRG-0027` Habis (merah), `BRG-0009`/`BRG-0025` Menipis (amber).

- [ ] **Step 6: Commit**

```bash
git add admin/barang includes/helpers.php
git commit -m "feat: CRUD barang — kode otomatis, filter kategori, badge stok, stok terkunci saat edit"
```

---

### Task 12: CRUD Pengguna (admin)

**Files:**
- Create: `admin/users/index.php`, `admin/users/form.php`, `admin/users/delete.php`

**Interfaces:** pola CRUD sama; aturan khusus: create oleh admin → `is_verified=1` (tanpa OTP); akun sendiri tidak bisa diubah role/status/dihapus; user ber-transaksi tidak bisa dihapus.

- [ ] **Step 1: `admin/users/index.php`** — pola index kategori; filter role + pencarian nama/email:

```php
$q    = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$conds = []; $params = [];
if ($q !== '')                          { $conds[] = '(u.nama LIKE ? OR u.email LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
if (in_array($role, ['admin','gudang'], true)) { $conds[] = 'u.role = ?'; $params[] = $role; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
$p = paginate("SELECT COUNT(*) FROM users u {$where}", $params);
$stmt = db()->prepare("SELECT u.* FROM users u {$where} ORDER BY u.role, u.nama
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
```
Toolbar: pencarian + `<select name="role">` (Semua Role / admin / gudang, submit onchange). Kolom: Nama (cell-main + `cell-sub` email), Role (badge: admin → `badge-gray`, gudang → `badge-green`), Status (`is_active` → badge hijau "Aktif" / merah "Nonaktif"; tambah badge amber "Belum Verifikasi" bila `is_verified=0`), Terdaftar (`format_tanggal(created_at)`), aksi. Tombol hapus disembunyikan untuk akun sendiri: `<?php if ((int)$r['id'] !== current_user()['id']): ?> …form hapus… <?php endif; ?>`.

- [ ] **Step 2: `admin/users/form.php`**

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id     = (int) ($_GET['id'] ?? 0);
$isSelf = $id === current_user()['id'];
$row    = ['nama' => '', 'email' => '', 'role' => 'gudang', 'is_active' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['nama']  = trim($_POST['nama'] ?? '');
    $row['email'] = strtolower(trim($_POST['email'] ?? ''));
    $password     = $_POST['password'] ?? '';
    if (!$isSelf) { // role & status akun sendiri tidak boleh diubah
        $row['role']      = in_array($_POST['role'] ?? '', ['admin', 'gudang'], true) ? $_POST['role'] : 'gudang';
        $row['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    }

    if ($row['nama'] === '')                               $errors['nama'] = 'Nama wajib diisi.';
    if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid.';
    if (!$id && strlen($password) < 8)                     $errors['password'] = 'Password minimal 8 karakter.';
    if ($id && $password !== '' && strlen($password) < 8)  $errors['password'] = 'Password baru minimal 8 karakter.';
    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$row['email'], $id]);
        if ($stmt->fetchColumn() > 0) $errors['email'] = 'Email sudah dipakai akun lain.';
    }

    if (!$errors) {
        if ($id) {
            $sql = 'UPDATE users SET nama = ?, email = ?, role = ?, is_active = ?';
            $params = [$row['nama'], $row['email'], $row['role'], $row['is_active']];
            if ($password !== '') { $sql .= ', password_hash = ?'; $params[] = password_hash($password, PASSWORD_DEFAULT); }
            $sql .= ' WHERE id = ?'; $params[] = $id;
            db()->prepare($sql)->execute($params);
            log_activity(current_user()['id'], 'update-user', $row['email']);
            flash_set('success', 'Data pengguna diperbarui.');
        } else {
            // Dibuat admin → langsung terverifikasi, tanpa OTP.
            db()->prepare('INSERT INTO users (nama, email, password_hash, role, is_verified, is_active)
                           VALUES (?, ?, ?, ?, 1, ?)')
                ->execute([$row['nama'], $row['email'], password_hash($password, PASSWORD_DEFAULT),
                           $row['role'], $row['is_active']]);
            log_activity(current_user()['id'], 'create-user', $row['email'] . ' (' . $row['role'] . ')');
            flash_set('success', 'Pengguna baru berhasil dibuat.');
        }
        redirect('admin/users/index.php');
    }
}

$pageTitle = $id ? 'Ubah Pengguna' : 'Tambah Pengguna';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <?php if ($isSelf): ?><div class="alert alert-error">Ini akun Anda sendiri — role dan status tidak bisa diubah.</div><?php endif; ?>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div class="field"><label>Nama Lengkap</label>
      <input type="text" name="nama" value="<?= e($row['nama']) ?>" required>
      <?= err($errors, 'nama') ?>
    </div>
    <div class="field"><label>Email</label>
      <input type="email" name="email" value="<?= e($row['email']) ?>" required>
      <?= err($errors, 'email') ?>
    </div>
    <div class="field"><label>Password <?= $id ? '<span class="text-muted">(kosongkan jika tidak diganti)</span>' : '' ?></label>
      <input type="password" name="password" <?= $id ? '' : 'required' ?>>
      <?= err($errors, 'password') ?>
    </div>
    <div class="field"><label>Role</label>
      <select name="role" <?= $isSelf ? 'disabled' : '' ?>>
        <option value="gudang" <?= $row['role'] === 'gudang' ? 'selected' : '' ?>>Pengelola Gudang</option>
        <option value="admin"  <?= $row['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
      </select>
    </div>
    <div class="field"><label>
      <input type="checkbox" name="is_active" <?= $row['is_active'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
      Akun aktif (boleh login)</label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
```

- [ ] **Step 3: `admin/users/delete.php`** — pola delete kategori; tiga guard berurutan:

```php
if ($id === current_user()['id']) { flash_set('error', 'Tidak bisa menghapus akun sendiri.'); redirect('admin/users/index.php'); }
$stmt = db()->prepare('SELECT (SELECT COUNT(*) FROM barang_masuk WHERE user_id = ?) +
                              (SELECT COUNT(*) FROM barang_keluar WHERE user_id = ?)');
$stmt->execute([$id, $id]);
// > 0 → flash error "User tercatat di N transaksi — nonaktifkan saja, jangan dihapus."
// lolos semua → DELETE (otp_codes ikut terhapus via ON DELETE CASCADE; activity_log jadi NULL via SET NULL)
// log_activity 'delete-user'.
```

- [ ] **Step 4: Verifikasi** — manual: buat user gudang baru → bisa langsung login (tanpa OTP register, tetap 2FA login); nonaktifkan user → login ditolak dengan pesan; hapus user seed gudang (ber-transaksi) → ditolak; hapus user baru tanpa transaksi → sukses; edit akun sendiri → role/status terkunci.

- [ ] **Step 5: Commit**

```bash
git add admin/users
git commit -m "feat: CRUD pengguna — create terverifikasi, guard akun sendiri & user ber-transaksi"
```

---

### Task 13: Modul operasi stok + CRUD Barang Masuk (gudang)

**Files:**
- Create: `includes/stok.php`, `gudang/barang-masuk/index.php`, `gudang/barang-masuk/form.php`, `gudang/barang-masuk/delete.php`

**Interfaces:**
- Produces: `stok_tambah(int $barangId, int $jumlah): void` · `stok_kurang(int $barangId, int $jumlah): bool` (UPDATE atomik ber-guard `stok >= jumlah`; false = stok tidak cukup) · `next_kode_transaksi(string $prefix, string $table, string $tanggal): string` (`TRX-IN-20260715-001`; ambil MAX suffix per hari, aman terhadap penghapusan).
- Semua mutasi stok dibungkus `db()->beginTransaction()` … `commit()` / `rollBack()`.

- [ ] **Step 1: Implementasi `includes/stok.php`**

```php
<?php
// Operasi stok. stok_kurang memakai satu UPDATE atomik — pengecekan
// "stok cukup?" dan pengurangan terjadi dalam satu statement di database,
// sehingga tidak ada celah race condition antara SELECT dan UPDATE.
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
```

- [ ] **Step 2: `gudang/barang-masuk/index.php`** — pola index kategori (Task 9) dengan filter tanggal:

```php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('gudang');

$q    = trim($_GET['q'] ?? '');
$dari = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$conds = []; $params = [];
if ($q !== '')      { $conds[] = '(m.kode_transaksi LIKE ? OR b.nama LIKE ? OR b.kode_barang LIKE ?)';
                      array_push($params, "%{$q}%", "%{$q}%", "%{$q}%"); }
if ($dari !== '')   { $conds[] = 'm.tanggal >= ?'; $params[] = $dari; }
if ($sampai !== '') { $conds[] = 'm.tanggal <= ?'; $params[] = $sampai; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$joins = 'FROM barang_masuk m
          JOIN barang b   ON b.id = m.barang_id
          JOIN supplier s ON s.id = m.supplier_id
          JOIN users u    ON u.id = m.user_id';
$p = paginate("SELECT COUNT(*) {$joins} {$where}", $params);
$stmt = db()->prepare("SELECT m.*, b.nama AS barang, b.kode_barang, b.satuan,
                              s.nama AS supplier, u.nama AS petugas
                       {$joins} {$where}
                       ORDER BY m.tanggal DESC, m.id DESC
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
```
Toolbar: input `q` (placeholder `Cari kode transaksi / barang…`), `<input type="date" name="dari">`, `<input type="date" name="sampai">`, tombol Cari/Reset, tombol `+ Catat Barang Masuk` (kanan). Kolom tabel: Kode Transaksi (cell-main), Tanggal (`format_tanggal`), Barang (nama + `cell-sub` kode barang), Supplier, Jumlah (num, `format_angka($r['jumlah']) . ' ' . e($r['satuan'])`), Petugas, Keterangan, aksi Ubah/Hapus (data-confirm: `"Hapus transaksi <?= e($r['kode_transaksi']) ?>? Stok barang akan dikurangi kembali."`).

- [ ] **Step 3: `gudang/barang-masuk/form.php`**

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/stok.php';
require_role('gudang');

$id  = (int) ($_GET['id'] ?? 0);
$row = ['barang_id' => 0, 'supplier_id' => 0, 'jumlah' => '', 'tanggal' => date('Y-m-d'), 'keterangan' => ''];
$old = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM barang_masuk WHERE id = ?');
    $stmt->execute([$id]);
    $old = $stmt->fetch();
    if (!$old) { http_response_code(404); require __DIR__ . '/../../errors/404.php'; exit; }
    $row = $old;
}
$listBarang   = db()->query('SELECT id, kode_barang, nama, satuan, stok FROM barang ORDER BY nama')->fetchAll();
$listSupplier = db()->query('SELECT id, nama FROM supplier ORDER BY nama')->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $row['barang_id']   = (int) ($_POST['barang_id'] ?? 0);
    $row['supplier_id'] = (int) ($_POST['supplier_id'] ?? 0);
    $row['jumlah']      = $_POST['jumlah'] ?? '';
    $row['tanggal']     = $_POST['tanggal'] ?? '';
    $row['keterangan']  = trim($_POST['keterangan'] ?? '');

    if ($row['barang_id'] <= 0)   $errors['barang_id'] = 'Pilih barang.';
    if ($row['supplier_id'] <= 0) $errors['supplier_id'] = 'Pilih supplier.';
    if (!ctype_digit((string) $row['jumlah']) || (int) $row['jumlah'] < 1)
        $errors['jumlah'] = 'Jumlah harus bilangan bulat ≥ 1.';
    if (!strtotime((string) $row['tanggal'])) $errors['tanggal'] = 'Tanggal tidak valid.';

    if (!$errors) {
        $jumlah = (int) $row['jumlah'];
        db()->beginTransaction();
        try {
            if ($id) {
                // Edit = batalkan efek lama, terapkan efek baru (dua langkah, satu transaction).
                if (!stok_kurang((int) $old['barang_id'], (int) $old['jumlah'])) {
                    throw new RuntimeException(
                        'Stok barang lama sudah terpakai transaksi lain — koreksi akan membuat stok negatif.');
                }
                stok_tambah($row['barang_id'], $jumlah);
                db()->prepare('UPDATE barang_masuk SET barang_id = ?, supplier_id = ?, jumlah = ?,
                               tanggal = ?, keterangan = ? WHERE id = ?')
                    ->execute([$row['barang_id'], $row['supplier_id'], $jumlah,
                               $row['tanggal'], $row['keterangan'] ?: null, $id]);
                log_activity(current_user()['id'], 'update-barang-masuk', $old['kode_transaksi']);
                flash_set('success', 'Transaksi barang masuk diperbarui, stok terkoreksi.');
            } else {
                $kode = next_kode_transaksi('TRX-IN', 'barang_masuk', $row['tanggal']);
                db()->prepare('INSERT INTO barang_masuk
                               (kode_transaksi, barang_id, supplier_id, jumlah, tanggal, keterangan, user_id)
                               VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$kode, $row['barang_id'], $row['supplier_id'], $jumlah,
                               $row['tanggal'], $row['keterangan'] ?: null, current_user()['id']]);
                stok_tambah($row['barang_id'], $jumlah);
                log_activity(current_user()['id'], 'create-barang-masuk', "{$kode} (+{$jumlah})");
                flash_set('success', "Barang masuk {$kode} tercatat, stok bertambah {$jumlah}.");
            }
            db()->commit();
            redirect('gudang/barang-masuk/index.php');
        } catch (RuntimeException $ex) {
            db()->rollBack();
            $errors['jumlah'] = $ex->getMessage();
        }
    }
}

$pageTitle = $id ? 'Ubah Barang Masuk' : 'Catat Barang Masuk';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
?>
<div class="card card-pad">
  <?php if ($id): ?><p class="text-muted">Kode transaksi: <strong><?= e($old['kode_transaksi']) ?></strong>
    — mengubah transaksi otomatis mengoreksi stok.</p><?php endif; ?>
  <form method="post" class="form-grid cols-2">
    <?= csrf_field() ?>
    <div class="field full"><label>Barang</label>
      <select name="barang_id" required>
        <option value="">— Pilih Barang —</option>
        <?php foreach ($listBarang as $b): ?>
        <option value="<?= $b['id'] ?>" <?= (int) $row['barang_id'] === (int) $b['id'] ? 'selected' : '' ?>>
          <?= e($b['kode_barang'] . ' — ' . $b['nama'] . ' (stok: ' . $b['stok'] . ' ' . $b['satuan'] . ')') ?>
        </option>
        <?php endforeach; ?>
      </select>
      <?= err($errors, 'barang_id') ?>
    </div>
    <div class="field"><label>Supplier</label>
      <select name="supplier_id" required>
        <option value="">— Pilih Supplier —</option>
        <?php foreach ($listSupplier as $s): ?>
        <option value="<?= $s['id'] ?>" <?= (int) $row['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>>
          <?= e($s['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= err($errors, 'supplier_id') ?>
    </div>
    <div class="field"><label>Tanggal</label>
      <input type="date" name="tanggal" value="<?= e($row['tanggal']) ?>" required>
      <?= err($errors, 'tanggal') ?>
    </div>
    <div class="field"><label>Jumlah</label>
      <input type="number" name="jumlah" min="1" value="<?= e((string) $row['jumlah']) ?>" required>
      <?= err($errors, 'jumlah') ?>
    </div>
    <div class="field"><label>Keterangan <span class="text-muted">(opsional)</span></label>
      <input type="text" name="keterangan" value="<?= e($row['keterangan'] ?? '') ?>">
    </div>
    <div class="form-actions full">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="index.php">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
```

- [ ] **Step 4: `gudang/barang-masuk/delete.php`**

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/stok.php';
require_role('gudang');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('gudang/barang-masuk/index.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM barang_masuk WHERE id = ?');
$stmt->execute([$id]);
$trx = $stmt->fetch();
if (!$trx) { flash_set('error', 'Transaksi tidak ditemukan.'); redirect('gudang/barang-masuk/index.php'); }

db()->beginTransaction();
// Membatalkan barang masuk = stok berkurang; tolak bila akan membuat stok negatif.
if (!stok_kurang((int) $trx['barang_id'], (int) $trx['jumlah'])) {
    db()->rollBack();
    flash_set('error', "Tidak bisa menghapus {$trx['kode_transaksi']}: stok barang sudah terpakai transaksi lain.");
} else {
    db()->prepare('DELETE FROM barang_masuk WHERE id = ?')->execute([$id]);
    db()->commit();
    log_activity(current_user()['id'], 'delete-barang-masuk', $trx['kode_transaksi']);
    flash_set('success', "Transaksi {$trx['kode_transaksi']} dihapus, stok dikoreksi.");
}
redirect('gudang/barang-masuk/index.php');
```

- [ ] **Step 5: Verifikasi konsistensi stok**

Manual dengan session gudang (`php scripts/make-session.php gudang` atau login browser):
1. Catat stok `BRG-0002` (25) → tambah barang masuk 10 → stok jadi 35, kode `TRX-IN-<hariini>-001`.
2. Ubah jumlah 10 → 4 → stok jadi 29 (terkoreksi delta lewat batalkan+terapkan).
3. Hapus transaksi → stok kembali 25.
4. Cek `mysql -u root erp_gudang -e "SELECT stok FROM barang WHERE kode_barang='BRG-0002';"` di tiap langkah.
5. Filter tanggal & pencarian di index bekerja; role admin membuka URL ini → 403.

- [ ] **Step 6: Commit**

```bash
git add includes/stok.php gudang/barang-masuk
git commit -m "feat: operasi stok atomik + CRUD barang masuk dengan koreksi stok transaksional"
```

---

### Task 14: CRUD Barang Keluar (guard stok cukup)

**Files:**
- Create: `gudang/barang-keluar/index.php`, `gudang/barang-keluar/form.php`, `gudang/barang-keluar/delete.php`

**Interfaces:** cermin Task 13 dengan arah stok terbalik. Field `tujuan` (wajib) menggantikan supplier+keterangan.

- [ ] **Step 1: `gudang/barang-keluar/index.php`** — salin pola index barang-masuk; perbedaan: JOIN tanpa supplier, kolom `Tujuan` menggantikan Supplier/Keterangan, prefix kode `TRX-OUT`, tombol `+ Catat Barang Keluar`, data-confirm hapus: `"Hapus transaksi <kode>? Stok barang akan dikembalikan."`

```php
$joins = 'FROM barang_keluar t
          JOIN barang b ON b.id = t.barang_id
          JOIN users u  ON u.id = t.user_id';
// SELECT t.*, b.nama AS barang, b.kode_barang, b.satuan, u.nama AS petugas
// pencarian: (t.kode_transaksi LIKE ? OR b.nama LIKE ? OR b.kode_barang LIKE ?)
// filter tanggal: t.tanggal >= ? / t.tanggal <= ?
```

- [ ] **Step 2: `gudang/barang-keluar/form.php`** — salin pola form barang-masuk dengan perbedaan inti:

Field: Barang (select sama), Tanggal, Jumlah, **Tujuan** (`<input type="text" name="tujuan" required>`, validasi `$errors['tujuan'] = 'Tujuan wajib diisi.'` bila kosong). Tanpa supplier. Logika simpan di dalam transaction:

```php
if ($id) {
    // Batalkan efek lama (stok kembali), lalu terapkan yang baru (ber-guard).
    stok_tambah((int) $old['barang_id'], (int) $old['jumlah']);
    if (!stok_kurang($row['barang_id'], $jumlah)) {
        throw new RuntimeException('Stok tidak cukup untuk jumlah baru.');
    }
    db()->prepare('UPDATE barang_keluar SET barang_id = ?, jumlah = ?, tanggal = ?, tujuan = ? WHERE id = ?')
        ->execute([$row['barang_id'], $jumlah, $row['tanggal'], $row['tujuan'], $id]);
    log_activity(current_user()['id'], 'update-barang-keluar', $old['kode_transaksi']);
    flash_set('success', 'Transaksi barang keluar diperbarui, stok terkoreksi.');
} else {
    if (!stok_kurang($row['barang_id'], $jumlah)) {
        $stmt = db()->prepare('SELECT stok FROM barang WHERE id = ?');
        $stmt->execute([$row['barang_id']]);
        throw new RuntimeException('Stok tidak cukup. Sisa stok saat ini: ' . (int) $stmt->fetchColumn() . '.');
    }
    $kode = next_kode_transaksi('TRX-OUT', 'barang_keluar', $row['tanggal']);
    db()->prepare('INSERT INTO barang_keluar (kode_transaksi, barang_id, jumlah, tanggal, tujuan, user_id)
                   VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$kode, $row['barang_id'], $jumlah, $row['tanggal'], $row['tujuan'], current_user()['id']]);
    log_activity(current_user()['id'], 'create-barang-keluar', "{$kode} (-{$jumlah})");
    flash_set('success', "Barang keluar {$kode} tercatat, stok berkurang {$jumlah}.");
}
```
(catch `RuntimeException` → `rollBack()` → `$errors['jumlah'] = $ex->getMessage();` — sama seperti Task 13.)

- [ ] **Step 3: `gudang/barang-keluar/delete.php`** — pola delete barang-masuk, efek terbalik tanpa guard (mengembalikan stok selalu aman):

```php
db()->beginTransaction();
stok_tambah((int) $trx['barang_id'], (int) $trx['jumlah']);
db()->prepare('DELETE FROM barang_keluar WHERE id = ?')->execute([$id]);
db()->commit();
log_activity(current_user()['id'], 'delete-barang-keluar', $trx['kode_transaksi']);
flash_set('success', "Transaksi {$trx['kode_transaksi']} dihapus, stok dikembalikan.");
```

- [ ] **Step 4: Verifikasi** — manual: keluar 5 dari `BRG-0013` (stok 14) → stok 9; coba keluar 100 → error "Stok tidak cukup. Sisa stok saat ini: 9."; keluar dari `BRG-0027` (stok 0) → ditolak; edit jumlah 5 → 2 → stok 12; hapus → stok 14 kembali.

- [ ] **Step 5: Commit**

```bash
git add gudang/barang-keluar
git commit -m "feat: CRUD barang keluar dengan guard stok atomik"
```

---

### Task 15: Halaman Stok (gudang) + Log Aktivitas (admin)

**Files:**
- Create: `gudang/stok.php`, `admin/activity-log.php`

- [ ] **Step 1: `gudang/stok.php`** — read-only, pola index barang admin (Task 11) tanpa kolom aksi & tanpa harga:

```php
require_role('gudang');
// filter q (kode/nama) + kategori_id + filter status stok:
$status = $_GET['status'] ?? '';
if ($status === 'menipis') $conds[] = 'b.stok <= b.stok_minimum AND b.stok > 0';
if ($status === 'habis')   $conds[] = 'b.stok = 0';
// select tambahan di toolbar:
// <select name="status"><option value="">Semua Status</option>
//   <option value="menipis">Menipis</option><option value="habis">Habis</option></select>
```
Kolom: Kode, Barang (+`cell-sub` kategori), Satuan, Stok (num tebal), Stok Minimum (num), Status (`stok_badge`). `$pageTitle = 'Stok Barang'`.

- [ ] **Step 2: `admin/activity-log.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
require_role('admin');

$uid = (int) ($_GET['user_id'] ?? 0);
$where = ''; $params = [];
if ($uid > 0) { $where = 'WHERE l.user_id = ?'; $params[] = $uid; }

$p = paginate("SELECT COUNT(*) FROM activity_log l {$where}", $params, 15);
$stmt = db()->prepare("SELECT l.*, u.nama AS pelaku
                       FROM activity_log l LEFT JOIN users u ON u.id = l.user_id
                       {$where} ORDER BY l.id DESC
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$listUser = db()->query('SELECT id, nama FROM users ORDER BY nama')->fetchAll();
```
Toolbar: select user (Semua Pengguna / per user, submit onchange). Kolom: Waktu (`date('d/m/Y H:i', strtotime($r['created_at']))`), Pengguna (`$r['pelaku'] ?? '(user terhapus)'`), Aksi (badge-gray berisi `e($r['aksi'])`), Detail. Tanpa tombol aksi — log tidak bisa diubah/dihapus dari UI (jelaskan ke dosen: jejak audit).

- [ ] **Step 3: Verifikasi** — stok: filter status "Menipis" hanya menampilkan barang amber; "Habis" menampilkan `BRG-0027`. Log: berisi aktivitas login/CRUD dari task-task sebelumnya, filter per user bekerja.

- [ ] **Step 4: Commit**

```bash
git add gudang/stok.php admin/activity-log.php
git commit -m "feat: halaman stok gudang + log aktivitas admin"
```

---

### Task 16: Dashboard admin & gudang + grafik Chart.js lokal

**Files:**
- Create: `assets/js/chart.umd.min.js` (vendored)
- Modify: `admin/dashboard.php`, `gudang/dashboard.php` (ganti placeholder Task 7)

- [ ] **Step 1: Vendor Chart.js**

```bash
curl -fsSL https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js -o assets/js/chart.umd.min.js
head -c 100 assets/js/chart.umd.min.js   # pastikan berisi JS, bukan halaman error
```

- [ ] **Step 2: `admin/dashboard.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$hitung = db()->query("SELECT
    (SELECT COUNT(*) FROM barang)   AS barang,
    (SELECT COUNT(*) FROM kategori) AS kategori,
    (SELECT COUNT(*) FROM supplier) AS supplier,
    (SELECT COUNT(*) FROM users)    AS pengguna")->fetch();

$menipis = db()->query('SELECT b.kode_barang, b.nama, b.stok, b.stok_minimum, b.satuan
                        FROM barang b WHERE b.stok <= b.stok_minimum
                        ORDER BY (b.stok - b.stok_minimum) LIMIT 5')->fetchAll();

$aktivitas = db()->query('SELECT l.*, u.nama AS pelaku
                          FROM activity_log l LEFT JOIN users u ON u.id = l.user_id
                          ORDER BY l.id DESC LIMIT 8')->fetchAll();

// Data grafik: total masuk vs keluar per bulan, 6 bulan terakhir.
$labels = []; $dataMasuk = []; $dataKeluar = [];
$bulanID = [1 => 'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-{$i} months"));
    $labels[$key] = $bulanID[(int) date('n', strtotime($key . '-01'))] . ' ' . date('y', strtotime($key . '-01'));
    $dataMasuk[$key] = 0; $dataKeluar[$key] = 0;
}
$sejak = array_key_first($labels) . '-01';

$stmt = db()->prepare("SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, SUM(jumlah) AS total
                       FROM barang_masuk WHERE tanggal >= ? GROUP BY bulan");
$stmt->execute([$sejak]);
foreach ($stmt->fetchAll() as $r) {
    if (isset($dataMasuk[$r['bulan']])) $dataMasuk[$r['bulan']] = (int) $r['total'];
}

$stmt = db()->prepare("SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, SUM(jumlah) AS total
                       FROM barang_keluar WHERE tanggal >= ? GROUP BY bulan");
$stmt->execute([$sejak]);
foreach ($stmt->fetchAll() as $r) {
    if (isset($dataKeluar[$r['bulan']])) $dataKeluar[$r['bulan']] = (int) $r['total'];
}

$pageTitle = 'Dashboard';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<div class="stats">
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7 12 3 4 7l8 4 8-4Z"/><path d="M4 7v10l8 4 8-4V7"/><path d="M12 11v10"/></svg></div>
    <div><div class="stat-label">Total Barang</div><div class="stat-value"><?= format_angka($hitung['barang']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></div>
    <div><div class="stat-label">Kategori</div><div class="stat-value"><?= format_angka($hitung['kategori']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9h18"/><path d="M3 5h18v14H3Z"/><path d="M8 13h3"/></svg></div>
    <div><div class="stat-label">Supplier</div><div class="stat-value"><?= format_angka($hitung['supplier']) ?></div></div>
  </div>
  <div class="stat">
    <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></div>
    <div><div class="stat-label">Pengguna</div><div class="stat-value"><?= format_angka($hitung['pengguna']) ?></div></div>
  </div>
</div>

<div class="card card-pad section-gap">
  <div class="card-title">Barang Masuk vs Keluar — 6 Bulan Terakhir</div>
  <canvas id="grafik" height="90"></canvas>
</div>

<div class="section-gap" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
  <div class="card card-pad">
    <div class="card-title">Stok Menipis / Habis</div>
    <?php if (!$menipis): ?><div class="empty">Semua stok aman ✓</div><?php endif; ?>
    <table class="data"><tbody>
    <?php foreach ($menipis as $b): ?>
      <tr>
        <td><span class="cell-main"><?= e($b['nama']) ?></span><br>
            <span class="cell-sub"><?= e($b['kode_barang']) ?></span></td>
        <td class="num"><?= format_angka($b['stok']) ?> / min <?= format_angka($b['stok_minimum']) ?></td>
        <td><?= stok_badge((int) $b['stok'], (int) $b['stok_minimum']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card card-pad">
    <div class="card-title">Aktivitas Terakhir</div>
    <table class="data"><tbody>
    <?php foreach ($aktivitas as $a): ?>
      <tr>
        <td><span class="cell-main"><?= e($a['pelaku'] ?? '(user terhapus)') ?></span><br>
            <span class="cell-sub"><?= e($a['aksi']) ?> — <?= e($a['detail'] ?? '') ?></span></td>
        <td class="num cell-sub"><?= date('d/m H:i', strtotime($a['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
</div>

<?php
$pageScript = '<script src="' . url('assets/js/chart.umd.min.js') . '"></script>
<script>
new Chart(document.getElementById("grafik"), {
  type: "bar",
  data: {
    labels: ' . json_encode(array_values($labels)) . ',
    datasets: [
      { label: "Masuk",  data: ' . json_encode(array_values($dataMasuk)) . ',  backgroundColor: "#4318FF", borderRadius: 8, maxBarThickness: 22 },
      { label: "Keluar", data: ' . json_encode(array_values($dataKeluar)) . ', backgroundColor: "#6AD2FF", borderRadius: 8, maxBarThickness: 22 }
    ]
  },
  options: { scales: { y: { beginAtZero: true } }, plugins: { legend: { position: "bottom" } } }
});
</script>';
require __DIR__ . '/../partials/footer.php';
?>
```

- [ ] **Step 3: `gudang/dashboard.php`** — struktur sama; perbedaan konten:

```php
require_role('gudang');
$hitung = db()->query("SELECT
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_masuk  WHERE tanggal = CURDATE())              AS masuk_hari,
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_keluar WHERE tanggal = CURDATE())              AS keluar_hari,
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_masuk  WHERE DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')) AS masuk_bulan,
    (SELECT COALESCE(SUM(jumlah),0) FROM barang_keluar WHERE DATE_FORMAT(tanggal,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')) AS keluar_bulan")->fetch();
// 4 mini-stat Horizon (struktur .stat + .stat-icon + inline SVG seperti dashboard admin):
//   Masuk Hari Ini, Keluar Hari Ini, Masuk Bulan Ini, Keluar Bulan Ini.
// Grafik 6 bulan: kode identik dashboard admin (warna #4318FF & #6AD2FF).
// Panel kiri: stok menipis (query sama, LIMIT 5) → link "Lihat semua" ke gudang/stok.php?status=menipis.
// Panel kanan: transaksi terakhir gabungan:
$transaksi = db()->query("SELECT kode_transaksi, tanggal, jumlah, 'masuk' AS jenis, b.nama AS barang
                          FROM barang_masuk m JOIN barang b ON b.id = m.barang_id
                          UNION ALL
                          SELECT kode_transaksi, tanggal, jumlah, 'keluar', b.nama
                          FROM barang_keluar k JOIN barang b ON b.id = k.barang_id
                          ORDER BY tanggal DESC, kode_transaksi DESC LIMIT 8")->fetchAll();
// render: badge-green "+jumlah" untuk masuk, badge-amber "−jumlah" untuk keluar.
```

- [ ] **Step 4: Verifikasi** — login kedua role di browser: kartu statistik sesuai seeder, grafik tampil dua warna (data Mei–Jul), stok menipis berisi `BRG-0027`/`BRG-0025`/`BRG-0009`, aktivitas/transaksi terakhir terisi. Grafik tetap tampil **tanpa internet** (matikan WiFi sebentar → reload).

- [ ] **Step 5: Commit**

```bash
git add admin/dashboard.php gudang/dashboard.php assets/js
git commit -m "feat: dashboard admin & gudang + grafik Chart.js lokal"
```

---

### Task 17: Import barang dari CSV (template → preview → simpan)

**Files:**
- Create: `includes/csv.php`, `tests/csv.test.php`, `admin/import-template.php`, `admin/import.php`

**Interfaces:**
- Produces: `csv_detect_delimiter(string $line): string` (`;` atau `,`) · `csv_strip_bom(string): string` · `csv_read(string $filePath): array{0: array $headers, 1: array $rows}` · `import_validate_row(array $row, array $ctx): array{ok: bool, error: string, data: array}` dengan `$ctx = ['kategori' => map lower(nama)=>id, 'kode_db' => set kode, 'kode_file' => set kode]`.
- Kolom template: `kode_barang, nama, kategori, satuan, harga, stok, stok_minimum` (kategori berupa **nama**, dicocokkan case-insensitive).

- [ ] **Step 1: Tulis test gagal parser CSV**

`tests/csv.test.php`:
```php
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
```

Run: `php tests/run.php` → Expected: GAGAL (csv.php belum ada).

- [ ] **Step 2: Implementasi `includes/csv.php`**

```php
<?php
// Pembacaan & validasi CSV untuk import barang.
// Tahan file keluaran Excel locale Indonesia: delimiter ';' dan BOM UTF-8.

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
    $headers = str_getcsv(trim($first), $delim);
    $rows    = [];
    while (($r = fgetcsv($h, 0, $delim)) !== false) {
        if (count($r) === 1 && trim((string) $r[0]) === '') continue; // lewati baris kosong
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
```

Run: `php tests/run.php` → Expected: semua LULUS.

- [ ] **Step 3: `admin/import-template.php` (unduh template)**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template-import-barang.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['kode_barang', 'nama', 'kategori', 'satuan', 'harga', 'stok', 'stok_minimum']);
fputcsv($out, ['BRG-1001', 'Contoh Barang A', 'ATK', 'pcs', '15000', '20', '5']);
fputcsv($out, ['BRG-1002', 'Contoh Barang B', 'Elektronik', 'unit', '250000', '3', '2']);
fclose($out);
```

- [ ] **Step 4: `admin/import.php` (upload → preview → konfirmasi)**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csv.php';
require_role('admin');

$preview = null; // diisi setelah upload: [['row'=>[], 'ok'=>bool, 'error'=>string], ...]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $step = $_POST['step'] ?? '';

    if ($step === 'upload') {
        if (empty($_FILES['file']['tmp_name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            flash_set('error', 'Pilih file CSV terlebih dahulu.');
            redirect('admin/import.php');
        }
        [$headers, $rows] = csv_read($_FILES['file']['tmp_name']);
        if (count($rows) === 0) {
            flash_set('error', 'File kosong atau bukan CSV yang valid.');
            redirect('admin/import.php');
        }
        // Konteks validasi: kategori (nama→id) dan kode yang sudah ada.
        $ctx = ['kategori' => [], 'kode_db' => [], 'kode_file' => []];
        foreach (db()->query('SELECT id, nama FROM kategori') as $k) {
            $ctx['kategori'][mb_strtolower($k['nama'])] = (int) $k['id'];
        }
        foreach (db()->query('SELECT kode_barang FROM barang') as $b) {
            $ctx['kode_db'][strtoupper($b['kode_barang'])] = true;
        }

        $preview = [];
        $valid   = [];
        foreach ($rows as $r) {
            $hasil = import_validate_row($r, $ctx);
            if ($hasil['ok']) {
                $ctx['kode_file'][$hasil['data']['kode_barang']] = true;
                $valid[] = $hasil['data'];
            }
            $preview[] = ['row' => $r, 'ok' => $hasil['ok'], 'error' => $hasil['error']];
        }
        $_SESSION['import_rows'] = $valid; // dipakai di step konfirmasi
    }

    if ($step === 'confirm') {
        $valid = $_SESSION['import_rows'] ?? [];
        if (!$valid) {
            flash_set('error', 'Tidak ada baris valid untuk disimpan. Upload ulang file.');
            redirect('admin/import.php');
        }
        db()->beginTransaction();
        $stmt = db()->prepare('INSERT INTO barang (kode_barang, nama, kategori_id, satuan, harga, stok, stok_minimum)
                               VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($valid as $d) {
            $stmt->execute([$d['kode_barang'], $d['nama'], $d['kategori_id'], $d['satuan'],
                            $d['harga'], $d['stok'], $d['stok_minimum']]);
        }
        db()->commit();
        unset($_SESSION['import_rows']);
        log_activity(current_user()['id'], 'import-barang', count($valid) . ' barang dari CSV');
        flash_set('success', count($valid) . ' barang berhasil diimport.');
        redirect('admin/barang/index.php');
    }
}

$pageTitle = 'Import Barang (CSV)';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<?php if ($preview === null): ?>
<div class="card card-pad" style="max-width:640px">
  <p>Import data barang secara massal dari file CSV. Delimiter koma atau titik-koma
     terdeteksi otomatis (aman untuk file dari Excel).</p>
  <ol class="text-muted">
    <li>Unduh template, isi data barang.</li>
    <li>Kolom <strong>kategori</strong> diisi <em>nama kategori</em> yang sudah ada.</li>
    <li>Upload — sistem menampilkan preview &amp; validasi per baris dulu, belum langsung disimpan.</li>
  </ol>
  <p><a class="btn btn-ghost" href="<?= url('admin/import-template.php') ?>">⬇ Unduh Template CSV</a></p>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="step" value="upload">
    <div class="field">
      <label>File CSV</label>
      <input type="file" name="file" accept=".csv,text/csv" required>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Upload &amp; Preview</button>
    </div>
  </form>
</div>
<?php else: ?>
<?php $jumlahValid = count($_SESSION['import_rows'] ?? []); ?>
<div class="alert <?= $jumlahValid ? 'alert-success' : 'alert-error' ?>">
  <?= $jumlahValid ?> baris valid akan disimpan, <?= count($preview) - $jumlahValid ?> baris dilewati.
</div>
<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>#</th><th>Kode</th><th>Nama</th><th>Kategori</th><th>Satuan</th>
        <th class="num">Harga</th><th class="num">Stok</th><th class="num">Min</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($preview as $i => $p): $r = array_pad($p['row'], 7, ''); ?>
        <tr>
          <td class="cell-sub"><?= $i + 1 ?></td>
          <?php for ($c = 0; $c < 7; $c++): ?>
            <td class="<?= $c >= 4 ? 'num' : '' ?>"><?= e((string) $r[$c]) ?></td>
          <?php endfor; ?>
          <td><?= $p['ok']
                ? '<span class="badge badge-green">OK</span>'
                : '<span class="badge badge-red">' . e($p['error']) . '</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<form method="post" class="form-actions section-gap">
  <?= csrf_field() ?>
  <input type="hidden" name="step" value="confirm">
  <button class="btn btn-primary" type="submit" <?= $jumlahValid ? '' : 'disabled' ?>>
    Simpan <?= $jumlahValid ?> Barang</button>
  <a class="btn btn-ghost" href="import.php">Batal / Upload Ulang</a>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
```

- [ ] **Step 5: Verifikasi**

1. Unduh template → buka, tambah 3 baris: 1 valid, 1 kategori salah, 1 kode duplikat `BRG-0001`.
2. Upload → preview menandai 1 OK (hijau) + 2 error (merah dengan alasan); tombol "Simpan 1 Barang".
3. Konfirmasi → redirect ke list barang, barang baru muncul, toast sukses, log aktivitas tercatat.
4. Uji file ber-delimiter `;` (simpan dari Excel/Numbers locale ID) → tetap terbaca benar.
5. `php tests/run.php` → semua lulus.

- [ ] **Step 6: Commit**

```bash
git add includes/csv.php tests admin/import.php admin/import-template.php
git commit -m "feat: import barang CSV — template, preview validasi per baris, auto-delimiter"
```

---

### Task 18: Laporan (stok, masuk, keluar) + cetak PDF + export CSV

**Files:**
- Create: `partials/print-header.php`, `laporan/stok.php`, `laporan/barang-masuk.php`, `laporan/barang-keluar.php`

**Interfaces:**
- Halaman laporan memakai `require_login()` (kedua role). Konvensi: variabel `$printTitle` diset sebelum require `print-header.php`. Export CSV: URL yang sama + `&export=csv`, memakai filter yang sedang aktif.

- [ ] **Step 1: `partials/print-header.php`**

```php
<?php // Kop laporan — hanya tampil saat print (kelas print-only). Wajib: $printTitle. ?>
<div class="print-only print-header">
  <div>
    <h2>ERP Gudang — PT Contoh Sejahtera</h2>
    <div><?= e($printTitle) ?></div>
  </div>
  <div class="meta">
    Dicetak: <?= date('d/m/Y H:i') ?><br>
    Oleh: <?= e(current_user()['nama']) ?> (<?= current_user()['role'] === 'admin' ? 'Administrator' : 'Pengelola Gudang' ?>)
  </div>
</div>
```

- [ ] **Step 2: `laporan/stok.php`**

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$kid    = (int) ($_GET['kategori_id'] ?? 0);
$status = $_GET['status'] ?? '';
$conds  = []; $params = [];
if ($kid > 0)              { $conds[] = 'b.kategori_id = ?'; $params[] = $kid; }
if ($status === 'menipis') { $conds[] = 'b.stok <= b.stok_minimum AND b.stok > 0'; }
if ($status === 'habis')   { $conds[] = 'b.stok = 0'; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$stmt = db()->prepare("SELECT b.*, k.nama AS kategori
                       FROM barang b JOIN kategori k ON k.id = b.kategori_id
                       {$where} ORDER BY k.nama, b.nama");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalNilai = 0;
foreach ($rows as $r) { $totalNilai += $r['harga'] * $r['stok']; }

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-stok-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode', 'Nama', 'Kategori', 'Satuan', 'Harga', 'Stok', 'Stok Minimum', 'Nilai Stok']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['kode_barang'], $r['nama'], $r['kategori'], $r['satuan'],
                       $r['harga'], $r['stok'], $r['stok_minimum'], $r['harga'] * $r['stok']]);
    }
    fclose($out);
    exit;
}

$listKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
$pageTitle  = 'Laporan Stok';
$printTitle = 'Laporan Stok Barang per ' . format_tanggal(date('Y-m-d'));
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
require __DIR__ . '/../partials/print-header.php';
?>
<div class="toolbar no-print">
  <form class="toolbar-left" method="get">
    <select name="kategori_id" onchange="this.form.submit()">
      <option value="0">Semua Kategori</option>
      <?php foreach ($listKategori as $k): ?>
      <option value="<?= $k['id'] ?>" <?= $kid === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()">
      <option value="">Semua Status</option>
      <option value="menipis" <?= $status === 'menipis' ? 'selected' : '' ?>>Menipis</option>
      <option value="habis"   <?= $status === 'habis' ? 'selected' : '' ?>>Habis</option>
    </select>
  </form>
  <div>
    <a class="btn btn-ghost" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>">⬇ Export CSV</a>
    <button class="btn btn-primary" type="button" data-print>🖨 Cetak / PDF</button>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th>
        <th class="num">Harga</th><th class="num">Stok</th><th class="num">Min</th>
        <th class="num">Nilai Stok</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['kode_barang']) ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['kategori']) ?></td>
          <td><?= e($r['satuan']) ?></td>
          <td class="num"><?= format_rupiah($r['harga']) ?></td>
          <td class="num"><strong><?= format_angka($r['stok']) ?></strong></td>
          <td class="num"><?= format_angka($r['stok_minimum']) ?></td>
          <td class="num"><?= format_rupiah($r['harga'] * $r['stok']) ?></td>
          <td><?= stok_badge((int) $r['stok'], (int) $r['stok_minimum']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="7" style="text-align:right">Total Nilai Stok (<?= count($rows) ?> barang)</th>
            <th class="num"><?= format_rupiah($totalNilai) ?></th><th></th></tr>
      </tfoot>
    </table>
  </div>
</div>
<div class="print-only print-sign">Mengetahui,<div class="line"></div></div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
```

- [ ] **Step 3: `laporan/barang-masuk.php`** — pola sama dengan laporan stok; perbedaan:

```php
// Filter periode, default bulan berjalan:
$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$stmt = db()->prepare('SELECT m.*, b.kode_barang, b.nama AS barang, b.satuan,
                              s.nama AS supplier, u.nama AS petugas
                       FROM barang_masuk m
                       JOIN barang b   ON b.id = m.barang_id
                       JOIN supplier s ON s.id = m.supplier_id
                       JOIN users u    ON u.id = m.user_id
                       WHERE m.tanggal BETWEEN ? AND ?
                       ORDER BY m.tanggal, m.kode_transaksi');
$stmt->execute([$dari, $sampai]);
// $totalJumlah = array_sum(array_column($rows, 'jumlah'));
// $printTitle = 'Laporan Barang Masuk ' . format_tanggal($dari) . ' — ' . format_tanggal($sampai);
```
Toolbar kiri: `<input type="date" name="dari" value=...>` + `sampai` + tombol Terapkan. Kolom: Kode Transaksi, Tanggal, Barang (kode + nama), Supplier, Petugas, Keterangan, Jumlah (num). Footer: `Total Jumlah Masuk (N transaksi)` + total. Export CSV: header kolom sama, nama file `laporan-barang-masuk-<Ymd>.csv`. Print sign block sama.

- [ ] **Step 4: `laporan/barang-keluar.php`** — salin laporan barang-masuk; perbedaan: tabel `barang_keluar`, tanpa JOIN supplier, kolom `Tujuan` menggantikan Supplier & Keterangan, judul/file `laporan-barang-keluar-…`.

- [ ] **Step 5: Verifikasi**

1. Kedua role bisa membuka 3 laporan (login gudang & admin — menu Laporan tampil di sidebar keduanya).
2. Filter kategori/status/periode mengubah isi; export CSV berisi data terfilter (buka filenya).
3. Tombol Cetak → print preview browser: sidebar/toolbar hilang, kop + blok tanda tangan muncul, tabel bergaris. Save as PDF menghasilkan dokumen rapi.
4. Laporan masuk default menampilkan transaksi Juli (seeder).

- [ ] **Step 6: Commit**

```bash
git add partials/print-header.php laporan
git commit -m "feat: laporan stok/masuk/keluar + tampilan cetak dan export CSV"
```

---

### Task 19: Dokumentasi, checklist rubrik, regresi penuh

**Files:**
- Create: `docs/PANDUAN.md`, `README.md`

- [ ] **Step 1: Tulis `docs/PANDUAN.md`**

```markdown
# Panduan ERP Gudang

## Menjalankan aplikasi
**Cara A — PHP built-in (dev/Mac):**
1. `mysql -u root < database.sql`
2. Salin `config/config.example.php` → `config/config.php`, isi SMTP.
3. `php -S localhost:8000` di folder project → buka http://localhost:8000

**Cara B — XAMPP (Windows/demo kampus):** salin folder ke `htdocs/erp-gudang`,
import `database.sql` via phpMyAdmin, ubah `BASE_URL` menjadi
`http://localhost/erp-gudang`, sesuaikan DB_USER/DB_PASS.

## Konfigurasi Gmail App Password (wajib untuk OTP)
1. Google Account → Security → aktifkan **2-Step Verification**.
2. Security → **App passwords** → pilih Mail → salin 16 karakter.
3. Isi `SMTP_USER` (alamat Gmail) dan `SMTP_PASS` (app password) di `config/config.php`.
4. Tes: `php scripts/test-mail.php` → harus `TERKIRIM`.

## Akun demo
| Role | Email | Password |
|---|---|---|
| Administrator | bimantarats+admin@gmail.com | admin123 |
| Pengelola Gudang | bimantarats+gudang@gmail.com | gudang123 |

Kedua email bermuara ke inbox bimantarats@gmail.com (alias `+`), jadi semua OTP
bisa dibuka dari satu inbox saat demo.

## Strategi hari demo (WAJIB — login bergantung email)
1. **Sebelum kelas**: login kedua akun di dua profil browser berbeda dan
   biarkan terbuka — kalau SMTP bermasalah, seluruh fitur tetap bisa
   didemokan; alur login+OTP tetap ditunjukkan live.
2. **H-1**: jalankan `php scripts/test-mail.php` + login penuh sekali.
3. Bawa **hotspot HP** — WiFi kampus sering memblokir port SMTP 587.
4. Ada tombol "Kirim ulang OTP" (tunggu 60 detik) bila email lambat.

## Cara kerja tiap fitur (bahan tanya-jawab)
- **Login**: password dicek `password_verify` (bcrypt) → OTP 6 digit dikirim
  ke email (hash di tabel `otp_codes`, expired 10 menit, sekali pakai) →
  session dibuat + `session_regenerate_id`. Salah password 5× → terkunci
  15 menit (`failed_attempts`, `locked_until`).
- **Captcha**: gambar dibuat PHP GD (`auth/captcha.php`), jawaban di session,
  dicek `captcha_check()` lalu dihapus agar sekali pakai.
- **RBAC**: `require_role('admin'|'gudang')` di baris pertama tiap halaman;
  salah role → 403. Menu sidebar dirender sesuai role.
- **Stok**: hanya berubah lewat transaksi. Pengurangan memakai UPDATE atomik
  `... SET stok = stok - ? WHERE id = ? AND stok >= ?` — cek & kurangi dalam
  satu operasi. Edit/hapus transaksi mengoreksi stok dalam DB transaction.
- **Find**: pencarian `LIKE` + filter relasi/tanggal, semua server-side
  (prepared statement), state di query string sehingga awet saat pagination.
- **Relasi**: FK sungguhan antar 8 tabel; list menampilkan hasil JOIN;
  data yang dirujuk tidak bisa dihapus (guard + pesan ramah).
- **Import**: `fgetcsv` + deteksi delimiter `;`/`,` + strip BOM; validasi per
  baris; hanya baris valid disimpan setelah preview & konfirmasi.
- **Report**: query terfilter → tampilan cetak via CSS `@media print`
  (Save as PDF) dan export CSV `fputcsv` dengan filter aktif.
```

- [ ] **Step 2: Tulis `README.md`** — deskripsi 2 paragraf (apa aplikasinya, stack), link ke `docs/PANDUAN.md`, dan tabel pemetaan indikator rubrik → file:

```markdown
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
```

- [ ] **Step 3: Regresi penuh — checklist rubrik di browser**

Jalankan berurutan (akun asli, email asli):
1. **Login (B1)**: register email baru → OTP → verified; login admin → OTP → dashboard; salah captcha ditolak; 5× salah password → terkunci; lupa password → reset → login OK; logout.
2. **RBAC**: gudang buka `admin/users/index.php` → 403; admin buka `gudang/barang-masuk/form.php` → 403; sidebar berbeda per role.
3. **CRUD (A1–A8)**: create/read/update/delete minimal satu putaran penuh di: kategori, supplier, barang, users (admin) dan barang masuk, barang keluar (gudang) — stok terkoreksi benar di setiap langkah.
4. **Find (B3)**: cari + filter di 6 list; parameter bertahan saat pindah halaman pagination.
5. **Relasi (B4)**: hapus kategori/supplier/barang/user yang dirujuk → ditolak dengan pesan; list menampilkan nama relasi (bukan id).
6. **Import (B5)**: file campur valid+invalid → preview akurat → hanya valid tersimpan; file delimiter `;` OK.
7. **Report (B6)**: 3 laporan + filter + cetak (print preview rapi) + export CSV.
8. **Desain (B2)**: cek visual seluruh halaman — konsisten, tanpa elemen rusak; resize sempit (sidebar melipat).
9. `php tests/run.php` → semua lulus; `git status` bersih.

- [ ] **Step 4: Commit**

```bash
git add README.md docs/PANDUAN.md
git commit -m "docs: panduan setup+demo, README pemetaan rubrik"
```

---

## Catatan eksekusi

- Task 10, 14, 15, dan sebagian 16/18 menyalin **pola file percontohan** yang kodenya sudah lengkap di task sebelumnya (kategori → supplier; barang-masuk → barang-keluar; barang → stok; laporan-masuk → laporan-keluar), lalu menerapkan perbedaan yang tercantum eksplisit (query, kolom, guard, label). Salin file percontohan, ubah sesuai daftar — jangan menulis pola baru.
- Server dev `php -S localhost:8000` dibiarkan hidup antar task; `scripts/make-session.php` untuk verifikasi curl tanpa OTP.
- SMTP wajib terisi sebelum verifikasi end-to-end Task 6; tandai checkpoint ke user.
