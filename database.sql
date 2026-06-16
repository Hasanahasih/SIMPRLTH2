-- =======================================================
-- SIPRTLH - Sistem Informasi Penerimaan Bantuan RTLH
-- Database: siprtlh
-- Versi: 2.0 | Charset: utf8mb4
-- =======================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET foreign_key_checks = 0;

CREATE DATABASE IF NOT EXISTS `siprtlh`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `siprtlh`;

-- -------------------------------------------------------
-- 1. USERS
-- -------------------------------------------------------
CREATE TABLE `users` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nik`                VARCHAR(20)  NOT NULL,
  `nama`               VARCHAR(150) NOT NULL,
  `email`              VARCHAR(150) NOT NULL,
  `password`           VARCHAR(255) NOT NULL,
  `role`               ENUM('admin','petugas','pemohon') NOT NULL DEFAULT 'pemohon',
  `no_hp`              VARCHAR(20)  DEFAULT NULL,
  `alamat`             TEXT         DEFAULT NULL,
  `foto`               VARCHAR(255) DEFAULT 'default.png',
  `status`             ENUM('aktif','nonaktif','suspend') NOT NULL DEFAULT 'aktif',
  `email_verified`     TINYINT(1)   NOT NULL DEFAULT 0,
  `verify_token`       VARCHAR(100) DEFAULT NULL,
  `reset_token`        VARCHAR(100) DEFAULT NULL,
  `reset_expires`      DATETIME     DEFAULT NULL,
  `last_login`         DATETIME     DEFAULT NULL,
  `created_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nik`   (`nik`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 2. PERIODE PENERIMAAN
-- -------------------------------------------------------
CREATE TABLE `periode` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`            VARCHAR(200) NOT NULL,
  `tahun`           YEAR        NOT NULL,
  `tgl_buka`        DATE        NOT NULL,
  `tgl_tutup`       DATE        NOT NULL,
  `kuota`           INT         NOT NULL DEFAULT 0,
  `anggaran`        DECIMAL(20,2) DEFAULT 0,
  `status`          ENUM('belum_buka','aktif','ditutup','selesai') NOT NULL DEFAULT 'belum_buka',
  `keterangan`      TEXT DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 3. KRITERIA PENILAIAN (SAW)
-- -------------------------------------------------------
CREATE TABLE `kriteria` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode`        VARCHAR(10)  NOT NULL,
  `nama`        VARCHAR(200) NOT NULL,
  `keterangan`  TEXT DEFAULT NULL,
  `bobot`       DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'Total bobot = 100',
  `tipe`        ENUM('benefit','cost') NOT NULL DEFAULT 'benefit',
  `kategori`    ENUM('ekonomi','bangunan','sosial','administrasi') NOT NULL,
  `urutan`      INT NOT NULL DEFAULT 0,
  `aktif`       TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 4. PERMOHONAN BANTUAN
-- -------------------------------------------------------
CREATE TABLE `permohonan` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor`               VARCHAR(30)  NOT NULL,
  `user_id`             INT UNSIGNED NOT NULL,
  `periode_id`          INT UNSIGNED DEFAULT NULL,

  -- Data Pribadi
  `nik`                 VARCHAR(20)  NOT NULL,
  `nama`                VARCHAR(150) NOT NULL,
  `tempat_lahir`        VARCHAR(100) DEFAULT NULL,
  `tgl_lahir`           DATE         DEFAULT NULL,
  `jk`                  ENUM('L','P') NOT NULL,
  `status_kawin`        ENUM('belum_kawin','kawin','cerai_hidup','cerai_mati') NOT NULL,
  `pekerjaan`           VARCHAR(100) DEFAULT NULL,
  `penghasilan`         DECIMAL(15,2) DEFAULT 0,
  `tanggungan`          TINYINT UNSIGNED DEFAULT 0,
  `no_hp`               VARCHAR(20)  DEFAULT NULL,
  `email`               VARCHAR(150) DEFAULT NULL,

  -- Alamat
  `jalan`               TEXT         NOT NULL,
  `rt`                  VARCHAR(5)   DEFAULT NULL,
  `rw`                  VARCHAR(5)   DEFAULT NULL,
  `kelurahan`           VARCHAR(100) DEFAULT NULL,
  `kecamatan`           VARCHAR(100) DEFAULT NULL,
  `kabupaten`           VARCHAR(100) DEFAULT NULL,
  `provinsi`            VARCHAR(100) DEFAULT NULL,
  `kode_pos`            VARCHAR(10)  DEFAULT NULL,

  -- Kondisi Bangunan
  `luas_bangunan`       DECIMAL(10,2) DEFAULT NULL,
  `luas_tanah`          DECIMAL(10,2) DEFAULT NULL,
  `status_tanah`        ENUM('milik','sewa','menumpang','lainnya') DEFAULT 'milik',
  `tahun_bangun`        SMALLINT      DEFAULT NULL,
  `kondisi_atap`        TINYINT(1)    DEFAULT 0 COMMENT '0=rusak berat,1=rusak ringan,2=baik',
  `kondisi_dinding`     TINYINT(1)    DEFAULT 0,
  `kondisi_lantai`      TINYINT(1)    DEFAULT 0,
  `ada_air_bersih`      TINYINT(1)    DEFAULT 0,
  `ada_sanitasi`        TINYINT(1)    DEFAULT 0,
  `ada_listrik`         TINYINT(1)    DEFAULT 0,

  -- Dokumen
  `dok_ktp`             VARCHAR(255) DEFAULT NULL,
  `dok_kk`              VARCHAR(255) DEFAULT NULL,
  `dok_foto_depan`      VARCHAR(255) DEFAULT NULL,
  `dok_foto_dalam`      VARCHAR(255) DEFAULT NULL,
  `dok_foto_belakang`   VARCHAR(255) DEFAULT NULL,
  `dok_sertifikat`      VARCHAR(255) DEFAULT NULL,
  `dok_sktm`            VARCHAR(255) DEFAULT NULL,

  -- Penilaian
  `total_skor`          DECIMAL(8,4)  DEFAULT 0,
  `peringkat`           INT UNSIGNED  DEFAULT NULL,
  `kategori`            ENUM('sangat_prioritas','prioritas','dipertimbangkan','tidak_layak') DEFAULT NULL,

  -- Status & Tracking
  `status`              ENUM('draft','diajukan','verifikasi','survei','penilaian','disetujui','ditolak','selesai') NOT NULL DEFAULT 'draft',
  `petugas_id`          INT UNSIGNED DEFAULT NULL,
  `catatan_pemohon`     TEXT DEFAULT NULL,
  `catatan_petugas`     TEXT DEFAULT NULL,
  `catatan_admin`       TEXT DEFAULT NULL,
  `alasan_tolak`        TEXT DEFAULT NULL,
  `tgl_survei`          DATETIME DEFAULT NULL,
  `tgl_keputusan`       DATETIME DEFAULT NULL,

  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nomor` (`nomor`),
  KEY `fk_user`    (`user_id`),
  KEY `fk_periode` (`periode_id`),
  KEY `fk_petugas` (`petugas_id`),
  CONSTRAINT `fk_perm_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`  (`id`),
  CONSTRAINT `fk_perm_periode` FOREIGN KEY (`periode_id`) REFERENCES `periode`(`id`),
  CONSTRAINT `fk_perm_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users`  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 5. PENILAIAN PER-KRITERIA
-- -------------------------------------------------------
CREATE TABLE `penilaian` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `permohonan_id`   INT UNSIGNED NOT NULL,
  `kriteria_id`     INT UNSIGNED NOT NULL,
  `nilai_mentah`    DECIMAL(10,4) NOT NULL DEFAULT 0,
  `nilai_normal`    DECIMAL(10,6) NOT NULL DEFAULT 0,
  `nilai_terbobot`  DECIMAL(10,6) NOT NULL DEFAULT 0,
  `keterangan`      TEXT DEFAULT NULL,
  `dinilai_oleh`    INT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_perm_krit` (`permohonan_id`,`kriteria_id`),
  KEY `fk_penilaian_perm` (`permohonan_id`),
  KEY `fk_penilaian_krit` (`kriteria_id`),
  CONSTRAINT `fk_nilai_perm` FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nilai_krit` FOREIGN KEY (`kriteria_id`)   REFERENCES `kriteria` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 6. LAPORAN SURVEI
-- -------------------------------------------------------
CREATE TABLE `survei` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `permohonan_id`   INT UNSIGNED NOT NULL,
  `petugas_id`      INT UNSIGNED NOT NULL,
  `tgl_survei`      DATETIME     NOT NULL,
  `kondisi_aktual`  TEXT DEFAULT NULL,
  `hasil_survei`    TEXT DEFAULT NULL,
  `rekomendasi`     ENUM('layak','tidak_layak','perlu_kajian') NOT NULL DEFAULT 'perlu_kajian',
  `foto1`           VARCHAR(255) DEFAULT NULL,
  `foto2`           VARCHAR(255) DEFAULT NULL,
  `foto3`           VARCHAR(255) DEFAULT NULL,
  `lat`             DECIMAL(10,8) DEFAULT NULL,
  `lng`             DECIMAL(11,8) DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_survei_perm`    (`permohonan_id`),
  KEY `fk_survei_petugas` (`petugas_id`),
  CONSTRAINT `fk_survei_perm`    FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_survei_petugas` FOREIGN KEY (`petugas_id`)    REFERENCES `users`     (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 7. REALISASI BANTUAN
-- -------------------------------------------------------
CREATE TABLE `bantuan` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `permohonan_id`   INT UNSIGNED NOT NULL,
  `periode_id`      INT UNSIGNED NOT NULL,
  `jenis`           ENUM('ringan','sedang','berat','baru') NOT NULL,
  `nilai`           DECIMAL(15,2) NOT NULL DEFAULT 0,
  `kontraktor`      VARCHAR(200) DEFAULT NULL,
  `tgl_mulai`       DATE DEFAULT NULL,
  `tgl_selesai`     DATE DEFAULT NULL,
  `status`          ENUM('belum','proses','selesai') NOT NULL DEFAULT 'belum',
  `catatan`         TEXT DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bantuan_perm` (`permohonan_id`),
  KEY `fk_bantuan_perm`    (`permohonan_id`),
  KEY `fk_bantuan_periode` (`periode_id`),
  CONSTRAINT `fk_bantuan_perm`    FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan`(`id`),
  CONSTRAINT `fk_bantuan_periode` FOREIGN KEY (`periode_id`)    REFERENCES `periode`   (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 8. NOTIFIKASI
-- -------------------------------------------------------
CREATE TABLE `notifikasi` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `judul`       VARCHAR(200) NOT NULL,
  `pesan`       TEXT NOT NULL,
  `tipe`        ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
  `url`         VARCHAR(255) DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notif_user` (`user_id`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 9. EMAIL LOG
-- -------------------------------------------------------
CREATE TABLE `email_log` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `to_email`    VARCHAR(150) NOT NULL,
  `to_nama`     VARCHAR(150) DEFAULT NULL,
  `subjek`      VARCHAR(255) NOT NULL,
  `isi`         LONGTEXT DEFAULT NULL,
  `status`      ENUM('pending','terkirim','gagal') NOT NULL DEFAULT 'pending',
  `error_msg`   TEXT DEFAULT NULL,
  `sent_at`     DATETIME DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 10. ACTIVITY LOG
-- -------------------------------------------------------
CREATE TABLE `activity_log` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `aksi`        VARCHAR(200) NOT NULL,
  `detail`      TEXT DEFAULT NULL,
  `ip`          VARCHAR(45) DEFAULT NULL,
  `ua`          TEXT DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_log_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 11. PENGATURAN SISTEM
-- -------------------------------------------------------
CREATE TABLE `pengaturan` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kunci`     VARCHAR(100) NOT NULL,
  `nilai`     TEXT DEFAULT NULL,
  `label`     VARCHAR(200) DEFAULT NULL,
  `grup`      VARCHAR(100) DEFAULT 'umum',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kunci` (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- DATA AWAL
-- =======================================================

-- Pengaturan
INSERT INTO `pengaturan` (`kunci`,`nilai`,`label`,`grup`) VALUES
('app_nama',      'SIPRTLH',                                            'Nama Aplikasi',         'umum'),
('app_nama_panjang','Sistem Informasi Penerimaan Bantuan Rumah Tidak Layak Huni','Nama Panjang','umum'),
('instansi',      'Dinas Perumahan dan Kawasan Permukiman',             'Nama Instansi',         'umum'),
('alamat_instansi','Jl. Merdeka Raya No. 1, Jakarta Pusat 10110',       'Alamat Instansi',       'umum'),
('telp_instansi', '(021) 3456-7890',                                    'Telepon',               'umum'),
('email_instansi','admin@siprtlh.go.id',                                'Email Instansi',        'umum'),
('skor_sangat_prioritas','80',                                          'Skor Sangat Diprioritaskan (≥)', 'penilaian'),
('skor_prioritas','65',                                                 'Skor Diprioritaskan (≥)',        'penilaian'),
('skor_dipertimbangkan','50',                                           'Skor Dipertimbangkan (≥)',       'penilaian'),
('smtp_host',     'smtp.gmail.com',                                     'SMTP Host',             'email'),
('smtp_port',     '587',                                                'SMTP Port',             'email'),
('smtp_user',     'your-email@gmail.com',                               'SMTP User',             'email'),
('smtp_pass',     'your-app-password',                                  'SMTP Password',         'email'),
('smtp_from',     'noreply@siprtlh.go.id',                             'From Email',            'email'),
('smtp_from_nama','SIPRTLH System',                                     'From Nama',             'email');

-- Kriteria Penilaian SAW
INSERT INTO `kriteria` (`kode`,`nama`,`keterangan`,`bobot`,`tipe`,`kategori`,`urutan`) VALUES
('C1','Tingkat Penghasilan Keluarga',     'Penghasilan total keluarga per bulan',              25.00,'cost',   'ekonomi',   1),
('C2','Kondisi Fisik Atap Bangunan',      'Tingkat kerusakan atap (bocor, rusak, lapuk)',      15.00,'cost',   'bangunan',  2),
('C3','Kondisi Fisik Dinding Bangunan',   'Tingkat kerusakan dinding (retak, lapuk, roboh)',   15.00,'cost',   'bangunan',  3),
('C4','Kondisi Fisik Lantai Bangunan',    'Jenis dan kondisi lantai (tanah, rusak, baik)',     10.00,'cost',   'bangunan',  4),
('C5','Ketersediaan Air Bersih',          'Akses terhadap sumber air bersih layak minum',     10.00,'benefit','bangunan',  5),
('C6','Ketersediaan Sanitasi/MCK',        'Akses terhadap fasilitas sanitasi yang layak',     10.00,'benefit','bangunan',  6),
('C7','Jumlah Anggota Keluarga',          'Jumlah tanggungan dalam satu atap',                 8.00,'benefit','sosial',    7),
('C8','Status Kepemilikan Tanah/Lahan',   'Status legal kepemilikan tanah tempat berdiri',     7.00,'benefit','administrasi',8);

-- Periode Penerimaan
INSERT INTO `periode` (`nama`,`tahun`,`tgl_buka`,`tgl_tutup`,`kuota`,`anggaran`,`status`,`keterangan`) VALUES
('Periode I Tahun 2024', 2024,'2024-01-15','2024-03-31', 50, 2500000000,'selesai', 'Periode pertama tahun anggaran 2024'),
('Periode II Tahun 2024',2024,'2024-07-01','2024-09-30', 75, 3750000000,'selesai', 'Periode kedua tahun anggaran 2024'),
('Periode I Tahun 2025', 2025,'2025-01-15','2025-04-30',100, 5000000000,'selesai', 'Periode pertama tahun anggaran 2025'),
('Periode I Tahun 2026', 2026,'2026-01-20','2026-05-31',120, 6000000000,'aktif',   'Periode pertama tahun anggaran 2026 - SEDANG BERJALAN');

-- Users (password semua: Admin@123)
-- Hash: $2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO `users` (`nik`,`nama`,`email`,`password`,`role`,`no_hp`,`status`,`email_verified`) VALUES
('1234567890000001','Dr. Hendra Wijaya, S.T., M.T.','admin@siprtlh.go.id',        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',  '081234567890','aktif',1),
('1234567890000002','Budi Santoso, S.Kom.',          'petugas1@siprtlh.go.id',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','petugas','082345678901','aktif',1),
('1234567890000003','Sari Dewi, A.Md.',              'petugas2@siprtlh.go.id',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','petugas','083456789012','aktif',1),
('3275011001800001','Ahmad Fauzi',                   'ahmad.fauzi@gmail.com',      '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemohon','084567890123','aktif',1),
('3275011201850002','Siti Rahayu',                   'siti.rahayu@gmail.com',      '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemohon','085678901234','aktif',1),
('3275013007900003','Dede Kurniawan',                'dede.kurniawan@yahoo.com',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemohon','086789012345','aktif',1),
('3275011505750004','Mbok Nari',                     'nari.mbah@gmail.com',        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemohon','087890123456','aktif',1),
('3275010909820005','Rudi Hartono',                  'rudi.hartono@gmail.com',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemohon','088901234567','aktif',1);

-- Permohonan (beragam status)
INSERT INTO `permohonan` (
  `nomor`,`user_id`,`periode_id`,
  `nik`,`nama`,`tempat_lahir`,`tgl_lahir`,`jk`,`status_kawin`,`pekerjaan`,`penghasilan`,`tanggungan`,`no_hp`,`email`,
  `jalan`,`rt`,`rw`,`kelurahan`,`kecamatan`,`kabupaten`,`provinsi`,`kode_pos`,
  `luas_bangunan`,`luas_tanah`,`status_tanah`,`tahun_bangun`,
  `kondisi_atap`,`kondisi_dinding`,`kondisi_lantai`,`ada_air_bersih`,`ada_sanitasi`,`ada_listrik`,
  `total_skor`,`kategori`,`status`,`petugas_id`,`tgl_keputusan`
) VALUES
('RTLH-2026-000001',4,4,'3275011001800001','Ahmad Fauzi','Jakarta','1980-01-01','L','kawin','Buruh harian lepas',1200000,5,'084567890123','ahmad.fauzi@gmail.com','Jl. Nelayan Barat No. 12','001','003','Cilincing','Cilincing','Jakarta Utara','DKI Jakarta','14110',28,48,'milik',1998,0,0,0,0,0,1, 87.5250,'sangat_prioritas','disetujui',2,'2026-03-10 10:00:00'),
('RTLH-2026-000002',5,4,'3275011201850002','Siti Rahayu','Bogor','1985-06-15','P','cerai_mati','Pedagang kaki lima',900000,3,'085678901234','siti.rahayu@gmail.com','Jl. Kampung Baru No. 5A','003','001','Penjaringan','Penjaringan','Jakarta Utara','DKI Jakarta','14450',24,36,'menumpang',2001,0,0,0,0,1,1, 79.3000,'prioritas','penilaian',2,NULL),
('RTLH-2026-000003',6,4,'3275013007900003','Dede Kurniawan','Bandung','1990-07-30','L','kawin','Petani',2100000,2,'086789012345','dede.kurniawan@yahoo.com','Jl. Rawa Indah Blok C No. 8','005','002','Rorotan','Cilincing','Jakarta Utara','DKI Jakarta','14140',42,72,'milik',2003,0,1,1,1,1,1, 58.1500,'dipertimbangkan','survei',3,NULL),
('RTLH-2026-000004',7,4,'3275011505750004','Mbok Nari','Yogyakarta','1975-05-15','P','cerai_mati','Tidak bekerja',600000,4,'087890123456','nari.mbah@gmail.com','Jl. Gang Mawar No. 3','002','004','Semper Barat','Cilincing','Jakarta Utara','DKI Jakarta','14130',20,30,'sewa',1985,0,0,0,0,0,1, 92.0000,'sangat_prioritas','disetujui',2,'2026-03-15 14:00:00'),
('RTLH-2026-000005',8,4,'3275010909820005','Rudi Hartono','Surabaya','1982-09-09','L','kawin','Tukang ojek',2800000,2,'088901234567','rudi.hartono@gmail.com','Jl. Muara Baru No. 22','004','005','Pluit','Penjaringan','Jakarta Utara','DKI Jakarta','14450',55,90,'milik',2008,1,1,1,1,1,1, 42.7500,'tidak_layak','ditolak',2,'2026-03-20 09:00:00');

-- Penilaian detail untuk permohonan 1
INSERT INTO `penilaian` (`permohonan_id`,`kriteria_id`,`nilai_mentah`,`nilai_normal`,`nilai_terbobot`,`keterangan`,`dinilai_oleh`) VALUES
(1,1,1200000,1.000000,0.250000,'Penghasilan sangat rendah',2),
(1,2,1,      1.000000,0.150000,'Atap rusak berat, bocor parah',2),
(1,3,1,      1.000000,0.150000,'Dinding bambu hampir roboh',2),
(1,4,1,      1.000000,0.100000,'Lantai tanah',2),
(1,5,0,      0.000000,0.000000,'Tidak ada akses air bersih',2),
(1,6,0,      0.000000,0.000000,'Tidak ada MCK',2),
(1,7,5,      1.000000,0.080000,'5 tanggungan',2),
(1,8,1,      1.000000,0.070000,'Tanah milik sendiri',2);

-- Survei untuk permohonan 3
INSERT INTO `survei` (`permohonan_id`,`petugas_id`,`tgl_survei`,`kondisi_aktual`,`hasil_survei`,`rekomendasi`) VALUES
(3,3,'2026-03-25 09:30:00','Rumah berukuran 42m² dengan kondisi atap seng berkarat, dinding batako sebagian retak, lantai keramik sebagian pecah.','Setelah dilakukan survei lapangan, kondisi rumah pemohon membutuhkan rehabilitasi sedang. Struktur utama masih cukup baik namun perlu perbaikan atap dan dinding.','perlu_kajian');

-- Bantuan untuk yang disetujui
INSERT INTO `bantuan` (`permohonan_id`,`periode_id`,`jenis`,`nilai`,`kontraktor`,`tgl_mulai`,`tgl_selesai`,`status`,`catatan`) VALUES
(1,4,'berat', 30000000,'CV. Bangun Sejahtera','2026-04-01','2026-06-30','proses','Rehabilitasi total atap, dinding, dan lantai'),
(4,4,'berat', 30000000,NULL,NULL,NULL,'belum','Menunggu penentuan kontraktor');

-- Notifikasi
INSERT INTO `notifikasi` (`user_id`,`judul`,`pesan`,`tipe`,`url`) VALUES
(4,'🎉 Permohonan Disetujui!','Selamat! Permohonan RTLH-2026-000001 Anda telah disetujui. Tim akan segera menghubungi Anda.','success','/user/permohonan-detail.php?id=1'),
(5,'📋 Status Diperbarui','Permohonan RTLH-2026-000002 Anda sedang dalam proses penilaian akhir.','info','/user/permohonan-detail.php?id=2'),
(6,'🔍 Jadwal Survei','Petugas akan melakukan survei ke lokasi Anda. Harap pastikan ada di rumah.','warning','/user/permohonan-detail.php?id=3'),
(7,'🎉 Permohonan Disetujui!','Selamat! Permohonan RTLH-2026-000004 Anda telah disetujui.','success','/user/permohonan-detail.php?id=4'),
(8,'❌ Permohonan Ditolak','Mohon maaf, permohonan RTLH-2026-000005 belum memenuhi kriteria. Silakan cek detail.','danger','/user/permohonan-detail.php?id=5'),
(1,'⚠️ Permohonan Baru Masuk','Terdapat permohonan baru yang menunggu verifikasi dari pemohon.','warning','/admin/permohonan.php');

SET foreign_key_checks = 1;

-- =======================================================
-- CATATAN LOGIN DEMO:
-- Admin   : admin@siprtlh.go.id    | Admin@123
-- Petugas : petugas1@siprtlh.go.id | Admin@123
-- Pemohon : ahmad.fauzi@gmail.com  | Admin@123
-- =======================================================
