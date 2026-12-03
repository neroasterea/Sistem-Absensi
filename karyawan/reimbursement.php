<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('karyawan');
$user = currentUser();

$errors = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tglTrans = trim($_POST['tanggal_transaksi'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $nominal  = (float)($_POST['nominal'] ?? 0);
    $ket      = trim($_POST['keterangan'] ?? '');

    if (empty($tglTrans) || empty($kategori) || $nominal <= 0 || empty($ket)) {
        $errors[] = 'Seluruh kolom wajib diisi dengan benar dan nominal harus lebih dari 0.';
    }

    $lampiranFile = null;
    if (!empty($_FILES['lampiran']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['lampiran']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            $errors[] = 'Format bukti struk harus JPG, PNG, atau PDF.';
        } elseif ($_FILES['lampiran']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran file maksimal 2 MB.';
        } else {
            $dir = __DIR__ . '/../uploads/reimburse';
            if (!is_dir($dir)) @mkdir($dir, 0777, true);
            $lampiranFile = 'rmb_' . $user['id'] . '_' . time() . '.' . $ext;
            if (!move_uploaded_file($_FILES['lampiran']['tmp_name'], $dir . '/' . $lampiranFile)) {
                $errors[] = 'Gagal mengunggah bukti lampiran.';
                $lampiranFile = null;
            }
        }
    }

    if (empty($errors)) {
        $kode = generateKodeKlaim();
        $stmt = $pdo->prepare("INSERT INTO reimbursement (kode_klaim, user_id, tanggal_transaksi, kategori, nominal, keterangan, bukti_lampiran) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$kode, $user['id'], $tglTrans, $kategori, $nominal, $ket, $lampiranFile]);
        catatAuditLog($pdo, 'Reimbursement', 'Ajukan Klaim', "Mengajukan klaim {$kode} sebesar " . formatRupiah($nominal));
        $_SESSION['flash_success'] = "Pengajuan klaim {$kode} sebesar " . formatRupiah($nominal) . " berhasil dikirim ke HR & Finance.";
        header('Location: reimbursement.php');
        exit;
    }
}

$stmtList = $pdo->prepare("SELECT * FROM reimbursement WHERE user_id = ? ORDER BY diajukan_pada DESC");
$stmtList->execute([$user['id']]);
$klaimList = $stmtList->fetchAll();

$totalCair = 0;
$totalPending = 0;
foreach ($klaimList as $kl) {
    if ($kl['status'] === 'dibayarkan') $totalCair += (float)$kl['nominal'];
    if ($kl['status'] === 'pending' || $kl['status'] === 'disetujui') $totalPending += (float)$kl['nominal'];
}

$pageTitle = 'Klaim & Reimbursement Biaya';
$pageSubtitle = 'Pengajuan klaim transportasi dinas, uang makan lembur, medis, dan perlengkapan kerja';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
  <div class="alert alert--danger"><div><?php foreach ($errors as $e) echo '<div>' . esc($e) . '</div>'; ?></div></div>
<?php endif; ?>

<div class="leave-quota-card">
  <div>
    <div class="leave-quota-title">Ringkasan Klaim Reimbursement Anda</div>
    <div class="leave-quota-desc">Klaim yang telah disetujui akan dicairkan melalui transfer payroll atau kas operasional perusahaan.</div>
  </div>
  <div class="leave-quota-badges">
    <div class="leave-quota-pill">
      <strong style="font-size:16px !important;color:#D97706 !important;"><?= formatRupiah($totalPending) ?></strong>
      <span>Dalam Proses</span>
    </div>
    <div class="leave-quota-pill">
      <strong style="font-size:16px !important;color:#059669 !important;"><?= formatRupiah($totalCair) ?></strong>
      <span>Sudah Dicairkan</span>
    </div>
  </div>
</div>

<div class="form-card-layout">
  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">Formulir Pengajuan Klaim Baru</h3>
    </div>
    <form method="post" enctype="multipart/form-data">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kategori Biaya *</label>
          <select name="kategori" class="form-control" required>
            <option value="">-- Pilih Kategori --</option>
            <option value="transportasi">Transportasi &amp; Bensin Dinas</option>
            <option value="makan_lembur">Uang Makan &amp; Lembur</option>
            <option value="medis">Kesehatan &amp; Medis</option>
            <option value="alat_kerja">Perlengkapan &amp; Alat Kerja</option>
            <option value="lainnya">Operasional Lainnya</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Tanggal Transaksi *</label>
          <input type="date" name="tanggal_transaksi" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nominal Klaim (Rp) *</label>
          <input type="number" name="nominal" class="form-control" min="1000" step="500" placeholder="Contoh: 150000" required>
        </div>
        <div class="form-group">
          <label class="form-label">Bukti Struk / Kuitansi (Opsional)</label>
          <div class="custom-file-box">
            <input type="file" name="lampiran" id="lampiran" class="custom-file-input" accept=".jpg,.jpeg,.png,.pdf">
            <label for="lampiran" class="custom-file-label">
              <span class="custom-file-btn">Pilih Struk</span>
              <span class="custom-file-name" id="file-chosen-text">Belum ada file dipilih</span>
            </label>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Keterangan / Rincian Penggunaan *</label>
        <textarea name="keterangan" class="form-control" placeholder="Jelaskan keperluan transaksi secara jelas..." required></textarea>
      </div>

      <button type="submit" class="btn btn--primary">Kirim Pengajuan Klaim</button>
    </form>
  </div>

  <div class="info-box">
    <h4>SOP Pengajuan Reimbursement</h4>
    <p>1. Lampirkan foto struk/nota asli yang terbaca jelas (maksimal 2 MB).</p>
    <p>2. Pengajuan klaim maksimal diajukan <strong>14 hari</strong> setelah tanggal transaksi.</p>
    <p>3. Setelah berstatus <strong>Disetujui / Dicairkan</strong>, Anda dapat mencetak Voucher Bukti Pengeluaran Kas.</p>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">Riwayat Pengajuan Klaim Saya</h3>
    <span class="card__meta">Total <?= count($klaimList) ?> klaim tercatat</span>
  </div>

  <?php if (empty($klaimList)): ?>
    <p style="text-align:center;padding:32px;color:var(--color-slate-500);">Belum ada pengajuan reimbursement.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-corp">
        <thead>
          <tr>
            <th>Kode Klaim</th>
            <th>Tanggal</th>
            <th>Kategori</th>
            <th>Nominal</th>
            <th>Keterangan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($klaimList as $k): ?>
            <tr>
              <td><span class="ticket-card__code"><?= esc($k['kode_klaim']) ?></span></td>
              <td><?= formatTanggalIndo($k['tanggal_transaksi']) ?></td>
              <td><?= esc(labelKategoriReimburse($k['kategori'])) ?></td>
              <td><strong><?= formatRupiah($k['nominal']) ?></strong></td>
              <td style="max-width:240px;font-size:12px;">
                <?= esc($k['keterangan']) ?>
                <?php if (!empty($k['catatan_hr'])): ?>
                  <div style="color:#92400E;margin-top:3px;">Catatan HR: <?= esc($k['catatan_hr']) ?></div>
                <?php endif; ?>
              </td>
              <td><span class="<?= badgeStatusReimburse($k['status']) ?>"><?= esc(ucfirst($k['status'])) ?></span></td>
              <td>
                <div style="display:flex;gap:6px;">
                  <?php if (!empty($k['bukti_lampiran'])): ?>
                    <a href="../uploads/reimburse/<?= esc($k['bukti_lampiran']) ?>" target="_blank" class="btn btn--outline btn--sm">Struk</a>
                  <?php endif; ?>
                  <?php if (in_array($k['status'], ['disetujui', 'dibayarkan'], true)): ?>
                    <a href="cetak-reimburse.php?id=<?= $k['id'] ?>" target="_blank" class="btn btn--primary btn--sm">Voucher</a>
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
