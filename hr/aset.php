<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_aset') {
        $kode     = strtoupper(trim($_POST['kode_aset'] ?? ''));
        $nama     = trim($_POST['nama_aset'] ?? '');
        $kategori = trim($_POST['kategori'] ?? 'Laptop');
        $sn       = trim($_POST['nomor_seri'] ?? '');
        $uid      = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null;
        $kondisi  = trim($_POST['kondisi'] ?? 'Baik');
        $catatan  = trim($_POST['catatan'] ?? '');
        $status   = $uid ? 'Dipinjam' : 'Tersedia';
        $tglSerah = $uid ? date('Y-m-d') : null;

        if ($kode && $nama) {
            $stmt = $pdo->prepare("INSERT INTO aset_perusahaan (kode_aset, nama_aset, kategori, nomor_seri, user_id, tanggal_serah, kondisi, status, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                                   ON DUPLICATE KEY UPDATE nama_aset=VALUES(nama_aset), kategori=VALUES(kategori), nomor_seri=VALUES(nomor_seri), user_id=VALUES(user_id), tanggal_serah=VALUES(tanggal_serah), kondisi=VALUES(kondisi), status=VALUES(status), catatan=VALUES(catatan)");
            $stmt->execute([$kode, $nama, $kategori, $sn, $uid, $tglSerah, $kondisi, $status, $catatan]);
            catatAuditLog($pdo, 'Aset', 'Simpan Aset', "Menambahkan/memperbarui aset {$kode} - {$nama} (Status: {$status}).");
            $_SESSION['flash_success'] = "Data aset {$kode} ({$nama}) berhasil disimpan.";
        }
        header('Location: aset.php');
        exit;
    }

    if ($aksi === 'kembalikan_aset') {
        $idAset = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE aset_perusahaan SET user_id = NULL, tanggal_serah = NULL, status = 'Tersedia' WHERE id = ?")->execute([$idAset]);
        catatAuditLog($pdo, 'Aset', 'Pengembalian Aset', "Mencatat pengembalian aset ID #{$idAset} ke gudang IT/GA.");
        $_SESSION['flash_success'] = "Aset berhasil dikembalikan ke stok Tersedia.";
        header('Location: aset.php');
        exit;
    }
}

$karyawan = $pdo->query("SELECT id, nip, nama, departemen FROM users WHERE role = 'karyawan' AND status_aktif = 1 ORDER BY nama ASC")->fetchAll();
$asetList = $pdo->query("SELECT a.*, u.nama as pemegang_nama, u.nip as pemegang_nip FROM aset_perusahaan a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.dibuat_pada DESC")->fetchAll();

$dipinjam = count(array_filter($asetList, fn($a) => $a['status'] === 'Dipinjam'));
$tersedia = count($asetList) - $dipinjam;

$pageTitle = 'Manajemen Aset & Inventaris Kantor';
$pageSubtitle = 'Pelacakan aset IT/operasional, pemegang aset, dan cetak Berita Acara Serah Terima (BAST)';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div>
<?php endif; ?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-card__label">Total Aset Terdaftar</div>
    <div class="kpi-card__val text-navy"><?= count($asetList) ?></div>
    <div class="kpi-card__sub">Unit inventaris perusahaan</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Sedang Dipinjam Karyawan</div>
    <div class="kpi-card__val text-primary"><?= $dipinjam ?></div>
    <div class="kpi-card__sub">Aktif digunakan operasional</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Tersedia di Gudang GA/IT</div>
    <div class="kpi-card__val text-success"><?= $tersedia ?></div>
    <div class="kpi-card__sub">Siap diserahterimakan</div>
  </div>
</div>

<div class="form-card-layout">
  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">Registrasi / Penyerahan Aset Baru</h3>
    </div>
    <form method="post">
      <input type="hidden" name="aksi" value="tambah_aset">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kode Aset *</label>
          <input type="text" name="kode_aset" class="form-control" placeholder="AST-IT-004" required>
        </div>
        <div class="form-group">
          <label class="form-label">Kategori *</label>
          <select name="kategori" class="form-control">
            <option value="Laptop">Laptop / Komputer</option>
            <option value="Smartphone">Smartphone / Tablet</option>
            <option value="Kendaraan">Kendaraan Operasional</option>
            <option value="Kartu Akses">Kartu Akses / Kunci</option>
            <option value="Lainnya">Inventaris Lainnya</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama / Tipe Aset *</label>
          <input type="text" name="nama_aset" class="form-control" placeholder="Dell Latitude 5430" required>
        </div>
        <div class="form-group">
          <label class="form-label">Nomor Seri (S/N)</label>
          <input type="text" name="nomor_seri" class="form-control" placeholder="SN-8829102">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Serahkan ke Karyawan (Opsional)</label>
          <select name="user_id" class="form-control">
            <option value="">-- Simpan di Gudang (Tersedia) --</option>
            <?php foreach ($karyawan as $k): ?>
              <option value="<?= $k['id'] ?>"><?= esc($k['nama']) ?> (<?= esc($k['nip']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Kondisi Fisik</label>
          <select name="kondisi" class="form-control">
            <option value="Baik">Baik</option>
            <option value="Perlu Servis">Perlu Servis</option>
            <option value="Rusak">Rusak</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Catatan / Kelengkapan</label>
        <input type="text" name="catatan" class="form-control" placeholder="Termasuk charger asli & tas laptop">
      </div>
      <button type="submit" class="btn btn--primary">Simpan Data Aset</button>
    </form>
  </div>

  <div class="info-box">
    <h4>SOP Pengelolaan Aset PT</h4>
    <p>1. Setiap penyerahan perangkat wajib disertai cetak <strong>Berita Acara Serah Terima (BAST)</strong>.</p>
    <p>2. Karyawan bertanggung jawab penuh atas keamanan dan kondisi aset selama masa peminjaman.</p>
    <p>3. Saat resign atau mutasi, aset wajib dikembalikan dan klik tombol <strong>Kembalikan</strong>.</p>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">Daftar Inventaris &amp; Pemegang Aset</h3>
  </div>
  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Kode &amp; Aset</th>
          <th>Kategori / S/N</th>
          <th>Pemegang Saat Ini</th>
          <th>Kondisi</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($asetList as $a): ?>
          <tr>
            <td>
              <span class="ticket-card__code"><?= esc($a['kode_aset']) ?></span>
              <div style="font-weight:700;margin-top:4px;"><?= esc($a['nama_aset']) ?></div>
            </td>
            <td>
              <div><?= esc($a['kategori']) ?></div>
              <div style="font-size:11px;color:var(--color-slate-500);">S/N: <?= esc($a['nomor_seri'] ?: '-') ?></div>
            </td>
            <td>
              <?php if ($a['pemegang_nama']): ?>
                <div style="font-weight:700;"><?= esc($a['pemegang_nama']) ?></div>
                <div style="font-size:11px;color:var(--color-slate-500);">Sejak <?= formatTanggalIndo($a['tanggal_serah']) ?></div>
              <?php else: ?>
                <span style="color:var(--color-slate-400);">- Gudang IT/GA -</span>
              <?php endif; ?>
            </td>
            <td><?= esc($a['kondisi']) ?></td>
            <td><span class="badge <?= $a['status'] === 'Dipinjam' ? 'badge--bekerja' : 'badge--hadir' ?>"><?= esc($a['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <?php if ($a['status'] === 'Dipinjam'): ?>
                  <a href="../karyawan/cetak-bast.php?id=<?= $a['id'] ?>" target="_blank" class="btn btn--outline btn--sm">Cetak BAST</a>
                  <form method="post" style="display:inline;" data-confirm="Catat pengembalian aset ini ke gudang?">
                    <input type="hidden" name="aksi" value="kembalikan_aset">
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                    <button type="submit" class="btn btn--danger btn--sm">Kembalikan</button>
                  </form>
                <?php else: ?>
                  <span style="font-size:11.5px;color:var(--color-slate-400);">Stok Gudang</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
