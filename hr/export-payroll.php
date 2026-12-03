<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');

$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));

$stmt = $pdo->prepare("SELECT u.nip, u.nama, u.nama_bank, u.nomor_rekening, p.total_gaji_bersih, p.kode_slip, p.status
                       FROM payroll p JOIN users u ON p.user_id = u.id
                       WHERE p.periode_bulan = ? AND p.periode_tahun = ?
                       ORDER BY u.nama ASC");
$stmt->execute([$bulan, $tahun]);
$rows = $stmt->fetchAll();

catatAuditLog($pdo, 'Payroll', 'Export Bank Transfer', "Mengunduh CSV Bank Transfer Payroll periode " . namaBulanIndo($bulan) . " {$tahun}.");

$filename = sprintf('bank-transfer-payroll-%04d-%02d.csv', $tahun, $bulan);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
// UTF-8 BOM agar Excel langsung rapi
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['NIP', 'Nama Penerima', 'Nama Bank', 'Nomor Rekening', 'Nominal Transfer (IDR)', 'Referensi Slip', 'Status']);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['nip'],
        $r['nama'],
        $r['nama_bank'] ?: 'BCA',
        $r['nomor_rekening'] ?: '-',
        number_format((float)$r['total_gaji_bersih'], 0, '.', ''),
        $r['kode_slip'],
        strtoupper($r['status'])
    ]);
}
fclose($out);
exit;
