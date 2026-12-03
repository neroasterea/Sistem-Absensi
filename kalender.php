<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = currentUser();

$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
if ($bulan < 1) { $bulan = 12; $tahun--; }
if ($bulan > 12) { $bulan = 1; $tahun++; }

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

/* ==========================================================
   HR: Tambah / Hapus Hari Libur Nasional / Perusahaan
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user['role'] === 'hr') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah_libur') {
        $tgl   = trim($_POST['tanggal'] ?? '');
        $nama  = trim($_POST['nama_libur'] ?? '');
        $jenis = trim($_POST['jenis'] ?? 'Nasional');
        if ($tgl && $nama) {
            $stmt = $pdo->prepare("INSERT INTO hari_libur (tanggal, nama_libur, jenis) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nama_libur=VALUES(nama_libur), jenis=VALUES(jenis)");
            $stmt->execute([$tgl, $nama, $jenis]);
            catatAuditLog($pdo, 'Kalender', 'Tambah Hari Libur', "Menambahkan hari libur {$tgl}: {$nama} ({$jenis}).");
            $_SESSION['flash_success'] = "Hari libur {$nama} berhasil disimpan ke kalender perusahaan.";
        }
        header("Location: kalender.php?bulan={$bulan}&tahun={$tahun}");
        exit;
    }
    if ($aksi === 'hapus_libur') {
        $idL = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM hari_libur WHERE id = ?")->execute([$idL]);
        $_SESSION['flash_success'] = "Hari libur berhasil dihapus.";
        header("Location: kalender.php?bulan={$bulan}&tahun={$tahun}");
        exit;
    }
}

$firstDay = sprintf('%04d-%02d-01', $tahun, $bulan);
$lastDay  = date('Y-m-t', strtotime($firstDay));
$daysInMonth = (int)date('t', strtotime($firstDay));
$startWeekday = (int)date('N', strtotime($firstDay)); // 1 (Mon) .. 7 (Sun)

// Ambil hari libur bulan ini
$stmtLib = $pdo->prepare("SELECT * FROM hari_libur WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal ASC");
$stmtLib->execute([$firstDay, $lastDay]);
$liburByDate = [];
$liburList = $stmtLib->fetchAll();
foreach ($liburList as $l) {
    $liburByDate[$l['tanggal']] = $l;
}

// Ambil cuti disetujui yang overlap bulan ini
$stmtCuti = $pdo->prepare("SELECT c.tanggal_mulai, c.tanggal_selesai, c.jenis_cuti, u.nama
                           FROM cuti c JOIN users u ON c.user_id = u.id
                           WHERE c.status = 'disetujui' AND c.tanggal_mulai <= ? AND c.tanggal_selesai >= ?");
$stmtCuti->execute([$lastDay, $firstDay]);
$cutiByDate = [];
foreach ($stmtCuti->fetchAll() as $c) {
    $cur = max(strtotime($firstDay), strtotime($c['tanggal_mulai']));
    $end = min(strtotime($lastDay), strtotime($c['tanggal_selesai']));
    while ($cur <= $end) {
        $dStr = date('Y-m-d', $cur);
        $cutiByDate[$dStr][] = $c['nama'];
        $cur = strtotime('+1 day', $cur);
    }
}

$pageTitle = 'Kalender Perusahaan & Jadwal Tim';
$pageSubtitle = 'Pemetaan Hari Libur Nasional, Cuti Bersama, dan Karyawan yang Sedang Cuti/Izin';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div>
<?php endif; ?>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title"><?= namaBulanIndo($bulan) ?> <?= $tahun ?></h3>
      <span class="card__meta">Kalender Operasional PT Nusantara Prima Digital</span>
    </div>
    <div style="display:flex;gap:8px;">
      <a href="?bulan=<?= $bulan - 1 ?>&tahun=<?= $tahun ?>" class="btn btn--outline btn--sm">&laquo; Bulan Lalu</a>
      <a href="?bulan=<?= (int)date('n') ?>&tahun=<?= (int)date('Y') ?>" class="btn btn--outline btn--sm">Hari Ini</a>
      <a href="?bulan=<?= $bulan + 1 ?>&tahun=<?= $tahun ?>" class="btn btn--outline btn--sm">Bulan Depan &raquo;</a>
    </div>
  </div>

  <div class="cal-grid">
    <?php foreach (['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $hariHdr): ?>
      <div class="cal-head"><?= $hariHdr ?></div>
    <?php endforeach; ?>

    <?php for ($blank = 1; $blank < $startWeekday; $blank++): ?>
      <div class="cal-cell cal-cell--empty"></div>
    <?php endfor; ?>

    <?php for ($d = 1; $d <= $daysInMonth; $d++):
      $tglStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
      $isToday = ($tglStr === date('Y-m-d'));
      $isWeekend = ((int)date('N', strtotime($tglStr)) >= 6);
      $libur = $liburByDate[$tglStr] ?? null;
      $cutiNames = $cutiByDate[$tglStr] ?? [];
    ?>
      <div class="cal-cell <?= $isToday ? 'is-today' : '' ?> <?= $isWeekend ? 'is-weekend' : '' ?> <?= $libur ? 'is-holiday' : '' ?>">
        <div class="cal-day-num"><?= $d ?></div>
        <?php if ($libur): ?>
          <div class="cal-tag cal-tag--holiday" title="<?= esc($libur['nama_libur']) ?>"><?= esc($libur['nama_libur']) ?></div>
        <?php endif; ?>
        <?php foreach (array_slice($cutiNames, 0, 2) as $cn): ?>
          <div class="cal-tag cal-tag--cuti">Cuti: <?= esc(explode(' ', $cn)[0]) ?></div>
        <?php endforeach; ?>
        <?php if (count($cutiNames) > 2): ?>
          <div style="font-size:10px;color:#64748B;">+<?= count($cutiNames) - 2 ?> lainnya</div>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>

<div class="<?= $user['role'] === 'hr' ? 'form-card-layout' : '' ?>">
  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">Daftar Hari Libur Bulan <?= namaBulanIndo($bulan) ?></h3>
    </div>
    <?php if (empty($liburList)): ?>
      <p style="color:var(--color-slate-500);font-size:13px;">Tidak ada hari libur nasional/perusahaan pada bulan ini.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table-corp">
          <thead><tr><th>Tanggal</th><th>Keterangan Libur</th><th>Jenis</th><?= $user['role'] === 'hr' ? '<th>Aksi</th>' : '' ?></tr></thead>
          <tbody>
            <?php foreach ($liburList as $l): ?>
              <tr>
                <td><strong><?= formatTanggalIndo($l['tanggal'], true) ?></strong></td>
                <td><?= esc($l['nama_libur']) ?></td>
                <td><span class="badge badge--cuti"><?= esc($l['jenis']) ?></span></td>
                <?php if ($user['role'] === 'hr'): ?>
                  <td>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="aksi" value="hapus_libur">
                      <input type="hidden" name="id" value="<?= $l['id'] ?>">
                      <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($user['role'] === 'hr'): ?>
    <div class="card-enterprise">
      <div class="card-enterprise__header">
        <h3 class="card-enterprise__title">Tambah Hari Libur</h3>
      </div>
      <form method="post">
        <input type="hidden" name="aksi" value="tambah_libur">
        <div class="form-group">
          <label class="form-label">Tanggal Libur *</label>
          <input type="date" name="tanggal" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Hari Libur *</label>
          <input type="text" name="nama_libur" class="form-control" placeholder="Contoh: Tahun Baru Imlek" required>
        </div>
        <div class="form-group">
          <label class="form-label">Kategori</label>
          <select name="jenis" class="form-control">
            <option value="Nasional">Libur Nasional</option>
            <option value="Cuti Bersama">Cuti Bersama</option>
            <option value="Perusahaan">Libur Internal Perusahaan</option>
          </select>
        </div>
        <button type="submit" class="btn btn--primary" style="width:100%;">Simpan Hari Libur</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
