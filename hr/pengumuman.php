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
   Tambah / Edit / Hapus Memo Kebijakan
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $judul    = trim($_POST['judul'] ?? '');
        $kategori = trim($_POST['kategori'] ?? 'Kebijakan');
        $isi      = trim($_POST['isi'] ?? '');

        if (empty($judul) || empty($isi)) {
            $errors[] = 'Judul memo dan isi kebijakan wajib diisi.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO pengumuman (judul, isi, kategori, dibuat_oleh, status_aktif) VALUES (?, ?, ?, ?, 1)');
            $stmt->execute([$judul, $isi, $kategori, $user['id']]);
            $_SESSION['flash_success'] = 'Internal Memo / Kebijakan berhasil diterbitkan ke seluruh karyawan.';
            header('Location: pengumuman.php');
            exit;
        }
    } elseif ($aksi === 'toggle_status') {
        $id = (int)($_POST['memo_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE pengumuman SET status_aktif = 1 - status_aktif WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = 'Status publikasi memo berhasil diubah.';
        }
        header('Location: pengumuman.php');
        exit;
    } elseif ($aksi === 'hapus') {
        $id = (int)($_POST['memo_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM pengumuman WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = 'Internal memo berhasil dihapus dari arsip.';
        }
        header('Location: pengumuman.php');
        exit;
    }
}

/* ==========================================================
   Ambil Seluruh Data Pengumuman
   ========================================================== */
$stmt = $pdo->query("SELECT p.*, u.nama AS pembuat 
                     FROM pengumuman p 
                     JOIN users u ON u.id = p.dibuat_oleh 
                     ORDER BY p.dibuat_pada DESC");
$daftarPengumuman = $stmt->fetchAll();

$pageTitle = 'Memo Internal & Kebijakan Perusahaan';
$pageSubtitle = 'Publikasikan surat edaran, tata tertib operasional, dan pengumuman resmi direksi';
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

<div class="grid grid--sidebar" style="gap:24px;">
  <!-- Form Penerbitan Memo Baru -->
  <div>
    <div class="card-enterprise">
      <div class="card-enterprise__header">
        <div>
          <h3 class="card-enterprise__title">Buat Memo / Edaran Baru</h3>
          <p class="card-enterprise__subtitle">Otomatis tampil pada dashboard karyawan</p>
        </div>
      </div>

      <form method="post">
        <input type="hidden" name="aksi" value="tambah">

        <div class="form-group">
          <label class="form-label">Kategori Informasi *</label>
          <select name="kategori" class="form-control" required>
            <option value="Kebijakan">Kebijakan / SOP Perusahaan</option>
            <option value="Operasional">Pengumuman Operasional & Libur</option>
            <option value="Urgent">Pemberitahuan Mendesak / Urgent</option>
            <option value="Event">Agenda & Kegiatan Internal</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Judul Surat Edaran / Memo *</label>
          <input type="text" name="judul" class="form-control" placeholder="Contoh: Kebijakan Jam Kerja Fleksibel dan Lembur 2026" required>
        </div>

        <div class="form-group">
          <label class="form-label">Isi Arahan / Kebijakan Resmi *</label>
          <textarea name="isi" class="form-control" rows="6" placeholder="Tuliskan poin-poin surat edaran atau instruksi direksi..." required></textarea>
        </div>

        <button type="submit" class="btn btn--primary" style="width:100%;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
          Terbitkan Memo ke Seluruh Pegawai
        </button>
      </form>
    </div>
  </div>

  <!-- Arsip Memo Perusahaan -->
  <div>
    <div class="card-enterprise">
      <div class="card-enterprise__header">
        <div>
          <h3 class="card-enterprise__title">Arsip Surat Edaran & Pengumuman</h3>
          <p class="card-enterprise__subtitle">Daftar publikasi dan riwayat memo internal</p>
        </div>
      </div>

      <?php if (empty($daftarPengumuman)): ?>
        <div class="empty-state">
          <div style="font-weight:600;font-size:15px;color:var(--corp-slate);">Belum Ada Memo Diterbitkan</div>
          <p style="color:var(--corp-muted);font-size:13px;margin-top:4px;">Gunakan formulir di sebelah kiri untuk menerbitkan surat edaran pertama.</p>
        </div>
      <?php else: foreach ($daftarPengumuman as $m): ?>
        <div style="padding:16px;border:1px solid var(--corp-border);border-radius:8px;margin-bottom:14px;background:<?= $m['status_aktif'] ? '#FFFFFF' : '#F8FAFC' ?>;">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px;">
            <div>
              <span class="badge" style="background:#EFF6FF;color:var(--corp-primary);font-size:11px;margin-bottom:6px;display:inline-block;">
                <?= esc($m['kategori']) ?>
              </span>
              <h4 style="font-size:15px;font-weight:700;color:var(--corp-navy);margin:0;"><?= esc($m['judul']) ?></h4>
            </div>
            <div>
              <?php if ($m['status_aktif']): ?>
                <span class="badge badge--success">Tayang</span>
              <?php else: ?>
                <span class="badge badge--danger">Non-Aktif</span>
              <?php endif; ?>
            </div>
          </div>

          <div style="font-size:13px;color:var(--corp-slate);line-height:1.6;margin-bottom:12px;white-space:pre-line;">
            <?= esc($m['isi']) ?>
          </div>

          <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px dashed var(--corp-border);padding-top:10px;font-size:11px;color:var(--corp-muted);">
            <div>
              Oleh: <strong><?= esc($m['pembuat']) ?></strong> &bull; <?= esc(formatTanggalIndo(substr($m['dibuat_pada'], 0, 10))) ?> <?= substr($m['dibuat_pada'], 11, 5) ?> WIB
            </div>
            <div style="display:flex;gap:8px;">
              <form method="post" style="display:inline;">
                <input type="hidden" name="aksi" value="toggle_status">
                <input type="hidden" name="memo_id" value="<?= $m['id'] ?>">
                <button type="submit" class="btn btn--outline btn--sm" style="font-size:11px;padding:4px 8px;">
                  <?= $m['status_aktif'] ? 'Sembunyikan' : 'Tayangkan' ?>
                </button>
              </form>
              <form method="post" style="display:inline;" onsubmit="return confirm('Hapus permanen memo ini?');">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="memo_id" value="<?= $m['id'] ?>">
                <button type="submit" class="btn btn--danger btn--sm" style="font-size:11px;padding:4px 8px;">
                  Hapus
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
