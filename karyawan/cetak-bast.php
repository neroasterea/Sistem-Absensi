<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$configs = ambilSemuaPengaturan($pdo);
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT a.*, u.nip, u.nama, u.jabatan, u.departemen FROM aset_perusahaan a JOIN users u ON a.user_id = u.id WHERE a.id = ? LIMIT 1");
$stmt->execute([$id]);
$aset = $stmt->fetch();
if (!$aset) die('Data BAST aset tidak ditemukan.');

$namaPT = $configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital';
$alamatPT = $configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jakarta Selatan';
$hrdNama = $configs['nama_hrd_manager'] ?? 'Sri Wahyuni, S.Psi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>BAST Aset — <?= esc($aset['kode_aset']) ?></title>
<style>
  body { font-family: Arial, sans-serif; background: #F1F5F9; padding: 24px; color: #0F172A; }
  .sheet { max-width: 720px; margin: 0 auto; background: #fff; padding: 34px 40px; border: 1px solid #CBD5E1; }
  .kop { border-bottom: 3px solid #0F172A; padding-bottom: 12px; margin-bottom: 20px; }
  .kop h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
  .kop p { margin: 3px 0 0; font-size: 12px; color: #475569; }
  h2 { text-align: center; font-size: 15px; text-decoration: underline; margin-bottom: 20px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; margin: 16px 0 22px; }
  td { padding: 8px 12px; border: 1px solid #CBD5E1; }
  td.lbl { background: #F8FAFC; font-weight: 700; width: 35%; }
  .sign { display: flex; justify-content: space-between; margin-top: 36px; font-size: 12.5px; text-align: center; }
  @media print { body { background: #fff; padding: 0; } .sheet { border: none; } .no-print { display: none; } }
</style>
</head>
<body>
<div class="no-print" style="max-width:720px;margin:0 auto 14px;text-align:right;">
  <button onclick="window.print()" style="background:#2563EB;color:#fff;border:none;padding:8px 16px;border-radius:5px;cursor:pointer;">Cetak / Simpan PDF</button>
</div>
<div class="sheet">
  <div class="kop">
    <h1><?= esc($namaPT) ?></h1>
    <p><?= esc($alamatPT) ?></p>
  </div>
  <h2>BERITA ACARA SERAH TERIMA ASET PERUSAHAAN (BAST)</h2>
  <p style="font-size:13px;line-height:1.6;">
    Pada hari ini, <strong><?= formatTanggalIndo($aset['tanggal_serah'] ?? date('Y-m-d'), true) ?></strong>, telah dilakukan serah terima fasilitas inventaris perusahaan dari Divisi HR &amp; GA kepada karyawan dengan rincian sebagai berikut:
  </p>
  <table>
    <tr><td class="lbl">Kode Aset</td><td><strong><?= esc($aset['kode_aset']) ?></strong></td></tr>
    <tr><td class="lbl">Nama / Tipe Perangkat</td><td><?= esc($aset['nama_aset']) ?> (<?= esc($aset['kategori']) ?>)</td></tr>
    <tr><td class="lbl">Nomor Seri (S/N)</td><td><?= esc($aset['nomor_seri'] ?: '-') ?></td></tr>
    <tr><td class="lbl">Kondisi Saat Serah Terima</td><td><?= esc($aset['kondisi']) ?></td></tr>
    <tr><td class="lbl">Kelengkapan / Catatan</td><td><?= esc($aset['catatan'] ?: '-') ?></td></tr>
    <tr><td class="lbl">Penerima Aset (Karyawan)</td><td><strong><?= esc($aset['nama']) ?></strong> (NIP: <?= esc($aset['nip']) ?>)</td></tr>
    <tr><td class="lbl">Jabatan / Departemen</td><td><?= esc($aset['jabatan']) ?> / <?= esc($aset['departemen']) ?></td></tr>
  </table>
  <p style="font-size:12.5px;color:#475569;line-height:1.6;">
    Penerima wajib menjaga keutuhan aset tersebut untuk keperluan operasional perusahaan dan mengembalikannya apabila masa kerja berakhir atau diminta oleh manajemen.
  </p>
  <div class="sign">
    <div>Pihak Penerima,<br><br><br><br><u><?= esc($aset['nama']) ?></u></div>
    <div>Pihak Penyerah (HR &amp; GA),<br><br><br><br><u><?= esc($hrdNama) ?></u></div>
  </div>
</div>
</body>
</html>
