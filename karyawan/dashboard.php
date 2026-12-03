<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('karyawan');
$user = currentUser();
$hariIni = date('Y-m-d');
$configs = ambilSemuaPengaturan($pdo);
$shiftHariIni = ambilShiftKaryawanHariIni($pdo, $user['id'], $hariIni);

$jamMasukStd = $shiftHariIni['jam_masuk'] ?? ($configs['jam_masuk_kantor'] ?? JAM_MASUK_STANDAR);
if (strlen($jamMasukStd) === 5) $jamMasukStd .= ':00';
$toleransiMenit = (int)($shiftHariIni['toleransi_menit'] ?? ($configs['toleransi_menit'] ?? 15));
$jamMasukBatas = date('H:i:s', strtotime($jamMasukStd) + ($toleransiMenit * 60));

$latKantor = (float)($configs['lat_kantor'] ?? -6.225588);
$lngKantor = (float)($configs['lng_kantor'] ?? 106.808517);
$radiusMax = (int)($configs['radius_meter'] ?? 300);
$wajibLokasi = ($configs['wajib_lokasi'] ?? '1') === '1';
$wajibKamera = ($configs['wajib_kamera'] ?? '1') === '1';

/* ==========================================================
   Ambil Presensi Hari Ini
   ========================================================== */
function ambilPresensiHariIni(PDO $pdo, int $userId, string $tanggal): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM presensi WHERE user_id = ? AND tanggal = ? LIMIT 1');
    $stmt->execute([$userId, $tanggal]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function simpanFotoSelfie(?string $base64Data, int $userId, string $prefix): ?string
{
    if (empty($base64Data) || strpos($base64Data, 'data:image/') !== 0) {
        return null;
    }
    $parts = explode(',', $base64Data, 2);
    if (count($parts) !== 2) return null;
    $binary = base64_decode($parts[1]);
    if ($binary === false || strlen($binary) < 500) return null;

    $dir = __DIR__ . '/../uploads/presensi';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $filename = $prefix . '_' . $userId . '_' . date('Ymd_His') . '.jpg';
    if (file_put_contents($dir . '/' . $filename, $binary)) {
        return $filename;
    }
    return null;
}

/* ==========================================================
   Proses Aksi Presensi (POST)
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $tipe = $_POST['tipe_kehadiran'] ?? 'WFO';
    if (!in_array($tipe, ['WFO', 'WFH', 'Dinas'], true)) {
        $tipe = 'WFO';
    }
    $jamSekarang = date('H:i:s');
    $presensi = ambilPresensiHariIni($pdo, $user['id'], $hariIni);

    $latUser = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
    $lngUser = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;
    $jarakMeter = ($latUser !== null && $lngUser !== null) ? hitungJarakMeter($latKantor, $lngKantor, $latUser, $lngUser) : null;
    $fotoSelfie = $_POST['foto_selfie'] ?? null;

    if ($aksi === 'masuk' && !$presensi) {
        if ($wajibLokasi && $tipe === 'WFO') {
            if ($jarakMeter === null) {
                $_SESSION['flash_error'] = 'Presensi WFO gagal: Izin lokasi GPS belum aktif atau koordinat belum terbaca.';
                header('Location: dashboard.php');
                exit;
            }
            if ($jarakMeter > $radiusMax) {
                $_SESSION['flash_error'] = "Presensi WFO ditolak: Posisi Anda berjarak {$jarakMeter}m dari kantor (maksimal radius {$radiusMax}m). Gunakan mode WFH atau Dinas Luar jika bekerja di luar kantor.";
                header('Location: dashboard.php');
                exit;
            }
        }

        $fotoFile = simpanFotoSelfie($fotoSelfie, $user['id'], 'masuk');
        $status = tentukanStatusAbsen($jamSekarang, $jamMasukBatas);
        $lokasiNama = $jarakMeter !== null ? ($jarakMeter <= $radiusMax ? 'Area Kantor (Terverifikasi)' : "Luar Radius ({$jarakMeter}m)") : 'Tanpa GPS';

        $stmt = $pdo->prepare('INSERT INTO presensi (user_id, tanggal, jam_masuk, tipe_kehadiran, status_absen, status_kerja, latitude, longitude, lokasi_nama, jarak_kantor_meter, foto_masuk) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$user['id'], $hariIni, $jamSekarang, $tipe, $status, 'bekerja', $latUser, $lngUser, $lokasiNama, $jarakMeter, $fotoFile]);
        catatAuditLog($pdo, 'Presensi', 'Absen Masuk', "Absen masuk ({$tipe}) pukul " . substr($jamSekarang, 0, 5) . " WIB. Jarak: " . ($jarakMeter !== null ? "{$jarakMeter}m" : "-"));
        $_SESSION['flash_success'] = "Presensi Masuk ({$tipe}) berhasil dicatat pukul " . substr($jamSekarang, 0, 5) . " WIB.";
    }

    if ($aksi === 'mulai_istirahat' && $presensi && $presensi['status_kerja'] === 'bekerja') {
        $pdo->prepare('UPDATE presensi SET status_kerja = ? WHERE id = ?')->execute(['istirahat', $presensi['id']]);
        $pdo->prepare('INSERT INTO istirahat_log (presensi_id, jam_mulai) VALUES (?, ?)')->execute([$presensi['id'], $jamSekarang]);
        $_SESSION['flash_success'] = 'Waktu istirahat kerja dimulai pada pukul ' . substr($jamSekarang, 0, 5) . ' WIB.';
    }

    if ($aksi === 'selesai_istirahat' && $presensi && $presensi['status_kerja'] === 'istirahat') {
        $pdo->prepare('UPDATE presensi SET status_kerja = ? WHERE id = ?')->execute(['bekerja', $presensi['id']]);
        $stmt = $pdo->prepare('UPDATE istirahat_log SET jam_selesai = ? WHERE presensi_id = ? AND jam_selesai IS NULL ORDER BY id DESC LIMIT 1');
        $stmt->execute([$jamSekarang, $presensi['id']]);
        $_SESSION['flash_success'] = 'Sesi istirahat selesai, selamat kembali beraktivitas.';
    }

    if ($aksi === 'pulang' && $presensi && in_array($presensi['status_kerja'], ['bekerja', 'istirahat'], true)) {
        if ($presensi['status_kerja'] === 'istirahat') {
            $stmt = $pdo->prepare('UPDATE istirahat_log SET jam_selesai = ? WHERE presensi_id = ? AND jam_selesai IS NULL ORDER BY id DESC LIMIT 1');
            $stmt->execute([$jamSekarang, $presensi['id']]);
        }
        $fotoPulang = simpanFotoSelfie($fotoSelfie, $user['id'], 'pulang');
        $pdo->prepare('UPDATE presensi SET jam_keluar = ?, status_kerja = ?, foto_keluar = ? WHERE id = ?')->execute([$jamSekarang, 'pulang', $fotoPulang, $presensi['id']]);
        catatAuditLog($pdo, 'Presensi', 'Absen Pulang', "Absen pulang pukul " . substr($jamSekarang, 0, 5) . " WIB.");
        $_SESSION['flash_success'] = 'Presensi Pulang kerja berhasil dicatat pukul ' . substr($jamSekarang, 0, 5) . ' WIB.';
    }

    header('Location: dashboard.php');
    exit;
}

/* ==========================================================
   Data Tampilan
   ========================================================== */
$presensi = ambilPresensiHariIni($pdo, $user['id'], $hariIni);
$statusKerja = $presensi['status_kerja'] ?? 'belum_masuk';

// Ambil pengumuman perusahaan terbaru
$memoTerbaru = $pdo->query("SELECT * FROM pengumuman WHERE status_aktif = 1 ORDER BY dibuat_pada DESC LIMIT 1")->fetch();

// Statistik kehadiran bulan berjalan
$stmtBulan = $pdo->prepare("SELECT 
    COUNT(*) as total_kehadiran,
    SUM(CASE WHEN status_absen = 'hadir' THEN 1 ELSE 0 END) as hadir_tepat,
    SUM(CASE WHEN status_absen = 'terlambat' THEN 1 ELSE 0 END) as total_telat
    FROM presensi 
    WHERE user_id = ? AND MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())");
$stmtBulan->execute([$user['id']]);
$statBulan = $stmtBulan->fetch();

// Riwayat presensi 7 hari terakhir
$stmtRiwayat = $pdo->prepare('SELECT * FROM presensi WHERE user_id = ? ORDER BY tanggal DESC LIMIT 7');
$stmtRiwayat->execute([$user['id']]);
$riwayat = $stmtRiwayat->fetchAll();

// Saldo cuti
$saldoCuti = ambilSaldoCuti($pdo, $user['id']);

$flash = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$pageTitle = 'Terminal Presensi Karyawan';
$pageSubtitle = 'Portal Rekam Kehadiran Harian, Geofencing GPS & Verifikasi Selfie Terintegrasi';
require_once __DIR__ . '/../includes/header.php';

$jamSkrg = (int)date('H');
$salam = $jamSkrg < 11 ? 'Selamat Pagi' : ($jamSkrg < 15 ? 'Selamat Siang' : ($jamSkrg < 18 ? 'Selamat Sore' : 'Selamat Malam'));
$totBulan = (int)($statBulan['total_kehadiran'] ?? 0);
$tepatBulan = (int)($statBulan['hadir_tepat'] ?? 0);
$pctDisiplin = $totBulan > 0 ? round(($tepatBulan / $totBulan) * 100) : 100;
$pctCuti = $saldoCuti['kuota'] > 0 ? round(($saldoCuti['sisa'] / $saldoCuti['kuota']) * 100) : 0;
?>

<!-- Executive Greeting & Quick Action Hub Karyawan -->
<div class="card-enterprise" style="padding:16px 20px !important;margin-bottom:20px !important;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
  <div>
    <div style="font-size:15px;font-weight:800;color:var(--color-slate-900);"><?= $salam ?>, <?= esc($user['nama']) ?>!</div>
    <div style="font-size:12px;color:var(--color-slate-500);">Ketepatan waktu bulan ini: <strong><?= $pctDisiplin ?>%</strong> &bull; Sisa cuti: <strong><?= $saldoCuti['sisa'] ?> hari</strong></div>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
    <!-- Mini SVG Progress Ring Disiplin -->
    <div style="display:flex;align-items:center;gap:6px;padding:4px 10px;border-radius:99px;background:var(--color-slate-50);border:1px solid var(--color-border);">
      <svg width="24" height="24" viewBox="0 0 36 36">
        <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#E2E8F0" stroke-width="4"/>
        <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#10B981" stroke-width="4" stroke-dasharray="<?= $pctDisiplin ?>, 100"/>
      </svg>
      <span style="font-size:11.5px;font-weight:700;"><?= $pctDisiplin ?>% On-Time</span>
    </div>
    <a href="cuti.php" class="btn btn--outline btn--sm">Ajukan Cuti</a>
    <a href="lembur.php" class="btn btn--outline btn--sm">Ajukan SPKL</a>
    <a href="slip-gaji.php" class="btn btn--outline btn--sm">Slip Gaji</a>
    <a href="id-card.php" class="btn btn--primary btn--sm">E-ID Card</a>
  </div>
</div>

<?php if ($flash): ?>
  <div class="alert-corp alert-corp--success">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
      <polyline points="22 4 12 14.01 9 11.01"></polyline>
    </svg>
    <span><?= esc($flash) ?></span>
  </div>
<?php endif; ?>

<?php if ($flashError): ?>
  <div class="alert-corp alert-corp--danger">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="8" x2="12" y2="12"></line>
      <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <span><?= esc($flashError) ?></span>
  </div>
<?php endif; ?>

<!-- Memo Internal Perusahaan (Jika Ada) -->
<?php if ($memoTerbaru): ?>
  <div class="memo-widget">
    <div class="memo-widget__header">
      <h4 class="memo-widget__title"><?= esc($memoTerbaru['judul']) ?></h4>
      <span class="memo-widget__badge"><?= esc(ucfirst($memoTerbaru['kategori'])) ?></span>
    </div>
    <p class="memo-widget__body"><?= nl2br(esc($memoTerbaru['isi'])) ?></p>
  </div>
<?php endif; ?>

<!-- Terminal Card Utama Presensi -->
<div class="terminal-card">
  <div class="terminal-meta">
    <div class="terminal-clock" data-live-clock>--:--:--</div>
    <div class="terminal-date">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
        <line x1="16" y1="2" x2="16" y2="6"></line>
        <line x1="8" y1="2" x2="8" y2="6"></line>
        <line x1="3" y1="10" x2="21" y2="10"></line>
      </svg>
      <span data-live-date>-</span>
    </div>

    <div class="terminal-status-row">
      <?php $lbl = labelStatusKerja($statusKerja); ?>
      <span class="<?= $lbl['class'] ?>"><?= esc($lbl['label']) ?></span>
      <?php if ($shiftHariIni): ?>
        <span class="badge" style="background:<?= esc($shiftHariIni['warna_badge']) ?>;color:#fff;">
          <?= esc($shiftHariIni['nama_shift']) ?> (<?= substr($shiftHariIni['jam_masuk'],0,5) ?>-<?= substr($shiftHariIni['jam_pulang'],0,5) ?>)
        </span>
      <?php else: ?>
        <span class="badge" style="background:rgba(255,255,255,0.12);color:#E2E8F0;">
          Shift Regular (<?= substr($jamMasukStd,0,5) ?>)
        </span>
      <?php endif; ?>
      <?php if ($presensi && $presensi['status_absen'] === 'terlambat'): ?>
        <span class="badge badge--terlambat">Terlambat Masuk</span>
      <?php endif; ?>
      <?php if ($presensi): ?>
        <?= badgeTipeKehadiran($presensi['tipe_kehadiran']) ?>
      <?php endif; ?>
    </div>

    <div class="presence-stepper">
      <div class="stepper-step <?= $presensi && $presensi['jam_masuk'] ? 'is-done' : '' ?>">
        <span class="stepper-dot"></span>
        <span>Masuk <?= $presensi ? formatJamSimple($presensi['jam_masuk']) : '' ?></span>
      </div>
      <div class="stepper-line <?= $presensi && $presensi['jam_masuk'] ? 'is-done' : '' ?>"></div>

      <div class="stepper-step <?= $statusKerja === 'istirahat' || ($presensi && $presensi['jam_keluar']) ? 'is-done' : '' ?>">
        <span class="stepper-dot"></span>
        <span>Istirahat</span>
      </div>
      <div class="stepper-line <?= $presensi && $presensi['jam_keluar'] ? 'is-done' : '' ?>"></div>

      <div class="stepper-step <?= $presensi && $presensi['jam_keluar'] ? 'is-done' : '' ?>">
        <span class="stepper-dot"></span>
        <span>Pulang <?= $presensi ? formatJamSimple($presensi['jam_keluar']) : '' ?></span>
      </div>
    </div>
  </div>

  <div class="terminal-controls">
    <?php if ($statusKerja === 'belum_masuk'): ?>
      <form method="post" class="terminal-form-box" id="form-presensi-masuk">
        <input type="hidden" name="aksi" value="masuk">
        <input type="hidden" name="latitude" id="gps-lat">
        <input type="hidden" name="longitude" id="gps-lng">
        <input type="hidden" name="foto_selfie" id="foto-selfie-data">

        <div style="font-size:12px;font-weight:600;margin-bottom:8px;color:#94A3B8;">PILIH MODE KERJA:</div>
        <div class="terminal-mode-select">
          <label><input type="radio" name="tipe_kehadiran" value="WFO" checked> WFO (Kantor)</label>
          <label><input type="radio" name="tipe_kehadiran" value="WFH"> WFH (Remote)</label>
          <label><input type="radio" name="tipe_kehadiran" value="Dinas"> Dinas Luar</label>
        </div>

        <!-- GPS Geofencing Live Status -->
        <div id="gps-status-box" style="font-size:11.5px;padding:8px 10px;border-radius:6px;background:rgba(15,23,42,0.5);border:1px solid rgba(255,255,255,0.1);color:#CBD5E1;margin-bottom:10px;display:flex;align-items:center;gap:8px;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
          <span id="gps-status-text">Mendeteksi lokasi GPS...</span>
        </div>

        <?php if ($wajibKamera): ?>
          <!-- Webcam Selfie Capture -->
          <div id="camera-box" style="margin-bottom:10px;text-align:center;">
            <video id="webcam-preview" autoplay playsinline muted style="width:100%;max-height:140px;border-radius:6px;background:#0F172A;object-fit:cover;display:none;"></video>
            <canvas id="webcam-canvas" style="display:none;"></canvas>
            <div id="camera-status" style="font-size:11px;color:#94A3B8;margin-top:4px;">Mengaktifkan kamera verifikasi selfie...</div>
          </div>
        <?php endif; ?>

        <button type="submit" class="btn-corp btn-corp--accent btn-corp--block">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 2a10 10 0 0 0-7.07 17.07A10 10 0 1 0 12 2z"></path>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
          Presensi Masuk Sekarang
        </button>
      </form>
    <?php endif; ?>

    <?php if ($statusKerja === 'bekerja'): ?>
      <div class="terminal-actions-group">
        <form method="post" style="flex:1;">
          <input type="hidden" name="aksi" value="mulai_istirahat">
          <button type="submit" class="btn-corp btn-corp--secondary btn-corp--block" style="background:#1E293B;color:#FFFFFF;border-color:#475569;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M18 8h1a4 4 0 0 1 0 8h-1"></path>
              <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path>
              <line x1="6" y1="1" x2="6" y2="4"></line>
              <line x1="10" y1="1" x2="10" y2="4"></line>
              <line x1="14" y1="1" x2="14" y2="4"></line>
            </svg>
            Mulai Istirahat
          </button>
        </form>

        <form method="post" style="flex:1;" data-confirm="Apakah Anda sudah menyelesaikan jam kerja dan ingin presensi pulang?">
          <input type="hidden" name="aksi" value="pulang">
          <button type="submit" class="btn-corp btn-corp--primary btn-corp--block">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            Presensi Pulang
          </button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($statusKerja === 'istirahat'): ?>
      <form method="post">
        <input type="hidden" name="aksi" value="selesai_istirahat">
        <button type="submit" class="btn-corp btn-corp--success btn-corp--block" style="padding:12px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polygon points="5 3 19 12 5 21 5 3"></polygon>
          </svg>
          Selesai Istirahat (Kembali Bekerja)
        </button>
      </form>
    <?php endif; ?>

    <?php if ($statusKerja === 'pulang'): ?>
      <div style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);border-radius:var(--radius-sm);padding:14px;text-align:center;">
        <span style="color:#34D399;font-weight:700;display:flex;align-items:center;justify-content:center;gap:6px;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
          Presensi Selesai
        </span>
        <span style="font-size:11.5px;color:#94A3B8;display:block;margin-top:4px;">
          Durasi kerja hari ini: <strong><?= hitungDurasiKerja($presensi['jam_masuk'], $presensi['jam_keluar']) ?></strong>
        </span>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- KPI Ringkasan Presensi & Saldo Karyawan -->
<div class="grid-kpi">
  <div class="kpi-card kpi-card--primary">
    <div class="kpi-card__top">
      <span class="kpi-card__label">Hadir Bulan Ini</span>
      <div class="kpi-card__icon-box">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
      </div>
    </div>
    <div class="kpi-card__value"><?= (int)($statBulan['total_kehadiran'] ?? 0) ?> <span style="font-size:14px;font-weight:500;color:var(--color-slate-500);">Hari</span></div>
    <div class="kpi-card__hint">Periode <?= formatTanggalIndo(date('Y-m-01')) ?></div>
  </div>

  <div class="kpi-card kpi-card--warning">
    <div class="kpi-card__top">
      <span class="kpi-card__label">Terlambat Masuk</span>
      <div class="kpi-card__icon-box">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
      </div>
    </div>
    <div class="kpi-card__value"><?= (int)($statBulan['total_telat'] ?? 0) ?> <span style="font-size:14px;font-weight:500;color:var(--color-slate-500);">Kali</span></div>
    <div class="kpi-card__hint">Standar masuk: 08:00 WIB</div>
  </div>

  <div class="kpi-card kpi-card--success">
    <div class="kpi-card__top">
      <span class="kpi-card__label">Sisa Saldo Cuti</span>
      <div class="kpi-card__icon-box">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
      </div>
    </div>
    <div class="kpi-card__value"><?= $saldoCuti['sisa'] ?> <span style="font-size:14px;font-weight:500;color:var(--color-slate-500);">Hari</span></div>
    <div class="kpi-card__hint">Dari total hak <?= $saldoCuti['kuota'] ?> hari/tahun</div>
  </div>
</div>

<!-- Riwayat Kehadiran 7 Hari Terakhir -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        Log Presensi 7 Hari Terakhir
      </h3>
      <p class="card-enterprise__subtitle">Data kehadiran resmi yang diverifikasi oleh sistem HRIS</p>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Tanggal Kerja</th>
          <th>Mode</th>
          <th>Jam Masuk</th>
          <th>Jam Keluar</th>
          <th>Lokasi / Jarak</th>
          <th>Durasi Jam Kerja</th>
          <th>Status Presensi</th>
          <th>Status Kerja</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($riwayat)): ?>
          <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--color-slate-400);">Belum ada catatan presensi dalam 7 hari terakhir.</td></tr>
        <?php else: foreach ($riwayat as $r): 
            $lbl = labelStatusKerja($r['status_kerja']);
            $durasi = hitungDurasiKerja($r['jam_masuk'], $r['jam_keluar']);
        ?>
          <tr>
            <td><strong><?= esc(formatTanggalIndo($r['tanggal'])) ?></strong></td>
            <td><?= badgeTipeKehadiran($r['tipe_kehadiran'] ?? 'WFO') ?></td>
            <td><?= esc(formatJam($r['jam_masuk'])) ?></td>
            <td><?= esc(formatJam($r['jam_keluar'])) ?></td>
            <td style="font-size:12px;">
              <?php if ($r['jarak_kantor_meter'] !== null): ?>
                <span><?= (int)$r['jarak_kantor_meter'] ?>m</span>
                <?php if (!empty($r['latitude']) && !empty($r['longitude'])): ?>
                  <a href="https://maps.google.com/?q=<?= esc($r['latitude']) ?>,<?= esc($r['longitude']) ?>" target="_blank" style="color:var(--color-primary-600);margin-left:4px;">Peta</a>
                <?php endif; ?>
              <?php else: ?>
                <span style="color:var(--color-slate-400);">-</span>
              <?php endif; ?>
            </td>
            <td><strong style="color:var(--color-slate-800);"><?= esc($durasi) ?></strong></td>
            <td><span class="<?= badgeStatusAbsen($r['status_absen']) ?>"><?= ucfirst(esc($r['status_absen'])) ?></span></td>
            <td><span class="<?= $lbl['class'] ?>"><?= esc($lbl['label']) ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($statusKerja === 'belum_masuk'): ?>
<script>
(function() {
  const latKantor = <?= json_encode($latKantor) ?>;
  const lngKantor = <?= json_encode($lngKantor) ?>;
  const radiusMax = <?= json_encode($radiusMax) ?>;
  const wajibKamera = <?= json_encode($wajibKamera) ?>;

  const gpsText = document.getElementById('gps-status-text');
  const gpsBox  = document.getElementById('gps-status-box');
  const latInp  = document.getElementById('gps-lat');
  const lngInp  = document.getElementById('gps-lng');

  function hitungJarak(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
  }

  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(function(pos) {
      const lat = pos.coords.latitude;
      const lng = pos.coords.longitude;
      if (latInp) latInp.value = lat;
      if (lngInp) lngInp.value = lng;
      const jarak = hitungJarak(latKantor, lngKantor, lat, lng);
      if (jarak <= radiusMax) {
        gpsText.innerHTML = '<strong style="color:#34D399;">Dalam Radius Kantor (' + jarak + 'm)</strong>';
        gpsBox.style.borderColor = 'rgba(16,185,129,0.5)';
      } else {
        gpsText.innerHTML = '<strong style="color:#FBBF24;">Di Luar Radius Kantor (' + jarak + 'm / Maks ' + radiusMax + 'm)</strong>';
        gpsBox.style.borderColor = 'rgba(245,158,11,0.5)';
      }
    }, function() {
      if (gpsText) gpsText.textContent = 'GPS tidak aktif / izin ditolak. Aktifkan lokasi untuk WFO.';
    }, { enableHighAccuracy: true, timeout: 10000 });
  } else if (gpsText) {
    gpsText.textContent = 'Browser tidak mendukung GPS.';
  }

  // Webcam Selfie
  if (wajibKamera && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
    const video = document.getElementById('webcam-preview');
    const canvas = document.getElementById('webcam-canvas');
    const camStatus = document.getElementById('camera-status');
    const selfieInp = document.getElementById('foto-selfie-data');
    const formMasuk = document.getElementById('form-presensi-masuk');

    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 320, height: 240 } })
      .then(function(stream) {
        if (video) {
          video.srcObject = stream;
          video.style.display = 'block';
        }
        if (camStatus) camStatus.textContent = 'Kamera aktif — foto selfie diambil otomatis saat absen.';
      })
      .catch(function() {
        if (camStatus) camStatus.textContent = 'Kamera tidak tersedia / izin ditolak (absen tetap dapat diproses).';
      });

    if (formMasuk) {
      formMasuk.addEventListener('submit', function() {
        if (video && video.readyState >= 2 && canvas && selfieInp) {
          canvas.width = 320;
          canvas.height = 240;
          const ctx = canvas.getContext('2d');
          ctx.drawImage(video, 0, 0, 320, 240);
          selfieInp.value = canvas.toDataURL('image/jpeg', 0.75);
        }
      });
    }
  }
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
