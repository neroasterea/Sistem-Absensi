<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();

$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
if ($bulan < 1 || $bulan > 12) $bulan = (int)date('n');

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

/* ==========================================================
   Simpan Evaluasi KPI Karyawan
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_kpi') {
    $empId     = (int)($_POST['user_id'] ?? 0);
    $pBulan    = (int)($_POST['periode_bulan'] ?? $bulan);
    $pTahun    = (int)($_POST['periode_tahun'] ?? $tahun);
    $disiplin  = (float)($_POST['skor_disiplin'] ?? 0);
    $kinerja   = max(0, min(100, (float)($_POST['skor_kinerja'] ?? 80)));
    $teamwork  = max(0, min(100, (float)($_POST['skor_teamwork'] ?? 80)));
    $inisiatif = max(0, min(100, (float)($_POST['skor_inisiatif'] ?? 80)));
    $catatan   = trim($_POST['catatan_evaluator'] ?? '');

    // Bobot: Disiplin 30%, Kinerja 40%, Teamwork 15%, Inisiatif 15%
    $nilaiAkhir = round(($disiplin * 0.30) + ($kinerja * 0.40) + ($teamwork * 0.15) + ($inisiatif * 0.15), 2);
    $grade = hitungGradeKPI($nilaiAkhir);

    if ($empId > 0) {
        $stmt = $pdo->prepare("INSERT INTO kpi_evaluasi (user_id, periode_bulan, periode_tahun, skor_disiplin, skor_kinerja, skor_teamwork, skor_inisiatif, nilai_akhir, grade, catatan_evaluator, dievaluasi_oleh)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE skor_disiplin=VALUES(skor_disiplin), skor_kinerja=VALUES(skor_kinerja), skor_teamwork=VALUES(skor_teamwork), skor_inisiatif=VALUES(skor_inisiatif), nilai_akhir=VALUES(nilai_akhir), grade=VALUES(grade), catatan_evaluator=VALUES(catatan_evaluator), dievaluasi_oleh=VALUES(dievaluasi_oleh)");
        $stmt->execute([$empId, $pBulan, $pTahun, $disiplin, $kinerja, $teamwork, $inisiatif, $nilaiAkhir, $grade, $catatan, $user['id']]);
        kirimNotifikasi($pdo, $empId, 'Evaluasi KPI Bulanan Terbit', 'Penilaian KPI Anda untuk periode ' . namaBulanIndo($pBulan) . " {$pTahun} telah diterbitkan dengan Grade {$grade} ({$nilaiAkhir}).", 'karyawan/cetak-kpi.php?bulan=' . $pBulan . '&tahun=' . $pTahun);
        catatAuditLog($pdo, 'KPI', 'Simpan Evaluasi', "Menilai KPI karyawan ID #{$empId} periode {$pBulan}/{$pTahun}: {$nilaiAkhir} (Grade {$grade}).");
        $_SESSION['flash_success'] = "Evaluasi KPI berhasil disimpan (Nilai Akhir: {$nilaiAkhir} — Grade {$grade}).";
    }
    header("Location: kpi.php?bulan={$pBulan}&tahun={$pTahun}");
    exit;
}

/* ==========================================================
   Ambil Daftar Karyawan + Auto-Skor Disiplin + Data KPI
   ========================================================== */
$karyawan = $pdo->query("SELECT id, nip, nama, jabatan, departemen FROM users WHERE role = 'karyawan' AND status_aktif = 1 ORDER BY nama ASC")->fetchAll();
$rows = [];
$gradeCount = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];

foreach ($karyawan as $k) {
    // Hitung skor disiplin otomatis dari presensi bulan terpilih
    $stmtP = $pdo->prepare("SELECT COUNT(*) as tot, SUM(CASE WHEN status_absen='hadir' THEN 1 ELSE 0 END) as tepat FROM presensi WHERE user_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?");
    $stmtP->execute([$k['id'], $bulan, $tahun]);
    $pStat = $stmtP->fetch();
    $totHadir = (int)($pStat['tot'] ?? 0);
    $tepat    = (int)($pStat['tepat'] ?? 0);
    $autoDisiplin = $totHadir > 0 ? round(($tepat / $totHadir) * 100, 1) : 85.0;

    $stmtKpi = $pdo->prepare("SELECT * FROM kpi_evaluasi WHERE user_id = ? AND periode_bulan = ? AND periode_tahun = ? LIMIT 1");
    $stmtKpi->execute([$k['id'], $bulan, $tahun]);
    $kpi = $stmtKpi->fetch();

    if ($kpi && isset($gradeCount[$kpi['grade']])) {
        $gradeCount[$kpi['grade']]++;
    }

    $rows[] = [
        'user'          => $k,
        'auto_disiplin' => $autoDisiplin,
        'tot_hadir'     => $totHadir,
        'tepat_waktu'   => $tepat,
        'kpi'           => $kpi,
    ];
}

$pageTitle = 'Penilaian Kinerja & KPI Karyawan';
$pageSubtitle = 'Evaluasi kinerja bulanan terintegrasi skor kedisiplinan presensi otomatis (Bobot 30% Disiplin, 40% Kinerja, 15% Teamwork, 15% Inisiatif)';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div>
<?php endif; ?>

<div class="filter-bar-corp">
  <form method="get" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
    <div class="form-group-corp">
      <label class="form-label">Bulan Evaluasi</label>
      <select name="bulan" class="form-control">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m === $bulan ? 'selected' : '' ?>><?= namaBulanIndo($m) ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="form-group-corp">
      <label class="form-label">Tahun</label>
      <select name="tahun" class="form-control">
        <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 1; $y++): ?>
          <option value="<?= $y ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <button type="submit" class="btn btn--primary">Tampilkan Periode</button>
  </form>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-card__label">Grade A (Sangat Baik)</div>
    <div class="kpi-card__val text-success"><?= $gradeCount['A'] ?></div>
    <div class="kpi-card__sub">Skor &ge; 90</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Grade B (Baik)</div>
    <div class="kpi-card__val text-primary"><?= $gradeCount['B'] ?></div>
    <div class="kpi-card__sub">Skor 80 &ndash; 89</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Grade C (Cukup)</div>
    <div class="kpi-card__val text-warning"><?= $gradeCount['C'] ?></div>
    <div class="kpi-card__sub">Skor 65 &ndash; 79</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Grade D (Perlu Pembinaan)</div>
    <div class="kpi-card__val text-danger"><?= $gradeCount['D'] ?></div>
    <div class="kpi-card__sub">Skor &lt; 65</div>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">Daftar Evaluasi KPI — <?= namaBulanIndo($bulan) ?> <?= $tahun ?></h3>
  </div>
  <div class="table-wrap">
    <table class="table-corp">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Disiplin Presensi (30%)</th>
          <th>Kinerja (40%)</th>
          <th>Teamwork (15%)</th>
          <th>Inisiatif (15%)</th>
          <th>Nilai Akhir &amp; Grade</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r):
          $u = $r['user'];
          $k = $r['kpi'];
        ?>
          <tr>
            <td>
              <div class="user-cell">
                <div class="user-cell__avatar"><?= esc(strtoupper(substr($u['nama'], 0, 1))) ?></div>
                <div>
                  <div class="user-cell__name"><?= esc($u['nama']) ?></div>
                  <div class="user-cell__sub"><?= esc($u['nip']) ?> &middot; <?= esc($u['departemen']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <strong><?= $k ? number_format((float)$k['skor_disiplin'], 1) : $r['auto_disiplin'] ?></strong>
              <div style="font-size:11px;color:var(--color-slate-500);"><?= $r['tepat_waktu'] ?>/<?= $r['tot_hadir'] ?> tepat waktu</div>
            </td>
            <td><?= $k ? number_format((float)$k['skor_kinerja'], 1) : '-' ?></td>
            <td><?= $k ? number_format((float)$k['skor_teamwork'], 1) : '-' ?></td>
            <td><?= $k ? number_format((float)$k['skor_inisiatif'], 1) : '-' ?></td>
            <td>
              <?php if ($k): ?>
                <strong style="font-size:14px;margin-right:6px;"><?= number_format((float)$k['nilai_akhir'], 1) ?></strong>
                <span class="<?= badgeGradeKPI($k['grade']) ?>">Grade <?= esc($k['grade']) ?></span>
              <?php else: ?>
                <span style="color:var(--color-slate-400);font-size:12px;">Belum Dinilai</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px;">
                <button type="button" class="btn btn--primary btn--sm" onclick='bukaModalKPI(<?= json_encode([
                  "id" => $u["id"],
                  "nama" => $u["nama"],
                  "disiplin" => $k ? $k["skor_disiplin"] : $r["auto_disiplin"],
                  "kinerja" => $k ? $k["skor_kinerja"] : 85,
                  "teamwork" => $k ? $k["skor_teamwork"] : 85,
                  "inisiatif" => $k ? $k["skor_inisiatif"] : 85,
                  "catatan" => $k ? $k["catatan_evaluator"] : ""
                ]) ?>)'>Nilai KPI</button>
                <?php if ($k): ?>
                  <a href="../karyawan/cetak-kpi.php?user_id=<?= $u['id'] ?>&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" target="_blank" class="btn btn--outline btn--sm">Cetak</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Evaluasi KPI -->
<div id="modalKPI" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:100;align-items:center;justify-content:center;padding:16px;">
  <div class="modal-dark-box" style="background:#fff;border-radius:12px;max-width:480px;width:100%;padding:24px;box-shadow:0 20px 40px rgba(0,0,0,0.2);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;border-bottom:1px solid #E2E8F0;padding-bottom:12px;">
      <h3 style="margin:0;font-size:16px;color:#0F172A;">Form Penilaian Kinerja (KPI)</h3>
      <button type="button" onclick="document.getElementById('modalKPI').style.display='none'" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
    </div>
    <form method="post">
      <input type="hidden" name="aksi" value="simpan_kpi">
      <input type="hidden" name="periode_bulan" value="<?= $bulan ?>">
      <input type="hidden" name="periode_tahun" value="<?= $tahun ?>">
      <input type="hidden" name="user_id" id="kpi_uid">
      <p id="kpi_nama" style="font-weight:700;margin-bottom:14px;color:#2563EB;"></p>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Skor Disiplin (Otomatis 30%)</label>
          <input type="number" step="0.1" min="0" max="100" name="skor_disiplin" id="kpi_disiplin" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Skor Target Kinerja (40%)</label>
          <input type="number" step="0.1" min="0" max="100" name="skor_kinerja" id="kpi_kinerja" class="form-control" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Skor Teamwork (15%)</label>
          <input type="number" step="0.1" min="0" max="100" name="skor_teamwork" id="kpi_teamwork" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Skor Inisiatif (15%)</label>
          <input type="number" step="0.1" min="0" max="100" name="skor_inisiatif" id="kpi_inisiatif" class="form-control" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Catatan &amp; Rekomendasi Evaluator</label>
        <textarea name="catatan_evaluator" id="kpi_catatan" class="form-control" placeholder="Catatan evaluasi kinerja karyawan..."></textarea>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
        <button type="button" class="btn btn--outline" onclick="document.getElementById('modalKPI').style.display='none'">Batal</button>
        <button type="submit" class="btn btn--primary">Simpan Evaluasi</button>
      </div>
    </form>
  </div>
</div>

<script>
function bukaModalKPI(d) {
  document.getElementById('kpi_uid').value = d.id;
  document.getElementById('kpi_nama').textContent = d.nama;
  document.getElementById('kpi_disiplin').value = d.disiplin;
  document.getElementById('kpi_kinerja').value = d.kinerja;
  document.getElementById('kpi_teamwork').value = d.teamwork;
  document.getElementById('kpi_inisiatif').value = d.inisiatif;
  document.getElementById('kpi_catatan').value = d.catatan || '';
  document.getElementById('modalKPI').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
