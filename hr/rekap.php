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
$mode    = $_GET['tipe'] ?? '';

$sql = "SELECT p.*, u.nama, u.nip, u.departemen, u.jabatan
        FROM presensi p JOIN users u ON u.id = p.user_id
        WHERE p.tanggal BETWEEN ? AND ?";
$params = [$dari, $sampai];

if ($userId !== '') {
    $sql .= ' AND p.user_id = ?';
    $params[] = $userId;
}
if ($mode !== '') {
    $sql .= ' AND p.tipe_kehadiran = ?';
    $params[] = $mode;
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
$daftarKaryawan = $pdo->query("SELECT id, nama, nip, departemen FROM users WHERE role = 'karyawan' ORDER BY nama ASC")->fetchAll();

$queryParam = 'dari=' . urlencode($dari) . '&sampai=' . urlencode($sampai) . '&user_id=' . urlencode($userId) . '&tipe=' . urlencode($mode);

$pageTitle = 'Laporan & Rekapitulasi Presensi';
$pageSubtitle = 'Audit riwayat log kehadiran, kepatuhan jam kerja, dan ekspor dokumen resmi per periode';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter Bar Korporat -->
<div class="card-enterprise" style="margin-bottom:20px;">
  <form method="get" class="filter-bar-corp" style="margin-bottom:0;">
    <div class="filter-group">
      <label>Dari Tanggal</label>
      <input class="form-control" type="date" id="dari" name="dari" value="<?= esc($dari) ?>">
    </div>
    <div class="filter-group">
      <label>Sampai Tanggal</label>
      <input class="form-control" type="date" id="sampai" name="sampai" value="<?= esc($sampai) ?>">
    </div>
    <div class="filter-group">
      <label>Pegawai / Karyawan</label>
      <select class="form-control" id="user_id" name="user_id">
        <option value="">-- Seluruh Pegawai --</option>
        <?php foreach ($daftarKaryawan as $k): ?>
          <option value="<?= $k['id'] ?>" <?= $userId == $k['id'] ? 'selected' : '' ?>><?= esc($k['nama']) ?> (<?= esc($k['nip']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>Mode Presensi</label>
      <select class="form-control" name="tipe">
        <option value="">-- Semua Mode --</option>
        <option value="WFO" <?= $mode === 'WFO' ? 'selected' : '' ?>>WFO (Kantor)</option>
        <option value="WFH" <?= $mode === 'WFH' ? 'selected' : '' ?>>WFH (Remote)</option>
        <option value="Dinas" <?= $mode === 'Dinas' ? 'selected' : '' ?>>Dinas Luar Kota</option>
      </select>
    </div>
    <div style="display:flex;gap:8px;align-self:flex-end;">
      <button type="submit" class="btn btn--primary">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
        </svg>
        Terapkan Filter
      </button>
    </div>

    <div class="filter-actions" style="margin-left:auto;align-self:flex-end;display:flex;gap:8px;">
      <a class="btn btn--outline" href="export-pdf.php?<?= $queryParam ?>" target="_blank" title="Cetak / Unduh Berkas PDF Resmi">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <line x1="16" y1="13" x2="8" y2="13"></line>
          <line x1="16" y1="17" x2="8" y2="17"></line>
        </svg>
        Export PDF Kop Resmi
      </a>
      <a class="btn btn--outline" href="export-rekap.php?<?= $queryParam ?>" title="Unduh File CSV / Excel">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
          <polyline points="7 10 12 15 17 10"></polyline>
          <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        Export CSV Excel
      </a>
    </div>
  </form>
</div>

<!-- KPI Banner Rekap -->
<div class="kpi-grid" style="margin-bottom:24px;">
  <div class="kpi-card">
    <div class="kpi-card__label">Total Presensi Terfilter</div>
    <div class="kpi-card__val text-navy"><?= count($log) ?></div>
    <div class="kpi-card__sub">Periode <?= esc(formatTanggalIndo($dari)) ?> &ndash; <?= esc(formatTanggalIndo($sampai)) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Hadir Tepat Waktu</div>
    <div class="kpi-card__val text-success"><?= $totalHadir ?></div>
    <div class="kpi-card__sub">Masuk &le; 08:00 WIB</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Terlambat Masuk</div>
    <div class="kpi-card__val text-warning"><?= $totalTerlambat ?></div>
    <div class="kpi-card__sub">Masuk &gt; 08:00 WIB</div>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Log Audit Presensi & Jam Kerja</h3>
      <p class="card-enterprise__subtitle">Rentang Periode: <?= esc(formatTanggalIndo($dari)) ?> &ndash; <?= esc(formatTanggalIndo($sampai)) ?></p>
    </div>
    <span class="card__meta">Menampilkan <?= count($log) ?> rekaman</span>
  </div>

  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Karyawan</th>
          <th>Mode</th>
          <th>Jam Masuk</th>
          <th>Jam Keluar</th>
          <th>Durasi Kerja</th>
          <th>Status Presensi</th>
          <th>Deviasi / Telat</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($log)): ?>
          <tr><td colspan="8" class="data-table__empty">Tidak ada data presensi pada rentang periode atau filter ini.</td></tr>
        <?php else: foreach ($log as $l): 
            $lbl = labelStatusKerja($l['status_kerja']);
            $durasi = hitungDurasiKerja($l['jam_masuk'], $l['jam_keluar']);
            $ketTelat = hitungKeterlambatanTeks($l['jam_masuk']);
            $tipeBadge = badgeTipeKehadiran($l['tipe_kehadiran'] ?? 'WFO');
        ?>
          <tr>
            <td><strong><?= esc(formatTanggalIndo($l['tanggal'])) ?></strong></td>
            <td>
              <div class="user-cell">
                <div class="user-cell__avatar"><?= esc(strtoupper(substr($l['nama'], 0, 1))) ?></div>
                <div>
                  <div class="user-cell__name"><?= esc($l['nama']) ?></div>
                  <div class="user-cell__sub">NIP: <?= esc($l['nip']) ?> &bull; <?= esc($l['departemen']) ?></div>
                </div>
              </div>
            </td>
            <td><?= $tipeBadge ?></td>
            <td><strong><?= esc(formatJam($l['jam_masuk'])) ?></strong></td>
            <td><?= esc(formatJam($l['jam_keluar'])) ?></td>
            <td><strong style="color:var(--corp-navy);"><?= esc($durasi) ?></strong></td>
            <td><span class="<?= badgeStatusAbsen($l['status_absen']) ?>"><?= esc(ucfirst($l['status_absen'])) ?></span></td>
            <td><span style="font-size:12px;font-weight:600;color:<?= $l['status_absen'] === 'terlambat' ? 'var(--corp-danger)' : 'var(--corp-success)' ?>;"><?= esc($ketTelat) ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
