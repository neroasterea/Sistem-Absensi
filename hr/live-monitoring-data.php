<?php
/**
 * hr/live-monitoring-data.php
 * Dipanggil via fetch() dari js/script.js setiap 15 detik.
 * Mengembalikan JSON status kehadiran karyawan hari ini.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
header('Content-Type: application/json; charset=utf-8');

$sql = "SELECT u.nip, u.nama, u.departemen,
               p.jam_masuk, p.jam_keluar, p.status_absen, p.status_kerja, p.tipe_kehadiran,
               p.latitude, p.longitude, p.jarak_kantor_meter, p.foto_masuk,
               (SELECT COUNT(*) FROM cuti c
                  WHERE c.user_id = u.id AND c.status = 'disetujui'
                  AND CURDATE() BETWEEN c.tanggal_mulai AND c.tanggal_selesai) AS sedang_cuti
        FROM users u
        LEFT JOIN presensi p ON p.user_id = u.id AND p.tanggal = CURDATE()
        WHERE u.role = 'karyawan' AND u.status_aktif = 1
        ORDER BY u.nama ASC";
$rows = $pdo->query($sql)->fetchAll();

$hasil = array_map(function ($k) {
    $statusKerja = $k['sedang_cuti'] > 0 ? 'cuti' : ($k['status_kerja'] ?? 'belum_masuk');
    $labelAbsen  = $k['sedang_cuti'] > 0 ? 'Cuti' : ($k['status_absen'] ? ucfirst($k['status_absen']) : '-');

    return [
        'inisial'            => strtoupper(substr($k['nama'], 0, 1)),
        'nama'               => htmlspecialchars($k['nama'], ENT_QUOTES, 'UTF-8'),
        'nip'                => htmlspecialchars($k['nip'], ENT_QUOTES, 'UTF-8'),
        'departemen'         => htmlspecialchars($k['departemen'] ?? '-', ENT_QUOTES, 'UTF-8'),
        'tipe_kehadiran'     => $k['jam_masuk'] ? ($k['tipe_kehadiran'] ?? 'WFO') : '-',
        'jarak_meter'        => $k['jarak_kantor_meter'] !== null ? (int)$k['jarak_kantor_meter'] : null,
        'latitude'           => $k['latitude'],
        'longitude'          => $k['longitude'],
        'foto_masuk'         => $k['foto_masuk'],
        'jam_masuk'          => $k['jam_masuk'] ? substr($k['jam_masuk'], 0, 5) . ' WIB' : '-',
        'jam_keluar'         => $k['jam_keluar'] ? substr($k['jam_keluar'], 0, 5) . ' WIB' : '-',
        'status_kerja'       => $statusKerja,
        'status_absen'       => $k['status_absen'] ?? '',
        'status_absen_label' => $labelAbsen,
    ];
}, $rows);

echo json_encode(['karyawan' => $hasil, 'server_time' => date('H:i:s')]);
