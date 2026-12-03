<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$cutiId = (int)($_GET['id'] ?? 0);

if ($cutiId <= 0) {
    die('ID tiket cuti tidak valid.');
}

// Ambil data cuti beserta info user
$stmt = $pdo->prepare("SELECT c.*, u.nama, u.nip, u.departemen, u.jabatan,
                              h.nama AS nama_hr
                       FROM cuti c
                       JOIN users u ON u.id = c.user_id
                       LEFT JOIN users h ON h.id = c.diproses_oleh
                       WHERE c.id = ?");
$stmt->execute([$cutiId]);
$c = $stmt->fetch();

if (!$c) {
    die('Tiket cuti tidak ditemukan.');
}

// Guard hak akses: Karyawan hanya bisa cetak milik sendiri, HR bisa cetak milik siapa saja
if ($user['role'] === 'karyawan' && $c['user_id'] != $user['id']) {
    die('Akses ditolak.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Surat Izin Cuti — <?= esc($c['kode_tiket']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    padding: 30px;
    font-family: 'Inter', -apple-system, sans-serif;
    color: #1E293B;
    background: #F8FAFC;
    font-size: 13.5px;
    line-height: 1.6;
  }
  .print-container {
    max-width: 720px;
    margin: 0 auto;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
    padding: 44px 50px;
  }
  .no-print-bar {
    max-width: 720px;
    margin: 0 auto 20px;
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

  /* Letterhead / Kop Surat */
  .letterhead {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 2px solid #0F2347;
    padding-bottom: 16px;
    margin-bottom: 24px;
  }
  .letterhead-brand {
    display: flex;
    align-items: center;
    gap: 12px;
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
  .letterhead-title h2 { margin: 0; font-size: 18px; color: #0F2347; }
  .letterhead-title p { margin: 2px 0 0; font-size: 11px; color: #64748B; }

  .doc-title {
    text-align: center;
    margin: 20px 0 28px;
  }
  .doc-title h1 {
    margin: 0;
    font-size: 17px;
    color: #0F2347;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }
  .doc-title span {
    font-size: 12px;
    color: #64748B;
  }

  .table-data {
    width: 100%;
    margin-bottom: 24px;
    border-collapse: collapse;
  }
  .table-data th, .table-data td {
    padding: 9px 12px;
    border: 1px solid #E2E8F0;
    font-size: 13px;
  }
  .table-data th {
    background: #F8FAFC;
    text-align: left;
    width: 200px;
    color: #475569;
  }

  .status-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
  }
  .status-disetujui { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
  .status-ditolak { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
  .status-pending { background: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; }

  .signatures {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-top: 48px;
    text-align: center;
  }
  .sign-box h4 { margin: 0 0 70px; font-weight: 500; font-size: 13px; color: #475569; }
  .sign-box strong { display: block; font-size: 13.5px; color: #0F2347; text-decoration: underline; }
  .sign-box span { font-size: 11.5px; color: #64748B; }

  @media print {
    body { background: #fff; padding: 0; }
    .no-print-bar { display: none !important; }
    .print-container { border: none; box-shadow: none; padding: 20px 0; }
  }
</style>
</head>
<body>

<div class="no-print-bar">
  <button onclick="window.close()" class="btn btn-back">&larr; Kembali</button>
  <button onclick="window.print()" class="btn btn-print">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    Cetak / Simpan PDF
  </button>
</div>

<div class="print-container">
  <!-- Kop Surat -->
  <div class="letterhead">
    <div class="letterhead-brand">
      <div class="brand-logo">SK</div>
      <div class="letterhead-title">
        <h2>SISTEM KEHADIRAN KARYAWAN</h2>
        <p>Divisi Sumber Daya Manusia (HRD) &bull; Dokumen Resmi Perusahaan</p>
      </div>
    </div>
    <div style="text-align:right;font-size:11.5px;color:#64748B;">
      Kode Tiket:<br>
      <strong style="font-size:13.5px;color:#0F2347;font-family:monospace;"><?= esc($c['kode_tiket']) ?></strong>
    </div>
  </div>

  <div class="doc-title">
    <h1>SURAT PERSETUJUAN IZIN / CUTI KERJA</h1>
    <span>Nomor Dokumen: <?= esc($c['kode_tiket']) ?>/HR/<?= date('Y', strtotime($c['diajukan_pada'])) ?></span>
  </div>

  <p>Diberikan persetujuan permohonan cuti / izin kerja kepada karyawan di bawah ini:</p>

  <table class="table-data">
    <tr>
      <th>Nama Karyawan</th>
      <td><strong><?= esc($c['nama']) ?></strong></td>
    </tr>
    <tr>
      <th>Nomor Induk Karyawan (NIP)</th>
      <td><?= esc($c['nip']) ?></td>
    </tr>
    <tr>
      <th>Departemen / Jabatan</th>
      <td><?= esc($c['departemen'] ?? '-') ?> / <?= esc($c['jabatan'] ?? 'Karyawan') ?></td>
    </tr>
    <tr>
      <th>Jenis Pengajuan</th>
      <td><strong><?= esc(labelJenisCuti($c['jenis_cuti'])) ?></strong></td>
    </tr>
    <tr>
      <th>Tanggal Pelaksanaan</th>
      <td>
        <?= esc(formatTanggalIndo($c['tanggal_mulai'])) ?> s/d <?= esc(formatTanggalIndo($c['tanggal_selesai'])) ?>
        <strong>(<?= selisihHari($c['tanggal_mulai'], $c['tanggal_selesai']) ?> Hari Kerja)</strong>
      </td>
    </tr>
    <tr>
      <th>Alasan Pengajuan</th>
      <td><?= nl2br(esc($c['alasan'])) ?></td>
    </tr>
    <tr>
      <th>Status Persetujuan</th>
      <td>
        <span class="status-badge status-<?= esc($c['status']) ?>"><?= strtoupper(esc($c['status'])) ?></span>
      </td>
    </tr>
    <tr>
      <th>Catatan / Tanggapan HR</th>
      <td><?= esc($c['catatan_hr'] ?? 'Disetujui sesuai dengan ketentuan perusahaan.') ?></td>
    </tr>
    <tr>
      <th>Diproses Oleh</th>
      <td><?= esc($c['nama_hr'] ?? 'Tim HR') ?> (<?= esc(formatTanggalIndo(substr($c['diproses_pada'] ?? $c['diajukan_pada'], 0, 10))) ?>)</td>
    </tr>
  </table>

  <p style="font-size:12.5px;color:#64748B;">
    Demikian surat keterangan cuti ini dibuat untuk dapat dipergunakan sebagaimana mestinya dan dicatat dalam data kehadiran resmi perusahaan.
  </p>

  <!-- Kolom Tanda Tangan -->
  <div class="signatures">
    <div class="sign-box">
      <h4>Karyawan Pemohon,</h4>
      <strong><?= esc($c['nama']) ?></strong>
      <span>NIP: <?= esc($c['nip']) ?></span>
    </div>
    <div class="sign-box">
      <h4>Menyetujui,<br>HR / Management</h4>
      <strong><?= esc($c['nama_hr'] ?? 'Sri Wahyuni') ?></strong>
      <span>HR Department</span>
    </div>
  </div>
</div>

</body>
</html>
