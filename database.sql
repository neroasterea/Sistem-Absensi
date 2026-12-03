-- =====================================================
-- DATABASE: Sistem Kehadiran Karyawan (Enterprise HRIS)
-- Standard PT / Perusahaan Indonesia
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_absensi_karyawan
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE db_absensi_karyawan;

-- ---------------------------------------------------
-- Tabel: users
-- Data karyawan, HR, departemen, dan hak akses
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    nip            VARCHAR(20)  NOT NULL UNIQUE,
    nama           VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,
    role           ENUM('hr', 'karyawan') NOT NULL DEFAULT 'karyawan',
    jabatan        VARCHAR(60)  DEFAULT NULL,
    departemen     VARCHAR(60)  DEFAULT NULL,
    no_telepon     VARCHAR(20)  DEFAULT NULL,
    alamat         TEXT         DEFAULT NULL,
    kuota_cuti          INT            NOT NULL DEFAULT 12,
    gaji_pokok          DECIMAL(15,2)  NOT NULL DEFAULT 6000000.00,
    tunjangan_tetap     DECIMAL(15,2)  NOT NULL DEFAULT 1500000.00,
    tunjangan_makan     DECIMAL(15,2)  NOT NULL DEFAULT 500000.00,
    tunjangan_transport DECIMAL(15,2)  NOT NULL DEFAULT 500000.00,
    nama_bank           VARCHAR(50)    DEFAULT 'Bank Central Asia (BCA)',
    nomor_rekening      VARCHAR(50)    DEFAULT '8820192831',
    foto_profil         VARCHAR(255)   DEFAULT NULL,
    jam_masuk_std       TIME           NOT NULL DEFAULT '08:00:00',
    jam_pulang_std      TIME           NOT NULL DEFAULT '17:00:00',
    status_aktif        TINYINT(1)     NOT NULL DEFAULT 1,
    dibuat_pada         TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: presensi
-- Rekap absensi harian karyawan + catatan lokasi/tipe kerja
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS presensi (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    tanggal        DATE NOT NULL,
    jam_masuk      TIME DEFAULT NULL,
    jam_keluar     TIME DEFAULT NULL,
    tipe_kehadiran ENUM('WFO', 'WFH', 'Dinas') NOT NULL DEFAULT 'WFO',
    status_absen       ENUM('hadir', 'terlambat', 'alpha', 'cuti', 'izin') NOT NULL DEFAULT 'hadir',
    status_kerja       ENUM('belum_masuk', 'bekerja', 'istirahat', 'pulang') NOT NULL DEFAULT 'belum_masuk',
    keterangan         VARCHAR(255) DEFAULT NULL,
    latitude           DECIMAL(10,8) DEFAULT NULL,
    longitude          DECIMAL(11,8) DEFAULT NULL,
    lokasi_nama        VARCHAR(255) DEFAULT NULL,
    jarak_kantor_meter INT DEFAULT NULL,
    foto_masuk         VARCHAR(255) DEFAULT NULL,
    foto_keluar        VARCHAR(255) DEFAULT NULL,
    CONSTRAINT fk_presensi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT uq_presensi_harian UNIQUE (user_id, tanggal)
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: istirahat_log
-- Riwayat istirahat kerja
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS istirahat_log (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    presensi_id    INT NOT NULL,
    jam_mulai      TIME NOT NULL,
    jam_selesai    TIME DEFAULT NULL,
    CONSTRAINT fk_istirahat_presensi FOREIGN KEY (presensi_id) REFERENCES presensi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: cuti
-- Pengajuan cuti & izin karyawan
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS cuti (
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

-- ---------------------------------------------------
-- Tabel: lembur (Surat Perintah Kerja Lembur - SPKL)
-- Standar SOP Overtime Perusahaan
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS lembur (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    kode_lembur        VARCHAR(25) NOT NULL UNIQUE,
    user_id            INT NOT NULL,
    tanggal            DATE NOT NULL,
    jam_mulai          TIME NOT NULL,
    jam_selesai        TIME NOT NULL,
    durasi_jam         DECIMAL(4,2) NOT NULL DEFAULT 0.00,
    uraian_pekerjaan   TEXT NOT NULL,
    status             ENUM('pending', 'disetujui', 'ditolak') NOT NULL DEFAULT 'pending',
    catatan_hr         VARCHAR(255) DEFAULT NULL,
    diajukan_pada      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diproses_pada      TIMESTAMP NULL DEFAULT NULL,
    diproses_oleh      INT DEFAULT NULL,
    CONSTRAINT fk_lembur_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_lembur_hr FOREIGN KEY (diproses_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: pengumuman
-- Memo internal & pengumuman resmi perusahaan dari HR
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS pengumuman (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    judul          VARCHAR(150) NOT NULL,
    isi            TEXT NOT NULL,
    kategori       ENUM('umum', 'penting', 'libur', 'kebijakan') NOT NULL DEFAULT 'umum',
    dibuat_oleh    INT NOT NULL,
    status_aktif   TINYINT(1) NOT NULL DEFAULT 1,
    dibuat_pada    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pengumuman_hr FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL (SEED)
-- Password default: password123
-- =====================================================
INSERT INTO users (nip, nama, email, password, role, jabatan, departemen, no_telepon, kuota_cuti) VALUES
('HR0001', 'Sri Wahyuni, S.Psi', 'hr@perusahaan.com', '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'hr', 'HR & GA Manager', 'Human Resources', '081234567890', 12)
ON DUPLICATE KEY UPDATE nama=VALUES(nama);

INSERT INTO users (nip, nama, email, password, role, jabatan, departemen, no_telepon, kuota_cuti) VALUES
('K0001', 'Andi Saputra, S.Kom', 'andi@perusahaan.com', '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'karyawan', 'Senior Software Engineer', 'Teknologi Informasi', '081298765431', 10),
('K0002', 'Budi Santoso, S.E', 'budi@perusahaan.com', '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'karyawan', 'Finance & Tax Specialist', 'Keuangan', '081345678912', 12),
('K0003', 'Citra Lestari, S.I.Kom', 'citra@perusahaan.com', '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'karyawan', 'Digital Marketing Strategist', 'Marketing', '081456789023', 11),
('K0004', 'Dedi Kurniawan', 'dedi@perusahaan.com', '$2b$10$ieVxNLgzh3SYVNywtXP5zOnvkCsH7wIOI71DiGPC8Y5.yyVso4BAG', 'karyawan', 'Operations Lead', 'Operasional', '081567890134', 12)
ON DUPLICATE KEY UPDATE nama=VALUES(nama);

-- Memo Pengumuman Perusahaan Pertama
INSERT INTO pengumuman (judul, isi, kategori, dibuat_oleh) VALUES
('Kebijakan Jam Kerja & Presensi Q4', 'Diberitahukan kepada seluruh karyawan bahwa jam kerja standar perusahaan adalah pukul 08:00 s.d. 17:00 WIB dengan waktu istirahat 12:00 - 13:00 WIB. Pengajuan lembur (SPKL) wajib diajukan sebelum kegiatan lembur dimulai.', 'kebijakan', 1),
('Ketentuan Pengajuan Izin Cuti Tahunan', 'Permohonan cuti tahunan diajukan minimal H-2 sebelum pelaksanaan untuk menjaga kesinambungan operasional tim masing-masing.', 'penting', 1)
ON DUPLICATE KEY UPDATE judul=VALUES(judul);

-- ---------------------------------------------------
-- Tabel: pengaturan
-- Konfigurasi perusahaan, geofencing, dan rate payroll
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS pengaturan (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama_kunci  VARCHAR(50) NOT NULL UNIQUE,
    nilai       TEXT NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: payroll
-- Penggajian & Slip Gaji Bulanan Karyawan
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS payroll (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    kode_slip               VARCHAR(35) NOT NULL UNIQUE,
    user_id                 INT NOT NULL,
    periode_bulan           TINYINT NOT NULL,
    periode_tahun           SMALLINT NOT NULL,
    gaji_pokok              DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    tunjangan_tetap         DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    tunjangan_makan         DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    tunjangan_transport     DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_jam_lembur        DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    upah_lembur             DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_menit_terlambat   INT NOT NULL DEFAULT 0,
    potongan_terlambat      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_hari_alpha        INT NOT NULL DEFAULT 0,
    potongan_alpha          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    potongan_bpjs           DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    bonus_tambahan          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    potongan_lainnya        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_gaji_kotor        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_potongan          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_gaji_bersih       DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    status                  ENUM('draft','disetujui','dibayar') NOT NULL DEFAULT 'disetujui',
    catatan                 VARCHAR(255) DEFAULT NULL,
    tanggal_bayar           DATE DEFAULT NULL,
    dibuat_oleh             INT DEFAULT NULL,
    dibuat_pada             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payroll_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: reimbursement
-- Klaim biaya operasional & dinas karyawan
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS reimbursement (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    kode_klaim          VARCHAR(25) NOT NULL UNIQUE,
    user_id             INT NOT NULL,
    tanggal_transaksi   DATE NOT NULL,
    kategori            ENUM('transportasi','makan_lembur','medis','alat_kerja','lainnya') NOT NULL,
    nominal             DECIMAL(15,2) NOT NULL,
    keterangan          TEXT NOT NULL,
    bukti_lampiran      VARCHAR(255) DEFAULT NULL,
    status              ENUM('pending','disetujui','ditolak','dibayarkan') NOT NULL DEFAULT 'pending',
    catatan_hr          VARCHAR(255) DEFAULT NULL,
    diajukan_pada       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diproses_pada       TIMESTAMP NULL DEFAULT NULL,
    diproses_oleh       INT DEFAULT NULL,
    tanggal_cair        DATE DEFAULT NULL,
    CONSTRAINT fk_reimburse_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: shifts & jadwal_shift
-- Manajemen Shift Kerja & Roster Karyawan
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS shifts (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_shift      VARCHAR(20) NOT NULL UNIQUE,
    nama_shift      VARCHAR(60) NOT NULL,
    jam_masuk       TIME NOT NULL,
    jam_pulang      TIME NOT NULL,
    toleransi_menit INT NOT NULL DEFAULT 15,
    warna_badge     VARCHAR(20) NOT NULL DEFAULT '#2563EB',
    status_aktif    TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS jadwal_shift (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    shift_id    INT NOT NULL,
    tanggal     DATE NOT NULL,
    catatan     VARCHAR(150) DEFAULT NULL,
    dibuat_oleh INT DEFAULT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jshift_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_jshift_shift FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE CASCADE,
    CONSTRAINT uq_jadwal_shift UNIQUE (user_id, tanggal)
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: audit_log
-- Audit Trail & Log Aktivitas Sistem
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT DEFAULT NULL,
    nama_user   VARCHAR(100) DEFAULT NULL,
    role_user   VARCHAR(20) DEFAULT NULL,
    modul       VARCHAR(50) NOT NULL,
    aksi        VARCHAR(50) NOT NULL,
    deskripsi   TEXT NOT NULL,
    ip_address  VARCHAR(45) DEFAULT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO shifts (kode_shift, nama_shift, jam_masuk, jam_pulang, toleransi_menit, warna_badge) VALUES
('REG', 'Regular Office (Non-Shift)', '08:00:00', '17:00:00', 15, '#2563EB'),
('S1', 'Shift 1 (Pagi)', '07:00:00', '15:00:00', 15, '#10B981'),
('S2', 'Shift 2 (Siang)', '15:00:00', '23:00:00', 15, '#F59E0B'),
('S3', 'Shift 3 (Malam)', '23:00:00', '07:00:00', 15, '#6366F1')
ON DUPLICATE KEY UPDATE nama_shift=VALUES(nama_shift);

-- ---------------------------------------------------
-- Tabel: kpi_evaluasi, aset_perusahaan, hari_libur, notifikasi
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS kpi_evaluasi (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    periode_bulan     TINYINT NOT NULL,
    periode_tahun     SMALLINT NOT NULL,
    skor_disiplin     DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    skor_kinerja      DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    skor_teamwork     DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    skor_inisiatif    DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    nilai_akhir       DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    grade             CHAR(2) NOT NULL DEFAULT 'B',
    catatan_evaluator TEXT DEFAULT NULL,
    dievaluasi_oleh   INT DEFAULT NULL,
    dibuat_pada       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_kpi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT uq_kpi_periode UNIQUE (user_id, periode_bulan, periode_tahun)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aset_perusahaan (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    kode_aset     VARCHAR(30) NOT NULL UNIQUE,
    nama_aset     VARCHAR(120) NOT NULL,
    kategori      ENUM('Laptop','Smartphone','Kendaraan','Kartu Akses','Lainnya') NOT NULL DEFAULT 'Laptop',
    nomor_seri    VARCHAR(80) DEFAULT NULL,
    user_id       INT DEFAULT NULL,
    tanggal_serah DATE DEFAULT NULL,
    kondisi       ENUM('Baik','Perlu Servis','Rusak') NOT NULL DEFAULT 'Baik',
    status        ENUM('Dipinjam','Tersedia') NOT NULL DEFAULT 'Tersedia',
    catatan       VARCHAR(255) DEFAULT NULL,
    dibuat_pada   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_aset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hari_libur (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    tanggal     DATE NOT NULL UNIQUE,
    nama_libur  VARCHAR(120) NOT NULL,
    jenis       ENUM('Nasional','Cuti Bersama','Perusahaan') NOT NULL DEFAULT 'Nasional',
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    judul       VARCHAR(120) NOT NULL,
    pesan       VARCHAR(255) NOT NULL,
    link_url    VARCHAR(150) DEFAULT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Tabel: Rekrutmen (ATS), Training (LMS), Dokumen Kontrak
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS rekrutmen_lowongan (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    kode_lowongan VARCHAR(25) NOT NULL UNIQUE,
    judul_posisi  VARCHAR(100) NOT NULL,
    departemen    VARCHAR(60) NOT NULL,
    lokasi        VARCHAR(80) NOT NULL DEFAULT 'Jakarta Selatan (WFO)',
    tipe_kerja    ENUM('Full-Time','Kontrak','Magang') NOT NULL DEFAULT 'Full-Time',
    kuota         INT NOT NULL DEFAULT 1,
    status        ENUM('Dibuka','Ditutup') NOT NULL DEFAULT 'Dibuka',
    deskripsi     TEXT DEFAULT NULL,
    dibuat_pada   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rekrutmen_pelamar (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    lowongan_id         INT NOT NULL,
    nama_pelamar        VARCHAR(100) NOT NULL,
    email               VARCHAR(100) NOT NULL,
    no_telepon          VARCHAR(25) DEFAULT NULL,
    pendidikan          VARCHAR(60) DEFAULT NULL,
    pengalaman_tahun    INT NOT NULL DEFAULT 0,
    status              ENUM('Melamar','Screening','Interview','Offering','Diterima','Ditolak') NOT NULL DEFAULT 'Melamar',
    catatan_hr          VARCHAR(255) DEFAULT NULL,
    sudah_jadi_karyawan TINYINT(1) NOT NULL DEFAULT 0,
    dibuat_pada         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pelamar_lowongan FOREIGN KEY (lowongan_id) REFERENCES rekrutmen_lowongan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS training_program (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_training   VARCHAR(25) NOT NULL UNIQUE,
    judul_training  VARCHAR(120) NOT NULL,
    penyelenggara   VARCHAR(100) NOT NULL,
    tanggal_mulai   DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    kategori        ENUM('Teknis','Soft Skill','Leadership','K3 / Compliance') NOT NULL DEFAULT 'Teknis',
    status          ENUM('Terjadwal','Berjalan','Selesai') NOT NULL DEFAULT 'Terjadwal',
    dibuat_pada     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS training_peserta (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    training_id      INT NOT NULL,
    user_id          INT NOT NULL,
    status           ENUM('Terdaftar','Lulus','Tidak Lulus') NOT NULL DEFAULT 'Terdaftar',
    nomor_sertifikat VARCHAR(60) DEFAULT NULL,
    berlaku_hingga   DATE DEFAULT NULL,
    dibuat_pada      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tp_training FOREIGN KEY (training_id) REFERENCES training_program(id) ON DELETE CASCADE,
    CONSTRAINT fk_tp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT uq_tp_peserta UNIQUE (training_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dokumen_karyawan (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    judul_dokumen   VARCHAR(120) NOT NULL,
    jenis_dokumen   ENUM('PKWT','PKWTT','KTP','NPWP','Ijazah','SP','Lainnya') NOT NULL DEFAULT 'PKWT',
    nomor_dokumen   VARCHAR(60) DEFAULT NULL,
    tanggal_berlaku DATE DEFAULT NULL,
    nama_file       VARCHAR(255) DEFAULT NULL,
    dibuat_pada     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dok_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
