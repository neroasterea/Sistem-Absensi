<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_lowongan') {
        $kode = 'JOB-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));
        $judul = trim($_POST['judul_posisi'] ?? '');
        $dept  = trim($_POST['departemen'] ?? '');
        $lok   = trim($_POST['lokasi'] ?? 'Jakarta Selatan (WFO)');
        $tipe  = trim($_POST['tipe_kerja'] ?? 'Full-Time');
        $kuota = max(1, (int)($_POST['kuota'] ?? 1));
        $desk  = trim($_POST['deskripsi'] ?? '');

        if ($judul && $dept) {
            $pdo->prepare("INSERT INTO rekrutmen_lowongan (kode_lowongan, judul_posisi, departemen, lokasi, tipe_kerja, kuota, deskripsi) VALUES (?,?,?,?,?,?,?)")
                ->execute([$kode, $judul, $dept, $lok, $tipe, $kuota, $desk]);
            catatAuditLog($pdo, 'Rekrutmen', 'Buat Lowongan', "Membuka lowongan {$judul} ({$dept}).");
            $_SESSION['flash_success'] = "Lowongan {$judul} berhasil dibuka.";
        }
        header('Location: rekrutmen.php');
        exit;
    }

    if ($aksi === 'tambah_pelamar') {
        $lowId = (int)($_POST['lowongan_id'] ?? 0);
        $nama  = trim($_POST['nama_pelamar'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telp  = trim($_POST['no_telepon'] ?? '');
        $pend  = trim($_POST['pendidikan'] ?? '');
        $exp   = (int)($_POST['pengalaman_tahun'] ?? 0);
        $cat   = trim($_POST['catatan_hr'] ?? '');

        if ($lowId > 0 && $nama && $email) {
            $pdo->prepare("INSERT INTO rekrutmen_pelamar (lowongan_id, nama_pelamar, email, no_telepon, pendidikan, pengalaman_tahun, catatan_hr) VALUES (?,?,?,?,?,?,?)")
                ->execute([$lowId, $nama, $email, $telp, $pend, $exp, $cat]);
            $_SESSION['flash_success'] = "Kandidat {$nama} berhasil ditambahkan ke pipeline rekrutmen.";
        }
        header('Location: rekrutmen.php');
        exit;
    }

    if ($aksi === 'ubah_status_pelamar') {
        $idP = (int)($_POST['id'] ?? 0);
        $st  = $_POST['status'] ?? 'Screening';
        $pdo->prepare("UPDATE rekrutmen_pelamar SET status = ? WHERE id = ?")->execute([$st, $idP]);
        catatAuditLog($pdo, 'Rekrutmen', 'Update Pipeline', "Mengubah status pelamar ID #{$idP} menjadi {$st}.");
        $_SESSION['flash_success'] = "Status kandidat berhasil diperbarui ke tahap {$st}.";
        header('Location: rekrutmen.php');
        exit;
    }

    if ($aksi === 'konversi_karyawan') {
        $idP = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT p.*, l.judul_posisi, l.departemen FROM rekrutmen_pelamar p JOIN rekrutmen_lowongan l ON p.lowongan_id = l.id WHERE p.id = ? LIMIT 1");
        $stmt->execute([$idP]);
        $pel = $stmt->fetch();

        if ($pel && !$pel['sudah_jadi_karyawan']) {
            // Cek email belum dipakai
            $cek = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $cek->execute([$pel['email']]);
            if ($cek->fetch()) {
                $_SESSION['flash_error'] = "Email {$pel['email']} sudah terdaftar sebagai karyawan.";
            } else {
                $nip = 'K' . date('ym') . rand(10, 99);
                $hash = password_hash('password123', PASSWORD_BCRYPT);
                $stmtIns = $pdo->prepare("INSERT INTO users (nip, nama, email, password, role, jabatan, departemen, no_telepon) VALUES (?,?,?,?,?,?,?,?)");
                $stmtIns->execute([$nip, $pel['nama_pelamar'], $pel['email'], $hash, 'karyawan', $pel['judul_posisi'], $pel['departemen'], $pel['no_telepon']]);
                $newUid = (int)$pdo->lastInsertId();

                $pdo->prepare("UPDATE rekrutmen_pelamar SET status = 'Diterima', sudah_jadi_karyawan = 1 WHERE id = ?")->execute([$idP]);
                kirimNotifikasi($pdo, $newUid, 'Selamat Bergabung!', "Akun HRIS Anda (NIP: {$nip}) telah aktif. Silakan lengkapi profil & cek jadwal onboarding.", 'profil.php');
                catatAuditLog($pdo, 'Rekrutmen', 'Konversi Karyawan', "Mengonversi pelamar {$pel['nama_pelamar']} menjadi karyawan aktif (NIP: {$nip}).");
                $_SESSION['flash_success'] = "Berhasil! {$pel['nama_pelamar']} resmi menjadi karyawan aktif dengan NIP {$nip} (Password default: password123).";
            }
        }
        header('Location: rekrutmen.php');
        exit;
    }
}

$lowongan = $pdo->query("SELECT l.*, (SELECT COUNT(*) FROM rekrutmen_pelamar p WHERE p.lowongan_id = l.id) as jml_pelamar FROM rekrutmen_lowongan l ORDER BY l.dibuat_pada DESC")->fetchAll();
$pelamar  = $pdo->query("SELECT p.*, l.judul_posisi, l.departemen FROM rekrutmen_pelamar p JOIN rekrutmen_lowongan l ON p.lowongan_id = l.id ORDER BY p.dibuat_pada DESC")->fetchAll();

$stages = ['Melamar', 'Screening', 'Interview', 'Offering', 'Diterima', 'Ditolak'];
$stageCounts = array_fill_keys($stages, 0);
foreach ($pelamar as $pl) {
    if (isset($stageCounts[$pl['status']])) $stageCounts[$pl['status']]++;
}

$pageTitle = 'Rekrutmen & Pelamar Kerja (ATS)';
$pageSubtitle = 'Applicant Tracking System — Kelola lowongan, pipeline interview, dan konversi 1-klik menjadi karyawan';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?><div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div><?php endif; ?>
<?php if ($flashError): ?><div class="alert alert--danger"><span><?= esc($flashError) ?></span></div><?php endif; ?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-card__label">Lowongan Aktif</div>
    <div class="kpi-card__val text-navy"><?= count(array_filter($lowongan, fn($l) => $l['status'] === 'Dibuka')) ?></div>
    <div class="kpi-card__sub">Posisi terbuka</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Total Kandidat</div>
    <div class="kpi-card__val text-primary"><?= count($pelamar) ?></div>
    <div class="kpi-card__sub">Dalam pipeline ATS</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Tahap Interview / Offering</div>
    <div class="kpi-card__val text-warning"><?= $stageCounts['Interview'] + $stageCounts['Offering'] ?></div>
    <div class="kpi-card__sub">Sedang diproses user/HR</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Kandidat Diterima</div>
    <div class="kpi-card__val text-success"><?= $stageCounts['Diterima'] ?></div>
    <div class="kpi-card__sub">Siap onboarding</div>
  </div>
</div>

<div class="form-card-layout">
  <div class="card-enterprise">
    <div class="card-enterprise__header"><h3 class="card-enterprise__title">Input Kandidat Pelamar Baru</h3></div>
    <form method="post">
      <input type="hidden" name="aksi" value="tambah_pelamar">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Posisi Dilamar *</label>
          <select name="lowongan_id" class="form-control" required>
            <?php foreach ($lowongan as $l): ?>
              <option value="<?= $l['id'] ?>"><?= esc($l['judul_posisi']) ?> (<?= esc($l['departemen']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Lengkap Kandidat *</label>
          <input type="text" name="nama_pelamar" class="form-control" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Email Kandidat *</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">No. WhatsApp / Telepon</label>
          <input type="text" name="no_telepon" class="form-control">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Pendidikan Terakhir</label>
          <input type="text" name="pendidikan" class="form-control" placeholder="S1 Teknik Informatika">
        </div>
        <div class="form-group">
          <label class="form-label">Pengalaman (Tahun)</label>
          <input type="number" name="pengalaman_tahun" class="form-control" min="0" value="1">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Catatan Screening HR</label>
        <input type="text" name="catatan_hr" class="form-control" placeholder="Portofolio bagus, ekspektasi gaji sesuai">
      </div>
      <button type="submit" class="btn btn--primary">Tambah ke Pipeline</button>
    </form>
  </div>

  <div class="card-enterprise">
    <div class="card-enterprise__header"><h3 class="card-enterprise__title">Buka Lowongan Baru</h3></div>
    <form method="post">
      <input type="hidden" name="aksi" value="tambah_lowongan">
      <div class="form-group">
        <label class="form-label">Judul Posisi *</label>
        <input type="text" name="judul_posisi" class="form-control" placeholder="UI/UX Designer" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Departemen *</label>
          <input type="text" name="departemen" class="form-control" placeholder="Teknologi Informasi" required>
        </div>
        <div class="form-group">
          <label class="form-label">Tipe Kerja</label>
          <select name="tipe_kerja" class="form-control">
            <option value="Full-Time">Full-Time</option>
            <option value="Kontrak">Kontrak</option>
            <option value="Magang">Magang</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Lokasi</label>
          <input type="text" name="lokasi" class="form-control" value="Jakarta Selatan (WFO)">
        </div>
        <div class="form-group">
          <label class="form-label">Kuota</label>
          <input type="number" name="kuota" class="form-control" min="1" value="1">
        </div>
      </div>
      <button type="submit" class="btn btn--outline" style="width:100%;">Publikasikan Lowongan</button>
    </form>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header"><h3 class="card-enterprise__title">Pipeline Kandidat &amp; 1-Klik Konversi Karyawan</h3></div>
  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Kandidat</th>
          <th>Posisi Dilamar</th>
          <th>Kualifikasi</th>
          <th>Tahap Pipeline</th>
          <th>Aksi / Konversi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pelamar as $p): ?>
          <tr>
            <td>
              <div style="font-weight:700;"><?= esc($p['nama_pelamar']) ?></div>
              <div style="font-size:11.5px;color:var(--color-slate-500);"><?= esc($p['email']) ?> &middot; <?= esc($p['no_telepon'] ?: '-') ?></div>
            </td>
            <td>
              <div style="font-weight:600;"><?= esc($p['judul_posisi']) ?></div>
              <div style="font-size:11.5px;color:var(--color-slate-500);"><?= esc($p['departemen']) ?></div>
            </td>
            <td style="font-size:12px;">
              <div><?= esc($p['pendidikan'] ?: '-') ?> (<?= (int)$p['pengalaman_tahun'] ?> thn)</div>
              <div style="color:var(--color-slate-500);"><?= esc($p['catatan_hr'] ?: '') ?></div>
            </td>
            <td>
              <form method="post" style="display:flex;gap:4px;">
                <input type="hidden" name="aksi" value="ubah_status_pelamar">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <select name="status" class="form-control" style="padding:4px 8px !important;font-size:12px !important;width:auto !important;" onchange="this.form.submit()">
                  <?php foreach ($stages as $st): ?>
                    <option value="<?= $st ?>" <?= $p['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
            <td>
              <?php if ($p['sudah_jadi_karyawan']): ?>
                <span class="badge badge--hadir">Sudah Jadi Karyawan</span>
              <?php elseif ($p['status'] === 'Diterima'): ?>
                <form method="post" data-confirm="Buat akun karyawan aktif secara otomatis untuk <?= esc($p['nama_pelamar']) ?>?">
                  <input type="hidden" name="aksi" value="konversi_karyawan">
                  <input type="hidden" name="id" value="<?= $p['id'] ?>">
                  <button type="submit" class="btn btn--accent btn--sm">1-Klik Jadikan Karyawan</button>
                </form>
              <?php else: ?>
                <span style="font-size:11.5px;color:var(--color-slate-400);">Ubah ke Diterima untuk konversi</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
