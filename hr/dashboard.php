<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');

/* ==========================================================
   Ambil status live seluruh karyawan aktif untuk hari ini
   ========================================================== */
$sql = "SELECT u.id, u.nip, u.nama, u.departemen,
               p.jam_masuk, p.jam_keluar, p.status_absen, p.status_kerja,
               (SELECT COUNT(*) FROM cuti c
                  WHERE c.user_id = u.id AND c.status = 'disetujui'
                  AND CURDATE() BETWEEN c.tanggal_mulai AND c.tanggal_selesai) AS sedang_cuti
        FROM users u
        LEFT JOIN presensi p ON p.user_id = u.id AND p.tanggal = CURDATE()
        WHERE u.role = 'karyawan' AND u.status_aktif = 1
        ORDER BY u.nama ASC";
$karyawan = $pdo->query($sql)->fetchAll();

/* ==========================================================
   Hitung statistik ringkas
   ========================================================== */
$totalAktif = count($karyawan);
$hadir = $terlambat = $istirahat = $cuti = $belumMasuk = 0;
foreach ($karyawan as $k) {
    if ($k['sedang_cuti'] > 0) { $cuti++; continue; }
    if (empty($k['jam_masuk'])) { $belumMasuk++; continue; }
    if ($k['status_absen'] === 'terlambat') $terlambat++;
    else $hadir++;
    if ($k['status_kerja'] === 'istirahat') $istirahat++;
}

$pageTitle = 'Live Monitoring';
$pageSubtitle = 'Status kehadiran seluruh karyawan hari ini secara langsung';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid grid--stats" style="margin-bottom:20px;">
  <div class="stat-card stat-card--info">
    <div class="stat-card__label">Total Karyawan Aktif</div>
    <div class="stat-card__value"><?= $totalAktif ?></div>
  </div>
  <div class="stat-card stat-card--success">
    <div class="stat-card__label">Hadir Tepat Waktu</div>
    <div class="stat-card__value"><?= $hadir ?></div>
  </div>
  <div class="stat-card stat-card--warning">
    <div class="stat-card__label">Terlambat</div>
    <div class="stat-card__value"><?= $terlambat ?></div>
  </div>
  <div class="stat-card" style="border-left-color:var(--color-break);">
    <div class="stat-card__label">Sedang Istirahat</div>
    <div class="stat-card__value"><?= $istirahat ?></div>
  </div>
  <div class="stat-card stat-card--info">
    <div class="stat-card__label">Cuti Hari Ini</div>
    <div class="stat-card__value"><?= $cuti ?></div>
  </div>
  <div class="stat-card stat-card--danger">
    <div class="stat-card__label">Belum Absen</div>
    <div class="stat-card__value"><?= $belumMasuk ?></div>
  </div>
</div>

<section id="live-monitoring" class="card">
  <div class="card__header">
    <div>
      <h3 class="card__title">
        <span class="live-indicator"><span class="live-indicator__dot"></span> Live</span>
        &nbsp;Status Karyawan Hari Ini
      </h3>
    </div>
    <span id="live-monitoring-updated">Memuat data...</span>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Jam Masuk</th>
          <th>Jam Keluar</th>
          <th>Status Saat Ini</th>
          <th>Status Absen</th>
        </tr>
      </thead>
      <tbody id="live-monitoring-body" data-endpoint="live-monitoring-data.php">
        <?php if (empty($karyawan)): ?>
          <tr><td colspan="5" class="data-table__empty">Belum ada data karyawan aktif.</td></tr>
        <?php else: foreach ($karyawan as $k):
            $statusKerjaTampil = $k['sedang_cuti'] > 0 ? 'cuti' : ($k['status_kerja'] ?? 'belum_masuk');
            $lbl = $statusKerjaTampil === 'cuti'
                ? ['label' => 'Cuti Hari Ini', 'class' => 'badge badge--cuti']
                : labelStatusKerja($statusKerjaTampil);
            $labelAbsen = $k['sedang_cuti'] > 0 ? 'Cuti' : ($k['status_absen'] ? ucfirst($k['status_absen']) : '-');
        ?>
          <tr>
            <td>
              <div class="cell-user">
                <div class="cell-user__avatar"><?= esc(strtoupper(substr($k['nama'], 0, 1))) ?></div>
                <div>
                  <div class="cell-user__name"><?= esc($k['nama']) ?></div>
                  <div class="cell-user__nip"><?= esc($k['nip']) ?> &middot; <?= esc($k['departemen']) ?></div>
                </div>
              </div>
            </td>
            <td><?= esc(formatJam($k['jam_masuk'])) ?></td>
            <td><?= esc(formatJam($k['jam_keluar'])) ?></td>
            <td><span class="<?= $lbl['class'] ?>"><?= esc($lbl['label']) ?></span></td>
            <td><?= esc($labelAbsen) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
