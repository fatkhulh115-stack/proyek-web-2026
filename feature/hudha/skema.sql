-- =====================================================
-- Modul : Master Data - Program Studi & Gedung
-- DB    : MySQL (InnoDB, utf8mb4)
-- =====================================================

-- CREATE DATABASE IF NOT EXISTS sistem_kampus
--   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE sistem_kampus;

-- -----------------------------------------------------
-- Tabel 1: gedung
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS gedung (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kode_gedung   VARCHAR(10)  NOT NULL UNIQUE,
    nama_gedung   VARCHAR(100) NOT NULL,
    jumlah_lantai TINYINT UNSIGNED NOT NULL DEFAULT 1,
    status        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Tabel 2: program_studi
-- gedung_id  -> merujuk gedung.id (tanpa FOREIGN KEY, cukup INDEX)
-- fakultas_id -> referensi ID modul lain (Fakultas), hanya angka
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS program_studi (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kode_prodi  VARCHAR(10)  NOT NULL UNIQUE,
    nama_prodi  VARCHAR(100) NOT NULL,
    jenjang     ENUM('D3','D4','S1','S2','S3') NOT NULL DEFAULT 'S1',
    fakultas_id INT UNSIGNED NULL,
    gedung_id   INT UNSIGNED NULL,
    status      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_prodi_gedung (gedung_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Data dummy: gedung
-- (INSERT IGNORE agar aman dijalankan ulang)
-- -----------------------------------------------------
INSERT IGNORE INTO gedung (id, kode_gedung, nama_gedung, jumlah_lantai, status) VALUES
(1, 'GD-A', 'Gedung Teknik dan Informatika', 4, 'aktif'),
(2, 'GD-B', 'Gedung Ekonomi dan Bisnis',      3, 'aktif'),
(3, 'GD-C', 'Gedung Keguruan dan Ilmu Pendidikan', 3, 'aktif'),
(4, 'GD-D', 'Gedung Kesehatan',               5, 'aktif'),
(5, 'GD-E', 'Gedung Laboratorium Terpadu',    2, 'nonaktif');

-- -----------------------------------------------------
-- Data dummy: program_studi
-- -----------------------------------------------------
INSERT IGNORE INTO program_studi (id, kode_prodi, nama_prodi, jenjang, fakultas_id, gedung_id, status) VALUES
(1, 'TI',   'Teknik Informatika',            'S1', 1, 1, 'aktif'),
(2, 'SI',   'Sistem Informasi',              'S1', 1, 1, 'aktif'),
(3, 'MJ',   'Manajemen',                     'S1', 2, 2, 'aktif'),
(4, 'AK',   'Akuntansi',                     'S1', 2, 2, 'aktif'),
(5, 'PGSD', 'Pendidikan Guru Sekolah Dasar', 'S1', 3, 3, 'aktif'),
(6, 'KEP',  'Keperawatan',                   'D3', 4, 4, 'aktif'),
(7, 'MM',   'Magister Manajemen',            'S2', 2, 2, 'nonaktif');

-- -----------------------------------------------------
-- Contoh query Read (untuk demo tampil data via PDO)
-- -----------------------------------------------------
-- SELECT p.id, p.kode_prodi, p.nama_prodi, p.jenjang,
--        g.nama_gedung, p.status
-- FROM program_studi p
-- LEFT JOIN gedung g ON g.id = p.gedung_id
-- ORDER BY p.nama_prodi ASC;