<?php
/**
 * includes/header.php
 * Enterprise Shell Navigasi untuk Portal Karyawan & Divisi HR
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$base = baseUrlAuth();
$user = currentUser();
$halamanAktif = basename($_SERVER['PHP_SELF']);
$inisial = strtoupper(substr($user['nama'], 0, 1));

// Ambil badge pending untuk HR
$pendingCutiCount = 0;
$pendingLemburCount = 0;
$pendingReimburseCount = 0;
if ($user['role'] === 'hr') {
    global $pdo;
    if (isset($pdo)) {
        $pendingCutiCount = (int)$pdo->query("SELECT COUNT(*) FROM cuti WHERE status = 'pending'")->fetchColumn();
        $pendingLemburCount = (int)$pdo->query("SELECT COUNT(*) FROM lembur WHERE status = 'pending'")->fetchColumn();
        try {
            $pendingReimburseCount = (int)$pdo->query("SELECT COUNT(*) FROM reimbursement WHERE status = 'pending'")->fetchColumn();
        } catch (Throwable $e) {
            $pendingReimburseCount = 0;
        }
    }
}

// Ambil notifikasi internal user
$notifList = [];
$unreadNotif = 0;
if (isset($pdo) && !empty($user['id'])) {
    try {
        $stmtN = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY dibuat_pada DESC LIMIT 8");
        $stmtN->execute([$user['id']]);
        $notifList = $stmtN->fetchAll();
        foreach ($notifList as $n) {
            if ((int)$n['is_read'] === 0) $unreadNotif++;
        }
    } catch (Throwable $e) {
        $notifList = [];
    }
}

$verStyle = file_exists(__DIR__ . '/../css/style.css') ? filemtime(__DIR__ . '/../css/style.css') : time();
$verDash  = file_exists(__DIR__ . '/../css/dashboard.css') ? filemtime(__DIR__ . '/../css/dashboard.css') : time();
$verResp  = file_exists(__DIR__ . '/../css/responsive.css') ? filemtime(__DIR__ . '/../css/responsive.css') : time();
$verTheme = file_exists(__DIR__ . '/../css/theme-enhancements.css') ? filemtime(__DIR__ . '/../css/theme-enhancements.css') : time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($pageTitle) ? esc($pageTitle) . ' — HRIS Enterprise' : 'HRIS Enterprise Portal — PT Nusantara Digital Prima' ?></title>
<link rel="stylesheet" href="<?= $base ?>css/style.css?v=<?= $verStyle ?>">
<link rel="stylesheet" href="<?= $base ?>css/dashboard.css?v=<?= $verDash ?>">
<link rel="stylesheet" href="<?= $base ?>css/responsive.css?v=<?= $verResp ?>">
<link rel="stylesheet" href="<?= $base ?>css/theme-enhancements.css?v=<?= $verTheme ?>">
</head>
<body>
<script>
if (localStorage.getItem('hris_theme') === 'dark') {
  document.body.classList.add('dark-mode');
}
</script>
<div id="app-shell">

  <!-- Sidebar Korporat Enterprise -->
  <aside class="sidebar">
    <div class="sidebar__header">
      <div class="sidebar__logo-icon">PT</div>
      <div class="sidebar__company-info">
        <h3>Nusantara Prima</h3>
        <span>Enterprise HRIS</span>
      </div>
    </div>

    <nav class="sidebar__nav">
      <?php if ($user['role'] === 'hr'): ?>
        <!-- Menu Divisi HR / Perusahaan -->
        <div class="sidebar__section-title">Operasional Presensi</div>
        <a href="<?= $base ?>hr/dashboard.php" class="sidebar__item <?= $halamanAktif === 'dashboard.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
              <line x1="8" y1="21" x2="16" y2="21"></line>
              <line x1="12" y1="17" x2="12" y2="21"></line>
            </svg>
          </span>
          Live Monitoring
        </a>
        <a href="<?= $base ?>hr/rekap.php" class="sidebar__item <?= $halamanAktif === 'rekap.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="20" x2="18" y2="10"></line>
              <line x1="12" y1="20" x2="12" y2="4"></line>
              <line x1="6" y1="20" x2="6" y2="14"></line>
            </svg>
          </span>
          Rekap &amp; Laporan
        </a>
        <a href="<?= $base ?>hr/shift.php" class="sidebar__item <?= $halamanAktif === 'shift.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </span>
          Jadwal &amp; Shift Kerja
        </a>

        <div class="sidebar__section-title">Approval Karyawan</div>
        <a href="<?= $base ?>hr/cuti.php" class="sidebar__item <?= $halamanAktif === 'cuti.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
              <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
              <path d="m9 14 2 2 4-4"></path>
            </svg>
          </span>
          Tiket Cuti / Izin
          <?php if ($pendingCutiCount > 0): ?>
            <span class="sidebar__badge" style="background:#EF4444;"><?= $pendingCutiCount ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= $base ?>hr/lembur.php" class="sidebar__item <?= $halamanAktif === 'lembur.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
            </svg>
          </span>
          Approval Lembur (SPKL)
          <?php if ($pendingLemburCount > 0): ?>
            <span class="sidebar__badge" style="background:#F59E0B;color:#0F172A;"><?= $pendingLemburCount ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= $base ?>hr/reimbursement.php" class="sidebar__item <?= $halamanAktif === 'reimbursement.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="5" width="20" height="14" rx="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
          </span>
          Klaim &amp; Reimbursement
          <?php if ($pendingReimburseCount > 0): ?>
            <span class="sidebar__badge" style="background:#3B82F6;"><?= $pendingReimburseCount ?></span>
          <?php endif; ?>
        </a>

        <div class="sidebar__section-title">Kompensasi &amp; Keamanan</div>
        <a href="<?= $base ?>hr/payroll.php" class="sidebar__item <?= $halamanAktif === 'payroll.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="1" x2="12" y2="23"></line>
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
          </span>
          Penggajian (Payroll)
        </a>
        <a href="<?= $base ?>hr/audit-log.php" class="sidebar__item <?= $halamanAktif === 'audit-log.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
          </span>
          Audit Trail &amp; Log
        </a>

        <div class="sidebar__section-title">Manajemen Perusahaan</div>
        <a href="<?= $base ?>hr/karyawan.php" class="sidebar__item <?= $halamanAktif === 'karyawan.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
          </span>
          Data Karyawan
        </a>
        <a href="<?= $base ?>hr/kpi.php" class="sidebar__item <?= $halamanAktif === 'kpi.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
            </svg>
          </span>
          Penilaian KPI
        </a>
        <a href="<?= $base ?>hr/aset.php" class="sidebar__item <?= $halamanAktif === 'aset.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
              <line x1="8" y1="21" x2="16" y2="21"></line>
              <line x1="12" y1="17" x2="12" y2="21"></line>
            </svg>
          </span>
          Aset &amp; Inventaris
        </a>
        <a href="<?= $base ?>hr/rekrutmen.php" class="sidebar__item <?= $halamanAktif === 'rekrutmen.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="8.5" cy="7" r="4"></circle>
              <line x1="20" y1="8" x2="20" y2="14"></line>
              <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
          </span>
          Rekrutmen (ATS)
        </a>
        <a href="<?= $base ?>hr/training.php" class="sidebar__item <?= $halamanAktif === 'training.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
              <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
            </svg>
          </span>
          Training &amp; Sertifikasi
        </a>
        <a href="<?= $base ?>hr/dokumen.php" class="sidebar__item <?= $halamanAktif === 'dokumen.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
            </svg>
          </span>
          Dokumen &amp; Kontrak
        </a>
        <a href="<?= $base ?>direktori.php" class="sidebar__item <?= $halamanAktif === 'direktori.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
          </span>
          Direktori &amp; Org Chart
        </a>
        <a href="<?= $base ?>kalender.php" class="sidebar__item <?= $halamanAktif === 'kalender.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
          </span>
          Kalender Perusahaan
        </a>
        <a href="<?= $base ?>hr/pengumuman.php" class="sidebar__item <?= $halamanAktif === 'pengumuman.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
          </span>
          Memo &amp; Kebijakan
        </a>
        <a href="<?= $base ?>hr/pengaturan.php" class="sidebar__item <?= $halamanAktif === 'pengaturan.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </span>
          Pengaturan Perusahaan
        </a>
        <a href="<?= $base ?>profil.php" class="sidebar__item <?= $halamanAktif === 'profil.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
          </span>
          Profil &amp; Akun
        </a>

      <?php else: ?>
        <!-- Menu Karyawan -->
        <div class="sidebar__section-title">Layanan Mandiri Karyawan</div>
        <a href="<?= $base ?>karyawan/dashboard.php" class="sidebar__item <?= $halamanAktif === 'dashboard.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </span>
          Terminal Presensi
        </a>
        <a href="<?= $base ?>karyawan/cuti.php" class="sidebar__item <?= $halamanAktif === 'cuti.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
          </span>
          Permohonan Cuti
        </a>
        <a href="<?= $base ?>karyawan/lembur.php" class="sidebar__item <?= $halamanAktif === 'lembur.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
            </svg>
          </span>
          Pengajuan Lembur (SPKL)
        </a>
        <a href="<?= $base ?>karyawan/reimbursement.php" class="sidebar__item <?= $halamanAktif === 'reimbursement.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="5" width="20" height="14" rx="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
          </span>
          Klaim &amp; Reimbursement
        </a>
        <a href="<?= $base ?>karyawan/slip-gaji.php" class="sidebar__item <?= $halamanAktif === 'slip-gaji.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="1" x2="12" y2="23"></line>
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
          </span>
          Slip Gaji Saya
        </a>
        <a href="<?= $base ?>karyawan/id-card.php" class="sidebar__item <?= $halamanAktif === 'id-card.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="16" rx="2"></rect>
              <circle cx="9" cy="10" r="2"></circle>
              <path d="M15 8h2"></path>
              <path d="M15 12h2"></path>
              <path d="M7 16h10"></path>
            </svg>
          </span>
          E-ID Card Digital
        </a>
        <a href="<?= $base ?>karyawan/training.php" class="sidebar__item <?= $halamanAktif === 'training.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
              <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
            </svg>
          </span>
          Training &amp; Onboarding
        </a>
        <a href="<?= $base ?>direktori.php" class="sidebar__item <?= $halamanAktif === 'direktori.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
          </span>
          Direktori &amp; Org Chart
        </a>
        <a href="<?= $base ?>kalender.php" class="sidebar__item <?= $halamanAktif === 'kalender.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
          </span>
          Kalender Perusahaan
        </a>
        <a href="<?= $base ?>profil.php" class="sidebar__item <?= $halamanAktif === 'profil.php' ? 'is-active' : '' ?>">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
          </span>
          Profil &amp; Keamanan
        </a>
        <a href="<?= $base ?>karyawan/cetak-presensi.php" target="_blank" class="sidebar__item">
          <span class="sidebar__item-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
            </svg>
          </span>
          Cetak Kartu Absensi
        </a>
      <?php endif; ?>
    </nav>

    <!-- Sidebar User Footer -->
    <div class="sidebar__footer">
      <div class="sidebar__user-profile">
        <div class="sidebar__user-avatar"><?= esc($inisial) ?></div>
        <div class="sidebar__user-meta">
          <h4><?= esc($user['nama']) ?></h4>
          <span><?= $user['role'] === 'hr' ? 'Divisi HR &amp; GA' : 'NIP: ' . esc($user['nip']) ?></span>
        </div>
      </div>
      <form action="<?= $base ?>logout.php" method="post" data-confirm="Apakah Anda yakin ingin keluar dari sistem?">
        <button type="submit" class="sidebar__btn-logout">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          Keluar Sistem
        </button>
      </form>
    </div>
  </aside>

  <!-- Sidebar Overlay (mobile close backdrop) -->
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <!-- Main Content Layout -->
  <div id="main-content">
    <header class="topbar">
      <div class="topbar__left">
        <button id="menu-toggle" class="topbar__toggle" type="button" aria-label="Toggle Navigation">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>
        <div class="topbar__heading">
          <h1><?= esc($pageTitle ?? 'Portal HRIS') ?></h1>
          <p><?= esc($pageSubtitle ?? 'Sistem Manajemen Sumber Daya Manusia & Operasional') ?></p>
        </div>
      </div>

      <div class="topbar__right">
        <button type="button" id="cmd-trigger-btn" class="topbar__cmd-btn" title="Pencarian Cepat (Ctrl+K)">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          <span>Cari Menu</span>
          <span class="topbar__cmd-kbd">Ctrl+K</span>
        </button>

        <div class="notif-wrapper">
          <button type="button" id="notif-bell-btn" class="topbar__icon-btn" title="Notifikasi" data-read-url="<?= $base ?>notif-read.php">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
            <?php if ($unreadNotif > 0): ?>
              <span class="notif-badge-dot" id="notif-badge-count"><?= $unreadNotif ?></span>
            <?php endif; ?>
          </button>
          <div class="notif-dropdown" id="notif-dropdown">
            <div class="notif-dropdown__hdr">
              <span>Notifikasi Sistem</span>
              <span style="font-size:11px;color:var(--color-slate-400);"><?= count($notifList) ?> terbaru</span>
            </div>
            <div class="notif-dropdown__list">
              <?php if (empty($notifList)): ?>
                <div style="padding:20px;text-align:center;font-size:12px;color:var(--color-slate-400);">Belum ada notifikasi baru.</div>
              <?php else: foreach ($notifList as $n): ?>
                <a href="<?= !empty($n['link_url']) ? $base . esc($n['link_url']) : '#' ?>" class="notif-item <?= (int)$n['is_read'] === 0 ? 'is-unread' : '' ?>">
                  <div class="notif-item__title"><?= esc($n['judul']) ?></div>
                  <div class="notif-item__msg"><?= esc($n['pesan']) ?></div>
                  <div class="notif-item__time"><?= date('d/m H:i', strtotime($n['dibuat_pada'])) ?></div>
                </a>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>

        <button type="button" id="theme-toggle-btn" class="topbar__icon-btn" title="Ganti Tema (Gelap / Terang)">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        </button>

        <div class="topbar__date-badge">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--color-slate-500);">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <span data-live-date>-</span>
        </div>

        <div class="topbar__clock-box">
          <span class="live-dot"></span>
          <span data-live-clock>--:--:--</span>
        </div>
      </div>
    </header>

    <main class="page-container">
