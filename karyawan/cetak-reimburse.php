<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$configs = ambilSemuaPengaturan($pdo);
$id = (int)($_GET['id'] ?? 0);

if ($user['role'] === 'hr') {
    $stmt = $pdo->prepare("SELECT r.*, u.nip, u.nama, u.departemen, u.jabatan, u.nama_bank, u.nomor_rekening FROM reimbursement r JOIN users u ON r.user_id = u.id WHERE r.id = ? LIMIT 1");
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare("SELECT r.*, u.nip, u.nama, u.departemen, u.jabatan, u.nama_bank, u.nomor_rekening FROM reimbursement r JOIN users u ON r.user_id = u.id WHERE r.id = ? AND r.user_id = ? LIMIT 1");
    $stmt->execute([$id, $user['id']]);
}
$rmb = $stmt->fetch();
if (!$rmb) die('Voucher reimbursement tidak ditemukan.');

$namaPT = $configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital';
$alamatPT = $configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jakarta Selatan';
$hrdNama = $configs['nama_hrd_manager'] ?? 'Sri Wahyuni, S.Psi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Voucher Reimbursement — <?= esc($rmb['kode_klaim']) ?></title>
<style>
  body { font-family: Arial, sans-serif; background: #F1F5F9; padding: 24px; color: #0F172A; }
  .sheet { max-width: 720px; margin: 0 auto; background: #fff; padding: 32px 36px; border: 1px solid #CBD5E1; }
  .kop { border-bottom: 3px solid #0F172A; padding-bottom: 12px; margin-bottom: 20px; }
  .kop h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
  .kop p { margin: 3px 0 0; font-size: 12px; color: #475569; }
  h2 { text-align: center; font-size: 15px; text-decoration: underline; margin-bottom: 20px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 24px; }
  td { padding: 9px 12px; border: 1px solid #CBD5E1; }
  td.lbl { background: #F8FAFC; font-weight: 700; width: 35%; }
  .sign { display: flex; justify-content: space-between; margin-top: 32px; font-size: 12.5px; text-align: center; }
  .btn-print { background: #2563EB; color: #fff; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer; margin-bottom: 14px; }
  @media print { body { background: #fff; padding: 0; } .sheet { border: none; } .no-print { display: none; } }
</style>
</head>
<body>
<div class="no-print" style="max-width:720px;margin:0 auto;text-align:right;">
  <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
</div>
<div class="sheet">
  <div class="kop">
    <h1><?= esc($namaPT) ?></h1>
    <p><?= esc($alamatPT) ?></p>
  </div>
  <h2>BUKTI PENGELUARAN KAS / VOUCHER REIMBURSEMENT</h2>
  <table>
    <tr><td class="lbl">Nomor Voucher / Klaim</td><td><strong><?= esc($rmb['kode_klaim']) ?></strong></td></tr>
    <tr><td class="lbl">Nama Karyawan (NIP)</td><td><?= esc($rmb['nama']) ?> (<?= esc($rmb['nip']) ?>)</td></tr>
    <tr><td class="lbl">Departemen / Jabatan</td><td><?= esc($rmb['departemen']) ?> / <?= esc($rmb['jabatan']) ?></td></tr>
    <tr><td class="lbl">Tanggal Transaksi</td><td><?= formatTanggalIndo($rmb['tanggal_transaksi']) ?></td></tr>
    <tr><td class="lbl">Kategori Pengeluaran</td><td><?= esc(labelKategoriReimburse($rmb['kategori'])) ?></td></tr>
    <tr><td class="lbl">Rincian Keterangan</td><td><?= esc($rmb['keterangan']) ?></td></tr>
    <tr><td class="lbl">Jumlah Dicairkan</td><td><strong style="font-size:16px;color:#065F46;"><?= formatRupiah($rmb['nominal']) ?></strong></td></tr>
    <tr><td class="lbl">Rekening Tujuan</td><td><?= esc($rmb['nama_bank'] ?? 'BCA') ?> — <?= esc($rmb['nomor_rekening'] ?? '-') ?></td></tr>
    <tr><td class="lbl">Status Klaim</td><td><strong><?= esc(strtoupper($rmb['status'])) ?></strong></td></tr>
  </table>
  <div class="sign">
    <div>Pemohon,<br><br><br><br><u><?= esc($rmb['nama']) ?></u></div>
    <div>Disetujui Oleh (HR &amp; GA),<br><br><br><br><u><?= esc($hrdNama) ?></u></div>
  </div>
</div>
</body>
</html>
