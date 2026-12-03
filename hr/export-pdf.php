<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$hrUser = currentUser();

$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$userId = $_GET['user_id'] ?? '';

$sql = "SELECT p.*, u.nama, u.nip, u.departemen, u.jabatan
        FROM presensi p JOIN users u ON u.id = p.user_id
        WHERE p.tanggal BETWEEN ? AND ?";
$params = [$dari, $sampai];

$filterNamaKaryawan = 'Semua Karyawan';
if ($userId !== '') {
    $sql .= ' AND p.user_id = ?';
    $params[] = $userId;

    $stmtUser = $pdo->prepare('SELECT nama FROM users WHERE id = ?');
    $stmtUser->execute([$userId]);
    $filterNamaKaryawan = $stmtUser->fetchColumn() ?: 'Karyawan';
}
$sql .= ' ORDER BY p.tanggal ASC, u.nama ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$log = $stmt->fetchAll();

// Statistik
$totalHadir = 0;
$totalTerlambat = 0;
foreach ($log as $l) {
    if ($l['status_absen'] === 'terlambat') $totalTerlambat++;
    else $totalHadir++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Rekap Presensi (<?= esc($dari) ?> s/d <?= esc($sampai) ?>)</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    padding: 24px;
    font-family: 'Inter', -apple-system, sans-serif;
    color: #0F172A;
    background: #F1F5F9;
    font-size: 12.5px;
    line-height: 1.5;
  }
  .report-wrapper {
    max-width: 960px;
    margin: 0 auto;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 10px;
    padding: 36px 42px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
  }
  .no-print {
    max-width: 960px;
    margin: 0 auto 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid transparent;
  }
  .btn-print { background: #1E4ED8; color: #fff; }
  .btn-back { background: #fff; border-color: #CBD5E1; color: #475569; }

  /* Kop Surat Resmi Perusahaan */
  .letterhead {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 2.5px solid #0F2347;
    padding-bottom: 16px;
    margin-bottom: 20px;
  }
  .letterhead-brand {
    display: flex;
    align-items: center;
    gap: 14px;
  }
  .brand-logo {
    width: 44px;
    height: 44px;
    background: #1E4ED8;
    color: #fff;
    font-weight: 800;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
  }
  .letterhead-text h2 { margin: 0; font-size: 17px; color: #0F2347; text-transform: uppercase; letter-spacing: 0.03em; }
  .letterhead-text p { margin: 2px 0 0; font-size: 11px; color: #64748B; }

  .doc-header {
    text-align: center;
    margin: 18px 0 24px;
  }
  .doc-header h1 {
    margin: 0 0 4px;
    font-size: 16px;
    color: #0F2347;
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }
  .doc-header span {
    font-size: 12px;
    color: #64748B;
  }

  /* Ringkasan Parameter Laporan */
  .meta-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 14px 18px;
    margin-bottom: 22px;
  }
  .meta-item {
    font-size: 11.5px;
  }
  .meta-item span {
    display: block;
    color: #64748B;
    text-transform: uppercase;
    font-weight: 600;
    font-size: 10px;
    margin-bottom: 2px;
  }
  .meta-item strong {
    color: #0F2347;
    font-size: 12.5px;
  }

  /* Tabel Rekap */
  .report-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 28px;
  }
  .report-table th, .report-table td {
    padding: 8px 10px;
    border: 1px solid #CBD5E1;
    font-size: 11.5px;
  }
  .report-table th {
    background: #0F2347;
    color: #FFFFFF;
    text-align: left;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
  }
  .report-table tr:nth-child(even) {
    background: #F8FAFC;
  }

  .badge-cell {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
  }
  .badge-hadir { background: #ECFDF5; color: #065F46; }
  .badge-terlambat { background: #FEF2F2; color: #991B1B; }

  /* Kolom Pengesahan / Tanda Tangan */
  .signatures {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-top: 36px;
    text-align: center;
    page-break-inside: avoid;
  }
  .sign-box h4 { margin: 0 0 65px; font-weight: 500; font-size: 12px; color: #475569; }
  .sign-box strong { display: block; font-size: 13px; color: #0F2347; text-decoration: underline; }
  .sign-box span { font-size: 11px; color: #64748B; }

  @media print {
    body { background: #fff; padding: 0; }
    .no-print { display: none !important; }
    .report-wrapper { border: none; box-shadow: none; padding: 0; }
    .report-table th { background: #E2E8F0 !important; color: #0F2347 !important; }
  }
</style>
</head>
<body>

<div class="no-print">
  <button onclick="window.close()" class="btn btn-back">&larr; Tutup / Kembali</button>
  <button onclick="window.print()" class="btn btn-print">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    Cetak / Simpan sebagai PDF
  </button>
</div>

<div class="report-wrapper">
  <!-- Kop Surat -->
  <div class="letterhead">
    <div class="letterhead-brand">
      <div class="brand-logo">SK</div>
      <div class="letterhead-text">
        <h2>Sistem Kehadiran Karyawan &amp; Perusahaan</h2>
        <p>Divisi Sumber Daya Manusia (HRD) &bull; Laporan Resmi Presensi</p>
      </div>
    </div>
    <div style="text-align:right;font-size:11px;color:#64748B;">
      Dicetak: <strong><?= date('d-m-Y H:i') ?> WIB</strong><br>
      Oleh: <?= esc($hrUser['nama']) ?>
    </div>
  </div>

  <div class="doc-header">
    <h1>Laporan Rekapitulasi Presensi Karyawan</h1>
    <span>Periode: <?= esc(formatTanggalIndo($dari)) ?> s/d <?= esc(formatTanggalIndo($sampai)) ?></span>
  </div>

  <!-- Ringkasan Parameter & Total -->
  <div class="meta-grid">
    <div class="meta-item">
      <span>Filter Karyawan</span>
      <strong><?= esc($filterNamaKaryawan) ?></strong>
    </div>
    <div class="meta-item">
      <span>Total Record</span>
      <strong><?= count($log) ?> Data</strong>
    </div>
    <div class="meta-item">
      <span>Hadir Tepat Waktu</span>
      <strong style="color:#059669;"><?= $totalHadir ?> Record</strong>
    </div>
    <div class="meta-item">
      <span>Terlambat Masuk</span>
      <strong style="color:#DC2626;"><?= $totalTerlambat ?> Record</strong>
    </div>
  </div>

  <!-- Tabel Data Presensi -->
  <table class="report-table">
    <thead>
      <tr>
        <th style="width:30px;text-align:center;">No</th>
        <th>Tanggal</th>
        <th>NIP</th>
        <th>Nama Karyawan</th>
        <th>Departemen</th>
        <th>Masuk</th>
        <th>Keluar</th>
        <th>Durasi Kerja</th>
        <th>Status Absen</th>
        <th>Keterangan</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($log)): ?>
        <tr>
          <td colspan="10" style="text-align:center;padding:24px;color:#64748B;">Tidak ada data presensi pada periode ini.</td>
        </tr>
      <?php else: 
        $no = 1;
        foreach ($log as $l): 
          $durasi = hitungDurasiKerja($l['jam_masuk'], $l['jam_keluar']);
          $ketTelat = hitungKeterlambatanTeks($l['jam_masuk']);
          $isTelat = $l['status_absen'] === 'terlambat';
      ?>
        <tr>
          <td style="text-align:center;"><?= $no++ ?></td>
          <td><?= esc(formatTanggalIndo($l['tanggal'])) ?></td>
          <td><?= esc($l['nip']) ?></td>
          <td><strong><?= esc($l['nama']) ?></strong></td>
          <td><?= esc($l['departemen']) ?></td>
          <td><?= esc(formatJam($l['jam_masuk'])) ?></td>
          <td><?= esc(formatJam($l['jam_keluar'])) ?></td>
          <td><?= esc($durasi) ?></td>
          <td>
            <span class="badge-cell <?= $isTelat ? 'badge-terlambat' : 'badge-hadir' ?>">
              <?= ucfirst(esc($l['status_absen'])) ?>
            </span>
          </td>
          <td style="color:<?= $isTelat ? '#DC2626' : '#059669' ?>;font-weight:500;">
            <?= esc($ketTelat) ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <!-- Tanda Tangan SOP Korporat -->
  <div class="signatures">
    <div class="sign-box">
      <h4>Dibuat Oleh,<br>Staff HRD / Personalia</h4>
      <strong><?= esc($hrUser['nama']) ?></strong>
      <span>HR Administrator</span>
    </div>
    <div class="sign-box">
      <h4>Mengetahui / Menyetujui,<br>HR Manager / Pimpinan</h4>
      <strong>Sri Wahyuni, S.Psi.</strong>
      <span>Head of Human Resources</span>
    </div>
  </div>
</div>

</body>
</html>
