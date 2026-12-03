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
$pageSubtitle = 'Tinjau dan proses pengajuan cuti/izin karyawan';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><?= esc($flashSuccess) ?></div>
<?php endif; ?>

<nav class="tab-nav">
  <?php
  $tabs = [
      'pending'   => 'Menunggu',
      'disetujui' => 'Disetujui',
      'ditolak'   => 'Ditolak',
      'semua'     => 'Semua',
  ];
  foreach ($tabs as $key => $label):
      $count = $key === 'semua' ? $totalSemua : ($jumlah[$key] ?? 0);
  ?>
    <a href="cuti.php?status=<?= $key ?>" class="tab-nav__item <?= $tabAktif === $key ? 'is-active' : '' ?>">
      <?= esc($label) ?> <span class="count"><?= $count ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<div class="card">
  <?php if (empty($daftarCuti)): ?>
    <p class="text-muted">Tidak ada tiket cuti pada kategori ini.</p>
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

      <div class="cuti-item__kode">Tiket: <?= esc($c['kode_tiket']) ?> &middot; diajukan <?= esc(formatTanggalIndo(substr($c['diajukan_pada'], 0, 10))) ?></div>
      <div class="cuti-item__tanggal">
        <?= esc(formatTanggalIndo($c['tanggal_mulai'])) ?> &ndash; <?= esc(formatTanggalIndo($c['tanggal_selesai'])) ?>
        (<?= selisihHari($c['tanggal_mulai'], $c['tanggal_selesai']) ?> hari)
      </div>
      <div class="cuti-item__alasan"><?= nl2br(esc($c['alasan'])) ?></div>

      <?php if ($c['lampiran']): ?>
        <p style="margin-top:8px;"><a href="../uploads/cuti/<?= esc($c['lampiran']) ?>" target="_blank" class="btn btn--outline btn--sm">Lihat Lampiran</a></p>
      <?php endif; ?>

      <?php if ($c['status'] === 'pending'): ?>
        <form method="post" style="margin-top:12px;">
          <input type="hidden" name="aksi" value="proses">
          <input type="hidden" name="cuti_id" value="<?= $c['id'] ?>">
          <div class="form-group">
            <input type="text" class="form-control" name="catatan_hr" placeholder="Catatan untuk karyawan (opsional)">
          </div>
          <div class="approval-actions">
            <button type="submit" name="keputusan" value="disetujui" class="btn btn--success btn--sm">Setujui</button>
            <button type="submit" name="keputusan" value="ditolak" class="btn btn--danger btn--sm">Tolak</button>
          </div>
        </form>
      <?php elseif ($c['catatan_hr']): ?>
        <div class="cuti-item__catatan"><strong>Catatan HR:</strong> <?= esc($c['catatan_hr']) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
