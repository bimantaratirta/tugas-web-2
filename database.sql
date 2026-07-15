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

INSERT INTO users (nama, email, password_hash, role, is_verified) VALUES
('Administrator', 'bimantarats+admin@gmail.com',        '$2y$12$cPeDKNX6Kq5vAuiMs6PdEeo.UkfgD/dRO2WPFIpXLk6.egK5FwaPi',  'admin',  1),
('Petugas Gudang', 'bimantarats+gudang@gmail.com', '$2y$12$FizzSvwrLnYWDQKKKt6SMOGtk7PRtvabVRzGinO5Y8A4CVqbGGTmC', 'gudang', 1);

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
