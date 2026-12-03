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
   Proses pengajuan cuti baru
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenisCuti      = $_POST['jenis_cuti'] ?? '';
    $tanggalMulai   = $_POST['tanggal_mulai'] ?? '';
    $tanggalSelesai = $_POST['tanggal_selesai'] ?? '';
    $alasan         = trim($_POST['alasan'] ?? '');

    $jenisValid = ['cuti_tahunan', 'sakit', 'izin', 'cuti_melahirkan', 'lainnya'];
    if (!in_array($jenisCuti, $jenisValid, true)) $errors[] = 'Jenis cuti tidak valid.';
    if (empty($tanggalMulai) || empty($tanggalSelesai)) $errors[] = 'Tanggal mulai dan selesai wajib diisi.';
    if ($tanggalMulai && $tanggalSelesai && strtotime($tanggalSelesai) < strtotime($tanggalMulai)) {
        $errors[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    }
    if ($alasan === '') $errors[] = 'Alasan pengajuan wajib diisi.';

    // Upload lampiran (opsional)
    $namaLampiran = null;
    if (!empty($_FILES['lampiran']['name'])) {
        $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'pdf'];
        $ekstensi = strtolower(pathinfo($_FILES['lampiran']['name'], PATHINFO_EXTENSION));
        if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
            $errors[] = 'Lampiran harus berformat JPG, PNG, atau PDF.';
        } elseif ($_FILES['lampiran']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran lampiran maksimal 2MB.';
        } else {
            $namaLampiran = 'cuti_' . $user['id'] . '_' . time() . '.' . $ekstensi;
            $tujuanUpload = __DIR__ . '/../uploads/cuti/' . $namaLampiran;
            if (!move_uploaded_file($_FILES['lampiran']['tmp_name'], $tujuanUpload)) {
                $errors[] = 'Gagal mengunggah lampiran, silakan coba lagi.';
                $namaLampiran = null;
            }
        }
    }

    if (empty($errors)) {
        $kodeTiket = generateKodeTiket();
        $stmt = $pdo->prepare('INSERT INTO cuti (kode_tiket, user_id, jenis_cuti, tanggal_mulai, tanggal_selesai, alasan, lampiran, status)
                                VALUES (?,?,?,?,?,?,?,\'pending\')');
        $stmt->execute([$kodeTiket, $user['id'], $jenisCuti, $tanggalMulai, $tanggalSelesai, $alasan, $namaLampiran]);

        $_SESSION['flash_success'] = 'Pengajuan cuti berhasil dikirim dengan kode tiket ' . $kodeTiket . '.';
        header('Location: cuti.php');
        exit;
    }
}

/* ==========================================================
   Riwayat pengajuan cuti milik user
   ========================================================== */
$stmt = $pdo->prepare('SELECT * FROM cuti WHERE user_id = ? ORDER BY diajukan_pada DESC');
$stmt->execute([$user['id']]);
$riwayatCuti = $stmt->fetchAll();

$pageTitle = 'Pengajuan Cuti';
$pageSubtitle = 'Ajukan tiket cuti/izin dan pantau statusnya';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><?= esc($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
  <div class="alert alert--danger">
    <?php foreach ($errors as $e) echo esc($e) . '<br>'; ?>
  </div>
<?php endif; ?>

<div class="form-card-layout">
  <div class="card">
    <div class="card__header">
      <h3 class="card__title">Form Pengajuan Cuti Baru</h3>
    </div>
    <form method="post" enctype="multipart/form-data">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="jenis_cuti">Jenis Cuti</label>
          <select class="form-control" id="jenis_cuti" name="jenis_cuti" required>
            <option value="">-- Pilih jenis --</option>
            <option value="cuti_tahunan">Cuti Tahunan</option>
            <option value="sakit">Sakit</option>
            <option value="izin">Izin</option>
            <option value="cuti_melahirkan">Cuti Melahirkan</option>
            <option value="lainnya">Lainnya</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="lampiran">Lampiran (opsional)</label>
          <input class="form-control" type="file" id="lampiran" name="lampiran" accept=".jpg,.jpeg,.png,.pdf">
          <p class="form-hint">JPG, PNG, atau PDF, maksimal 2MB.</p>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="tanggal_mulai">Tanggal Mulai</label>
          <input class="form-control" type="date" id="tanggal_mulai" name="tanggal_mulai" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="tanggal_selesai">Tanggal Selesai</label>
          <input class="form-control" type="date" id="tanggal_selesai" name="tanggal_selesai" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="alasan">Alasan</label>
        <textarea class="form-control" id="alasan" name="alasan" placeholder="Jelaskan alasan pengajuan cuti Anda" required></textarea>
      </div>

      <button type="submit" class="btn btn--accent">Kirim Pengajuan</button>
    </form>
  </div>

  <div class="info-box">
    <h4>Ketentuan Pengajuan</h4>
    Ajukan cuti minimal H-1 sebelum tanggal mulai, kecuali untuk kondisi sakit mendadak.
    Setiap pengajuan akan mendapatkan kode tiket unik untuk memudahkan pelacakan status oleh HR.
    Status akan berubah menjadi <strong>Disetujui</strong> atau <strong>Ditolak</strong> setelah ditinjau oleh HR.
  </div>
</div>

<div class="card" style="margin-top:20px;">
  <div class="card__header">
    <h3 class="card__title">Riwayat Pengajuan Saya</h3>
  </div>

  <?php if (empty($riwayatCuti)): ?>
    <p class="text-muted">Belum ada pengajuan cuti.</p>
  <?php else: foreach ($riwayatCuti as $c): ?>
    <div class="cuti-item">
      <div class="cuti-item__top">
        <div>
          <div class="cuti-item__jenis"><?= esc(labelJenisCuti($c['jenis_cuti'])) ?></div>
          <div class="cuti-item__kode">Tiket: <?= esc($c['kode_tiket']) ?></div>
        </div>
        <span class="<?= badgeStatusCuti($c['status']) ?>"><?= esc(ucfirst($c['status'])) ?></span>
      </div>
      <div class="cuti-item__tanggal">
        <?= esc(formatTanggalIndo($c['tanggal_mulai'])) ?> &ndash; <?= esc(formatTanggalIndo($c['tanggal_selesai'])) ?>
        (<?= selisihHari($c['tanggal_mulai'], $c['tanggal_selesai']) ?> hari)
      </div>
      <div class="cuti-item__alasan"><?= nl2br(esc($c['alasan'])) ?></div>
      <?php if ($c['status'] !== 'pending' && $c['catatan_hr']): ?>
        <div class="cuti-item__catatan"><strong>Catatan HR:</strong> <?= esc($c['catatan_hr']) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
