<?php
/**
 * config/database.php
 * Koneksi ke database MySQL menggunakan PDO.
 * Ubah konstanta di bawah sesuai konfigurasi server lokal (XAMPP/Laragon/dsb).
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'db_absensi_karyawan');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Jam kerja standar untuk penentuan status "terlambat"
define('JAM_MASUK_STANDAR', '08:00:00');
define('TOLERANSI_TERLAMBAT_MENIT', 0); // menit toleransi sebelum dianggap terlambat

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}
