<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah_dokumen') {
        $uId   = (int)($_POST['user_id'] ?? 0);
        $judul = trim($_POST['judul_dokumen'] ?? '');
        $jenis = trim($_POST['jenis_dokumen'] ?? 'PKWT');
        $nomor = trim($_POST['nomor_dokumen'] ?? '');
        $berlaku = !empty($_POST['tanggal_berlaku']) ? trim($_POST['tanggal_berlaku']) : null;

        $namaFile = null;
        if (!empty($_FILES['file_dokumen']['name'])) {
            $ext = strtolower(pathinfo($_FILES['file_dokumen']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf','jpg','jpeg','png'], true)) {
                $dir = __DIR__ . '/../uploads/dokumen';
                if (!is_dir($dir)) @mkdir($dir, 0777, true);
                $namaFile = 'dok_' . $uId . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $dir . '/' . $namaFile);
            }
        }

        if ($uId > 0 && $judul) {
            $pdo->prepare("INSERT INTO dokumen_karyawan (user_id, judul_dokumen, jenis_dokumen, nomor_dokumen, tanggal_berlaku, nama_file) VALUES (?,?,?,?,?,?)")
                ->execute([$uId, $judul, $jenis, $nomor, $berlaku, $namaFile]);
            catatAuditLog($pdo, 'Dokumen', 'Upload Dokumen', "Menambahkan dokumen {$jenis}: {$judul} untuk karyawan ID #{$uId}.");
            $_SESSION['flash_success'] = "Dokumen {$judul} berhasil disimpan ke brankas digital.";
        }
        header('Location: dokumen.php');
        exit;
    }

    if ($aksi === 'hapus_dokumen') {
        $idD = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM dokumen_karyawan WHERE id = ?")->execute([$idD]);
        $_SESSION['flash_success'] = "Dokumen berhasil dihapus.";
        header('Location: dokumen.php');
        exit;
    }
}

$karyawan = $pdo->query("SELECT id, nip, nama, departemen FROM users WHERE role='karyawan' AND status_aktif=1 ORDER BY nama ASC")->fetchAll();
$dokList  = $pdo->query("SELECT d.*, u.nama, u.nip, u.departemen FROM dokumen_karyawan d JOIN users u ON d.user_id = u.id ORDER BY d.dibuat_pada DESC")->fetchAll();

// Cek kontrak yang habis dalam 30 hari
$expiringSoon = array_filter($dokList, function ($d) {
    if (empty($d['tanggal_berlaku'])) return false;
    $diff = (strtotime($d['tanggal_berlaku']) - strtotime(date('Y-m-d'))) / 86400;
    return $diff <= 30;
});

$pageTitle = 'Brankas Dokumen & Kontrak Kerja';
$pageSubtitle = 'Arsip digital PKWT/PKWTT, KTP, NPWP, dan pemantauan otomatis masa berakhir kontrak kerja';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?><div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div><?php endif; ?>

<?php if (!empty($expiringSoon)): ?>
  <div class="alert alert--warning" style="display:flex;align-items:center;gap:12px;">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
    <span><strong>Peringatan Kontrak Kerja:</strong> Terdapat <strong><?= count($expiringSoon) ?> dokumen/kontrak</strong> yang akan berakhir dalam 30 hari ke depan atau sudah jatuh tempo!</span>
  </div>
<?php endif; ?>

<div class="form-card-layout">
  <div class="card-enterprise">
    <div class="card-enterprise__header"><h3 class="card-enterprise__title">Simpan Dokumen / Kontrak Baru</h3></div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="aksi" value="tambah_dokumen">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Karyawan *</label>
          <select name="user_id" class="form-control" required>
            <?php foreach ($karyawan as $k): ?>
              <option value="<?= $k['id'] ?>"><?= esc($k['nama']) ?> (<?= esc($k['nip']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Jenis Dokumen *</label>
          <select name="jenis_dokumen" class="form-control">
            <option value="PKWT">Kontrak Kerja (PKWT)</option>
            <option value="PKWTT">SK Karyawan Tetap (PKWTT)</option>
            <option value="KTP">KTP / Identitas</option>
            <option value="NPWP">NPWP</option>
            <option value="Ijazah">Ijazah Terakhir</option>
            <option value="SP">Surat Peringatan (SP)</option>
            <option value="Lainnya">Lainnya</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Judul Dokumen *</label>
          <input type="text" name="judul_dokumen" class="form-control" placeholder="Perpanjangan PKWT 2027" required>
        </div>
        <div class="form-group">
          <label class="form-label">Nomor Dokumen</label>
          <input type="text" name="nomor_dokumen" class="form-control" placeholder="HR/PKWT/2026/015">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Berlaku Hingga (Kosongkan jika permanen)</label>
          <input type="date" name="tanggal_berlaku" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">File Lampiran (PDF/JPG/PNG)</label>
          <input type="file" name="file_dokumen" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
        </div>
      </div>
      <button type="submit" class="btn btn--primary">Simpan ke Brankas Digital</button>
    </form>
  </div>

  <div class="info-box">
    <h4>Keamanan Arsip HRD</h4>
    <p>1. Simpan seluruh kontrak PKWT beserta tanggal berakhirnya agar HR mendapat peringatan otomatis 30 hari sebelum jatuh tempo.</p>
    <p>2. Dokumen terhubung langsung ke profil <strong>360° Detail Karyawan</strong>.</p>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header"><h3 class="card-enterprise__title">Daftar Arsip Dokumen Karyawan</h3></div>
  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr><th>Karyawan</th><th>Jenis &amp; Nomor</th><th>Judul Dokumen</th><th>Masa Berlaku</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($dokList as $d):
          $daysLeft = !empty($d['tanggal_berlaku']) ? (int)ceil((strtotime($d['tanggal_berlaku']) - strtotime(date('Y-m-d'))) / 86400) : null;
        ?>
          <tr>
            <td><strong><?= esc($d['nama']) ?></strong><div style="font-size:11px;color:var(--color-slate-500);"><?= esc($d['nip']) ?></div></td>
            <td><span class="badge badge--bekerja"><?= esc($d['jenis_dokumen']) ?></span> <span style="font-size:11.5px;color:var(--color-slate-500);"><?= esc($d['nomor_dokumen'] ?: '-') ?></span></td>
            <td><?= esc($d['judul_dokumen']) ?></td>
            <td>
              <?php if ($d['tanggal_berlaku']): ?>
                <strong><?= formatTanggalIndo($d['tanggal_berlaku']) ?></strong>
                <?php if ($daysLeft <= 30): ?>
                  <span class="badge badge--ditolak" style="margin-left:4px;"><?= $daysLeft < 0 ? 'Expired' : "{$daysLeft} hari lagi" ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span style="color:#059669;font-size:12px;font-weight:600;">Permanen</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px;">
                <?php if ($d['nama_file']): ?>
                  <a href="../uploads/dokumen/<?= esc($d['nama_file']) ?>" target="_blank" class="btn btn--outline btn--sm">Lihat File</a>
                <?php endif; ?>
                <form method="post" style="display:inline;" data-confirm="Hapus dokumen ini?">
                  <input type="hidden" name="aksi" value="hapus_dokumen">
                  <input type="hidden" name="id" value="<?= $d['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
