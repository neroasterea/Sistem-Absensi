<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();

/* ==========================================================
   Proses keputusan HR (setujui / tolak)
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'proses') {
    $lemburId  = (int)($_POST['lembur_id'] ?? 0);
    $keputusan = $_POST['keputusan'] ?? '';
    $catatan   = trim($_POST['catatan_hr'] ?? '');

    if (in_array($keputusan, ['disetujui', 'ditolak'], true) && $lemburId > 0) {
        $stmt = $pdo->prepare('UPDATE lembur SET status = ?, catatan_hr = ?, diproses_pada = NOW(), diproses_oleh = ?
                                WHERE id = ? AND status = \'pending\'');
        $stmt->execute([$keputusan, $catatan !== '' ? $catatan : null, $user['id'], $lemburId]);
        $_SESSION['flash_success'] = 'Pengajuan SPKL berhasil di' . ($keputusan === 'disetujui' ? 'setujui' : 'tolak') . '.';
    }
    header('Location: lembur.php?status=' . urlencode($_GET['status'] ?? 'pending'));
    exit;
}

/* ==========================================================
   Ambil daftar tiket sesuai tab status aktif
   ========================================================== */
$tabAktif = $_GET['status'] ?? 'pending';
$tabValid = ['pending', 'disetujui', 'ditolak', 'semua'];
if (!in_array($tabAktif, $tabValid, true)) $tabAktif = 'pending';

$sqlDasar = "SELECT l.*, u.nama, u.nip, u.departemen, u.jabatan
             FROM lembur l JOIN users u ON u.id = l.user_id ";
if ($tabAktif === 'semua') {
    $stmt = $pdo->query($sqlDasar . ' ORDER BY l.diajukan_pada DESC');
} else {
    $stmt = $pdo->prepare($sqlDasar . ' WHERE l.status = ? ORDER BY l.diajukan_pada DESC');
    $stmt->execute([$tabAktif]);
}
$daftarLembur = $stmt->fetchAll();

// Hitung jumlah tiap status untuk badge tab
$jumlah = $pdo->query("SELECT status, COUNT(*) AS total FROM lembur GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalSemua = array_sum($jumlah);

// Total jam lembur bulan ini
$totalJamLemburBulanIni = $pdo->query("SELECT COALESCE(SUM(durasi_jam), 0) FROM lembur WHERE status = 'disetujui' AND MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())")->fetchColumn();

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$pageTitle = 'Verifikasi & Approval Lembur (SPKL)';
$pageSubtitle = 'Tinjau, audit uraian tugas, dan validasi Surat Perintah Kerja Lembur karyawan';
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

<!-- KPI Banner Ringkasan Lembur -->
<div class="kpi-grid" style="margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-card__label">Pending Approval</div>
    <div class="kpi-card__val text-warning"><?= $jumlah['pending'] ?? 0 ?></div>
    <div class="kpi-card__sub">SPKL menunggu verifikasi HR</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Total Disetujui</div>
    <div class="kpi-card__val text-success"><?= $jumlah['disetujui'] ?? 0 ?></div>
    <div class="kpi-card__sub">Akumulasi pengajuan disetujui</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Total Jam Disetujui (Bulan Ini)</div>
    <div class="kpi-card__val text-primary"><?= number_format((float)$totalJamLemburBulanIni, 1) ?> <span style="font-size:14px;color:var(--corp-muted);font-weight:normal;">Jam</span></div>
    <div class="kpi-card__sub">Kompensasi lembur berjalan</div>
  </div>
</div>

<!-- Navigasi Tab Status -->
<nav class="tab-nav">
  <?php
  $tabs = [
      'pending'   => 'Menunggu Verifikasi',
      'disetujui' => 'Disetujui',
      'ditolak'   => 'Ditolak',
      'semua'     => 'Semua SPKL',
  ];
  foreach ($tabs as $key => $label):
      $count = $key === 'semua' ? $totalSemua : ($jumlah[$key] ?? 0);
  ?>
    <a href="lembur.php?status=<?= $key ?>" class="tab-nav__item <?= $tabAktif === $key ? 'is-active' : '' ?>">
      <span><?= esc($label) ?></span>
      <span class="count"><?= $count ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Daftar Pengajuan Lembur / SPKL</h3>
      <p class="card-enterprise__subtitle">Kategori: <?= esc($tabs[$tabAktif] ?? '') ?> &middot; <?= count($daftarLembur) ?> data ditemukan</p>
    </div>
  </div>

  <?php if (empty($daftarLembur)): ?>
    <div class="empty-state">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--corp-muted);margin:0 auto 12px;display:block;">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
      <div style="font-weight:600;font-size:15px;color:var(--corp-slate);">Tidak Ada Pengajuan Lembur</div>
      <p style="color:var(--corp-muted);font-size:13px;margin-top:4px;">Tidak ada dokumen SPKL dalam status ini saat ini.</p>
    </div>
  <?php else: foreach ($daftarLembur as $l): ?>
    <div class="ticket-card">
      <div class="ticket-card__header">
        <div class="user-cell">
          <div class="user-cell__avatar"><?= esc(strtoupper(substr($l['nama'], 0, 1))) ?></div>
          <div>
            <div class="user-cell__name"><?= esc($l['nama']) ?> &middot; <span style="font-size:12px;font-weight:normal;color:var(--corp-muted);"><?= esc($l['jabatan'] ?? 'Staff') ?></span></div>
            <div class="user-cell__sub">NIP: <?= esc($l['nip']) ?> &bull; Divisi <?= esc($l['departemen']) ?></div>
          </div>
        </div>
        <span class="<?= badgeStatusCuti($l['status']) ?>">
          <?= esc(strtoupper($l['status'])) ?>
        </span>
      </div>

      <div class="ticket-card__meta">
        <span>No. SPKL: <strong style="color:var(--corp-navy);font-family:monospace;"><?= esc($l['kode_lembur']) ?></strong></span>
        <span>&bull;</span>
        <span>Tanggal Pelaksanaan: <strong><?= esc(formatTanggalIndo($l['tanggal'], true)) ?></strong></span>
        <span>&bull;</span>
        <span>Rentang Jam: <strong><?= esc(substr($l['jam_mulai'], 0, 5)) ?> - <?= esc(substr($l['jam_selesai'], 0, 5)) ?> WIB</strong> (<?= (float)$l['durasi_jam'] ?> Jam)</span>
      </div>

      <div class="ticket-card__desc">
        <div style="font-size:11px;font-weight:700;color:var(--corp-muted);text-transform:uppercase;letter-spacing:0.04em;margin-bottom:4px;">Uraian & Sasaran Pekerjaan:</div>
        <?= nl2br(esc($l['uraian_pekerjaan'])) ?>
      </div>

      <?php if (!empty($l['catatan_hr'])): ?>
        <div style="margin-top:10px;padding:8px 12px;background:var(--color-slate-50);border-left:3px solid var(--color-primary-600);font-size:12px;color:var(--corp-slate);border-radius:0 4px 4px 0;">
          <strong>Catatan HRD:</strong> <?= esc($l['catatan_hr']) ?>
          <?php if (!empty($l['diproses_pada'])): ?>
            <span style="color:var(--corp-muted);font-size:11px;">(Diproses: <?= esc($l['diproses_pada']) ?>)</span>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($l['status'] === 'disetujui'): ?>
        <div style="margin-top:12px;">
          <a href="../karyawan/cetak-lembur.php?id=<?= $l['id'] ?>" target="_blank" class="btn btn--outline btn--sm" style="color:var(--color-primary-600);border-color:var(--color-primary-600);">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="6 9 6 2 18 2 18 9"></polyline>
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
              <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Cetak Formulir SPKL Sah (PDF)
          </a>
        </div>
      <?php endif; ?>

      <?php if ($l['status'] === 'pending'): ?>
        <form method="post" style="margin-top:14px;border-top:1px dashed var(--corp-border);padding-top:14px;">
          <input type="hidden" name="aksi" value="proses">
          <input type="hidden" name="lembur_id" value="<?= $l['id'] ?>">
          
          <div style="display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap;">
            <div style="flex:1;min-width:240px;">
              <input type="text" name="catatan_hr" class="form-control" placeholder="Tulis catatan / instruksi HRD untuk SPKL ini (opsional)..." style="font-size:13px;">
            </div>
            <div style="display:flex;gap:8px;">
              <button type="submit" name="keputusan" value="disetujui" class="btn btn--primary btn--sm" onclick="return confirm('Konfirmasi: Setujui pengajuan SPKL no <?= esc($l['kode_lembur']) ?>?');">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                Setujui SPKL
              </button>
              <button type="submit" name="keputusan" value="ditolak" class="btn btn--danger btn--sm" onclick="return confirm('Konfirmasi: Tolak pengajuan SPKL ini?');">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                Tolak SPKL
              </button>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
