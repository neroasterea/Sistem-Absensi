<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('karyawan');
$user = currentUser();

// Ambil info lengkap user termasuk gaji & rekening
$stmtU = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmtU->execute([$user['id']]);
$detailUser = $stmtU->fetch();

// Ambil daftar slip gaji milik karyawan ini
$stmtSlip = $pdo->prepare("SELECT * FROM payroll WHERE user_id = ? ORDER BY periode_tahun DESC, periode_bulan DESC");
$stmtSlip->execute([$user['id']]);
$slipList = $stmtSlip->fetchAll();

$pageTitle = 'Slip Gaji & Kompensasi Saya';
$pageSubtitle = 'Rincian penghasilan bulanan, tunjangan, lembur, dan unduh slip gaji resmi (Confidential)';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Ringkasan Rekening & Komponen Tetap -->
<div class="leave-quota-card">
  <div>
    <div class="leave-quota-title">Informasi Rekening Payroll &amp; Kompensasi Tetap</div>
    <div class="leave-quota-desc">
      Rekening Transfer: <strong><?= esc($detailUser['nama_bank'] ?? 'BCA') ?> — <?= esc($detailUser['nomor_rekening'] ?? '-') ?></strong> a.n. <?= esc($detailUser['nama']) ?>
    </div>
  </div>
  <div class="leave-quota-badges">
    <div class="leave-quota-pill">
      <strong style="font-size:16px !important;"><?= formatRupiah($detailUser['gaji_pokok'] ?? 0) ?></strong>
      <span>Gaji Pokok</span>
    </div>
    <div class="leave-quota-pill">
      <strong style="font-size:16px !important;color:var(--color-primary-600) !important;">
        <?= formatRupiah(($detailUser['tunjangan_tetap'] ?? 0) + ($detailUser['tunjangan_makan'] ?? 0) + ($detailUser['tunjangan_transport'] ?? 0)) ?>
      </strong>
      <span>Total Tunjangan</span>
    </div>
  </div>
</div>

<!-- Daftar Riwayat Slip Gaji -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Riwayat Slip Gaji Bulanan</h3>
      <span class="card__meta">Dokumen resmi perusahaan bersifat rahasia (Private &amp; Confidential)</span>
    </div>
  </div>

  <?php if (empty($slipList)): ?>
    <div style="text-align:center;padding:40px 20px;color:var(--color-slate-500);">
      <p>Belum ada slip gaji yang diterbitkan oleh Divisi HR untuk akun Anda.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-corp">
        <thead>
          <tr>
            <th>Periode</th>
            <th>Kode Slip</th>
            <th>Total Pendapatan</th>
            <th>Total Potongan</th>
            <th>Take Home Pay (Bersih)</th>
            <th>Status</th>
            <th>Dokumen</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($slipList as $s): ?>
            <tr>
              <td><strong><?= namaBulanIndo((int)$s['periode_bulan']) ?> <?= (int)$s['periode_tahun'] ?></strong></td>
              <td><span class="ticket-card__code"><?= esc($s['kode_slip']) ?></span></td>
              <td><?= formatRupiah($s['total_gaji_kotor']) ?></td>
              <td style="color:#DC2626;"><?= formatRupiah($s['total_potongan']) ?></td>
              <td><strong style="color:#059669;font-size:14px;"><?= formatRupiah($s['total_gaji_bersih']) ?></strong></td>
              <td><span class="<?= badgeStatusPayroll($s['status']) ?>"><?= esc(ucfirst($s['status'])) ?></span></td>
              <td>
                <a href="cetak-slip.php?id=<?= $s['id'] ?>" target="_blank" class="btn btn--primary btn--sm">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                  Cetak Slip PDF
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
