-- =====================================================
-- DATABASE: Sistem Kehadiran Karyawan
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_absensi_karyawan
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE db_absensi_karyawan;

-- ---------------------------------------------------
-- Tabel: users
-- Menyimpan akun HR (admin) dan Karyawan (user)
-- ---------------------------------------------------
CREATE TABLE users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    nip            VARCHAR(20)  NOT NULL UNIQUE,
    nama           VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,
    role           ENUM('hr', 'karyawan') NOT NULL DEFAULT 'karyawan',
    jabatan        VARCHAR(60)  DEFAULT NULL,
    departemen     VARCHAR(60)  DEFAULT NULL,
    jam_masuk_std  TIME NOT NULL DEFAULT '08:00:00',
    status_aktif   TINYINT(1) NOT NULL DEFAULT 1,
    dibuat_pada    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: presensi
-- Satu baris per karyawan per hari
-- ---------------------------------------------------
CREATE TABLE presensi (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    tanggal        DATE NOT NULL,
    jam_masuk      TIME DEFAULT NULL,
    jam_keluar     TIME DEFAULT NULL,
    status_absen   ENUM('hadir', 'terlambat', 'alpha', 'cuti') NOT NULL DEFAULT 'hadir',
    status_kerja   ENUM('belum_masuk', 'bekerja', 'istirahat', 'pulang') NOT NULL DEFAULT 'belum_masuk',
    keterangan     VARCHAR(255) DEFAULT NULL,
    CONSTRAINT fk_presensi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT uq_presensi_harian UNIQUE (user_id, tanggal)
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: istirahat_log
-- Riwayat setiap sesi break/istirahat dalam satu hari kerja
-- ---------------------------------------------------
CREATE TABLE istirahat_log (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    presensi_id    INT NOT NULL,
    jam_mulai      TIME NOT NULL,
    jam_selesai    TIME DEFAULT NULL,
    CONSTRAINT fk_istirahat_presensi FOREIGN KEY (presensi_id) REFERENCES presensi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: cuti
-- Pengajuan tiket cuti/izin oleh karyawan
-- ---------------------------------------------------
CREATE TABLE cuti (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    kode_tiket         VARCHAR(20) NOT NULL UNIQUE,
    user_id            INT NOT NULL,
    jenis_cuti         ENUM('cuti_tahunan', 'sakit', 'izin', 'cuti_melahirkan', 'lainnya') NOT NULL,
    tanggal_mulai      DATE NOT NULL,
    tanggal_selesai    DATE NOT NULL,
    alasan             TEXT NOT NULL,
    lampiran           VARCHAR(255) DEFAULT NULL,
    status             ENUM('pending', 'disetujui', 'ditolak') NOT NULL DEFAULT 'pending',
    catatan_hr         VARCHAR(255) DEFAULT NULL,
    diajukan_pada      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diproses_pada      TIMESTAMP NULL DEFAULT NULL,
    diproses_oleh      INT DEFAULT NULL,
    CONSTRAINT fk_cuti_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_cuti_hr FOREIGN KEY (diproses_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL (SEED)
-- Semua akun memakai password: password123
-- =====================================================
INSERT INTO users (nip, nama, email, password, role, jabatan, departemen) VALUES
('HR0001', 'Sri Wahyuni',   'hr@perusahaan.com',       '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'hr',       'HR Manager',        'Human Resources'),
('K0001',  'Andi Saputra',  'andi@perusahaan.com',     '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'karyawan', 'Staff IT',          'Teknologi Informasi'),
('K0002',  'Budi Santoso',  'budi@perusahaan.com',     '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'karyawan', 'Staff Finance',     'Keuangan'),
('K0003',  'Citra Lestari', 'citra@perusahaan.com',    '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'karyawan', 'Staff Marketing',   'Marketing');

-- Catatan: password di atas adalah hash bcrypt dari "password123".
-- PHP password_verify() kompatibel dengan hash awalan $2b$ maupun $2y$.
