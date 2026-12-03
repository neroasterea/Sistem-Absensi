<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');

/* ==========================================================
   Ambil status live seluruh karyawan aktif untuk hari ini
   ========================================================== */
$sql = "SELECT u.id, u.nip, u.nama, u.departemen, u.jabatan,
               p.jam_masuk, p.jam_keluar, p.status_absen, p.status_kerja, p.tipe_kehadiran,
               p.latitude, p.longitude, p.jarak_kantor_meter, p.foto_masuk,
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
$hadir = $terlambat = $istirahat = $cuti = $belumMasuk = $wfoCount = $wfhCount = $dinasCount = 0;
foreach ($karyawan as $k) {
    if ($k['sedang_cuti'] > 0) { $cuti++; continue; }
    if (empty($k['jam_masuk'])) { $belumMasuk++; continue; }
    if ($k['status_absen'] === 'terlambat') $terlambat++;
    else $hadir++;
    if ($k['status_kerja'] === 'istirahat') $istirahat++;

    $tipe = $k['tipe_kehadiran'] ?? 'WFO';
    if ($tipe === 'WFH') $wfhCount++;
    elseif ($tipe === 'Dinas') $dinasCount++;
    else $wfoCount++;
}

// SPKL & Cuti & Reimbursement pending counters
$pendingCuti = $pdo->query("SELECT COUNT(*) FROM cuti WHERE status = 'pending'")->fetchColumn();
$pendingSpkl = $pdo->query("SELECT COUNT(*) FROM lembur WHERE status = 'pending'")->fetchColumn();
$pendingReimburse = $pdo->query("SELECT COUNT(*) FROM reimbursement WHERE status = 'pending'")->fetchColumn();

// Data Grafik Tren Kehadiran 7 Hari Terakhir
$tren7Hari = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-{$i} days"));
    $stmtT = $pdo->prepare("SELECT SUM(CASE WHEN status_absen='hadir' THEN 1 ELSE 0 END) as hadir, SUM(CASE WHEN status_absen='terlambat' THEN 1 ELSE 0 END) as telat FROM presensi WHERE tanggal = ?");
    $stmtT->execute([$tgl]);
    $rowT = $stmtT->fetch();
    $tren7Hari[] = [
        'label' => date('d/m', strtotime($tgl)),
        'hadir' => (int)($rowT['hadir'] ?? 0),
        'telat' => (int)($rowT['telat'] ?? 0),
    ];
}

// Top Kedisiplinan Bulan Ini
$topDisiplin = $pdo->query("SELECT u.nama, u.departemen,
    COUNT(p.id) as total_hadir,
    SUM(CASE WHEN p.status_absen='hadir' THEN 1 ELSE 0 END) as tepat_waktu
    FROM users u
    LEFT JOIN presensi p ON p.user_id = u.id AND MONTH(p.tanggal)=MONTH(CURDATE()) AND YEAR(p.tanggal)=YEAR(CURDATE())
    WHERE u.role='karyawan' AND u.status_aktif=1
    GROUP BY u.id ORDER BY tepat_waktu DESC, total_hadir DESC LIMIT 4")->fetchAll();

$pageTitle = 'Live Monitoring Kehadiran Karyawan';
$pageSubtitle = 'Pantau aktivitas presensi, mode kehadiran (WFO/WFH/Dinas), dan status kerja tim secara real-time';
require_once __DIR__ . '/../includes/header.php';

$jamSkrg = (int)date('H');
$salam = $jamSkrg < 11 ? 'Selamat Pagi' : ($jamSkrg < 15 ? 'Selamat Siang' : ($jamSkrg < 18 ? 'Selamat Sore' : 'Selamat Malam'));
$userHr = currentUser();

// Cek kontrak PKWT yang akan berakhir dalam 30 hari
$expiringContracts = 0;
try {
    $expiringContracts = (int)$pdo->query("SELECT COUNT(*) FROM dokumen_karyawan WHERE tanggal_berlaku IS NOT NULL AND tanggal_berlaku <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
} catch (Throwable $e) {
    $expiringContracts = 0;
}
?>

<!-- Executive Greeting & Quick Action Hub -->
<div class="card-enterprise" style="background:linear-gradient(135deg,#0B132B 0%,#1E3A8A 100%) !important;color:#fff !important;border:none !important;padding:20px 24px !important;margin-bottom:20px !important;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
    <div>
      <div style="font-size:12px;color:#93C5FD;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;">Executive HR Command Center</div>
      <h2 style="margin:4px 0;font-size:20px;font-weight:800;color:#fff;"><?= $salam ?>, <?= esc($userHr['nama']) ?></h2>
      <p style="margin:0;font-size:12.5px;color:#CBD5E1;">
        <?= $totalAktif ?> karyawan aktif &bull; <?= $hadir + $terlambat ?> sudah presensi hari ini
        <?php if ($expiringContracts > 0): ?>
          &bull; <a href="dokumen.php" style="color:#FDE047;font-weight:700;text-decoration:underline;"><?= $expiringContracts ?> kontrak segera berakhir</a>
        <?php endif; ?>
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="payroll.php" class="btn btn--sm" style="background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.22);">Payroll</a>
      <a href="rekrutmen.php" class="btn btn--sm" style="background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.22);">Rekrutmen ATS</a>
      <a href="kpi.php" class="btn btn--sm" style="background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.22);">Nilai KPI</a>
      <a href="../kalender.php" class="btn btn--sm" style="background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.22);">Kalender</a>
    </div>
  </div>
</div>

<!-- Action Bar Pending Alerts -->
<?php if ($pendingCuti > 0 || $pendingSpkl > 0): ?>
  <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
    <?php if ($pendingCuti > 0): ?>
      <a href="cuti.php" class="alert alert--warning" style="flex:1;min-width:280px;text-decoration:none;margin-bottom:0;display:flex;align-items:center;justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:10px;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
          <span><strong><?= $pendingCuti ?> Permohonan Cuti</strong> menunggu persetujuan HR</span>
        </div>
        <span class="btn btn--outline btn--sm" style="background:#fff;">Tinjau</span>
      </a>
    <?php endif; ?>

    <?php if ($pendingSpkl > 0): ?>
      <a href="lembur.php" class="alert alert--info" style="flex:1;min-width:280px;text-decoration:none;margin-bottom:0;display:flex;align-items:center;justify-content:space-between;background:#EFF6FF;color:#1E40AF;border-color:#BFDBFE;">
        <div style="display:flex;align-items:center;gap:10px;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          <span><strong><?= $pendingSpkl ?> Dokumen SPKL</strong> menunggu verifikasi lembur</span>
        </div>
        <span class="btn btn--primary btn--sm">Audit SPKL</span>
      </a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- Ringkasan Statistik HR Enterprise -->
<div class="kpi-grid" style="margin-bottom:24px;">
  <div class="kpi-card">
    <div class="kpi-card__label">Total Karyawan Aktif</div>
    <div class="kpi-card__val text-navy"><?= $totalAktif ?></div>
    <div class="kpi-card__sub">SDM operasional hari ini</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Hadir Tepat Waktu</div>
    <div class="kpi-card__val text-success"><?= $hadir ?></div>
    <div class="kpi-card__sub">&le; 08:00 WIB (Sesuai SOP)</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Terlambat Masuk</div>
    <div class="kpi-card__val text-warning"><?= $terlambat ?></div>
    <div class="kpi-card__sub">&gt; 08:00 WIB</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Sedang Istirahat</div>
    <div class="kpi-card__val text-primary"><?= $istirahat ?></div>
    <div class="kpi-card__sub">Sesi jeda operasional</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Cuti / Izin Sah</div>
    <div class="kpi-card__val text-primary"><?= $cuti ?></div>
    <div class="kpi-card__sub">Tiket disetujui HR</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Belum Presensi</div>
    <div class="kpi-card__val text-danger"><?= $belumMasuk ?></div>
    <div class="kpi-card__sub">Belum ada catatan masuk</div>
  </div>
</div>

<!-- Visual Analytics Enterprise Row -->
<div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:20px;margin-bottom:24px;">
  <!-- Grafik Tren 7 Hari (SVG Native) -->
  <div class="card-enterprise" style="margin-bottom:0 !important;">
    <div class="card-enterprise__header" style="margin-bottom:14px !important;">
      <div>
        <h3 class="card-enterprise__title">Tren Kehadiran 7 Hari</h3>
        <span class="card__meta">Tepat Waktu (Biru) vs Terlambat (Kuning)</span>
      </div>
    </div>
    <?php
      $maxVal = max(1, $totalAktif);
      $svgW = 320; $svgH = 130; $barW = 22; $gap = 44;
    ?>
    <svg viewBox="0 0 <?= $svgW ?> <?= $svgH + 24 ?>" style="width:100%;height:auto;overflow:visible;">
      <?php foreach ($tren7Hari as $idx => $d):
        $x = 14 + ($idx * $gap);
        $hHadir = round(($d['hadir'] / $maxVal) * ($svgH - 20));
        $hTelat = round(($d['telat'] / $maxVal) * ($svgH - 20));
        $yHadir = $svgH - $hHadir;
        $yTelat = $yHadir - $hTelat;
      ?>
        <rect x="<?= $x ?>" y="10" width="<?= $barW ?>" height="<?= $svgH - 10 ?>" rx="4" fill="var(--color-slate-100)"/>
        <?php if ($hHadir > 0): ?>
          <rect x="<?= $x ?>" y="<?= $yHadir ?>" width="<?= $barW ?>" height="<?= $hHadir ?>" rx="4" fill="#2563EB"/>
        <?php endif; ?>
        <?php if ($hTelat > 0): ?>
          <rect x="<?= $x ?>" y="<?= $yTelat ?>" width="<?= $barW ?>" height="<?= $hTelat ?>" rx="4" fill="#F59E0B"/>
        <?php endif; ?>
        <text x="<?= $x + $barW/2 ?>" y="<?= $svgH + 16 ?>" text-anchor="middle" font-size="10" fill="#64748B"><?= esc($d['label']) ?></text>
      <?php endforeach; ?>
    </svg>
  </div>

  <!-- Distribusi Mode Kerja -->
  <div class="card-enterprise" style="margin-bottom:0 !important;">
    <div class="card-enterprise__header" style="margin-bottom:14px !important;">
      <div>
        <h3 class="card-enterprise__title">Komposisi Mode Kerja Hari Ini</h3>
        <span class="card__meta">Distribusi WFO, WFH, Dinas &amp; Cuti</span>
      </div>
    </div>
    <?php
      $modeItems = [
        ['label' => 'WFO (Kantor)', 'val' => $wfoCount, 'color' => '#2563EB'],
        ['label' => 'WFH (Remote)', 'val' => $wfhCount, 'color' => '#059669'],
        ['label' => 'Dinas Luar',   'val' => $dinasCount, 'color' => '#D97706'],
        ['label' => 'Cuti / Izin',  'val' => $cuti, 'color' => '#7C3AED'],
      ];
      foreach ($modeItems as $m):
        $pct = $totalAktif > 0 ? round(($m['val'] / $totalAktif) * 100) : 0;
    ?>
      <div style="margin-bottom:10px;">
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
          <span style="font-weight:600;color:var(--color-slate-600);"><?= $m['label'] ?></span>
          <span style="font-weight:700;color:var(--color-slate-900);"><?= $m['val'] ?> org (<?= $pct ?>%)</span>
        </div>
        <div style="height:8px;background:var(--color-slate-100);border-radius:99px;overflow:hidden;">
          <div style="height:100%;width:<?= $pct ?>%;background:<?= $m['color'] ?>;border-radius:99px;"></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Top Kedisiplinan -->
  <div class="card-enterprise" style="margin-bottom:0 !important;">
    <div class="card-enterprise__header" style="margin-bottom:14px !important;">
      <div>
        <h3 class="card-enterprise__title">Top Kedisiplinan Bulan Ini</h3>
        <span class="card__meta">Kehadiran tepat waktu tertinggi</span>
      </div>
    </div>
    <?php foreach ($topDisiplin as $idx => $td): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--color-border);">
        <div style="display:flex;align-items:center;gap:10px;">
          <span style="width:22px;height:22px;border-radius:50%;background:<?= $idx === 0 ? '#FEF3C7' : 'var(--color-slate-100)' ?>;color:<?= $idx === 0 ? '#B45309' : 'var(--color-slate-600)' ?>;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;"><?= $idx + 1 ?></span>
          <div>
            <div style="font-size:12.5px;font-weight:700;color:var(--color-slate-900);"><?= esc($td['nama']) ?></div>
            <div style="font-size:11px;color:var(--color-slate-500);"><?= esc($td['departemen']) ?></div>
          </div>
        </div>
        <span class="badge badge--hadir"><?= (int)$td['tepat_waktu'] ?> Tepat</span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Section Live Monitoring -->
<section id="live-monitoring" class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title flex gap-8">
        <span class="live-indicator"><span class="live-indicator__dot"></span> Live</span>
        Status Kehadiran & Mode Presensi Hari Ini
      </h3>
      <p class="card-enterprise__subtitle">Data real-time auto-sync setiap 10 detik</p>
    </div>
    <span id="live-monitoring-updated" style="font-size:12px;color:var(--corp-muted);">Memuat data sinkronisasi...</span>
  </div>

  <!-- Toolbar Pencarian & Filter Cepat Status -->
  <div class="monitoring-toolbar" style="margin-bottom:16px;">
    <div class="search-input-wrapper">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
      </svg>
      <input type="text" id="search-karyawan" class="form-control" placeholder="Cari nama karyawan, NIP, atau divisi...">
    </div>

    <div class="status-filter-pills">
      <button type="button" class="status-pill-btn is-active" data-status-filter="all">Semua (<?= $totalAktif ?>)</button>
      <button type="button" class="status-pill-btn" data-status-filter="bekerja">Bekerja</button>
      <button type="button" class="status-pill-btn" data-status-filter="istirahat">Istirahat</button>
      <button type="button" class="status-pill-btn" data-status-filter="pulang">Pulang</button>
      <button type="button" class="status-pill-btn" data-status-filter="belum_masuk">Belum Absen</button>
      <button type="button" class="status-pill-btn" data-status-filter="cuti">Cuti</button>
    </div>
  </div>

  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Mode Presensi</th>
          <th>Lokasi &amp; Foto</th>
          <th>Jam Masuk</th>
          <th>Jam Keluar</th>
          <th>Status Aktivitas</th>
          <th>Ketepatan Waktu</th>
        </tr>
      </thead>
      <tbody id="live-monitoring-body" data-endpoint="live-monitoring-data.php">
        <?php if (empty($karyawan)): ?>
          <tr><td colspan="7" class="data-table__empty">Belum ada data karyawan aktif.</td></tr>
        <?php else: foreach ($karyawan as $k):
            $statusKerjaTampil = $k['sedang_cuti'] > 0 ? 'cuti' : ($k['status_kerja'] ?? 'belum_masuk');
            $lbl = $statusKerjaTampil === 'cuti'
                ? ['label' => 'Cuti Hari Ini', 'class' => 'badge badge--cuti']
                : labelStatusKerja($statusKerjaTampil);
            $labelAbsen = $k['sedang_cuti'] > 0 ? 'Cuti' : ($k['status_absen'] ? ucfirst($k['status_absen']) : '-');
            $tipeBadge = !empty($k['jam_masuk']) ? badgeTipeKehadiran($k['tipe_kehadiran'] ?? 'WFO') : '-';
            $searchMeta = strtolower($k['nama'] . ' ' . $k['departemen'] . ' ' . $k['nip']);
        ?>
          <tr data-status="<?= esc($statusKerjaTampil) ?>" data-search="<?= esc($searchMeta) ?>">
            <td>
              <div class="user-cell">
                <div class="user-cell__avatar"><?= esc(strtoupper(substr($k['nama'], 0, 1))) ?></div>
                <div>
                  <div class="user-cell__name"><?= esc($k['nama']) ?></div>
                  <div class="user-cell__sub">NIP: <?= esc($k['nip']) ?> &bull; <?= esc($k['departemen']) ?></div>
                </div>
              </div>
            </td>
            <td><?= $tipeBadge ?></td>
            <td style="font-size:11.5px;">
              <?php if ($k['jarak_kantor_meter'] !== null): ?>
                <span><?= (int)$k['jarak_kantor_meter'] ?>m</span>
                <?php if (!empty($k['latitude']) && !empty($k['longitude'])): ?>
                  &middot; <a href="https://maps.google.com/?q=<?= esc($k['latitude']) ?>,<?= esc($k['longitude']) ?>" target="_blank" style="color:var(--color-primary-600);">Peta</a>
                <?php endif; ?>
              <?php else: ?>
                <span style="color:var(--color-slate-400);">-</span>
              <?php endif; ?>
              <?php if (!empty($k['foto_masuk'])): ?>
                <div><a href="../uploads/presensi/<?= esc($k['foto_masuk']) ?>" target="_blank" style="color:#059669;font-weight:600;">Foto Selfie</a></div>
              <?php endif; ?>
            </td>
            <td><strong><?= esc(formatJam($k['jam_masuk'])) ?></strong></td>
            <td><?= esc(formatJam($k['jam_keluar'])) ?></td>
            <td><span class="<?= $lbl['class'] ?>"><?= esc($lbl['label']) ?></span></td>
            <td>
              <?php if ($k['status_absen'] === 'terlambat'): ?>
                <span class="badge badge--danger">Terlambat</span>
              <?php elseif ($k['status_absen'] === 'hadir'): ?>
                <span class="badge badge--success">Tepat Waktu</span>
              <?php else: ?>
                <span style="color:var(--corp-muted);font-size:12px;">-</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
