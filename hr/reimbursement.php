<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();

$tab = $_GET['tab'] ?? 'pending';
if (!in_array($tab, ['pending', 'disetujui', 'dibayarkan', 'ditolak', 'semua'], true)) {
    $tab = 'pending';
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)($_POST['id'] ?? 0);
    $aksi    = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan_hr'] ?? '');

    if ($id > 0 && in_array($aksi, ['disetujui', 'ditolak', 'dibayarkan'], true)) {
        if ($aksi === 'dibayarkan') {
            $pdo->prepare("UPDATE reimbursement SET status = 'dibayarkan', tanggal_cair = CURDATE(), diproses_oleh = ?, diproses_pada = NOW() WHERE id = ?")->execute([$user['id'], $id]);
        } else {
            $pdo->prepare("UPDATE reimbursement SET status = ?, catatan_hr = ?, diproses_oleh = ?, diproses_pada = NOW() WHERE id = ?")->execute([$aksi, $catatan, $user['id'], $id]);
        }
        catatAuditLog($pdo, 'Reimbursement', 'Proses Klaim', "Mengubah status klaim ID #{$id} menjadi {$aksi}.");
        $_SESSION['flash_success'] = "Status klaim reimbursement berhasil diperbarui menjadi " . strtoupper($aksi) . ".";
    }
    header("Location: reimbursement.php?tab={$tab}");
    exit;
}

$counts = $pdo->query("SELECT status, COUNT(*) as jml, COALESCE(SUM(nominal),0) as tot FROM reimbursement GROUP BY status")->fetchAll(PDO::FETCH_UNIQUE);

$where = $tab === 'semua' ? '' : "WHERE r.status = " . $pdo->quote($tab);
$stmt = $pdo->query("SELECT r.*, u.nip, u.nama, u.departemen FROM reimbursement r JOIN users u ON r.user_id = u.id {$where} ORDER BY r.diajukan_pada DESC");
$list = $stmt->fetchAll();

$pageTitle = 'Approval Klaim & Reimbursement';
$pageSubtitle = 'Verifikasi kuitansi pengeluaran dinas, persetujuan HR & pencairan dana';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div>
<?php endif; ?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-card__label">Menunggu Approval</div>
    <div class="kpi-card__val text-warning"><?= (int)($counts['pending']['jml'] ?? 0) ?></div>
    <div class="kpi-card__sub"><?= formatRupiah($counts['pending']['tot'] ?? 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Disetujui (Siap Cair)</div>
    <div class="kpi-card__val text-primary"><?= (int)($counts['disetujui']['jml'] ?? 0) ?></div>
    <div class="kpi-card__sub"><?= formatRupiah($counts['disetujui']['tot'] ?? 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Sudah Dicairkan</div>
    <div class="kpi-card__val text-success"><?= (int)($counts['dibayarkan']['jml'] ?? 0) ?></div>
    <div class="kpi-card__sub"><?= formatRupiah($counts['dibayarkan']['tot'] ?? 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Ditolak</div>
    <div class="kpi-card__val text-danger"><?= (int)($counts['ditolak']['jml'] ?? 0) ?></div>
    <div class="kpi-card__sub"><?= formatRupiah($counts['ditolak']['tot'] ?? 0) ?></div>
  </div>
</div>

<div class="tab-nav">
  <?php foreach (['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'dibayarkan' => 'Dicairkan', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $k => $lbl): ?>
    <a href="?tab=<?= $k ?>" class="tab-nav__item <?= $tab === $k ? 'is-active' : '' ?>">
      <?= $lbl ?>
      <?php if ($k !== 'semua'): ?>
        <span class="count"><?= (int)($counts[$k]['jml'] ?? 0) ?></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card-enterprise">
  <?php if (empty($list)): ?>
    <p style="text-align:center;padding:36px;color:var(--color-slate-500);">Tidak ada data klaim reimbursement pada kategori ini.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-corp">
        <thead>
          <tr>
            <th>Karyawan</th>
            <th>Kode &amp; Tanggal</th>
            <th>Kategori &amp; Keterangan</th>
            <th>Nominal</th>
            <th>Status</th>
            <th>Aksi HR / Finance</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $r): ?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="user-cell__avatar"><?= esc(strtoupper(substr($r['nama'], 0, 1))) ?></div>
                  <div>
                    <div class="user-cell__name"><?= esc($r['nama']) ?></div>
                    <div class="user-cell__sub"><?= esc($r['nip']) ?> &middot; <?= esc($r['departemen']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <span class="ticket-card__code"><?= esc($r['kode_klaim']) ?></span>
                <div style="font-size:11.5px;color:var(--color-slate-500);margin-top:4px;"><?= formatTanggalIndo($r['tanggal_transaksi']) ?></div>
              </td>
              <td style="max-width:260px;">
                <div style="font-weight:700;font-size:12.5px;"><?= esc(labelKategoriReimburse($r['kategori'])) ?></div>
                <div style="font-size:12px;color:var(--color-slate-600);"><?= esc($r['keterangan']) ?></div>
                <?php if (!empty($r['bukti_lampiran'])): ?>
                  <a href="../uploads/reimburse/<?= esc($r['bukti_lampiran']) ?>" target="_blank" style="font-size:11.5px;color:var(--color-primary-600);font-weight:600;">Lihat Struk Lampiran &rarr;</a>
                <?php endif; ?>
              </td>
              <td><strong style="font-size:14px;"><?= formatRupiah($r['nominal']) ?></strong></td>
              <td><span class="<?= badgeStatusReimburse($r['status']) ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <?php if ($r['status'] === 'pending'): ?>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="aksi" value="disetujui">
                      <button type="submit" class="btn btn--accent btn--sm">Setujui</button>
                    </form>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="aksi" value="ditolak">
                      <input type="hidden" name="catatan_hr" value="Tidak sesuai kebijakan reimbursement.">
                      <button type="submit" class="btn btn--danger btn--sm">Tolak</button>
                    </form>
                  <?php elseif ($r['status'] === 'disetujui'): ?>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="aksi" value="dibayarkan">
                      <button type="submit" class="btn btn--primary btn--sm">Tandai Cair</button>
                    </form>
                  <?php endif; ?>
                  <?php if (in_array($r['status'], ['disetujui', 'dibayarkan'], true)): ?>
                    <a href="../karyawan/cetak-reimburse.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn--outline btn--sm">Voucher</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
