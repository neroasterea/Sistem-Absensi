<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('karyawan');
$user  = currentUser();
$hariIni = date('Y-m-d');

/* ==========================================================
   Ambil / buat referensi presensi hari ini
   ========================================================== */
function ambilPresensiHariIni(PDO $pdo, int $userId, string $tanggal): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM presensi WHERE user_id = ? AND tanggal = ? LIMIT 1');
    $stmt->execute([$userId, $tanggal]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/* ==========================================================
   Proses aksi (POST) — pola Post/Redirect/Get
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $jamSekarang = date('H:i:s');
    $presensi = ambilPresensiHariIni($pdo, $user['id'], $hariIni);

    if ($aksi === 'masuk' && !$presensi) {
        $status = tentukanStatusAbsen($jamSekarang);
        $stmt = $pdo->prepare('INSERT INTO presensi (user_id, tanggal, jam_masuk, status_absen, status_kerja) VALUES (?,?,?,?,?)');
        $stmt->execute([$user['id'], $hariIni, $jamSekarang, $status, 'bekerja']);
        $_SESSION['flash_success'] = 'Absen masuk berhasil dicatat pukul ' . substr($jamSekarang, 0, 5) . '.';
    }

    if ($aksi === 'mulai_istirahat' && $presensi && $presensi['status_kerja'] === 'bekerja') {
        $pdo->prepare('UPDATE presensi SET status_kerja = ? WHERE id = ?')->execute(['istirahat', $presensi['id']]);
        $pdo->prepare('INSERT INTO istirahat_log (presensi_id, jam_mulai) VALUES (?, ?)')->execute([$presensi['id'], $jamSekarang]);
        $_SESSION['flash_success'] = 'Anda mulai istirahat pukul ' . substr($jamSekarang, 0, 5) . '.';
    }

    if ($aksi === 'selesai_istirahat' && $presensi && $presensi['status_kerja'] === 'istirahat') {
        $pdo->prepare('UPDATE presensi SET status_kerja = ? WHERE id = ?')->execute(['bekerja', $presensi['id']]);
        $stmt = $pdo->prepare('UPDATE istirahat_log SET jam_selesai = ? WHERE presensi_id = ? AND jam_selesai IS NULL ORDER BY id DESC LIMIT 1');
        $stmt->execute([$jamSekarang, $presensi['id']]);
        $_SESSION['flash_success'] = 'Istirahat selesai, selamat kembali bekerja.';
    }

    if ($aksi === 'pulang' && $presensi && in_array($presensi['status_kerja'], ['bekerja', 'istirahat'], true)) {
        // Jika sedang istirahat, tutup dulu sesi istirahatnya
        if ($presensi['status_kerja'] === 'istirahat') {
            $stmt = $pdo->prepare('UPDATE istirahat_log SET jam_selesai = ? WHERE presensi_id = ? AND jam_selesai IS NULL ORDER BY id DESC LIMIT 1');
            $stmt->execute([$jamSekarang, $presensi['id']]);
        }
        $pdo->prepare('UPDATE presensi SET jam_keluar = ?, status_kerja = ? WHERE id = ?')->execute([$jamSekarang, 'pulang', $presensi['id']]);
        $_SESSION['flash_success'] = 'Absen pulang berhasil dicatat pukul ' . substr($jamSekarang, 0, 5) . '.';
    }

    header('Location: dashboard.php');
    exit;
}

/* ==========================================================
   Data untuk tampilan
   ========================================================== */
$presensi = ambilPresensiHariIni($pdo, $user['id'], $hariIni);
$statusKerja = $presensi['status_kerja'] ?? 'belum_masuk';

$stmt = $pdo->prepare('SELECT * FROM presensi WHERE user_id = ? ORDER BY tanggal DESC LIMIT 7');
$stmt->execute([$user['id']]);
$riwayat = $stmt->fetchAll();

$flash = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$pageTitle = 'Presensi Saya';
$pageSubtitle = 'Rekam kehadiran harian Anda';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flash): ?>
  <div class="alert alert--success"><?= esc($flash) ?></div>
<?php endif; ?>

<section id="presensi-card">
  <div>
    <div class="presensi-card__clock" data-live-clock>--:--:--</div>
    <div class="presensi-card__date" data-live-date>-</div>
    <div class="presensi-card__status">
      <?php $lbl = labelStatusKerja($statusKerja); ?>
      <span class="<?= $lbl['class'] ?>"><?= esc($lbl['label']) ?></span>
      <?php if ($presensi && $presensi['status_absen'] === 'terlambat'): ?>
        <span class="badge badge--terlambat">Terlambat</span>
      <?php endif; ?>
    </div>

    <div class="presensi-timeline">
      <div class="presensi-timeline__step <?= $presensi && $presensi['jam_masuk'] ? 'is-done' : '' ?>">
        <span class="presensi-timeline__dot"></span> Masuk <?= $presensi ? formatJam($presensi['jam_masuk']) : '' ?>
      </div>
      <div class="presensi-timeline__line"></div>
      <div class="presensi-timeline__step <?= $statusKerja === 'istirahat' ? 'is-done' : '' ?>">
        <span class="presensi-timeline__dot"></span> Istirahat
      </div>
      <div class="presensi-timeline__line"></div>
      <div class="presensi-timeline__step <?= $presensi && $presensi['jam_keluar'] ? 'is-done' : '' ?>">
        <span class="presensi-timeline__dot"></span> Pulang <?= $presensi ? formatJam($presensi['jam_keluar']) : '' ?>
      </div>
    </div>
  </div>

  <div class="presensi-card__actions">
    <?php if ($statusKerja === 'belum_masuk'): ?>
      <form method="post"><input type="hidden" name="aksi" value="masuk">
        <button type="submit" class="btn btn--accent">Absen Masuk</button>
      </form>
    <?php endif; ?>

    <?php if ($statusKerja === 'bekerja'): ?>
      <form method="post"><input type="hidden" name="aksi" value="mulai_istirahat">
        <button type="submit" class="btn btn--break">Mulai Istirahat</button>
      </form>
      <form method="post" data-confirm="Catat absen pulang sekarang?"><input type="hidden" name="aksi" value="pulang">
        <button type="submit" class="btn btn--outline" style="background:#fff;">Absen Pulang</button>
      </form>
    <?php endif; ?>

    <?php if ($statusKerja === 'istirahat'): ?>
      <form method="post"><input type="hidden" name="aksi" value="selesai_istirahat">
        <button type="submit" class="btn btn--success">Selesai Istirahat</button>
      </form>
    <?php endif; ?>

    <?php if ($statusKerja === 'pulang'): ?>
      <span class="badge badge--pulang">Absensi hari ini sudah selesai</span>
    <?php endif; ?>
  </div>
</section>

<div class="card" style="margin-top:20px;">
  <div class="card__header">
    <h3 class="card__title">Riwayat Presensi (7 Hari Terakhir)</h3>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Jam Masuk</th>
          <th>Jam Keluar</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($riwayat)): ?>
          <tr><td colspan="4" class="data-table__empty">Belum ada riwayat presensi.</td></tr>
        <?php else: foreach ($riwayat as $r): ?>
          <tr>
            <td><?= esc(formatTanggalIndo($r['tanggal'])) ?></td>
            <td><?= esc(formatJam($r['jam_masuk'])) ?></td>
            <td><?= esc(formatJam($r['jam_keluar'])) ?></td>
            <td><span class="<?= badgeStatusAbsen($r['status_absen']) ?>"><?= esc(ucfirst($r['status_absen'])) ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
