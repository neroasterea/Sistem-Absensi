<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();

$lemburId = (int)($_GET['id'] ?? 0);
if ($lemburId <= 0) {
    die('ID dokumen SPKL tidak valid.');
}

$stmt = $pdo->prepare('SELECT l.*, u.nama, u.nip, u.jabatan, u.departemen, u.email,
                              hr.nama AS nama_penyetuju, hr.nip AS nip_penyetuju
                       FROM lembur l
                       JOIN users u ON u.id = l.user_id
                       LEFT JOIN users hr ON hr.id = l.diproses_oleh
                       WHERE l.id = ?');
$stmt->execute([$lemburId]);
$lembur = $stmt->fetch();

if (!$lembur) {
    die('Data SPKL tidak ditemukan.');
}

// Hanya pemilik atau HR yang boleh melihat
if ($user['role'] !== 'hr' && (int)$user['id'] !== (int)$lembur['user_id']) {
    die('Akses ditolak. Anda tidak berhak melihat dokumen ini.');
}

// Ambil info perusahaan dari tabel pengaturan
$configs = $pdo->query('SELECT nama_kunci, nilai FROM pengaturan')->fetchAll(PDO::FETCH_KEY_PAIR);
$namaPT = $configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital';
$alamatPT = $configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jl. Jend. Sudirman Kav. 54-55, Jakarta';
$telpPT = $configs['telepon_perusahaan'] ?? '(021) 5299-8800';
$hrManager = $configs['nama_hrd_manager'] ?? ($lembur['nama_penyetuju'] ?: 'Sri Wahyuni, S.Psi');
$nipHR = $configs['nip_hrd_manager'] ?? ($lembur['nip_penyetuju'] ?: 'HR0001');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Surat Perintah Kerja Lembur - <?= esc($lembur['kode_lembur']) ?></title>
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    padding: 24px;
    font-family: Arial, sans-serif;
    color: #0F172A;
    background: #F1F5F9;
    font-size: 13px;
    line-height: 1.5;
  }
  .doc-wrapper {
    max-width: 800px;
    margin: 0 auto;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    padding: 36px 42px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.06);
  }
  .no-print {
    max-width: 800px;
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
    margin-bottom: 24px;
  }
  .doc-title h3 {
    margin: 0 0 4px 0;
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    text-decoration: underline;
    letter-spacing: 0.05em;
  }
  .doc-title span {
    font-size: 12px;
    color: #475569;
    font-family: monospace;
  }
  .info-table {
    width: 100%;
    margin-bottom: 20px;
    border-collapse: collapse;
  }
  .info-table td {
    padding: 6px 4px;
    vertical-align: top;
  }
  .info-table td.label {
    width: 28%;
    font-weight: 600;
    color: #334155;
  }
  .desc-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 12px 14px;
    margin-bottom: 24px;
    min-height: 80px;
  }
  .signatures {
    display: flex;
    justify-content: space-between;
    margin-top: 48px;
  }
  .sign-col {
    width: 40%;
    text-align: center;
  }
  .sign-space {
    height: 70px;
  }
  .stamp-badge {
    display: inline-block;
    padding: 4px 12px;
    border: 1.5px solid #059669;
    color: #059669;
    font-weight: 700;
    border-radius: 4px;
    text-transform: uppercase;
    font-size: 11px;
    margin-top: 10px;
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
  <button onclick="window.print()" class="btn-print">&#128424; Cetak Dokumen SPKL (PDF)</button>
</div>

<div class="doc-wrapper">
  <!-- Kop Surat Resmi -->
  <div class="letterhead">
    <div>
      <h2><?= esc($namaPT) ?></h2>
      <p><?= esc($alamatPT) ?></p>
      <p>Telp: <?= esc($telpPT) ?> &bull; Email: hrd@nusantaraprima.co.id</p>
    </div>
    <div style="text-align:right;">
      <div style="font-weight:700;font-size:14px;color:#1E40AF;">DIVISI HRD &amp; OPERASIONAL</div>
      <p style="font-size:11px;color:#64748B;">Formulir HR-SPKL-<?= date('Y') ?></p>
    </div>
  </div>

  <div class="doc-title">
    <h3>SURAT PERINTAH KERJA LEMBUR (SPKL)</h3>
    <span>Nomor Registrasi: <?= esc($lembur['kode_lembur']) ?></span>
  </div>

  <p>Berdasarkan kebutuhan operasional dan penugasan divisi terkait, dengan ini memberikan instruksi serta persetujuan lembur kepada karyawan di bawah ini:</p>

  <table class="info-table">
    <tr>
      <td class="label">Nama Pegawai</td>
      <td>: <strong><?= esc($lembur['nama']) ?></strong></td>
    </tr>
    <tr>
      <td class="label">Nomor Induk Pegawai (NIP)</td>
      <td>: <?= esc($lembur['nip']) ?></td>
    </tr>
    <tr>
      <td class="label">Jabatan / Divisi</td>
      <td>: <?= esc($lembur['jabatan'] ?? 'Staff') ?> / <?= esc($lembur['departemen']) ?></td>
    </tr>
    <tr>
      <td class="label">Hari / Tanggal Lembur</td>
      <td>: <strong><?= esc(formatTanggalIndo($lembur['tanggal'], true)) ?></strong></td>
    </tr>
    <tr>
      <td class="label">Rentang Jam Pelaksanaan</td>
      <td>: <?= esc(substr($lembur['jam_mulai'], 0, 5)) ?> s/d <?= esc(substr($lembur['jam_selesai'], 0, 5)) ?> WIB</td>
    </tr>
    <tr>
      <td class="label">Durasi Terhitung</td>
      <td>: <strong><?= (float)$lembur['durasi_jam'] ?> Jam</strong></td>
    </tr>
    <tr>
      <td class="label">Status Verifikasi HRD</td>
      <td>: <span class="stamp-badge"><?= esc(strtoupper($lembur['status'])) ?></span></td>
    </tr>
  </table>

  <div style="font-weight:700;margin-bottom:6px;font-size:12.5px;">Rincian &amp; Target Pekerjaan Lembur:</div>
  <div class="desc-box">
    <?= nl2br(esc($lembur['uraian_pekerjaan'])) ?>
  </div>

  <?php if (!empty($lembur['catatan_hr'])): ?>
    <div style="font-size:12px;margin-bottom:20px;color:#475569;">
      <strong>Catatan Khusus HRD:</strong> <?= esc($lembur['catatan_hr']) ?>
    </div>
  <?php endif; ?>

  <p style="font-size:11.5px;color:#64748B;font-style:italic;">Catatan: Dokumen SPKL ini merupakan bukti sah untuk proses verifikasi rekap kehadiran dan perhitungan insentif/kompensasi lembur sesuai ketentuan ketenagakerjaan yang berlaku.</p>

  <!-- Kolom Tanda Tangan -->
  <div class="signatures">
    <div class="sign-col">
      <div>Pegawai yang Ditugaskan,</div>
      <div class="sign-space"></div>
      <div><strong><?= esc($lembur['nama']) ?></strong></div>
      <div style="font-size:11px;color:#64748B;">NIP: <?= esc($lembur['nip']) ?></div>
    </div>
    <div class="sign-col">
      <div>Disetujui oleh HRD &amp; Personalia,</div>
      <div class="sign-space"></div>
      <div><strong><?= esc($hrManager) ?></strong></div>
      <div style="font-size:11px;color:#64748B;">NIP: <?= esc($nipHR) ?></div>
    </div>
  </div>
</div>

</body>
</html>
