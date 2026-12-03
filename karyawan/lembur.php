<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('karyawan');
$user = currentUser();
$errors = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

/* ==========================================================
   Proses Pengajuan Surat Perintah Kerja Lembur (SPKL)
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal          = $_POST['tanggal'] ?? '';
    $jamMulai         = $_POST['jam_mulai'] ?? '';
    $jamSelesai       = $_POST['jam_selesai'] ?? '';
    $uraianPekerjaan  = trim($_POST['uraian_pekerjaan'] ?? '');

    if (empty($tanggal) || empty($jamMulai) || empty($jamSelesai)) {
        $errors[] = 'Tanggal dan rentang jam lembur wajib diisi lengkap.';
    }
    if ($jamMulai && $jamSelesai && strtotime($jamSelesai) <= strtotime($jamMulai)) {
        $errors[] = 'Jam selesai lembur harus lebih besar dari jam mulai lembur.';
    }
    if ($uraianPekerjaan === '') {
        $errors[] = 'Uraian pekerjaan lembur wajib diisi secara rinci untuk keperluan audit HR.';
    }

    if (empty($errors)) {
        // Hitung durasi jam lembur
        $t1 = strtotime($jamMulai);
        $t2 = strtotime($jamSelesai);
        $durasiJam = round(($t2 - $t1) / 3600, 2);

        $kodeLembur = generateKodeLembur();

        $stmt = $pdo->prepare('INSERT INTO lembur (kode_lembur, user_id, tanggal, jam_mulai, jam_selesai, durasi_jam, uraian_pekerjaan, status) 
                               VALUES (?,?,?,?,?,?,?,\'pending\')');
        $stmt->execute([$kodeLembur, $user['id'], $tanggal, $jamMulai, $jamSelesai, $durasiJam, $uraianPekerjaan]);

        $_SESSION['flash_success'] = "Pengajuan lembur (SPKL: {$kodeLembur}) berdurasi {$durasiJam} jam berhasil dikirim ke Divisi HRD.";
        header('Location: lembur.php');
        exit;
    }
}

/* ==========================================================
   Riwayat Pengajuan Lembur Karyawan
   ========================================================== */
$stmtRiwayat = $pdo->prepare('SELECT * FROM lembur WHERE user_id = ? ORDER BY diajukan_pada DESC');
$stmtRiwayat->execute([$user['id']]);
$riwayatLembur = $stmtRiwayat->fetchAll();

// Total jam lembur disetujui bulan ini
$stmtTotal = $pdo->prepare("SELECT SUM(durasi_jam) FROM lembur 
                            WHERE user_id = ? AND status = 'disetujui' 
                            AND MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())");
$stmtTotal->execute([$user['id']]);
$totalJamLemburBulanIni = (float)($stmtTotal->fetchColumn() ?: 0);

$pageTitle = 'Surat Perintah Kerja Lembur (SPKL)';
$pageSubtitle = 'Pengajuan & Verifikasi Lembur Karyawan Berdasarkan SOP Ketenagakerjaan';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert-corp alert-corp--success">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
      <polyline points="22 4 12 14.01 9 11.01"></polyline>
    </svg>
    <span><?= esc($flashSuccess) ?></span>
  </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert-corp alert-corp--danger">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="8" x2="12" y2="12"></line>
      <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <div>
      <?php foreach ($errors as $e) echo '<div>' . esc($e) . '</div>'; ?>
    </div>
  </div>
<?php endif; ?>

<!-- Banner Ringkasan Lembur Bulan Berjalan -->
<div class="leave-quota-banner">
  <div>
    <h4 style="font-size:14px;color:var(--color-slate-900);margin:0 0 4px;">Akumulasi Lembur Resmi Bulan Ini</h4>
    <p style="font-size:12px;color:var(--color-slate-500);margin:0;">Lembur yang telah disetujui HRD akan dimasukkan ke dalam rekonsiliasi payroll perusahaan.</p>
  </div>
  <div class="leave-quota-metrics">
    <div class="quota-box">
      <strong style="color:var(--color-primary-700);"><?= $totalJamLemburBulanIni ?></strong>
      <span>Jam Lembur</span>
    </div>
    <div class="quota-box">
      <strong style="color:var(--color-slate-800);"><?= count($riwayatLembur) ?></strong>
      <span>Total Tiket</span>
    </div>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
      </svg>
      Formulir Pengajuan Lembur (SPKL)
    </h3>
  </div>
  <div class="card-enterprise__body">
    <form method="post">
      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px;">
        <div class="form-group-corp">
          <label class="form-label-corp" for="tanggal">Tanggal Pelaksanaan Lembur</label>
          <input class="form-control-corp" type="date" id="tanggal" name="tanggal" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="form-group-corp">
          <label class="form-label-corp" for="jam_mulai">Jam Mulai Lembur</label>
          <input class="form-control-corp" type="time" id="jam_mulai" name="jam_mulai" value="17:30" required>
        </div>

        <div class="form-group-corp">
          <label class="form-label-corp" for="jam_selesai">Jam Selesai Lembur</label>
          <input class="form-control-corp" type="time" id="jam_selesai" name="jam_selesai" value="20:00" required>
        </div>
      </div>

      <div class="form-group-corp">
        <label class="form-label-corp" for="uraian_pekerjaan">Rincian Tugas &amp; Output Pekerjaan Lembur</label>
        <textarea class="form-control-corp" id="uraian_pekerjaan" name="uraian_pekerjaan" rows="3" placeholder="Sebutkan modul, perbaikan, atau target pekerjaan yang diselesaikan selama jam lembur..." required></textarea>
        <span style="font-size:11.5px;color:var(--color-slate-400);">Sesuai SOP, uraian tugas lembur harus jelas untuk verifikasi manajerial divisi.</span>
      </div>

      <button type="submit" class="btn-corp btn-corp--primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="22" y1="2" x2="11" y2="13"></line>
          <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
        </svg>
        Kirim Formulir SPKL
      </button>
    </form>
  </div>
</div>

<!-- Riwayat Pengajuan Lembur -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
      Riwayat Pengajuan Lembur Karyawan
    </h3>
    <span style="font-size:12px;color:var(--color-slate-500);">Total <?= count($riwayatLembur) ?> pengajuan tercatat</span>
  </div>

  <div class="card-enterprise__body">
    <?php if (empty($riwayatLembur)): ?>
      <p style="text-align:center;padding:24px;color:var(--color-slate-400);margin:0;">Belum ada riwayat pengajuan lembur yang diajukan.</p>
    <?php else: foreach ($riwayatLembur as $lem): ?>
      <div class="ticket-card">
        <div class="ticket-card__top">
          <div>
            <span class="ticket-card__code"><?= esc($lem['kode_lembur']) ?></span>
            <span style="font-size:12px;color:var(--color-slate-500);margin-left:8px;">
              Diajukan: <?= formatTanggalIndo(substr($lem['diajukan_pada'], 0, 10)) ?>
            </span>
          </div>
          <span class="<?= badgeStatusCuti($lem['status']) ?>"><?= strtoupper(esc($lem['status'])) ?></span>
        </div>

        <div class="ticket-card__date">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <strong><?= formatTanggalIndo($lem['tanggal'], true) ?></strong>
          &bull; Pukul <?= substr($lem['jam_mulai'], 0, 5) ?> - <?= substr($lem['jam_selesai'], 0, 5) ?> WIB
          <strong>(<?= (float)$lem['durasi_jam'] ?> Jam)</strong>
        </div>

        <div class="ticket-card__desc">
          <strong>Uraian Tugas:</strong> <?= nl2br(esc($lem['uraian_pekerjaan'])) ?>
        </div>

        <?php if ($lem['catatan_hr']): ?>
          <div class="ticket-card__note">
            <strong>Catatan HR:</strong> <?= esc($lem['catatan_hr']) ?>
          </div>
        <?php endif; ?>

        <?php if ($lem['status'] === 'disetujui'): ?>
          <div style="margin-top:10px;">
            <a href="cetak-lembur.php?id=<?= $lem['id'] ?>" target="_blank" class="btn btn--outline btn--sm" style="color:var(--color-primary-600);border-color:var(--color-primary-600);">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
              </svg>
              Cetak Dokumen SPKL Sah
            </a>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
