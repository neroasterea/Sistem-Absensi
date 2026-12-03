<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();

$errors = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

/* ==========================================================
   Tambah / Edit / Toggle Karyawan
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nip         = trim($_POST['nip'] ?? '');
        $nama        = trim($_POST['nama'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $password    = $_POST['password'] ?? 'password123';
        $role        = $_POST['role'] ?? 'karyawan';
        $jabatan     = trim($_POST['jabatan'] ?? '');
        $departemen  = trim($_POST['departemen'] ?? '');
        $noTelepon   = trim($_POST['no_telepon'] ?? '');
        $alamat      = trim($_POST['alamat'] ?? '');
        $kuotaCuti   = (int)($_POST['kuota_cuti'] ?? 12);

        if (empty($nip) || empty($nama) || empty($email)) {
            $errors[] = 'NIP, Nama Lengkap, dan Email wajib diisi.';
        } else {
            // Cek keunikan email & NIP
            $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? OR nip = ?');
            $cek->execute([$email, $nip]);
            if ($cek->fetchColumn() > 0) {
                $errors[] = 'Email atau NIP sudah digunakan oleh pegawai lain.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (nip, nama, email, password, role, jabatan, departemen, no_telepon, alamat, kuota_cuti, status_aktif) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
                $stmt->execute([$nip, $nama, $email, $hash, $role, $jabatan, $departemen, $noTelepon, $alamat, $kuotaCuti]);
                $_SESSION['flash_success'] = "Data pegawai {$nama} (NIP: {$nip}) berhasil ditambahkan ke sistem HRIS.";
                header('Location: karyawan.php');
                exit;
            }
        }
    } elseif ($aksi === 'edit') {
        $id          = (int)($_POST['user_id'] ?? 0);
        $nip         = trim($_POST['nip'] ?? '');
        $nama        = trim($_POST['nama'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $role        = $_POST['role'] ?? 'karyawan';
        $jabatan     = trim($_POST['jabatan'] ?? '');
        $departemen  = trim($_POST['departemen'] ?? '');
        $noTelepon   = trim($_POST['no_telepon'] ?? '');
        $alamat      = trim($_POST['alamat'] ?? '');
        $kuotaCuti   = (int)($_POST['kuota_cuti'] ?? 12);
        $password    = $_POST['password'] ?? '';

        if ($id <= 0 || empty($nip) || empty($nama) || empty($email)) {
            $errors[] = 'ID pegawai tidak valid atau kolom wajib masih kosong.';
        } else {
            // Cek apakah email/nip kembar dengan akun lain
            $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE (email = ? OR nip = ?) AND id != ?');
            $cek->execute([$email, $nip, $id]);
            if ($cek->fetchColumn() > 0) {
                $errors[] = 'Email atau NIP sudah terdaftar di pegawai lain.';
            } else {
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('UPDATE users SET nip=?, nama=?, email=?, password=?, role=?, jabatan=?, departemen=?, no_telepon=?, alamat=?, kuota_cuti=? WHERE id=?');
                    $stmt->execute([$nip, $nama, $email, $hash, $role, $jabatan, $departemen, $noTelepon, $alamat, $kuotaCuti, $id]);
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET nip=?, nama=?, email=?, role=?, jabatan=?, departemen=?, no_telepon=?, alamat=?, kuota_cuti=? WHERE id=?');
                    $stmt->execute([$nip, $nama, $email, $role, $jabatan, $departemen, $noTelepon, $alamat, $kuotaCuti, $id]);
                }
                $_SESSION['flash_success'] = "Pembaruan data pegawai {$nama} berhasil disimpan.";
                header('Location: karyawan.php');
                exit;
            }
        }
    } elseif ($aksi === 'toggle_status') {
        $id = (int)($_POST['user_id'] ?? 0);
        if ($id > 0 && $id !== (int)$user['id']) {
            $stmt = $pdo->prepare('UPDATE users SET status_aktif = 1 - status_aktif WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = "Status aktif pegawai berhasil diperbarui.";
        }
        header('Location: karyawan.php');
        exit;
    }
}

/* ==========================================================
   Daftar Pegawai & Filter
   ========================================================== */
$filterDepartemen = trim($_GET['dept'] ?? '');
$filterCari       = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM users WHERE 1=1 ";
$params = [];

if ($filterDepartemen !== '') {
    $sql .= " AND departemen = ? ";
    $params[] = $filterDepartemen;
}
if ($filterCari !== '') {
    $sql .= " AND (nama LIKE ? OR nip LIKE ? OR email LIKE ? OR jabatan LIKE ?) ";
    $searchWild = '%' . $filterCari . '%';
    $params[] = $searchWild;
    $params[] = $searchWild;
    $params[] = $searchWild;
    $params[] = $searchWild;
}
$sql .= " ORDER BY status_aktif DESC, nama ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarPegawai = $stmt->fetchAll();

// Daftar departemen untuk dropdown
$departemenList = $pdo->query("SELECT DISTINCT departemen FROM users WHERE departemen IS NOT NULL AND departemen != '' ORDER BY departemen ASC")->fetchAll(PDO::FETCH_COLUMN);

// Ringkasan KPI
$totalPegawai = count($daftarPegawai);
$totalAktif   = $pdo->query("SELECT COUNT(*) FROM users WHERE status_aktif = 1")->fetchColumn();
$totalNonAktif= $pdo->query("SELECT COUNT(*) FROM users WHERE status_aktif = 0")->fetchColumn();

$pageTitle = 'Master Data Karyawan & Pegawai';
$pageSubtitle = 'Manajemen basis data pegawai, penetapan hak akses, jabatan, dan alokasi cuti tahunan';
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

<?php if (!empty($errors)): ?>
  <div class="alert alert--danger">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="8" x2="12" y2="12"></line>
      <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <div>
      <?php foreach ($errors as $e): ?>
        <div><?= esc($e) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- KPI Grid -->
<div class="kpi-grid" style="margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-card__label">Total Pegawai Terdaftar</div>
    <div class="kpi-card__val text-navy"><?= $totalPegawai ?></div>
    <div class="kpi-card__sub">Keseluruhan akun sistem</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Pegawai Aktif</div>
    <div class="kpi-card__val text-success"><?= $totalAktif ?></div>
    <div class="kpi-card__sub">Dapat melakukan presensi</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Non-Aktif / Resigned</div>
    <div class="kpi-card__val text-danger"><?= $totalNonAktif ?></div>
    <div class="kpi-card__sub">Akses login ditangguhkan</div>
  </div>
</div>

<!-- Toolbar Aksi & Filter -->
<div class="card-enterprise" style="margin-bottom:20px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
    <form method="get" class="filter-bar-corp" style="margin-bottom:0;flex:1;">
      <div class="filter-group">
        <label>Pencarian</label>
        <input type="text" name="q" value="<?= esc($filterCari) ?>" class="form-control" placeholder="Cari nama, NIP, email..." style="width:220px;">
      </div>
      <div class="filter-group">
        <label>Departemen</label>
        <select name="dept" class="form-control">
          <option value="">-- Semua Departemen --</option>
          <?php foreach ($departemenList as $d): ?>
            <option value="<?= esc($d) ?>" <?= $filterDepartemen === $d ? 'selected' : '' ?>><?= esc($d) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:8px;align-self:flex-end;">
        <button type="submit" class="btn btn--primary btn--sm">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          Filter
        </button>
        <?php if ($filterCari !== '' || $filterDepartemen !== ''): ?>
          <a href="karyawan.php" class="btn btn--outline btn--sm">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <div>
      <button type="button" class="btn btn--primary" onclick="bukaModalTambah()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Tambah Pegawai Baru
      </button>
    </div>
  </div>
</div>

<!-- Tabel Master Data Karyawan -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Daftar Induk Pegawai & Karyawan</h3>
      <p class="card-enterprise__subtitle">Menampilkan <?= count($daftarPegawai) ?> pegawai aktif dan non-aktif</p>
    </div>
  </div>

  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Pegawai</th>
          <th>Jabatan & Dept</th>
          <th>Kontak</th>
          <th>Hak Akses</th>
          <th>Kuota Cuti</th>
          <th>Status</th>
          <th style="text-align:right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($daftarPegawai)): ?>
          <tr><td colspan="7" class="data-table__empty">Tidak ada data pegawai yang sesuai kriteria pencarian.</td></tr>
        <?php else: foreach ($daftarPegawai as $p): ?>
          <tr style="<?= $p['status_aktif'] == 0 ? 'background:#F8FAFC;opacity:0.75;' : '' ?>">
            <td>
              <div class="user-cell">
                <div class="user-cell__avatar"><?= esc(strtoupper(substr($p['nama'], 0, 1))) ?></div>
                <div>
                  <div class="user-cell__name"><?= esc($p['nama']) ?></div>
                  <div class="user-cell__sub">NIP: <?= esc($p['nip']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600;color:var(--corp-navy);font-size:13px;"><?= esc($p['jabatan'] ?: 'Staff') ?></div>
              <div style="font-size:12px;color:var(--corp-muted);"><?= esc($p['departemen'] ?: '-') ?></div>
            </td>
            <td>
              <div style="font-size:12px;color:var(--corp-slate);"><?= esc($p['email']) ?></div>
              <div style="font-size:11px;color:var(--corp-muted);"><?= esc($p['no_telepon'] ?: '-') ?></div>
            </td>
            <td>
              <span class="badge" style="<?= $p['role'] === 'hr' ? 'background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;' : 'background:#F1F5F9;color:#475569;border:1px solid #CBD5E1;' ?>">
                <?= $p['role'] === 'hr' ? 'HR / Personalia' : 'Karyawan' ?>
              </span>
            </td>
            <td>
              <strong style="color:var(--corp-navy);"><?= (int)$p['kuota_cuti'] ?></strong> <span style="font-size:11px;color:var(--corp-muted);">Hari</span>
            </td>
            <td>
              <?php if ($p['status_aktif'] == 1): ?>
                <span class="badge badge--success">Aktif</span>
              <?php else: ?>
                <span class="badge badge--danger">Non-Aktif</span>
              <?php endif; ?>
            </td>
            <td style="text-align:right;white-space:nowrap;">
              <?php if ($p['role'] === 'karyawan'): ?>
                <a href="detail-karyawan.php?id=<?= $p['id'] ?>" class="btn btn--primary btn--sm" title="Lihat Profil 360 Derajat">360&deg;</a>
              <?php endif; ?>
              <button type="button" class="btn btn--outline btn--sm" onclick='bukaModalEdit(<?= json_encode($p) ?>)' title="Ubah Data">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                Edit
              </button>
              <?php if ((int)$p['id'] !== (int)$user['id']): ?>
                <form method="post" style="display:inline-block;" onsubmit="return confirm('Konfirmasi: Ubah status keaktifan <?= esc(addslashes($p['nama'])) ?>?');">
                  <input type="hidden" name="aksi" value="toggle_status">
                  <input type="hidden" name="user_id" value="<?= $p['id'] ?>">
                  <button type="submit" class="btn <?= $p['status_aktif'] == 1 ? 'btn--danger' : 'btn--outline' ?> btn--sm" style="padding:6px 8px;" title="<?= $p['status_aktif'] == 1 ? 'Non-aktifkan Pegawai' : 'Aktifkan Kembali' ?>">
                    <?= $p['status_aktif'] == 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Form Pegawai (Tambah / Edit) -->
<div id="modalPegawai" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:999;align-items:center;justify-content:center;padding:16px;">
  <div class="modal-dark-box" style="background:#fff;border-radius:12px;max-width:600px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 20px 25px -5px rgba(0,0,0,0.2);">
    <div style="padding:20px 24px;border-bottom:1px solid var(--corp-border);display:flex;justify-content:space-between;align-items:center;">
      <h3 id="modalTitle" style="font-size:17px;font-weight:700;color:var(--corp-navy);margin:0;">Tambah Pegawai Baru</h3>
      <button type="button" onclick="tutupModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--corp-muted);">&times;</button>
    </div>
    
    <form method="post" style="padding:20px 24px;">
      <input type="hidden" name="aksi" id="formAksi" value="tambah">
      <input type="hidden" name="user_id" id="formUserId" value="">

      <div class="grid" style="grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Nomor Induk Pegawai (NIP) *</label>
          <input type="text" name="nip" id="formNip" class="form-control" placeholder="Contoh: IT-002" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Nama Lengkap Pegawai *</label>
          <input type="text" name="nama" id="formNama" class="form-control" placeholder="Nama lengkap & gelar" required>
        </div>
      </div>

      <div class="grid" style="grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Alamat Email *</label>
          <input type="email" name="email" id="formEmail" class="form-control" placeholder="email@perusahaan.com" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Hak Akses Sistem *</label>
          <select name="role" id="formRole" class="form-control" required>
            <option value="karyawan">Karyawan (Portal Self-Service)</option>
            <option value="hr">HR / Personalia (Manajemen)</option>
          </select>
        </div>
      </div>

      <div class="grid" style="grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Divisi / Departemen</label>
          <input type="text" name="departemen" id="formDept" class="form-control" placeholder="Contoh: Information Technology">
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Jabatan Struktural</label>
          <input type="text" name="jabatan" id="formJabatan" class="form-control" placeholder="Contoh: Senior Developer">
        </div>
      </div>

      <div class="grid" style="grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">No. Telepon / WhatsApp</label>
          <input type="text" name="no_telepon" id="formTelp" class="form-control" placeholder="08xxxxxxxxxx">
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Alokasi Kuota Cuti Tahunan (Hari)</label>
          <input type="number" name="kuota_cuti" id="formKuota" class="form-control" value="12" min="0" max="60">
        </div>
      </div>

      <div class="form-group" style="margin-bottom:14px;">
        <label class="form-label">Alamat Domisili Karyawan</label>
        <textarea name="alamat" id="formAlamat" class="form-control" rows="2" placeholder="Alamat tempat tinggal..."></textarea>
      </div>

      <div class="form-group" style="margin-bottom:20px;">
        <label class="form-label" id="labelPass">Kata Sandi Akun</label>
        <input type="password" name="password" id="formPassword" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
        <small style="color:var(--corp-muted);font-size:11px;" id="hintPass">Untuk pegawai baru, default kata sandi adalah 'password123' jika tidak diisi.</small>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:14px;border-top:1px solid var(--corp-border);">
        <button type="button" onclick="tutupModal()" class="btn btn--outline">Batal</button>
        <button type="submit" class="btn btn--primary">Simpan Data Pegawai</button>
      </div>
    </form>
  </div>
</div>

<script>
function bukaModalTambah() {
  document.getElementById('modalTitle').textContent = 'Tambah Pegawai Baru';
  document.getElementById('formAksi').value = 'tambah';
  document.getElementById('formUserId').value = '';
  document.getElementById('formNip').value = '';
  document.getElementById('formNama').value = '';
  document.getElementById('formEmail').value = '';
  document.getElementById('formRole').value = 'karyawan';
  document.getElementById('formDept').value = '';
  document.getElementById('formJabatan').value = '';
  document.getElementById('formTelp').value = '';
  document.getElementById('formKuota').value = '12';
  document.getElementById('formAlamat').value = '';
  document.getElementById('formPassword').value = '';
  document.getElementById('labelPass').textContent = 'Kata Sandi Akun (Opsional)';
  document.getElementById('hintPass').textContent = 'Kosongkan untuk menggunakan kata sandi default: password123';
  document.getElementById('modalPegawai').style.display = 'flex';
}

function bukaModalEdit(p) {
  document.getElementById('modalTitle').textContent = 'Edit Data Pegawai - ' + p.nama;
  document.getElementById('formAksi').value = 'edit';
  document.getElementById('formUserId').value = p.id;
  document.getElementById('formNip').value = p.nip || '';
  document.getElementById('formNama').value = p.nama || '';
  document.getElementById('formEmail').value = p.email || '';
  document.getElementById('formRole').value = p.role || 'karyawan';
  document.getElementById('formDept').value = p.departemen || '';
  document.getElementById('formJabatan').value = p.jabatan || '';
  document.getElementById('formTelp').value = p.no_telepon || '';
  document.getElementById('formKuota').value = p.kuota_cuti || 12;
  document.getElementById('formAlamat').value = p.alamat || '';
  document.getElementById('formPassword').value = '';
  document.getElementById('labelPass').textContent = 'Ganti Kata Sandi (Opsional)';
  document.getElementById('hintPass').textContent = 'Kosongkan kolom sandi jika tidak berniat mengubah kata sandi pegawai ini.';
  document.getElementById('modalPegawai').style.display = 'flex';
}

function tutupModal() {
  document.getElementById('modalPegawai').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
