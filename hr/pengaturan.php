<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();

$errors = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

/* ==========================================================
   Simpan Perubahan Pengaturan
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pengaturanPost = [
        'nama_perusahaan'    => trim($_POST['nama_perusahaan'] ?? ''),
        'alamat_perusahaan'  => trim($_POST['alamat_perusahaan'] ?? ''),
        'telepon_perusahaan' => trim($_POST['telepon_perusahaan'] ?? ''),
        'email_perusahaan'   => trim($_POST['email_perusahaan'] ?? ''),
        'jam_masuk_kantor'           => trim($_POST['jam_masuk_kantor'] ?? '08:00:00'),
        'toleransi_menit'            => (int)($_POST['toleransi_menit'] ?? 15),
        'jam_pulang_kantor'          => trim($_POST['jam_pulang_kantor'] ?? '17:00:00'),
        'nama_hrd_manager'           => trim($_POST['nama_hrd_manager'] ?? ''),
        'nip_hrd_manager'            => trim($_POST['nip_hrd_manager'] ?? ''),
        'lat_kantor'                 => trim($_POST['lat_kantor'] ?? '-6.225588'),
        'lng_kantor'                 => trim($_POST['lng_kantor'] ?? '106.808517'),
        'radius_meter'               => (int)($_POST['radius_meter'] ?? 300),
        'wajib_lokasi'               => isset($_POST['wajib_lokasi']) ? '1' : '0',
        'wajib_kamera'               => isset($_POST['wajib_kamera']) ? '1' : '0',
        'rate_lembur_per_jam'        => (int)($_POST['rate_lembur_per_jam'] ?? 45000),
        'potongan_terlambat_per_menit' => (int)($_POST['potongan_terlambat_per_menit'] ?? 1500),
        'potongan_alpha_per_hari'    => (int)($_POST['potongan_alpha_per_hari'] ?? 250000),
    ];

    if (empty($pengaturanPost['nama_perusahaan'])) {
        $errors[] = 'Nama perusahaan tidak boleh kosong.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO pengaturan (nama_kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
        foreach ($pengaturanPost as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        catatAuditLog($pdo, 'Pengaturan', 'Update Konfigurasi', 'Memperbarui profil perusahaan, geofencing GPS, dan parameter payroll.');
        $_SESSION['flash_success'] = 'Konfigurasi perusahaan, geofencing GPS, dan rate payroll berhasil diperbarui.';
        header('Location: pengaturan.php');
        exit;
    }
}

// Ambil semua pengaturan
$stmt = $pdo->query('SELECT nama_kunci, nilai FROM pengaturan');
$configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Pengaturan Perusahaan & Kebijakan Jam Kerja';
$pageSubtitle = 'Konfigurasi profil resmi PT, jam masuk standar, batas toleransi keterlambatan, dan pejabat penandatangan';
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

<form method="post">
  <div class="form-card-layout">
    <!-- Bagian 1: Profil Perusahaan -->
    <div class="card-enterprise">
      <div class="card-enterprise__header">
        <h3 class="card-enterprise__title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 21h18"></path>
            <path d="M9 8h1"></path>
            <path d="M9 12h1"></path>
            <path d="M9 16h1"></path>
            <path d="M14 8h1"></path>
            <path d="M14 12h1"></path>
            <path d="M14 16h1"></path>
            <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"></path>
          </svg>
          Identitas &amp; Profil Resmi PT
        </h3>
        <span class="card__meta">Digunakan pada Kop Surat Laporan &amp; Surat Izin</span>
      </div>

      <div class="form-group">
        <label class="form-label">Nama Perusahaan / Perseroan Terbatas *</label>
        <input type="text" name="nama_perusahaan" class="form-control" value="<?= esc($configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Alamat Kantor Pusat / Operasional *</label>
        <textarea name="alamat_perusahaan" class="form-control" rows="2" required><?= esc($configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jl. Jend. Sudirman Kav. 54-55, Jakarta Selatan') ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nomor Telepon Kantor</label>
          <input type="text" name="telepon_perusahaan" class="form-control" value="<?= esc($configs['telepon_perusahaan'] ?? '(021) 5299-8800') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Alamat Email Resmi HRD</label>
          <input type="email" name="email_perusahaan" class="form-control" value="<?= esc($configs['email_perusahaan'] ?? 'hrd@nusantaraprima.co.id') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Lengkap HRD Manager</label>
          <input type="text" name="nama_hrd_manager" class="form-control" value="<?= esc($configs['nama_hrd_manager'] ?? 'Sri Wahyuni, S.Psi') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">NIP HRD Manager</label>
          <input type="text" name="nip_hrd_manager" class="form-control" value="<?= esc($configs['nip_hrd_manager'] ?? 'HR0001') ?>">
        </div>
      </div>
    </div>

    <!-- Bagian 2: Pengaturan Jam Kerja SOP -->
    <div>
      <div class="card-enterprise">
        <div class="card-enterprise__header">
          <h3 class="card-enterprise__title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            SOP Jam Kerja &amp; Toleransi
          </h3>
        </div>

        <div class="form-group">
          <label class="form-label">Jam Masuk Standar Kantor</label>
          <input type="time" name="jam_masuk_kantor" class="form-control" value="<?= esc(substr($configs['jam_masuk_kantor'] ?? '08:00:00', 0, 5)) ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label">Toleransi Keterlambatan (Menit)</label>
          <input type="number" name="toleransi_menit" class="form-control" min="0" max="60" value="<?= esc($configs['toleransi_menit'] ?? '15') ?>" required>
          <p class="form-hint">Presensi di atas jam masuk + toleransi ini akan tercatat status "Terlambat".</p>
        </div>

        <div class="form-group">
          <label class="form-label">Jam Pulang Standar Kantor</label>
          <input type="time" name="jam_pulang_kantor" class="form-control" value="<?= esc(substr($configs['jam_pulang_kantor'] ?? '17:00:00', 0, 5)) ?>" required>
        </div>

        <hr style="border:none;border-top:1px solid var(--color-border);margin:18px 0;">
        <h4 style="font-size:13.5px;margin:0 0 12px;color:var(--color-slate-900);">Geofencing GPS &amp; Keamanan Selfie</h4>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Latitude Kantor</label>
            <input type="text" name="lat_kantor" id="lat_kantor" class="form-control" value="<?= esc($configs['lat_kantor'] ?? '-6.225588') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Longitude Kantor</label>
            <input type="text" name="lng_kantor" id="lng_kantor" class="form-control" value="<?= esc($configs['lng_kantor'] ?? '106.808517') ?>">
          </div>
        </div>

        <div style="margin-bottom:12px;">
          <button type="button" class="btn btn--outline btn--sm" onclick="ambilLokasiSaya()">
            Gunakan Lokasi GPS Saya Saat Ini
          </button>
        </div>

        <div class="form-group">
          <label class="form-label">Radius Geofencing WFO (Meter)</label>
          <input type="number" name="radius_meter" class="form-control" min="50" max="10000" value="<?= esc($configs['radius_meter'] ?? '300') ?>">
        </div>

        <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
          <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;cursor:pointer;">
            <input type="checkbox" name="wajib_lokasi" value="1" <?= ($configs['wajib_lokasi'] ?? '1') === '1' ? 'checked' : '' ?>>
            Wajibkan Validasi GPS Geofencing untuk WFO
          </label>
          <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;cursor:pointer;">
            <input type="checkbox" name="wajib_kamera" value="1" <?= ($configs['wajib_kamera'] ?? '1') === '1' ? 'checked' : '' ?>>
            Aktifkan Verifikasi Kamera Selfie saat Presensi
          </label>
        </div>

        <hr style="border:none;border-top:1px solid var(--color-border);margin:18px 0;">
        <h4 style="font-size:13.5px;margin:0 0 12px;color:var(--color-slate-900);">Parameter Rate Payroll (Rp)</h4>

        <div class="form-group">
          <label class="form-label">Rate Upah Lembur per Jam (Rp)</label>
          <input type="number" name="rate_lembur_per_jam" class="form-control" min="0" step="1000" value="<?= esc($configs['rate_lembur_per_jam'] ?? '45000') ?>">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Potongan Telat / Menit</label>
            <input type="number" name="potongan_terlambat_per_menit" class="form-control" min="0" step="100" value="<?= esc($configs['potongan_terlambat_per_menit'] ?? '1500') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Potongan Alpha / Hari</label>
            <input type="number" name="potongan_alpha_per_hari" class="form-control" min="0" step="10000" value="<?= esc($configs['potongan_alpha_per_hari'] ?? '250000') ?>">
          </div>
        </div>

        <button type="submit" class="btn btn--primary" style="width:100%;margin-top:10px;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
            <polyline points="17 21 17 13 7 13 7 21"></polyline>
            <polyline points="7 3 7 8 15 8"></polyline>
          </svg>
          Simpan Konfigurasi Perusahaan
        </button>
      </div>

      <div class="info-box">
        <h4>Tata Kelola HRIS</h4>
        <p>Pengaturan ini berlaku otomatis untuk seluruh formulir surat tugas cuti, formulir lembur (SPKL), dan laporan cetak rekap kehadiran resmi.</p>
      </div>
    </div>
  </div>
</form>

<script>
function ambilLokasiSaya() {
  if (!navigator.geolocation) {
    alert('Browser tidak mendukung Geolocation.');
    return;
  }
  navigator.geolocation.getCurrentPosition(function(pos) {
    document.getElementById('lat_kantor').value = pos.coords.latitude.toFixed(6);
    document.getElementById('lng_kantor').value = pos.coords.longitude.toFixed(6);
  }, function() {
    alert('Gagal mengambil lokasi GPS. Pastikan izin lokasi diaktifkan.');
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
