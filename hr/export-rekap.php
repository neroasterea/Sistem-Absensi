<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$hrUser = currentUser();

$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$userId = $_GET['user_id'] ?? '';

$sql = "SELECT p.tanggal, u.nip, u.nama, u.departemen, p.jam_masuk, p.jam_keluar, p.status_absen, p.status_kerja
        FROM presensi p JOIN users u ON u.id = p.user_id
        WHERE p.tanggal BETWEEN ? AND ?";
$params = [$dari, $sampai];
if ($userId !== '') {
    $sql .= ' AND p.user_id = ?';
    $params[] = $userId;
}
$sql .= ' ORDER BY p.tanggal ASC, u.nama ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$log = $stmt->fetchAll();

$namaFile = 'Laporan_Rekap_Presensi_' . $dari . '_sd_' . $sampai . '.csv';

// Header untuk download file CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');

$out = fopen('php://output', 'w');

// UTF-8 BOM agar Microsoft Excel di Windows membaca karakter Bahasa Indonesia tanpa rusak
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Header Metadata Perusahaan (Standar SOP Korporat)
fputcsv($out, ['LAPORAN REKAPITULASI PRESENSI & KEHADIRAN KARYAWAN']);
fputcsv($out, ['PERUSAHAAN', 'PT SISTEM KEHADIRAN PERUSAHAAN']);
fputcsv($out, ['PERIODE', $dari . ' s/d ' . $sampai]);
fputcsv($out, ['TANGGAL CETAK', date('d-m-Y H:i:s')]);
fputcsv($out, ['DIEKSPOR OLEH', $hrUser['nama'] . ' (HR / Perusahaan)']);
fputcsv($out, []); // Baris kosong

// Header Kolom Tabel
fputcsv($out, [
    'No',
    'Tanggal',
    'NIP',
    'Nama Karyawan',
    'Departemen',
    'Jam Masuk',
    'Jam Keluar',
    'Durasi Kerja',
    'Status Absen',
    'Keterangan Telat',
    'Status Terakhir'
]);

$no = 1;
$totalHadir = 0;
$totalTerlambat = 0;

foreach ($log as $l) {
    if ($l['status_absen'] === 'terlambat') $totalTerlambat++;
    else $totalHadir++;

    $durasi = hitungDurasiKerja($l['jam_masuk'], $l['jam_keluar']);
    $ketTelat = hitungKeterlambatanTeks($l['jam_masuk']);

    fputcsv($out, [
        $no++,
        $l['tanggal'],
        $l['nip'],
        $l['nama'],
        $l['departemen'],
        $l['jam_masuk'] ?? '-',
        $l['jam_keluar'] ?? '-',
        $durasi,
        ucfirst($l['status_absen']),
        $ketTelat,
        ucfirst(str_replace('_', ' ', $l['status_kerja'])),
    ]);
}

// Ringkasan di akhir berkas (SOP Rekapitulasi)
fputcsv($out, []);
fputcsv($out, ['RINGKASAN REKAPITULASI']);
fputcsv($out, ['Total Data', count($log)]);
fputcsv($out, ['Total Tepat Waktu', $totalHadir]);
fputcsv($out, ['Total Terlambat', $totalTerlambat]);

fclose($out);
exit;
