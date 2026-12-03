<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (isLoggedIn()) {
    header('Location: ' . ($_SESSION['role'] === 'hr' ? 'hr/dashboard.php' : 'karyawan/dashboard.php'));
    exit;
}

$error = '';
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

$verStyle  = file_exists(__DIR__ . '/css/style.css') ? filemtime(__DIR__ . '/css/style.css') : time();
$verLogin  = file_exists(__DIR__ . '/css/login.css') ? filemtime(__DIR__ . '/css/login.css') : time();
$verScript = file_exists(__DIR__ . '/js/script.js') ? filemtime(__DIR__ . '/js/script.js') : time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal Masuk — HRIS &amp; Sistem Kehadiran PT</title>
<link rel="stylesheet" href="css/style.css?v=<?= $verStyle ?>">
<link rel="stylesheet" href="css/login.css?v=<?= $verLogin ?>">
</head>
<body>
<div id="login-page">

  <!-- Panel Kiri: Brand Identity & Ilustrasi Sistem Perusahaan -->
  <section id="login-brand">
    <div class="brand-header">
      <div class="brand-mark">HR</div>
      <div class="brand-name">
        HRIS Enterprise Portal
        <span>PT Nusantara Digital Prima</span>
      </div>
    </div>

    <div class="brand-hero">
      <h1>Sistem Manajemen Kehadiran &amp; Personalia Karyawan</h1>
      <p>Aplikasi terintegrasi untuk pencatatan absensi digital, manajemen izin cuti, permohonan lembur (SPKL), serta live monitoring operasional divisi perusahaan.</p>

      <!-- Ilustrasi Grafis Vektor Modern Terminal Presensi -->
      <div class="brand-illustration-wrapper">
        <svg class="brand-illustration" width="340" height="230" viewBox="0 0 400 270" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="200" cy="135" r="110" fill="url(#paint0_radial)" fill-opacity="0.25"/>
          
          <rect x="50" y="35" width="300" height="195" rx="18" fill="#0E1933" stroke="#2563EB" stroke-width="1.8" stroke-opacity="0.4"/>
          <rect x="50" y="35" width="300" height="42" rx="18" fill="#15264E" fill-opacity="0.8"/>
          
          <circle cx="75" cy="56" r="4.5" fill="#EF4444"/>
          <circle cx="92" cy="56" r="4.5" fill="#F59E0B"/>
          <circle cx="109" cy="56" r="4.5" fill="#10B981"/>
          <rect x="225" y="49" width="105" height="14" rx="7" fill="#2563EB" fill-opacity="0.3"/>
          <circle cx="233" cy="56" r="3" fill="#10B981"/>

          <!-- Jam Analog Terminal -->
          <circle cx="140" cy="138" r="40" fill="#091326" stroke="#3B82F6" stroke-width="2.5"/>
          <circle cx="140" cy="138" r="3" fill="#60A5FA"/>
          <line x1="140" y1="138" x2="140" y2="116" stroke="#60A5FA" stroke-width="2.5" stroke-linecap="round"/>
          <line x1="140" y1="138" x2="158" y2="138" stroke="#3B82F6" stroke-width="2.5" stroke-linecap="round"/>
          
          <!-- Presensi Card Component -->
          <rect x="205" y="98" width="125" height="38" rx="8" fill="#15264E" stroke="#3B82F6" stroke-width="1" stroke-opacity="0.4"/>
          <rect x="215" y="108" width="18" height="18" rx="4" fill="#10B981" fill-opacity="0.25"/>
          <path d="M220 117L223 120L228 114" stroke="#10B981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          <rect x="240" y="108" width="70" height="7" rx="3.5" fill="#FFFFFF" fill-opacity="0.85"/>
          <rect x="240" y="120" width="45" height="5" rx="2.5" fill="#94A3B8"/>

          <!-- Overtime SPKL Component -->
          <rect x="205" y="146" width="125" height="38" rx="8" fill="#15264E" stroke="#3B82F6" stroke-width="1" stroke-opacity="0.4"/>
          <rect x="215" y="156" width="18" height="18" rx="4" fill="#F59E0B" fill-opacity="0.25"/>
          <polygon points="224,159 220,166 223,166 222,171 228,164 225,164" fill="#F59E0B"/>
          <rect x="240" y="156" width="60" height="7" rx="3.5" fill="#FFFFFF" fill-opacity="0.85"/>
          <rect x="240" y="168" width="50" height="5" rx="2.5" fill="#94A3B8"/>

          <!-- Status Bar -->
          <rect x="105" y="200" width="190" height="34" rx="17" fill="#1D4ED8" stroke="#60A5FA" stroke-width="1"/>
          <circle cx="124" cy="217" r="4.5" fill="#10B981"/>
          <text x="138" y="221" fill="#FFFFFF" font-family="'Plus Jakarta Sans', sans-serif" font-size="11" font-weight="600">Enterprise HRIS Connected</text>

          <defs>
            <radialGradient id="paint0_radial" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(200 135) rotate(90) scale(110)">
              <stop stop-color="#2563EB"/>
              <stop offset="1" stop-color="#1D4ED8" stop-opacity="0"/>
            </radialGradient>
          </defs>
        </svg>
      </div>
    </div>

    <div class="brand-footer">
      <div class="login-clock">
        <span class="login-clock-dot"></span>
        <span data-live-clock>--:--:--</span>
      </div>
      <div class="login-date" data-live-date>-</div>
    </div>
  </section>

  <!-- Panel Kanan: Form Login Standar Korporat -->
  <section id="login-form-panel">
    <div class="login-box">
      <div class="login-box__header">
        <h2>Autentikasi Akun</h2>
        <p class="login-box__subtitle">Masuk menggunakan kredensial email kerja resmi perusahaan.</p>
      </div>

      <?php if ($error): ?>
        <div class="alert-corp alert-corp--danger">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= esc($error) ?></span>
        </div>
      <?php endif; ?>

      <form action="login-process.php" method="post" id="form-login">
        <div class="form-group-corp">
          <label class="form-label-corp" for="email">Alamat Email Perusahaan</label>
          <input class="form-control-corp" type="email" id="email" name="email" placeholder="nama@perusahaan.com" required autofocus>
        </div>

        <div class="form-group-corp">
          <label class="form-label-corp" for="password">Kata Sandi</label>
          <div class="password-field-wrapper">
            <input class="form-control-corp" type="password" id="password" name="password" placeholder="••••••••" required>
            <!-- 1 Icon Mata Tunggal Dynamic Toggle -->
            <button type="button" class="btn-toggle-password" id="toggle-password-btn" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
              <svg id="eye-icon-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-corp btn-corp--primary btn-corp--block" style="padding:11px 18px;margin-top:10px;">
          <span>Masuk ke Portal</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        </button>
      </form>

      <!-- Akses Cepat Demo Akun -->
      <div class="login-demo">
        <div class="login-demo__title">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
          </svg>
          Akses Cepat Pengujian (Demo)
        </div>
        <div class="login-demo__chips">
          <button type="button" class="demo-chip" data-fill-email="hr@perusahaan.com" data-fill-pass="password123">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Divisi HRD
          </button>
          <button type="button" class="demo-chip" data-fill-email="andi@perusahaan.com" data-fill-pass="password123">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/></svg>
            Karyawan
          </button>
        </div>
        <div class="login-demo__note">
          Kredensial semua akun: kata sandi <strong>password123</strong>
        </div>
      </div>

    </div>
  </section>

</div>
<script src="js/script.js?v=<?= $verScript ?>"></script>
</body>
</html>
