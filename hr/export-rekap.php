<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');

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

$namaFile = 'rekap-presensi_' . $dari . '_sampai_' . $sampai . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Tanggal', 'NIP', 'Nama', 'Departemen', 'Jam Masuk', 'Jam Keluar', 'Status Absen', 'Status Kerja']);

foreach ($log as $l) {
    fputcsv($out, [
        $l['tanggal'],
        $l['nip'],
        $l['nama'],
        $l['departemen'],
        $l['jam_masuk'] ?? '-',
        $l['jam_keluar'] ?? '-',
        ucfirst($l['status_absen']),
        ucfirst(str_replace('_', ' ', $l['status_kerja'])),
    ]);
}
fclose($out);
exit;
