<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();

// Karyawan target: jika HR bisa tentukan via GET user_id, jika karyawan otomatis dirinya sendiri
$targetUserId = ($user['role'] === 'hr' && isset($_GET['user_id'])) ? (int)$_GET['user_id'] : (int)$user['id'];
$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));

if ($bulan < 1 || $bulan > 12) $bulan = (int)date('n');
if ($tahun < 2020 || $tahun > 2030) $tahun = (int)date('Y');

// Ambil info pegawai
$stmtUser = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmtUser->execute([$targetUserId]);
$pegawai = $stmtUser->fetch();
if (!$pegawai) {
    die('Data pegawai tidak ditemukan.');
}

// Ambil data presensi bulan terpilih
$stmtPresensi = $pdo->prepare('SELECT * FROM presensi 
                               WHERE user_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
                               ORDER BY tanggal ASC');
$stmtPresensi->execute([$targetUserId, $bulan, $tahun]);
$presensiList = $stmtPresensi->fetchAll();

// Hitung total hadir, terlambat, dll
$totalHadir = 0;
$totalTerlambat = 0;
foreach ($presensiList as $p) {
    if ($p['status_absen'] === 'terlambat') $totalTerlambat++;
    elseif ($p['status_absen'] === 'hadir') $totalHadir++;
}

// Info perusahaan
$configs = $pdo->query('SELECT nama_kunci, nilai FROM pengaturan')->fetchAll(PDO::FETCH_KEY_PAIR);
$namaPT = $configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital';
$alamatPT = $configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jl. Jend. Sudirman Kav. 54-55, Jakarta';
$telpPT = $configs['telepon_perusahaan'] ?? '(021) 5299-8800';
$hrManager = $configs['nama_hrd_manager'] ?? 'Sri Wahyuni, S.Psi';
$nipHR = $configs['nip_hrd_manager'] ?? 'HR0001';

$namaBulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kartu Rekap Presensi - <?= esc($pegawai['nama']) ?> (<?= $namaBulanIndo[$bulan] ?> <?= $tahun ?>)</title>
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    padding: 24px;
    font-family: Arial, sans-serif;
    color: #0F172A;
    background: #F1F5F9;
    font-size: 12.5px;
    line-height: 1.5;
  }
  .doc-wrapper {
    max-width: 860px;
    margin: 0 auto;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    padding: 36px 42px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.06);
  }
  .no-print {
    max-width: 860px;
    margin: 0 auto 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .btn-print {
    background: #2563EB;
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }
  .btn-back {
    background: #fff;
    border: 1px solid #CBD5E1;
    color: #475569;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    text-decoration: none;
  }
  .letterhead {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2.5px solid #0F172A;
    padding-bottom: 14px;
    margin-bottom: 20px;
  }
  .letterhead h2 {
    margin: 0 0 4px 0;
    font-size: 18px;
    font-weight: 800;
    color: #0F172A;
  }
  .letterhead p {
    margin: 0;
    font-size: 11.5px;
    color: #64748B;
  }
  .doc-title {
    text-align: center;
    margin-bottom: 20px;
  }
  .doc-title h3 {
    margin: 0 0 4px 0;
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    text-decoration: underline;
  }
  .meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 12px 16px;
    margin-bottom: 20px;
  }
  .meta-item {
    font-size: 12.5px;
  }
  .meta-item strong {
    color: #1E293B;
  }
  table.presensi-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 24px;
    font-size: 12px;
  }
  table.presensi-table th {
    background: #0F172A;
    color: #fff;
    padding: 8px 10px;
    text-align: left;
    font-size: 11.5px;
    text-transform: uppercase;
  }
  table.presensi-table td {
    padding: 8px 10px;
    border-bottom: 1px solid #E2E8F0;
  }
  table.presensi-table tr:nth-child(even) td {
    background: #F8FAFC;
  }
  .stat-summary {
    display: flex;
    gap: 16px;
    margin-bottom: 24px;
  }
  .stat-box {
    flex: 1;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    padding: 10px;
    text-align: center;
  }
  .stat-box strong {
    display: block;
    font-size: 18px;
    color: #0F172A;
  }
  .stat-box span {
    font-size: 11px;
    color: #64748B;
    text-transform: uppercase;
    font-weight: 700;
  }
  .signatures {
    display: flex;
    justify-content: space-between;
    margin-top: 40px;
  }
  .sign-col {
    width: 35%;
    text-align: center;
  }
  .sign-space {
    height: 65px;
  }
  @media print {
    body { background: #fff; padding: 0; }
    .doc-wrapper { border: none; box-shadow: none; padding: 0; }
    .no-print { display: none; }
  }
</style>
</head>
<body>

<div class="no-print">
  <a href="javascript:history.back()" class="btn-back">&larr; Kembali</a>
  <button onclick="window.print()" class="btn-print">&#128424; Cetak Kartu Presensi (PDF)</button>
</div>

<div class="doc-wrapper">
  <!-- Kop Surat -->
  <div class="letterhead">
    <div>
      <h2><?= esc($namaPT) ?></h2>
      <p><?= esc($alamatPT) ?></p>
      <p>Telp: <?= esc($telpPT) ?> &bull; Email: hrd@nusantaraprima.co.id</p>
    </div>
    <div style="text-align:right;">
      <div style="font-weight:700;font-size:13px;color:#1E40AF;">KARTU PRESENSI KARYAWAN</div>
      <p style="font-size:11px;color:#64748B;">Periode: <?= $namaBulanIndo[$bulan] ?> <?= $tahun ?></p>
    </div>
  </div>

  <div class="doc-title">
    <h3>KARTU CATATAN KEHADIRAN BULANAN</h3>
  </div>

  <!-- Biodata Pegawai -->
  <div class="meta-grid">
    <div class="meta-item">Nama Pegawai: <strong><?= esc($pegawai['nama']) ?></strong></div>
    <div class="meta-item">NIP: <strong><?= esc($pegawai['nip']) ?></strong></div>
    <div class="meta-item">Jabatan: <strong><?= esc($pegawai['jabatan'] ?: 'Staff') ?></strong></div>
    <div class="meta-item">Divisi / Dept: <strong><?= esc($pegawai['departemen']) ?></strong></div>
  </div>

  <!-- Ringkasan Angka -->
  <div class="stat-summary">
    <div class="stat-box">
      <strong><?= count($presensiList) ?></strong>
      <span>Hari Hadir Tercatat</span>
    </div>
    <div class="stat-box">
      <strong style="color:#059669;"><?= $totalHadir ?></strong>
      <span>Tepat Waktu</span>
    </div>
    <div class="stat-box">
      <strong style="color:#D97706;"><?= $totalTerlambat ?></strong>
      <span>Terlambat</span>
    </div>
  </div>

  <!-- Tabel Riwayat Harian -->
  <table class="presensi-table">
    <thead>
      <tr>
        <th>Tanggal</th>
        <th>Mode</th>
        <th>Jam Masuk</th>
        <th>Jam Keluar</th>
        <th>Durasi Kerja</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($presensiList)): ?>
        <tr><td colspan="6" style="text-align:center;padding:20px;color:#94A3B8;">Tidak ada data presensi pada bulan ini.</td></tr>
      <?php else: foreach ($presensiList as $p): 
          $durasi = hitungDurasiKerja($p['jam_masuk'], $p['jam_keluar']);
      ?>
        <tr>
          <td><strong><?= esc(formatTanggalIndo($p['tanggal'])) ?></strong></td>
          <td><?= esc($p['tipe_kehadiran'] ?? 'WFO') ?></td>
          <td><?= esc(formatJam($p['jam_masuk'])) ?></td>
          <td><?= esc(formatJam($p['jam_keluar'])) ?></td>
          <td><?= esc($durasi) ?></td>
          <td>
            <strong><?= $p['status_absen'] === 'terlambat' ? 'Terlambat' : 'Tepat Waktu' ?></strong>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <!-- Tanda Tangan -->
  <div class="signatures">
    <div class="sign-col">
      <div>Karyawan Bersangkutan,</div>
      <div class="sign-space"></div>
      <div><strong><?= esc($pegawai['nama']) ?></strong></div>
      <div style="font-size:11px;color:#64748B;">NIP: <?= esc($pegawai['nip']) ?></div>
    </div>
    <div class="sign-col">
      <div>Mengetahui, HRD Manager</div>
      <div class="sign-space"></div>
      <div><strong><?= esc($hrManager) ?></strong></div>
      <div style="font-size:11px;color:#64748B;">NIP: <?= esc($nipHR) ?></div>
    </div>
  </div>
</div>

</body>
</html>
