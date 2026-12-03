<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$id = (int)($_GET['id'] ?? 0);

$stmtU = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmtU->execute([$id]);
$emp = $stmtU->fetch();
if (!$emp) {
    header('Location: karyawan.php');
    exit;
}

$tab = $_GET['tab'] ?? 'ringkasan';
$saldoCuti = ambilSaldoCuti($pdo, $id);

// Presensi 15 hari terakhir
$stmtP = $pdo->prepare("SELECT * FROM presensi WHERE user_id = ? ORDER BY tanggal DESC LIMIT 15");
$stmtP->execute([$id]);
$presensi = $stmtP->fetchAll();

// Slip Gaji
$stmtPay = $pdo->prepare("SELECT * FROM payroll WHERE user_id = ? ORDER BY periode_tahun DESC, periode_bulan DESC LIMIT 6");
$stmtPay->execute([$id]);
$payroll = $stmtPay->fetchAll();

// Aset dipegang
$stmtAset = $pdo->prepare("SELECT * FROM aset_perusahaan WHERE user_id = ?");
$stmtAset->execute([$id]);
$aset = $stmtAset->fetchAll();

// KPI
$stmtKpi = $pdo->prepare("SELECT * FROM kpi_evaluasi WHERE user_id = ? ORDER BY periode_tahun DESC, periode_bulan DESC LIMIT 6");
$stmtKpi->execute([$id]);
$kpi = $stmtKpi->fetchAll();

// Dokumen
$stmtDok = $pdo->prepare("SELECT * FROM dokumen_karyawan WHERE user_id = ? ORDER BY dibuat_pada DESC");
$stmtDok->execute([$id]);
$dokumen = $stmtDok->fetchAll();

$pageTitle = 'Profil 360° — ' . $emp['nama'];
$pageSubtitle = 'Tampilan terpadu biodata, presensi, payroll, aset, KPI, dan arsip kontrak karyawan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="leave-quota-card">
  <div style="display:flex;align-items:center;gap:14px;">
    <div class="user-cell__avatar" style="width:52px;height:52px;font-size:20px;"><?= esc(strtoupper(substr($emp['nama'], 0, 1))) ?></div>
    <div>
      <div class="leave-quota-title"><?= esc($emp['nama']) ?> <span class="badge <?= $emp['status_aktif'] ? 'badge--hadir' : 'badge--ditolak' ?>" style="margin-left:6px;"><?= $emp['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></div>
      <div class="leave-quota-desc">NIP: <strong><?= esc($emp['nip']) ?></strong> &middot; <?= esc($emp['jabatan']) ?> &middot; Divisi <?= esc($emp['departemen']) ?></div>
    </div>
  </div>
  <div class="leave-quota-badges">
    <div class="leave-quota-pill"><strong><?= $saldoCuti['sisa'] ?></strong><span>Sisa Cuti</span></div>
    <div class="leave-quota-pill"><strong><?= count($aset) ?></strong><span>Aset Dipegang</span></div>
    <div class="leave-quota-pill"><strong><?= count($dokumen) ?></strong><span>Dokumen</span></div>
  </div>
</div>

<div class="tab-nav">
  <a href="?id=<?= $id ?>&tab=ringkasan" class="tab-nav__item <?= $tab === 'ringkasan' ? 'is-active' : '' ?>">Biodata &amp; Presensi</a>
  <a href="?id=<?= $id ?>&tab=payroll" class="tab-nav__item <?= $tab === 'payroll' ? 'is-active' : '' ?>">Slip Gaji (<?= count($payroll) ?>)</a>
  <a href="?id=<?= $id ?>&tab=aset" class="tab-nav__item <?= $tab === 'aset' ? 'is-active' : '' ?>">Aset &amp; Dokumen (<?= count($aset) + count($dokumen) ?>)</a>
  <a href="?id=<?= $id ?>&tab=kpi" class="tab-nav__item <?= $tab === 'kpi' ? 'is-active' : '' ?>">Evaluasi KPI (<?= count($kpi) ?>)</a>
</div>

<?php if ($tab === 'ringkasan'): ?>
  <div class="form-card-layout">
    <div class="card-enterprise">
      <div class="card-enterprise__header"><h3 class="card-enterprise__title">Riwayat Presensi Terbaru</h3></div>
      <div class="table-wrap">
        <table class="table-corp">
          <thead><tr><th>Tanggal</th><th>Mode</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($presensi)): ?>
              <tr><td colspan="5" style="text-align:center;padding:24px;">Belum ada data presensi.</td></tr>
            <?php else: foreach ($presensi as $p): ?>
              <tr>
                <td><?= formatTanggalIndo($p['tanggal']) ?></td>
                <td><?= badgeTipeKehadiran($p['tipe_kehadiran']) ?></td>
                <td><?= formatJam($p['jam_masuk']) ?></td>
                <td><?= formatJam($p['jam_keluar']) ?></td>
                <td><span class="<?= badgeStatusAbsen($p['status_absen']) ?>"><?= esc(ucfirst($p['status_absen'])) ?></span></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="info-box">
      <h4>Informasi Kontak &amp; Payroll</h4>
      <p><strong>Email:</strong> <?= esc($emp['email']) ?></p>
      <p><strong>Telepon:</strong> <?= esc($emp['no_telepon'] ?: '-') ?></p>
      <p><strong>Alamat:</strong> <?= esc($emp['alamat'] ?: '-') ?></p>
      <p><strong>Rekening:</strong> <?= esc($emp['nama_bank'] ?? 'BCA') ?> - <?= esc($emp['nomor_rekening'] ?? '-') ?></p>
      <p><strong>Gaji Pokok:</strong> <?= formatRupiah($emp['gaji_pokok'] ?? 0) ?></p>
    </div>
  </div>
<?php elseif ($tab === 'payroll'): ?>
  <div class="card-enterprise">
    <div class="card-enterprise__header"><h3 class="card-enterprise__title">Riwayat Slip Gaji</h3></div>
    <div class="table-wrap">
      <table class="table-corp">
        <thead><tr><th>Periode</th><th>Kode Slip</th><th>Gaji Kotor</th><th>Potongan</th><th>Gaji Bersih</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($payroll)): ?>
            <tr><td colspan="6" style="text-align:center;padding:24px;">Belum ada slip gaji.</td></tr>
          <?php else: foreach ($payroll as $s): ?>
            <tr>
              <td><strong><?= namaBulanIndo((int)$s['periode_bulan']) ?> <?= (int)$s['periode_tahun'] ?></strong></td>
              <td><span class="ticket-card__code"><?= esc($s['kode_slip']) ?></span></td>
              <td><?= formatRupiah($s['total_gaji_kotor']) ?></td>
              <td><?= formatRupiah($s['total_potongan']) ?></td>
              <td><strong><?= formatRupiah($s['total_gaji_bersih']) ?></strong></td>
              <td><a href="../karyawan/cetak-slip.php?id=<?= $s['id'] ?>" target="_blank" class="btn btn--outline btn--sm">Cetak Slip</a></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($tab === 'aset'): ?>
  <div class="form-card-layout">
    <div class="card-enterprise">
      <div class="card-enterprise__header"><h3 class="card-enterprise__title">Aset Perusahaan yang Dipegang</h3></div>
      <?php if (empty($aset)): ?>
        <p style="color:var(--color-slate-500);">Tidak ada aset yang sedang dipinjam karyawan ini.</p>
      <?php else: foreach ($aset as $a): ?>
        <div style="padding:10px 12px;border:1px solid var(--color-border);border-radius:8px;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;">
          <div>
            <strong><?= esc($a['nama_aset']) ?></strong> (<?= esc($a['kode_aset']) ?>)
            <div style="font-size:11.5px;color:var(--color-slate-500);">S/N: <?= esc($a['nomor_seri']) ?> &middot; Kondisi: <?= esc($a['kondisi']) ?></div>
          </div>
          <a href="../karyawan/cetak-bast.php?id=<?= $a['id'] ?>" target="_blank" class="btn btn--outline btn--sm">BAST</a>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="card-enterprise">
      <div class="card-enterprise__header"><h3 class="card-enterprise__title">Arsip Dokumen &amp; Kontrak</h3></div>
      <?php if (empty($dokumen)): ?>
        <p style="color:var(--color-slate-500);">Belum ada dokumen tersimpan.</p>
      <?php else: foreach ($dokumen as $d): ?>
        <div style="padding:10px 12px;border:1px solid var(--color-border);border-radius:8px;margin-bottom:8px;">
          <span class="badge badge--bekerja"><?= esc($d['jenis_dokumen']) ?></span>
          <strong style="margin-left:6px;"><?= esc($d['judul_dokumen']) ?></strong>
          <div style="font-size:11.5px;color:var(--color-slate-500);margin-top:4px;">No: <?= esc($d['nomor_dokumen'] ?: '-') ?> &middot; Berlaku: <?= $d['tanggal_berlaku'] ? formatTanggalIndo($d['tanggal_berlaku']) : 'Permanen' ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
<?php elseif ($tab === 'kpi'): ?>
  <div class="card-enterprise">
    <div class="card-enterprise__header"><h3 class="card-enterprise__title">Riwayat Evaluasi KPI</h3></div>
    <div class="table-wrap">
      <table class="table-corp">
        <thead><tr><th>Periode</th><th>Disiplin</th><th>Kinerja</th><th>Nilai Akhir</th><th>Grade</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($kpi)): ?>
            <tr><td colspan="6" style="text-align:center;padding:24px;">Belum ada evaluasi KPI.</td></tr>
          <?php else: foreach ($kpi as $k): ?>
            <tr>
              <td><strong><?= namaBulanIndo((int)$k['periode_bulan']) ?> <?= (int)$k['periode_tahun'] ?></strong></td>
              <td><?= number_format((float)$k['skor_disiplin'], 1) ?></td>
              <td><?= number_format((float)$k['skor_kinerja'], 1) ?></td>
              <td><strong><?= number_format((float)$k['nilai_akhir'], 2) ?></strong></td>
              <td><span class="<?= badgeGradeKPI($k['grade']) ?>">Grade <?= esc($k['grade']) ?></span></td>
              <td><a href="../karyawan/cetak-kpi.php?user_id=<?= $id ?>&bulan=<?= $k['periode_bulan'] ?>&tahun=<?= $k['periode_tahun'] ?>" target="_blank" class="btn btn--outline btn--sm">Cetak</a></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
