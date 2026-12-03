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
   Ambil Saldo & Kuota Cuti Karyawan (SOP Industri / Perusahaan)
   ========================================================== */
$saldoCuti = ambilSaldoCuti($pdo, $user['id']);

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

    // Validasi kuota jika cuti tahunan
    if ($jenisCuti === 'cuti_tahunan' && empty($errors)) {
        $durasiPengajuan = selisihHari($tanggalMulai, $tanggalSelesai);
        if ($durasiPengajuan > $saldoCuti['sisa']) {
            $errors[] = "Pengajuan {$durasiPengajuan} hari melebihi sisa kuota cuti tahunan Anda ({$saldoCuti['sisa']} hari tersisa).";
        }
    }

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

$pageTitle = 'Pengajuan Cuti / Izin';
$pageSubtitle = 'Ajukan tiket cuti/izin dan pantau status persetujuan oleh tim HRD';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
      <polyline points="22 4 12 14.01 9 11.01"></polyline>
    </svg>
    <span><?= esc($flashSuccess) ?></span>
  </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert--danger">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="8" x2="12" y2="12"></line>
      <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <div>
      <?php foreach ($errors as $e) echo '<div>' . esc($e) . '</div>'; ?>
    </div>
  </div>
<?php endif; ?>

<!-- Banner Ringkasan Kuota Cuti Tahunan -->
<div class="leave-quota-card">
  <div>
    <div class="leave-quota-title">Ringkasan Kuota Cuti Tahunan <?= $saldoCuti['tahun'] ?></div>
    <div class="leave-quota-desc">Hak cuti reguler tahunan karyawan sesuai regulasi ketenagakerjaan dan SOP perusahaan.</div>
  </div>
  <div class="leave-quota-badges">
    <div class="leave-quota-pill">
      <strong><?= $saldoCuti['kuota'] ?></strong>
      <span>Hak Kuota</span>
    </div>
    <div class="leave-quota-pill">
      <strong style="color:var(--color-warning-600);"><?= $saldoCuti['terpakai'] ?></strong>
      <span>Terpakai</span>
    </div>
    <div class="leave-quota-pill">
      <strong style="color:var(--color-success-600);"><?= $saldoCuti['sisa'] ?></strong>
      <span>Sisa Saldo</span>
    </div>
  </div>
</div>

<div class="form-card-layout">
  <!-- Formulir Pengajuan Cuti -->
  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        Formulir Pengajuan Cuti / Izin
      </h3>
    </div>

    <form method="post" enctype="multipart/form-data">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="jenis_cuti">Jenis Cuti / Izin *</label>
          <select class="form-control" id="jenis_cuti" name="jenis_cuti" required>
            <option value="">-- Pilih jenis cuti --</option>
            <option value="cuti_tahunan">Cuti Tahunan (Sisa: <?= $saldoCuti['sisa'] ?> Hari)</option>
            <option value="sakit">Sakit (Dengan / Tanpa Surat Dokter)</option>
            <option value="izin">Izin Pribadi / Keperluan Mendesak</option>
            <option value="cuti_melahirkan">Cuti Melahirkan / Bersalin</option>
            <option value="lainnya">Lainnya / Khusus</option>
          </select>
        </div>

        <!-- Custom Corporate File Button -->
        <div class="form-group">
          <label class="form-label" for="lampiran">Dokumen Lampiran (opsional)</label>
          <div class="custom-file-box">
            <input type="file" id="lampiran" name="lampiran" class="custom-file-input" accept=".jpg,.jpeg,.png,.pdf" onchange="updateFileName(this)">
            <label for="lampiran" class="custom-file-label">
              <span class="custom-file-btn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
                Pilih Dokumen
              </span>
              <span class="custom-file-name" id="file-chosen-text">Belum ada file dipilih</span>
            </label>
          </div>
          <p class="form-hint">Surat dokter / bukti izin format JPG, PNG, atau PDF (maks. 2MB).</p>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="tanggal_mulai">Tanggal Mulai Cuti *</label>
          <input class="form-control" type="date" id="tanggal_mulai" name="tanggal_mulai" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="tanggal_selesai">Tanggal Selesai Cuti *</label>
          <input class="form-control" type="date" id="tanggal_selesai" name="tanggal_selesai" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="alasan">Alasan &amp; Keterangan Pengajuan *</label>
        <textarea class="form-control" id="alasan" name="alasan" rows="3" placeholder="Tuliskan alasan permohonan cuti / izin secara lengkap..." required></textarea>
      </div>

      <button type="submit" class="btn btn--primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="22" y1="2" x2="11" y2="13"></line>
          <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
        </svg>
        Kirim Permohonan Cuti
      </button>
    </form>
  </div>

  <!-- Box Informasi SOP Perusahaan -->
  <div class="info-box">
    <h4>
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--color-primary-600);">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="16" x2="12" y2="12"></line>
        <line x1="12" y1="8" x2="12.01" y2="8"></line>
      </svg>
      Ketentuan &amp; SOP Perusahaan
    </h4>
    <p>1. Pengajuan <strong>Cuti Terencana</strong> wajib diajukan minimal <strong>H-1</strong> sebelum tanggal cuti.</p>
    <p>2. Untuk <strong>Izin Sakit</strong> lebih dari 1 hari, wajib melampirkan surat keterangan dokter resmi.</p>
    <p>3. Kode tiket unik otomatis dibuat dan dapat dipantau status verifikasinya oleh HRD.</p>
    <p>4. Setelah status <strong>Disetujui</strong>, Anda dapat mencetak <strong>Surat Izin Cuti Resmi</strong> untuk keperluan arsip/arsip atasan.</p>
  </div>
</div>

<!-- Riwayat Pengajuan Cuti Karyawan -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Riwayat Pengajuan Cuti Saya</h3>
      <p class="card-enterprise__subtitle">Total <?= count($riwayatCuti) ?> tiket cuti tercatat dalam arsip Anda</p>
    </div>
  </div>

  <?php if (empty($riwayatCuti)): ?>
    <div class="data-table__empty">Belum ada tiket pengajuan cuti yang diajukan.</div>
  <?php else: foreach ($riwayatCuti as $c): ?>
    <div class="cuti-item">
      <div class="cuti-item__top">
        <div>
          <span style="font-size:14px;font-weight:700;color:var(--color-slate-900);"><?= esc(labelJenisCuti($c['jenis_cuti'])) ?></span>
          <div style="margin-top:4px;">
            <span class="cuti-item__kode">
              No. Tiket: <strong><?= esc($c['kode_tiket']) ?></strong>
              <button type="button" data-copy-tiket="<?= esc($c['kode_tiket']) ?>" style="background:none;border:none;cursor:pointer;padding:0 2px;color:var(--color-primary-600);font-size:12px;" title="Salin kode tiket">&#128203;</button>
              &bull; Diajukan <?= esc(formatTanggalIndo(substr($c['diajukan_pada'], 0, 10))) ?>
            </span>
          </div>
        </div>
        <span class="<?= badgeStatusCuti($c['status']) ?>"><?= esc(strtoupper($c['status'])) ?></span>
      </div>

      <div class="cuti-item__tanggal">
        <svg width="14" height="14" style="color:var(--color-slate-500);flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <strong><?= esc(formatTanggalIndo($c['tanggal_mulai'])) ?></strong> &ndash; <strong><?= esc(formatTanggalIndo($c['tanggal_selesai'])) ?></strong>
        <span style="color:var(--color-slate-500);">&bull; Durasi: <?= selisihHari($c['tanggal_mulai'], $c['tanggal_selesai']) ?> hari kerja</span>
      </div>

      <div class="cuti-item__alasan">
        <div style="font-size:11px;font-weight:700;color:var(--color-slate-500);text-transform:uppercase;margin-bottom:3px;">Alasan Permohonan:</div>
        <?= nl2br(esc($c['alasan'])) ?>
      </div>

      <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;align-items:center;">
        <?php if ($c['lampiran']): ?>
          <a href="../uploads/cuti/<?= esc($c['lampiran']) ?>" target="_blank" class="btn btn--outline btn--sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
            </svg>
            Lihat Berkas Lampiran
          </a>
        <?php endif; ?>

        <?php if ($c['status'] === 'disetujui'): ?>
          <a href="cetak-cuti.php?id=<?= $c['id'] ?>" target="_blank" class="btn btn--outline btn--sm" style="color:var(--color-primary-600);border-color:var(--color-primary-600);">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="6 9 6 2 18 2 18 9"></polyline>
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
              <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Cetak Surat Izin Cuti Resmi
          </a>
        <?php endif; ?>
      </div>

      <?php if (!empty($c['catatan_hr'])): ?>
        <div style="margin-top:10px;padding:8px 12px;background:#F8FAFC;border-left:3px solid var(--color-primary-600);font-size:12px;color:var(--color-slate-700);border-radius:0 4px 4px 0;">
          <strong>Tanggapan / Catatan HR:</strong> <?= esc($c['catatan_hr']) ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</div>

<script>
function updateFileName(input) {
  var nameEl = document.getElementById('file-chosen-text');
  if (input.files && input.files.length > 0) {
    nameEl.textContent = input.files[0].name;
    nameEl.classList.add('has-file');
  } else {
    nameEl.textContent = 'Belum ada file dipilih';
    nameEl.classList.remove('has-file');
  }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
