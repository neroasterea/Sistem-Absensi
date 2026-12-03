<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');

/* ==========================================================
   Filter (GET)
   ========================================================== */
$dari    = $_GET['dari'] ?? date('Y-m-01');
$sampai  = $_GET['sampai'] ?? date('Y-m-d');
$userId  = $_GET['user_id'] ?? '';

$sql = "SELECT p.*, u.nama, u.nip, u.departemen
        FROM presensi p JOIN users u ON u.id = p.user_id
        WHERE p.tanggal BETWEEN ? AND ?";
$params = [$dari, $sampai];

if ($userId !== '') {
    $sql .= ' AND p.user_id = ?';
    $params[] = $userId;
}
$sql .= ' ORDER BY p.tanggal DESC, u.nama ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$log = $stmt->fetchAll();

// Ringkasan
$totalHadir = $totalTerlambat = 0;
foreach ($log as $l) {
    if ($l['status_absen'] === 'terlambat') $totalTerlambat++;
    elseif ($l['status_absen'] === 'hadir') $totalHadir++;
}

// Daftar karyawan untuk dropdown filter
$daftarKaryawan = $pdo->query("SELECT id, nama FROM users WHERE role = 'karyawan' ORDER BY nama ASC")->fetchAll();

$pageTitle = 'Log & Rekap Presensi';
$pageSubtitle = 'Riwayat kehadiran seluruh karyawan berdasarkan periode';
require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
  <div class="form-group">
    <label class="form-label" for="dari">Dari Tanggal</label>
    <input class="form-control" type="date" id="dari" name="dari" value="<?= esc($dari) ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="sampai">Sampai Tanggal</label>
    <input class="form-control" type="date" id="sampai" name="sampai" value="<?= esc($sampai) ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="user_id">Karyawan</label>
    <select class="form-control" id="user_id" name="user_id">
      <option value="">Semua Karyawan</option>
      <?php foreach ($daftarKaryawan as $k): ?>
        <option value="<?= $k['id'] ?>" <?= $userId == $k['id'] ? 'selected' : '' ?>><?= esc($k['nama']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn--primary">Terapkan Filter</button>
  <a class="btn btn--outline" href="export-rekap.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&user_id=<?= urlencode($userId) ?>">
    Export CSV
  </a>
</form>

<div class="grid grid--stats" style="margin-bottom:20px;">
  <div class="stat-card stat-card--info">
    <div class="stat-card__label">Total Data Presensi</div>
    <div class="stat-card__value"><?= count($log) ?></div>
  </div>
  <div class="stat-card stat-card--success">
    <div class="stat-card__label">Hadir Tepat Waktu</div>
    <div class="stat-card__value"><?= $totalHadir ?></div>
  </div>
  <div class="stat-card stat-card--warning">
    <div class="stat-card__label">Terlambat</div>
    <div class="stat-card__value"><?= $totalTerlambat ?></div>
  </div>
</div>

<div class="card">
  <div class="card__header">
    <h3 class="card__title">Log Presensi</h3>
    <span class="card__meta"><?= esc(formatTanggalIndo($dari)) ?> &ndash; <?= esc(formatTanggalIndo($sampai)) ?></span>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Karyawan</th>
          <th>Jam Masuk</th>
          <th>Jam Keluar</th>
          <th>Status Absen</th>
          <th>Status Terakhir</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($log)): ?>
          <tr><td colspan="6" class="data-table__empty">Tidak ada data presensi pada periode/filter ini.</td></tr>
        <?php else: foreach ($log as $l): $lbl = labelStatusKerja($l['status_kerja']); ?>
          <tr>
            <td><?= esc(formatTanggalIndo($l['tanggal'])) ?></td>
            <td>
              <div class="cell-user">
                <div class="cell-user__avatar"><?= esc(strtoupper(substr($l['nama'], 0, 1))) ?></div>
                <div>
                  <div class="cell-user__name"><?= esc($l['nama']) ?></div>
                  <div class="cell-user__nip"><?= esc($l['nip']) ?> &middot; <?= esc($l['departemen']) ?></div>
                </div>
              </div>
            </td>
            <td><?= esc(formatJam($l['jam_masuk'])) ?></td>
            <td><?= esc(formatJam($l['jam_keluar'])) ?></td>
            <td><span class="<?= badgeStatusAbsen($l['status_absen']) ?>"><?= esc(ucfirst($l['status_absen'])) ?></span></td>
            <td><span class="<?= $lbl['class'] ?>"><?= esc($lbl['label']) ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
