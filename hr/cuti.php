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
    $cutiId    = (int)($_POST['cuti_id'] ?? 0);
    $keputusan = $_POST['keputusan'] ?? '';
    $catatan   = trim($_POST['catatan_hr'] ?? '');

    if (in_array($keputusan, ['disetujui', 'ditolak'], true) && $cutiId > 0) {
        $stmt = $pdo->prepare('UPDATE cuti SET status = ?, catatan_hr = ?, diproses_pada = NOW(), diproses_oleh = ?
                                WHERE id = ? AND status = \'pending\'');
        $stmt->execute([$keputusan, $catatan !== '' ? $catatan : null, $user['id'], $cutiId]);
        $_SESSION['flash_success'] = 'Tiket cuti berhasil di' . ($keputusan === 'disetujui' ? 'setujui' : 'tolak') . '.';
    }
    header('Location: cuti.php?status=' . urlencode($_GET['status'] ?? 'pending'));
    exit;
}

/* ==========================================================
   Ambil daftar tiket sesuai tab status aktif
   ========================================================== */
$tabAktif = $_GET['status'] ?? 'pending';
$tabValid = ['pending', 'disetujui', 'ditolak', 'semua'];
if (!in_array($tabAktif, $tabValid, true)) $tabAktif = 'pending';

$sqlDasar = "SELECT c.*, u.nama, u.nip, u.departemen
             FROM cuti c JOIN users u ON u.id = c.user_id ";
if ($tabAktif === 'semua') {
    $stmt = $pdo->query($sqlDasar . ' ORDER BY c.diajukan_pada DESC');
} else {
    $stmt = $pdo->prepare($sqlDasar . ' WHERE c.status = ? ORDER BY c.diajukan_pada DESC');
    $stmt->execute([$tabAktif]);
}
$daftarCuti = $stmt->fetchAll();

// Hitung jumlah tiap status untuk badge tab
$jumlah = $pdo->query("SELECT status, COUNT(*) AS total FROM cuti GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalSemua = array_sum($jumlah);

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$pageTitle = 'Tiket Pengajuan Cuti';
$pageSubtitle = 'Tinjau, evaluasi, dan proses pengajuan cuti/izin karyawan perusahaan';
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

<!-- Navigasi Tab Status -->
<nav class="tab-nav">
  <?php
  $tabs = [
      'pending'   => 'Menunggu Persetujuan',
      'disetujui' => 'Disetujui',
      'ditolak'   => 'Ditolak',
      'semua'     => 'Semua Tiket',
  ];
  foreach ($tabs as $key => $label):
      $count = $key === 'semua' ? $totalSemua : ($jumlah[$key] ?? 0);
  ?>
    <a href="cuti.php?status=<?= $key ?>" class="tab-nav__item <?= $tabAktif === $key ? 'is-active' : '' ?>">
      <span><?= esc($label) ?></span>
      <span class="count"><?= $count ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<div class="card">
  <div class="card__header">
    <h3 class="card__title">Daftar Pengajuan Cuti (<?= esc($tabs[$tabAktif] ?? '') ?>)</h3>
    <span class="card__meta">Menampilkan <?= count($daftarCuti) ?> tiket</span>
  </div>

  <?php if (empty($daftarCuti)): ?>
    <p class="data-table__empty">Tidak ada tiket pengajuan cuti pada kategori ini.</p>
  <?php else: foreach ($daftarCuti as $c): ?>
    <div class="cuti-item">
      <div class="cuti-item__top">
        <div class="cell-user">
          <div class="cell-user__avatar"><?= esc(strtoupper(substr($c['nama'], 0, 1))) ?></div>
          <div>
            <div class="cell-user__name"><?= esc($c['nama']) ?> &middot; <?= esc(labelJenisCuti($c['jenis_cuti'])) ?></div>
            <div class="cell-user__nip"><?= esc($c['nip']) ?> &middot; <?= esc($c['departemen']) ?></div>
          </div>
        </div>
        <span class="<?= badgeStatusCuti($c['status']) ?>"><?= esc(ucfirst($c['status'])) ?></span>
      </div>

      <div class="cuti-item__kode" style="margin-bottom:8px;">
        Tiket: <strong><?= esc($c['kode_tiket']) ?></strong>
        <button type="button" data-copy-tiket="<?= esc($c['kode_tiket']) ?>" style="background:none;border:none;cursor:pointer;padding:0 2px;color:var(--color-primary);font-size:11px;" title="Salin kode tiket">&#128203;</button>
        &middot; diajukan <?= esc(formatTanggalIndo(substr($c['diajukan_pada'], 0, 10))) ?>
      </div>

      <div class="cuti-item__tanggal">
        <svg width="14" height="14" style="color:var(--color-text-muted);flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <strong><?= esc(formatTanggalIndo($c['tanggal_mulai'])) ?></strong> &ndash; <strong><?= esc(formatTanggalIndo($c['tanggal_selesai'])) ?></strong>
        <span style="color:var(--color-text-muted);">&bull; Durasi: <?= selisihHari($c['tanggal_mulai'], $c['tanggal_selesai']) ?> hari kerja</span>
      </div>

      <div class="cuti-item__alasan">
        <?= nl2br(esc($c['alasan'])) ?>
      </div>

      <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;">
        <?php if ($c['lampiran']): ?>
          <a href="../uploads/cuti/<?= esc($c['lampiran']) ?>" target="_blank" class="btn btn--outline btn--sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
            </svg>
            Lihat Lampiran Dokumen
          </a>
        <?php endif; ?>

        <?php if ($c['status'] === 'disetujui'): ?>
          <a href="../karyawan/cetak-cuti.php?id=<?= $c['id'] ?>" target="_blank" class="btn btn--outline btn--sm" style="color:var(--color-primary);border-color:var(--color-primary);">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="6 9 6 2 18 2 18 9"></polyline>
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
              <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Cetak Surat Izin Cuti
          </a>
        <?php endif; ?>
      </div>

      <?php if ($c['status'] === 'pending'): ?>
        <form method="post" style="margin-top:14px;border-top:1px dashed var(--color-border);padding-top:12px;">
          <input type="hidden" name="aksi" value="proses">
          <input type="hidden" name="cuti_id" value="<?= $c['id'] ?>">
          <div class="form-group" style="margin-bottom:10px;">
            <input type="text" class="form-control" name="catatan_hr" placeholder="Tuliskan catatan pertimbangan HR (opsional)">
          </div>
          <div class="approval-actions">
            <button type="submit" name="keputusan" value="disetujui" class="btn btn--success btn--sm">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
              Setujui Permohonan
            </button>
            <button type="submit" name="keputusan" value="ditolak" class="btn btn--danger btn--sm">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
              Tolak Permohonan
            </button>
          </div>
        </form>
      <?php elseif ($c['catatan_hr']): ?>
        <div class="cuti-item__catatan">
          <strong>Catatan HR:</strong> <?= esc($c['catatan_hr']) ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
