<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah_program') {
        $kode = 'TRN-' . date('Ym') . '-' . rand(10, 99);
        $judul = trim($_POST['judul_training'] ?? '');
        $peny  = trim($_POST['penyelenggara'] ?? '');
        $mulai = trim($_POST['tanggal_mulai'] ?? date('Y-m-d'));
        $selesai = trim($_POST['tanggal_selesai'] ?? $mulai);
        $kat   = trim($_POST['kategori'] ?? 'Teknis');
        if ($judul && $peny) {
            $pdo->prepare("INSERT INTO training_program (kode_training, judul_training, penyelenggara, tanggal_mulai, tanggal_selesai, kategori) VALUES (?,?,?,?,?,?)")
                ->execute([$kode, $judul, $peny, $mulai, $selesai, $kat]);
            catatAuditLog($pdo, 'Training', 'Buat Program', "Menambahkan program training {$judul}.");
            $_SESSION['flash_success'] = "Program pelatihan {$judul} berhasil ditambahkan.";
        }
        header('Location: training.php');
        exit;
    }

    if ($aksi === 'daftarkan_peserta') {
        $tId = (int)($_POST['training_id'] ?? 0);
        $uId = (int)($_POST['user_id'] ?? 0);
        if ($tId > 0 && $uId > 0) {
            $pdo->prepare("INSERT IGNORE INTO training_peserta (training_id, user_id) VALUES (?, ?)")->execute([$tId, $uId]);
            kirimNotifikasi($pdo, $uId, 'Penugasan Training Baru', 'Anda telah didaftarkan pada program pelatihan/sertifikasi perusahaan.', 'karyawan/training.php');
            $_SESSION['flash_success'] = "Karyawan berhasil didaftarkan ke program training.";
        }
        header('Location: training.php');
        exit;
    }

    if ($aksi === 'terbitkan_sertifikat') {
        $tpId = (int)($_POST['id'] ?? 0);
        $noSert = 'CERT-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $berlaku = date('Y-m-d', strtotime('+2 years'));
        $pdo->prepare("UPDATE training_peserta SET status = 'Lulus', nomor_sertifikat = ?, berlaku_hingga = ? WHERE id = ?")
            ->execute([$noSert, $berlaku, $tpId]);
        $_SESSION['flash_success'] = "Peserta dinyatakan LULUS dan sertifikat {$noSert} diterbitkan.";
        header('Location: training.php');
        exit;
    }
}

$programs = $pdo->query("SELECT * FROM training_program ORDER BY tanggal_mulai DESC")->fetchAll();
$karyawan = $pdo->query("SELECT id, nip, nama, departemen FROM users WHERE role='karyawan' AND status_aktif=1 ORDER BY nama ASC")->fetchAll();
$peserta  = $pdo->query("SELECT tp.*, t.judul_training, t.kode_training, u.nama, u.nip, u.departemen FROM training_peserta tp JOIN training_program t ON tp.training_id=t.id JOIN users u ON tp.user_id=u.id ORDER BY tp.dibuat_pada DESC")->fetchAll();

$pageTitle = 'Pelatihan, Sertifikasi & LMS';
$pageSubtitle = 'Manajemen program pengembangan SDM, peserta training, dan penerbitan sertifikat kompetensi';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?><div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div><?php endif; ?>

<div class="form-card-layout">
  <div class="card-enterprise">
    <div class="card-enterprise__header"><h3 class="card-enterprise__title">Buat Program Pelatihan / Sertifikasi</h3></div>
    <form method="post">
      <input type="hidden" name="aksi" value="tambah_program">
      <div class="form-group">
        <label class="form-label">Judul Pelatihan *</label>
        <input type="text" name="judul_training" class="form-control" placeholder="Contoh: Cloud Architecture & Security" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Penyelenggara / Vendor *</label>
          <input type="text" name="penyelenggara" class="form-control" placeholder="Internal HR / AWS Training" required>
        </div>
        <div class="form-group">
          <label class="form-label">Kategori</label>
          <select name="kategori" class="form-control">
            <option value="Teknis">Teknis / IT</option>
            <option value="Soft Skill">Soft Skill</option>
            <option value="Leadership">Leadership</option>
            <option value="K3 / Compliance">K3 / Compliance</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Tanggal Mulai</label>
          <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Tanggal Selesai</label>
          <input type="date" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>
      <button type="submit" class="btn btn--primary">Simpan Program Training</button>
    </form>
  </div>

  <div class="card-enterprise">
    <div class="card-enterprise__header"><h3 class="card-enterprise__title">Daftarkan Peserta Training</h3></div>
    <form method="post">
      <input type="hidden" name="aksi" value="daftarkan_peserta">
      <div class="form-group">
        <label class="form-label">Pilih Program Training *</label>
        <select name="training_id" class="form-control" required>
          <?php foreach ($programs as $pr): ?>
            <option value="<?= $pr['id'] ?>">[<?= esc($pr['kode_training']) ?>] <?= esc($pr['judul_training']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Pilih Karyawan *</label>
        <select name="user_id" class="form-control" required>
          <?php foreach ($karyawan as $k): ?>
            <option value="<?= $k['id'] ?>"><?= esc($k['nama']) ?> (<?= esc($k['departemen']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn--outline" style="width:100%;">Daftarkan Peserta</button>
    </form>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header"><h3 class="card-enterprise__title">Daftar Peserta &amp; Sertifikasi Karyawan</h3></div>
  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Program Pelatihan</th>
          <th>Status</th>
          <th>No. Sertifikat &amp; Masa Berlaku</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($peserta as $ps): ?>
          <tr>
            <td><strong><?= esc($ps['nama']) ?></strong> <span style="font-size:11.5px;color:var(--color-slate-500);">(<?= esc($ps['nip']) ?>)</span></td>
            <td><?= esc($ps['judul_training']) ?></td>
            <td><span class="badge <?= $ps['status'] === 'Lulus' ? 'badge--hadir' : 'badge--bekerja' ?>"><?= esc($ps['status']) ?></span></td>
            <td style="font-size:12px;">
              <?php if ($ps['nomor_sertifikat']): ?>
                <span class="ticket-card__code"><?= esc($ps['nomor_sertifikat']) ?></span>
                <div style="color:var(--color-slate-500);margin-top:3px;">Berlaku s.d. <?= formatTanggalIndo($ps['berlaku_hingga']) ?></div>
              <?php else: ?>
                <span style="color:var(--color-slate-400);">-</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($ps['status'] !== 'Lulus'): ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="aksi" value="terbitkan_sertifikat">
                  <input type="hidden" name="id" value="<?= $ps['id'] ?>">
                  <button type="submit" class="btn btn--accent btn--sm">Luluskan &amp; Terbitkan Sertifikat</button>
                </form>
              <?php else: ?>
                <span style="color:#059669;font-size:12px;font-weight:600;">Tersertifikasi</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
