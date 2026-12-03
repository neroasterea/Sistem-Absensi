<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$configs = ambilSemuaPengaturan($pdo);

$id = (int)($_GET['id'] ?? 0);
if ($user['role'] === 'hr') {
    $stmt = $pdo->prepare("SELECT p.*, u.nip, u.nama, u.jabatan, u.departemen, u.nama_bank, u.nomor_rekening
                           FROM payroll p JOIN users u ON p.user_id = u.id WHERE p.id = ? LIMIT 1");
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare("SELECT p.*, u.nip, u.nama, u.jabatan, u.departemen, u.nama_bank, u.nomor_rekening
                           FROM payroll p JOIN users u ON p.user_id = u.id WHERE p.id = ? AND p.user_id = ? LIMIT 1");
    $stmt->execute([$id, $user['id']]);
}
$slip = $stmt->fetch();
if (!$slip) {
    die('Dokumen Slip Gaji tidak ditemukan atau Anda tidak memiliki akses.');
}

$namaPT = $configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital';
$alamatPT = $configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jakarta Selatan';
$telpPT = $configs['telepon_perusahaan'] ?? '(021) 5299-8800';
$emailPT = $configs['email_perusahaan'] ?? 'hrd@nusantaraprima.co.id';
$hrdNama = $configs['nama_hrd_manager'] ?? 'Sri Wahyuni, S.Psi';
$hrdNip  = $configs['nip_hrd_manager'] ?? 'HR0001';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Slip Gaji Resmi — <?= esc($slip['kode_slip']) ?></title>
<style>
  * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
  body { background: #F1F5F9; margin: 0; padding: 24px; color: #0F172A; }
  .sheet {
    max-width: 820px; margin: 0 auto; background: #fff; padding: 36px 42px;
    border: 1px solid #CBD5E1; box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    position: relative; overflow: hidden;
  }
  .watermark {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg);
    font-size: 64px; font-weight: 900; color: rgba(15, 23, 42, 0.04);
    letter-spacing: 8px; pointer-events: none; white-space: nowrap;
  }
  .kop {
    display: flex; align-items: center; justify-content: space-between;
    border-bottom: 3px solid #0F172A; padding-bottom: 14px; margin-bottom: 20px;
  }
  .kop-left h1 { margin: 0; font-size: 20px; color: #0F172A; text-transform: uppercase; letter-spacing: 0.5px; }
  .kop-left p { margin: 3px 0 0; font-size: 11.5px; color: #475569; }
  .kop-right { text-align: right; }
  .badge-conf {
    display: inline-block; background: #0F172A; color: #fff; font-size: 10px;
    font-weight: 700; padding: 4px 10px; border-radius: 4px; letter-spacing: 1px;
  }
  .title-bar { text-align: center; margin-bottom: 20px; }
  .title-bar h2 { margin: 0; font-size: 16px; text-transform: uppercase; text-decoration: underline; }
  .title-bar p { margin: 4px 0 0; font-size: 12px; color: #475569; }
  .meta-grid {
    display: grid; grid-template-columns: 1fr 1fr; gap: 10px 24px;
    background: #F8FAFC; border: 1px solid #E2E8F0; padding: 14px 18px;
    border-radius: 6px; margin-bottom: 22px; font-size: 12.5px;
  }
  .meta-row { display: flex; justify-content: space-between; }
  .meta-row span { color: #64748B; }
  .pay-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px; }
  .pay-box { border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden; }
  .pay-box h4 {
    margin: 0; background: #0F172A; color: #fff; padding: 9px 14px;
    font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;
  }
  .pay-box.deduct h4 { background: #991B1B; }
  table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  td { padding: 8px 14px; border-bottom: 1px solid #F1F5F9; }
  td.val { text-align: right; font-weight: 600; font-family: Consolas, monospace; }
  tr.total td { background: #F8FAFC; font-weight: 800; border-top: 2px solid #CBD5E1; border-bottom: none; }
  .thp-box {
    background: #ECFDF5; border: 2px solid #10B981; border-radius: 8px;
    padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 24px;
  }
  .thp-box span { font-size: 13px; font-weight: 700; color: #065F46; text-transform: uppercase; }
  .thp-box strong { font-size: 22px; font-weight: 900; color: #065F46; font-family: Consolas, monospace; }
  .sign-row { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 28px; font-size: 12px; }
  .sign-box { text-align: center; width: 220px; }
  .sign-space { height: 55px; }
  .actions-bar { max-width: 820px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 10px; }
  .btn-print {
    background: #2563EB; color: #fff; border: none; padding: 9px 18px;
    border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 13px;
  }
  @media print {
    body { background: #fff; padding: 0; }
    .sheet { box-shadow: none; border: none; padding: 16px; }
    .actions-bar { display: none; }
  }
</style>
</head>
<body>
<div class="actions-bar">
  <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<div class="sheet">
  <div class="watermark">CONFIDENTIAL</div>

  <div class="kop">
    <div class="kop-left">
      <h1><?= esc($namaPT) ?></h1>
      <p><?= esc($alamatPT) ?></p>
      <p>Telp: <?= esc($telpPT) ?> | Email: <?= esc($emailPT) ?></p>
    </div>
    <div class="kop-right">
      <span class="badge-conf">PRIVATE &amp; CONFIDENTIAL</span>
      <p style="font-size:11px;color:#64748B;margin:6px 0 0;">No: <?= esc($slip['kode_slip']) ?></p>
    </div>
  </div>

  <div class="title-bar">
    <h2>SLIP GAJI KARYAWAN (PAYSLIP)</h2>
    <p>Periode Penggajian: <strong><?= namaBulanIndo((int)$slip['periode_bulan']) ?> <?= (int)$slip['periode_tahun'] ?></strong></p>
  </div>

  <div class="meta-grid">
    <div class="meta-row"><span>NIP Karyawan</span><strong><?= esc($slip['nip']) ?></strong></div>
    <div class="meta-row"><span>Departemen</span><strong><?= esc($slip['departemen']) ?></strong></div>
    <div class="meta-row"><span>Nama Lengkap</span><strong><?= esc($slip['nama']) ?></strong></div>
    <div class="meta-row"><span>Jabatan</span><strong><?= esc($slip['jabatan']) ?></strong></div>
    <div class="meta-row"><span>Rekening Bank</span><strong><?= esc($slip['nama_bank'] ?? 'BCA') ?> - <?= esc($slip['nomor_rekening'] ?? '-') ?></strong></div>
    <div class="meta-row"><span>Status Pembayaran</span><strong><?= esc(strtoupper($slip['status'])) ?></strong></div>
  </div>

  <div class="pay-grid">
    <div class="pay-box">
      <h4>Penerimaan (Earnings)</h4>
      <table>
        <tr><td>Gaji Pokok</td><td class="val"><?= formatRupiah($slip['gaji_pokok']) ?></td></tr>
        <tr><td>Tunjangan Tetap</td><td class="val"><?= formatRupiah($slip['tunjangan_tetap']) ?></td></tr>
        <tr><td>Tunjangan Makan</td><td class="val"><?= formatRupiah($slip['tunjangan_makan']) ?></td></tr>
        <tr><td>Tunjangan Transportasi</td><td class="val"><?= formatRupiah($slip['tunjangan_transport']) ?></td></tr>
        <tr><td>Upah Lembur (<?= number_format((float)$slip['total_jam_lembur'], 1) ?> jam)</td><td class="val"><?= formatRupiah($slip['upah_lembur']) ?></td></tr>
        <tr><td>Bonus / Insentif</td><td class="val"><?= formatRupiah($slip['bonus_tambahan']) ?></td></tr>
        <tr class="total"><td>Total Penerimaan</td><td class="val"><?= formatRupiah($slip['total_gaji_kotor']) ?></td></tr>
      </table>
    </div>

    <div class="pay-box deduct">
      <h4>Potongan (Deductions)</h4>
      <table>
        <tr><td>Potongan Terlambat (<?= (int)$slip['total_menit_terlambat'] ?> mnt)</td><td class="val"><?= formatRupiah($slip['potongan_terlambat']) ?></td></tr>
        <tr><td>Potongan Alpha (<?= (int)$slip['total_hari_alpha'] ?> hari)</td><td class="val"><?= formatRupiah($slip['potongan_alpha']) ?></td></tr>
        <tr><td>Iuran BPJS (JHT &amp; Kes 3%)</td><td class="val"><?= formatRupiah($slip['potongan_bpjs']) ?></td></tr>
        <tr><td>Potongan Lainnya / Kasbon</td><td class="val"><?= formatRupiah($slip['potongan_lainnya']) ?></td></tr>
        <tr><td>&nbsp;</td><td class="val">&nbsp;</td></tr>
        <tr><td>&nbsp;</td><td class="val">&nbsp;</td></tr>
        <tr class="total"><td>Total Potongan</td><td class="val"><?= formatRupiah($slip['total_potongan']) ?></td></tr>
      </table>
    </div>
  </div>

  <div class="thp-box">
    <div>
      <span>Gaji Bersih Diterima (Take Home Pay)</span>
      <?php if (!empty($slip['catatan'])): ?>
        <div style="font-size:11.5px;color:#047857;margin-top:3px;">Catatan: <?= esc($slip['catatan']) ?></div>
      <?php endif; ?>
    </div>
    <strong><?= formatRupiah($slip['total_gaji_bersih']) ?></strong>
  </div>

  <div class="sign-row">
    <div style="font-size:11px;color:#64748B;max-width:340px;">
      Slip gaji ini diterbitkan secara elektronik oleh sistem HRIS <?= esc($namaPT) ?> dan sah tanpa tanda tangan basah.
    </div>
    <div class="sign-box">
      <div>Jakarta, <?= formatTanggalIndo($slip['tanggal_bayar'] ?? date('Y-m-d')) ?></div>
      <div style="font-weight:700;margin-top:2px;">Human Resources &amp; GA</div>
      <div class="sign-space"></div>
      <div style="font-weight:700;text-decoration:underline;"><?= esc($hrdNama) ?></div>
      <div>NIP: <?= esc($hrdNip) ?></div>
    </div>
  </div>
</div>
</body>
</html>
