<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$configs = ambilSemuaPengaturan($pdo);

$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$targetUserId = ($user['role'] === 'hr' && isset($_GET['user_id'])) ? (int)$_GET['user_id'] : (int)$user['id'];

$stmt = $pdo->prepare("SELECT k.*, u.nip, u.nama, u.jabatan, u.departemen FROM kpi_evaluasi k JOIN users u ON k.user_id = u.id WHERE k.user_id = ? AND k.periode_bulan = ? AND k.periode_tahun = ? LIMIT 1");
$stmt->execute([$targetUserId, $bulan, $tahun]);
$kpi = $stmt->fetch();
if (!$kpi) die('Laporan Evaluasi KPI untuk periode ini belum diterbitkan.');

$namaPT = $configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital';
$alamatPT = $configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jakarta Selatan';
$hrdNama = $configs['nama_hrd_manager'] ?? 'Sri Wahyuni, S.Psi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Evaluasi KPI — <?= esc($kpi['nama']) ?></title>
<style>
  body { font-family: Arial, sans-serif; background: #F1F5F9; padding: 24px; color: #0F172A; }
  .sheet { max-width: 760px; margin: 0 auto; background: #fff; padding: 34px 40px; border: 1px solid #CBD5E1; }
  .kop { border-bottom: 3px solid #0F172A; padding-bottom: 12px; margin-bottom: 20px; }
  .kop h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
  .kop p { margin: 3px 0 0; font-size: 12px; color: #475569; }
  h2 { text-align: center; font-size: 15px; text-decoration: underline; margin-bottom: 20px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 20px; }
  th, td { padding: 9px 12px; border: 1px solid #CBD5E1; text-align: left; }
  th { background: #0F172A; color: #fff; }
  .grade-box { background: #EFF6FF; border: 2px solid #2563EB; padding: 16px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; }
  .sign { display: flex; justify-content: space-between; margin-top: 32px; font-size: 12.5px; text-align: center; }
  @media print { body { background: #fff; padding: 0; } .sheet { border: none; } .no-print { display: none; } }
</style>
</head>
<body>
<div class="no-print" style="max-width:760px;margin:0 auto 14px;text-align:right;">
  <button onclick="window.print()" style="background:#2563EB;color:#fff;border:none;padding:8px 16px;border-radius:5px;cursor:pointer;">Cetak / Simpan PDF</button>
</div>
<div class="sheet">
  <div class="kop">
    <h1><?= esc($namaPT) ?></h1>
    <p><?= esc($alamatPT) ?></p>
  </div>
  <h2>LAPORAN EVALUASI KINERJA KARYAWAN (KPI)</h2>
  <p style="font-size:13px;">
    <strong>Nama:</strong> <?= esc($kpi['nama']) ?> (<?= esc($kpi['nip']) ?>)<br>
    <strong>Jabatan / Divisi:</strong> <?= esc($kpi['jabatan']) ?> / <?= esc($kpi['departemen']) ?><br>
    <strong>Periode Evaluasi:</strong> <?= namaBulanIndo((int)$kpi['periode_bulan']) ?> <?= (int)$kpi['periode_tahun'] ?>
  </p>
  <table>
    <thead><tr><th>Aspek Penilaian</th><th>Bobot</th><th>Skor (0-100)</th><th>Kontribusi</th></tr></thead>
    <tbody>
      <tr><td>Kedisiplinan &amp; Ketepatan Presensi</td><td>30%</td><td><?= number_format((float)$kpi['skor_disiplin'], 1) ?></td><td><?= number_format((float)$kpi['skor_disiplin'] * 0.30, 2) ?></td></tr>
      <tr><td>Pencapaian Target Kinerja</td><td>40%</td><td><?= number_format((float)$kpi['skor_kinerja'], 1) ?></td><td><?= number_format((float)$kpi['skor_kinerja'] * 0.40, 2) ?></td></tr>
      <tr><td>Kerjasama Tim (Teamwork)</td><td>15%</td><td><?= number_format((float)$kpi['skor_teamwork'], 1) ?></td><td><?= number_format((float)$kpi['skor_teamwork'] * 0.15, 2) ?></td></tr>
      <tr><td>Inisiatif &amp; Solusi Kerja</td><td>15%</td><td><?= number_format((float)$kpi['skor_inisiatif'], 1) ?></td><td><?= number_format((float)$kpi['skor_inisiatif'] * 0.15, 2) ?></td></tr>
    </tbody>
  </table>
  <div class="grade-box">
    <div><strong>NILAI AKHIR EVALUASI</strong><div style="font-size:12px;color:#475569;margin-top:4px;">Catatan: <?= esc($kpi['catatan_evaluator'] ?: 'Kinerja sesuai standar perusahaan.') ?></div></div>
    <div style="text-align:right;"><strong style="font-size:22px;color:#1D4ED8;"><?= number_format((float)$kpi['nilai_akhir'], 2) ?> (Grade <?= esc($kpi['grade']) ?>)</strong></div>
  </div>
  <div class="sign">
    <div>Karyawan Yang Dinilai,<br><br><br><br><u><?= esc($kpi['nama']) ?></u></div>
    <div>HR &amp; GA Manager,<br><br><br><br><u><?= esc($hrdNama) ?></u></div>
  </div>
</div>
</body>
</html>
