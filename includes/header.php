<?php
/**
 * includes/header.php
 * Dipanggil dari halaman hr/*.php atau karyawan/*.php setelah requireRole().
 * Variabel opsional yang bisa di-set sebelum include:
 *   $pageTitle    (string) judul halaman di topbar
 *   $pageSubtitle (string) sub-judul di topbar
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$base = baseUrlAuth(); // '../' jika di dalam folder hr/ atau karyawan/
$user = currentUser();
$halamanAktif = basename($_SERVER['PHP_SELF']);
$inisial = strtoupper(substr($user['nama'], 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($pageTitle) ? esc($pageTitle) . ' — Sistem Kehadiran' : 'Sistem Kehadiran Karyawan' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base ?>css/style.css">
<link rel="stylesheet" href="<?= $base ?>css/dashboard.css">
</head>
<body>
<div id="app-shell">

  <aside class="sidebar">
    <div class="sidebar__brand">
      <div class="sidebar__brand-mark">SK</div>
      <div class="sidebar__brand-text">Sistem Kehadiran<span>Karyawan</span></div>
    </div>

    <nav class="sidebar__nav">
      <?php if ($user['role'] === 'hr'): ?>
        <div class="sidebar__section-label">Menu HR</div>
        <a href="<?= $base ?>hr/dashboard.php" class="sidebar__link <?= $halamanAktif === 'dashboard.php' ? 'is-active' : '' ?>">
          <span class="sidebar__link-icon">&#9679;</span> Live Monitoring
        </a>
        <a href="<?= $base ?>hr/cuti.php" class="sidebar__link <?= $halamanAktif === 'cuti.php' ? 'is-active' : '' ?>">
          <span class="sidebar__link-icon">&#128203;</span> Tiket Pengajuan Cuti
        </a>
        <a href="<?= $base ?>hr/rekap.php" class="sidebar__link <?= $halamanAktif === 'rekap.php' ? 'is-active' : '' ?>">
          <span class="sidebar__link-icon">&#128202;</span> Log &amp; Rekap Presensi
        </a>
      <?php else: ?>
        <div class="sidebar__section-label">Menu Karyawan</div>
        <a href="<?= $base ?>karyawan/dashboard.php" class="sidebar__link <?= $halamanAktif === 'dashboard.php' ? 'is-active' : '' ?>">
          <span class="sidebar__link-icon">&#9200;</span> Presensi Saya
        </a>
        <a href="<?= $base ?>karyawan/cuti.php" class="sidebar__link <?= $halamanAktif === 'cuti.php' ? 'is-active' : '' ?>">
          <span class="sidebar__link-icon">&#128203;</span> Pengajuan Cuti
        </a>
      <?php endif; ?>
    </nav>

    <div class="sidebar__footer">
      <form action="<?= $base ?>logout.php" method="post" data-confirm="Yakin ingin keluar dari sistem?">
        <button type="submit" class="sidebar__logout" style="background:none;border:none;padding:0;">
          &#8592; Keluar
        </button>
      </form>
    </div>
  </aside>

  <div id="main-content">
    <header class="topbar">
      <div class="flex gap-12">
        <button id="menu-toggle" class="topbar__menu-toggle" type="button" aria-label="Buka menu">&#9776;</button>
        <div>
          <h1 class="topbar__title"><?= esc($pageTitle ?? '') ?></h1>
          <p class="topbar__subtitle"><?= esc($pageSubtitle ?? '') ?></p>
        </div>
      </div>
      <div class="topbar__right">
        <div class="topbar__clock">
          <span data-live-clock>--:--:--</span>
          <span data-live-date>-</span>
        </div>
        <div class="topbar__user">
          <div class="topbar__avatar"><?= esc($inisial) ?></div>
          <div>
            <div class="topbar__user-name"><?= esc($user['nama']) ?></div>
            <div class="topbar__user-role"><?= $user['role'] === 'hr' ? 'HR / Admin' : 'Karyawan' ?></div>
          </div>
        </div>
      </div>
    </header>

    <main class="page">
