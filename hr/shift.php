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

    if ($aksi === 'tambah_shift') {
        $kode  = strtoupper(trim($_POST['kode_shift'] ?? ''));
        $nama  = trim($_POST['nama_shift'] ?? '');
        $masuk = trim($_POST['jam_masuk'] ?? '08:00');
        $pulang = trim($_POST['jam_pulang'] ?? '17:00');
        $tol   = (int)($_POST['toleransi_menit'] ?? 15);
        $warna = trim($_POST['warna_badge'] ?? '#2563EB');

        if ($kode && $nama) {
            $stmt = $pdo->prepare("INSERT INTO shifts (kode_shift, nama_shift, jam_masuk, jam_pulang, toleransi_menit, warna_badge) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nama_shift=VALUES(nama_shift), jam_masuk=VALUES(jam_masuk), jam_pulang=VALUES(jam_pulang), toleransi_menit=VALUES(toleransi_menit), warna_badge=VALUES(warna_badge)");
            $stmt->execute([$kode, $nama, $masuk, $pulang, $tol, $warna]);
            catatAuditLog($pdo, 'Shift', 'Simpan Shift', "Menambahkan/memperbarui master shift {$kode} ({$nama}).");
            $_SESSION['flash_success'] = "Master Shift {$nama} berhasil disimpan.";
        }
        header('Location: shift.php');
        exit;
    }

    if ($aksi === 'assign_roster') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $shiftId = (int)($_POST['shift_id'] ?? 0);
        $tglMulai = trim($_POST['tanggal_mulai'] ?? '');
        $tglSelesai = trim($_POST['tanggal_selesai'] ?? $tglMulai);
        $catatan = trim($_POST['catatan'] ?? '');

        if ($userId > 0 && $shiftId > 0 && $tglMulai) {
            $start = new DateTime($tglMulai);
            $end   = new DateTime($tglSelesai);
            $end->modify('+1 day');
            $period = new DatePeriod($start, new DateInterval('P1D'), $end);
            $stmtIns = $pdo->prepare("INSERT INTO jadwal_shift (user_id, shift_id, tanggal, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE shift_id=VALUES(shift_id), catatan=VALUES(catatan)");
            $jml = 0;
            foreach ($period as $dt) {
                $stmtIns->execute([$userId, $shiftId, $dt->format('Y-m-d'), $catatan, $user['id']]);
                $jml++;
            }
            catatAuditLog($pdo, 'Shift', 'Assign Roster', "Menjadwalkan shift ID #{$shiftId} untuk karyawan ID #{$userId} sebanyak {$jml} hari.");
            $_SESSION['flash_success'] = "Jadwal roster shift berhasil ditetapkan untuk {$jml} hari.";
        }
        header('Location: shift.php');
        exit;
    }

    if ($aksi === 'hapus_roster') {
        $idJ = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM jadwal_shift WHERE id = ?")->execute([$idJ]);
        $_SESSION['flash_success'] = "Jadwal shift berhasil dihapus.";
        header('Location: shift.php');
        exit;
    }
}

$shifts = $pdo->query("SELECT * FROM shifts ORDER BY jam_masuk ASC")->fetchAll();
$karyawan = $pdo->query("SELECT id, nip, nama, departemen FROM users WHERE role = 'karyawan' AND status_aktif = 1 ORDER BY nama ASC")->fetchAll();
$roster = $pdo->query("SELECT js.*, u.nip, u.nama, u.departemen, s.kode_shift, s.nama_shift, s.jam_masuk, s.jam_pulang, s.warna_badge
                       FROM jadwal_shift js
                       JOIN users u ON js.user_id = u.id
                       JOIN shifts s ON js.shift_id = s.id
                       WHERE js.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                       ORDER BY js.tanggal DESC, u.nama ASC LIMIT 60")->fetchAll();

$pageTitle = 'Manajemen Shift & Jadwal Roster';
$pageSubtitle = 'Pengaturan pola jam kerja multi-shift (Pagi/Siang/Malam) dan penjadwalan roster karyawan';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div>
<?php endif; ?>

<div class="form-card-layout">
  <!-- Assign Roster -->
  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">Penugasan Jadwal Shift Karyawan</h3>
    </div>
    <form method="post">
      <input type="hidden" name="aksi" value="assign_roster">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Pilih Karyawan *</label>
          <select name="user_id" class="form-control" required>
            <option value="">-- Pilih Karyawan --</option>
            <?php foreach ($karyawan as $k): ?>
              <option value="<?= $k['id'] ?>"><?= esc($k['nama']) ?> (<?= esc($k['nip']) ?> - <?= esc($k['departemen']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Pilih Pola Shift *</label>
          <select name="shift_id" class="form-control" required>
            <?php foreach ($shifts as $s): ?>
              <option value="<?= $s['id'] ?>">[<?= esc($s['kode_shift']) ?>] <?= esc($s['nama_shift']) ?> (<?= substr($s['jam_masuk'],0,5) ?>-<?= substr($s['jam_pulang'],0,5) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Dari Tanggal *</label>
          <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Sampai Tanggal *</label>
          <input type="date" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Catatan Penugasan (Opsional)</label>
        <input type="text" name="catatan" class="form-control" placeholder="Misal: Piket operasional minggu ke-4">
      </div>

      <button type="submit" class="btn btn--primary">Simpan Jadwal Roster</button>
    </form>
  </div>

  <!-- Master Shift -->
  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">Tambah / Edit Master Shift</h3>
    </div>
    <form method="post">
      <input type="hidden" name="aksi" value="tambah_shift">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kode Shift *</label>
          <input type="text" name="kode_shift" class="form-control" placeholder="S4" required>
        </div>
        <div class="form-group">
          <label class="form-label">Warna Badge</label>
          <input type="color" name="warna_badge" class="form-control" value="#2563EB" style="height:38px;padding:2px;">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Nama Shift *</label>
        <input type="text" name="nama_shift" class="form-control" placeholder="Shift Khusus Weekend" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Jam Masuk</label>
          <input type="time" name="jam_masuk" class="form-control" value="08:00" required>
        </div>
        <div class="form-group">
          <label class="form-label">Jam Pulang</label>
          <input type="time" name="jam_pulang" class="form-control" value="17:00" required>
        </div>
      </div>
      <button type="submit" class="btn btn--outline" style="width:100%;">Simpan Master Shift</button>
    </form>
  </div>
</div>

<!-- Daftar Master Shift Aktif -->
<div class="kpi-grid">
  <?php foreach ($shifts as $s): ?>
    <div class="kpi-card" style="border-top:3px solid <?= esc($s['warna_badge']) ?> !important;">
      <div class="kpi-card__label"><?= esc($s['kode_shift']) ?> &middot; Toleransi <?= (int)$s['toleransi_menit'] ?>m</div>
      <div class="kpi-card__val" style="font-size:18px !important;"><?= substr($s['jam_masuk'],0,5) ?> - <?= substr($s['jam_pulang'],0,5) ?></div>
      <div class="kpi-card__sub"><?= esc($s['nama_shift']) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Tabel Roster Terjadwal -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">Jadwal Roster Shift Karyawan</h3>
  </div>
  <?php if (empty($roster)): ?>
    <p style="text-align:center;padding:30px;color:var(--color-slate-500);">Belum ada jadwal shift khusus yang ditetapkan (menggunakan jam kerja regular default).</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-corp">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Karyawan</th>
            <th>Shift</th>
            <th>Jam Kerja</th>
            <th>Catatan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($roster as $r): ?>
            <tr>
              <td><strong><?= formatTanggalIndo($r['tanggal'], true) ?></strong></td>
              <td><?= esc($r['nama']) ?> <span style="color:var(--color-slate-400);font-size:11.5px;">(<?= esc($r['nip']) ?>)</span></td>
              <td><span class="badge" style="background:<?= esc($r['warna_badge']) ?>;color:#fff;"><?= esc($r['nama_shift']) ?></span></td>
              <td><?= substr($r['jam_masuk'],0,5) ?> - <?= substr($r['jam_pulang'],0,5) ?> WIB</td>
              <td style="font-size:12px;color:var(--color-slate-600);"><?= esc($r['catatan'] ?: '-') ?></td>
              <td>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="aksi" value="hapus_roster">
                  <input type="hidden" name="id" value="<?= $r['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
