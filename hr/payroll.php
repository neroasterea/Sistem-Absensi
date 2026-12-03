<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');
$user = currentUser();
$configs = ambilSemuaPengaturan($pdo);

$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
if ($bulan < 1 || $bulan > 12) $bulan = (int)date('n');

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

/* ==========================================================
   Proses Generate / Update / Bayar Payroll
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'generate_payroll') {
        $pBulan = (int)($_POST['periode_bulan'] ?? $bulan);
        $pTahun = (int)($_POST['periode_tahun'] ?? $tahun);
        $rateLembur = (float)($configs['rate_lembur_per_jam'] ?? 45000);
        $rateTelat  = (float)($configs['potongan_terlambat_per_menit'] ?? 1500);
        $rateAlpha  = (float)($configs['potongan_alpha_per_hari'] ?? 250000);
        $toleransi  = (int)($configs['toleransi_menit'] ?? 15);
        $jamMasukDef = $configs['jam_masuk_kantor'] ?? '08:00:00';
        if (strlen($jamMasukDef) === 5) $jamMasukDef .= ':00';

        $karyawanList = $pdo->query("SELECT * FROM users WHERE role = 'karyawan' AND status_aktif = 1")->fetchAll();
        $generated = 0;

        foreach ($karyawanList as $k) {
            // Cek apakah sudah dibayar
            $stmtCek = $pdo->prepare("SELECT id, status FROM payroll WHERE user_id = ? AND periode_bulan = ? AND periode_tahun = ? LIMIT 1");
            $stmtCek->execute([$k['id'], $pBulan, $pTahun]);
            $existing = $stmtCek->fetch();
            if ($existing && $existing['status'] === 'dibayar') {
                continue; // Jangan timpa slip yang sudah dibayar
            }

            // Hitung lembur disetujui
            $stmtLembur = $pdo->prepare("SELECT COALESCE(SUM(durasi_jam), 0) FROM lembur WHERE user_id = ? AND status = 'disetujui' AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?");
            $stmtLembur->execute([$k['id'], $pBulan, $pTahun]);
            $totalJamLembur = (float)$stmtLembur->fetchColumn();
            $upahLembur = $totalJamLembur * $rateLembur;

            // Hitung keterlambatan & alpha dari presensi
            $stmtPres = $pdo->prepare("SELECT jam_masuk, status_absen FROM presensi WHERE user_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?");
            $stmtPres->execute([$k['id'], $pBulan, $pTahun]);
            $presRows = $stmtPres->fetchAll();

            $totalMenitTelat = 0;
            $totalAlpha = 0;
            $jamStd = !empty($k['jam_masuk_std']) ? $k['jam_masuk_std'] : $jamMasukDef;
            $batasTs = strtotime($jamStd) + ($toleransi * 60);

            foreach ($presRows as $pr) {
                if ($pr['status_absen'] === 'alpha') {
                    $totalAlpha++;
                } elseif (!empty($pr['jam_masuk'])) {
                    $aktualTs = strtotime($pr['jam_masuk']);
                    if ($aktualTs > $batasTs) {
                        $totalMenitTelat += (int)ceil(($aktualTs - strtotime($jamStd)) / 60);
                    }
                }
            }

            $gajiPokok   = (float)$k['gaji_pokok'];
            $tunjTetap   = (float)$k['tunjangan_tetap'];
            $tunjMakan   = (float)$k['tunjangan_makan'];
            $tunjTrans   = (float)$k['tunjangan_transport'];

            $potTelat    = $totalMenitTelat * $rateTelat;
            $potAlpha    = $totalAlpha * $rateAlpha;
            $potBpjs     = round($gajiPokok * 0.03); // 2% JHT + 1% BPJS Kes

            $bonus       = 0;
            $potLain     = 0;
            $gajiKotor   = $gajiPokok + $tunjTetap + $tunjMakan + $tunjTrans + $upahLembur + $bonus;
            $totalPot    = $potTelat + $potAlpha + $potBpjs + $potLain;
            $gajiBersih  = max(0, $gajiKotor - $totalPot);

            if ($existing) {
                $stmtUpd = $pdo->prepare("UPDATE payroll SET gaji_pokok=?, tunjangan_tetap=?, tunjangan_makan=?, tunjangan_transport=?, total_jam_lembur=?, upah_lembur=?, total_menit_terlambat=?, potongan_terlambat=?, total_hari_alpha=?, potongan_alpha=?, potongan_bpjs=?, total_gaji_kotor=?, total_potongan=?, total_gaji_bersih=?, dibuat_oleh=? WHERE id=?");
                $stmtUpd->execute([$gajiPokok, $tunjTetap, $tunjMakan, $tunjTrans, $totalJamLembur, $upahLembur, $totalMenitTelat, $potTelat, $totalAlpha, $potAlpha, $potBpjs, $gajiKotor, $totalPot, $gajiBersih, $user['id'], $existing['id']]);
            } else {
                $kodeSlip = generateKodeSlip($pBulan, $pTahun, $k['nip']);
                $stmtIns = $pdo->prepare("INSERT INTO payroll (kode_slip, user_id, periode_bulan, periode_tahun, gaji_pokok, tunjangan_tetap, tunjangan_makan, tunjangan_transport, total_jam_lembur, upah_lembur, total_menit_terlambat, potongan_terlambat, total_hari_alpha, potongan_alpha, potongan_bpjs, bonus_tambahan, potongan_lainnya, total_gaji_kotor, total_potongan, total_gaji_bersih, status, dibuat_oleh) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmtIns->execute([$kodeSlip, $k['id'], $pBulan, $pTahun, $gajiPokok, $tunjTetap, $tunjMakan, $tunjTrans, $totalJamLembur, $upahLembur, $totalMenitTelat, $potTelat, $totalAlpha, $potAlpha, $potBpjs, 0, 0, $gajiKotor, $totalPot, $gajiBersih, 'disetujui', $user['id']]);
            }
            $generated++;
        }

        catatAuditLog($pdo, 'Payroll', 'Generate Payroll', "Generate/kalkulasi ulang payroll periode " . namaBulanIndo($pBulan) . " {$pTahun} untuk {$generated} karyawan.");
        $_SESSION['flash_success'] = "Payroll periode " . namaBulanIndo($pBulan) . " {$pTahun} berhasil dikalkulasi otomatis untuk {$generated} karyawan.";
        header("Location: payroll.php?bulan={$pBulan}&tahun={$pTahun}");
        exit;
    }

    if ($aksi === 'tandai_dibayar') {
        $idSlip = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE payroll SET status = 'dibayar', tanggal_bayar = CURDATE() WHERE id = ?")->execute([$idSlip]);
        catatAuditLog($pdo, 'Payroll', 'Pembayaran Gaji', "Menandai slip gaji ID #{$idSlip} telah dibayarkan.");
        $_SESSION['flash_success'] = 'Status slip gaji berhasil diperbarui menjadi DIBAYAR.';
        header("Location: payroll.php?bulan={$bulan}&tahun={$tahun}");
        exit;
    }

    if ($aksi === 'bayar_semua') {
        $stmtAll = $pdo->prepare("UPDATE payroll SET status = 'dibayar', tanggal_bayar = CURDATE() WHERE periode_bulan = ? AND periode_tahun = ? AND status != 'dibayar'");
        $stmtAll->execute([$bulan, $tahun]);
        catatAuditLog($pdo, 'Payroll', 'Batch Disbursement', "Melakukan pembayaran massal payroll periode " . namaBulanIndo($bulan) . " {$tahun}.");
        $_SESSION['flash_success'] = 'Seluruh slip gaji periode ini telah ditandai DIBAYAR.';
        header("Location: payroll.php?bulan={$bulan}&tahun={$tahun}");
        exit;
    }

    if ($aksi === 'edit_komponen') {
        $idSlip   = (int)($_POST['id'] ?? 0);
        $bonus    = (float)($_POST['bonus_tambahan'] ?? 0);
        $potLain  = (float)($_POST['potongan_lainnya'] ?? 0);
        $catatan  = trim($_POST['catatan'] ?? '');

        $stmtGet = $pdo->prepare("SELECT * FROM payroll WHERE id = ?");
        $stmtGet->execute([$idSlip]);
        $row = $stmtGet->fetch();
        if ($row) {
            $kotor = (float)$row['gaji_pokok'] + (float)$row['tunjangan_tetap'] + (float)$row['tunjangan_makan'] + (float)$row['tunjangan_transport'] + (float)$row['upah_lembur'] + $bonus;
            $pot   = (float)$row['potongan_terlambat'] + (float)$row['potongan_alpha'] + (float)$row['potongan_bpjs'] + $potLain;
            $bersih = max(0, $kotor - $pot);
            $pdo->prepare("UPDATE payroll SET bonus_tambahan=?, potongan_lainnya=?, total_gaji_kotor=?, total_potongan=?, total_gaji_bersih=?, catatan=? WHERE id=?")
                ->execute([$bonus, $potLain, $kotor, $pot, $bersih, $catatan, $idSlip]);
            catatAuditLog($pdo, 'Payroll', 'Penyesuaian Slip', "Menyesuaikan bonus/potongan slip {$row['kode_slip']}.");
            $_SESSION['flash_success'] = "Penyesuaian komponen slip {$row['kode_slip']} berhasil disimpan.";
        }
        header("Location: payroll.php?bulan={$bulan}&tahun={$tahun}");
        exit;
    }
}

/* ==========================================================
   Ambil Data Payroll Periode Ini
   ========================================================== */
$stmtPay = $pdo->prepare("SELECT p.*, u.nip, u.nama, u.jabatan, u.departemen, u.nama_bank, u.nomor_rekening
                          FROM payroll p
                          JOIN users u ON p.user_id = u.id
                          WHERE p.periode_bulan = ? AND p.periode_tahun = ?
                          ORDER BY u.nama ASC");
$stmtPay->execute([$bulan, $tahun]);
$payrollList = $stmtPay->fetchAll();

$totalKotor = $totalLembur = $totalPotongan = $totalBersih = 0;
foreach ($payrollList as $p) {
    $totalKotor    += (float)$p['total_gaji_kotor'];
    $totalLembur   += (float)$p['upah_lembur'];
    $totalPotongan += (float)$p['total_potongan'];
    $totalBersih   += (float)$p['total_gaji_bersih'];
}

$pageTitle = 'Penggajian & Slip Gaji (Payroll)';
$pageSubtitle = 'Kalkulasi gaji otomatis terintegrasi dengan presensi, keterlambatan, SPKL lembur, dan BPJS';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
    <span><?= esc($flashSuccess) ?></span>
  </div>
<?php endif; ?>

<!-- Filter & Generate Bar -->
<div class="filter-bar-corp">
  <form method="get" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;flex:1;">
    <div class="form-group-corp">
      <label class="form-label">Bulan Periode</label>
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
    <button type="submit" class="btn btn--outline">Tampilkan Periode</button>
  </form>

  <div class="action-buttons">
    <form method="post" style="display:inline;" data-confirm="Kalkulasi ulang & generate slip gaji seluruh karyawan aktif untuk periode <?= namaBulanIndo($bulan) ?> <?= $tahun ?>?">
      <input type="hidden" name="aksi" value="generate_payroll">
      <input type="hidden" name="periode_bulan" value="<?= $bulan ?>">
      <input type="hidden" name="periode_tahun" value="<?= $tahun ?>">
      <button type="submit" class="btn btn--primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
        Generate Payroll Otomatis
      </button>
    </form>
    <?php if (!empty($payrollList)): ?>
      <a href="export-payroll.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn--outline">Export Bank CSV</a>
      <form method="post" style="display:inline;" data-confirm="Tandai seluruh slip gaji periode ini sebagai DIBAYAR?">
        <input type="hidden" name="aksi" value="bayar_semua">
        <button type="submit" class="btn btn--accent">Cairkan Semua</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- KPI Summary Payroll -->
<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-card__label">Total Karyawan</div>
    <div class="kpi-card__val text-navy"><?= count($payrollList) ?></div>
    <div class="kpi-card__sub">Slip periode <?= namaBulanIndo($bulan) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Total Gaji Kotor</div>
    <div class="kpi-card__val text-primary" style="font-size:20px !important;"><?= formatRupiah($totalKotor) ?></div>
    <div class="kpi-card__sub">Gapok + Tunjangan + Bonus</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Total Upah Lembur</div>
    <div class="kpi-card__val text-warning" style="font-size:20px !important;"><?= formatRupiah($totalLembur) ?></div>
    <div class="kpi-card__sub">Dari SPKL disetujui</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Total Potongan</div>
    <div class="kpi-card__val text-danger" style="font-size:20px !important;"><?= formatRupiah($totalPotongan) ?></div>
    <div class="kpi-card__sub">Telat, Alpha &amp; BPJS (3%)</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card__label">Total Net Payroll</div>
    <div class="kpi-card__val text-success" style="font-size:20px !important;"><?= formatRupiah($totalBersih) ?></div>
    <div class="kpi-card__sub">Take Home Pay (THP)</div>
  </div>
</div>

<!-- Tabel Daftar Payroll -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Daftar Slip Gaji — <?= namaBulanIndo($bulan) ?> <?= $tahun ?></h3>
      <span class="card__meta">Rate Lembur: <?= formatRupiah($configs['rate_lembur_per_jam'] ?? 45000) ?>/jam &middot; Potongan Telat: <?= formatRupiah($configs['potongan_terlambat_per_menit'] ?? 1500) ?>/menit</span>
    </div>
  </div>

  <?php if (empty($payrollList)): ?>
    <div style="text-align:center;padding:40px 20px;color:var(--color-slate-500);">
      <p style="margin-bottom:14px;">Belum ada data payroll untuk periode <strong><?= namaBulanIndo($bulan) ?> <?= $tahun ?></strong>.</p>
      <p style="font-size:12.5px;">Klik tombol <strong>"Generate Payroll Otomatis"</strong> di atas untuk menghitung gaji seluruh karyawan secara otomatis.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-corp">
        <thead>
          <tr>
            <th>Karyawan</th>
            <th>Kode Slip</th>
            <th>Gaji &amp; Tunjangan</th>
            <th>Lembur (SPKL)</th>
            <th>Potongan</th>
            <th>Gaji Bersih (THP)</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payrollList as $p): ?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="user-cell__avatar"><?= esc(strtoupper(substr($p['nama'], 0, 1))) ?></div>
                  <div>
                    <div class="user-cell__name"><?= esc($p['nama']) ?></div>
                    <div class="user-cell__sub"><?= esc($p['nip']) ?> &middot; <?= esc($p['departemen']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="ticket-card__code"><?= esc($p['kode_slip']) ?></span></td>
              <td>
                <div style="font-weight:600;"><?= formatRupiah($p['gaji_pokok']) ?></div>
                <div style="font-size:11px;color:var(--color-slate-500);">+Tunj: <?= formatRupiah($p['tunjangan_tetap'] + $p['tunjangan_makan'] + $p['tunjangan_transport']) ?></div>
              </td>
              <td>
                <div style="font-weight:600;color:#059669;"><?= formatRupiah($p['upah_lembur']) ?></div>
                <div style="font-size:11px;color:var(--color-slate-500);"><?= number_format((float)$p['total_jam_lembur'], 1) ?> jam</div>
              </td>
              <td>
                <div style="font-weight:600;color:#DC2626;"><?= formatRupiah($p['total_potongan']) ?></div>
                <div style="font-size:11px;color:var(--color-slate-500);">Telat <?= (int)$p['total_menit_terlambat'] ?>m &middot; BPJS</div>
              </td>
              <td><strong style="font-size:14px;color:var(--color-slate-900);"><?= formatRupiah($p['total_gaji_bersih']) ?></strong></td>
              <td><span class="<?= badgeStatusPayroll($p['status']) ?>"><?= esc(ucfirst($p['status'])) ?></span></td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <a href="../karyawan/cetak-slip.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn--outline btn--sm" title="Cetak Slip Gaji PDF">Cetak Slip</a>
                  <?php if ($p['status'] !== 'dibayar'): ?>
                    <button type="button" class="btn btn--outline btn--sm" onclick='bukaModalPayroll(<?= json_encode($p) ?>)'>Adjust</button>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="aksi" value="tandai_dibayar">
                      <input type="hidden" name="id" value="<?= $p['id'] ?>">
                      <button type="submit" class="btn btn--primary btn--sm">Bayar</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Penyesuaian Bonus / Potongan -->
<div id="modalPayroll" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:100;align-items:center;justify-content:center;padding:16px;">
  <div class="modal-dark-box" style="background:#fff;border-radius:12px;max-width:460px;width:100%;padding:24px;box-shadow:0 20px 40px rgba(0,0,0,0.2);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;border-bottom:1px solid #E2E8F0;padding-bottom:12px;">
      <h3 style="margin:0;font-size:16px;">Penyesuaian Komponen Gaji</h3>
      <button type="button" onclick="document.getElementById('modalPayroll').style.display='none'" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
    </div>
    <form method="post">
      <input type="hidden" name="aksi" value="edit_komponen">
      <input type="hidden" name="id" id="mp_id">
      <p id="mp_nama" style="font-weight:700;margin-bottom:14px;color:#0F172A;"></p>
      <div class="form-group">
        <label class="form-label">Bonus / Insentif Tambahan (Rp)</label>
        <input type="number" name="bonus_tambahan" id="mp_bonus" class="form-control" min="0" step="1000">
      </div>
      <div class="form-group">
        <label class="form-label">Potongan Lainnya / Kasbon (Rp)</label>
        <input type="number" name="potongan_lainnya" id="mp_pot" class="form-control" min="0" step="1000">
      </div>
      <div class="form-group">
        <label class="form-label">Catatan Slip Gaji</label>
        <input type="text" name="catatan" id="mp_catatan" class="form-control" placeholder="Misal: Bonus pencapaian target Q4">
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:18px;">
        <button type="button" class="btn btn--outline" onclick="document.getElementById('modalPayroll').style.display='none'">Batal</button>
        <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
function bukaModalPayroll(data) {
  document.getElementById('mp_id').value = data.id;
  document.getElementById('mp_nama').textContent = data.nama + ' (' + data.kode_slip + ')';
  document.getElementById('mp_bonus').value = data.bonus_tambahan || 0;
  document.getElementById('mp_pot').value = data.potongan_lainnya || 0;
  document.getElementById('mp_catatan').value = data.catatan || '';
  document.getElementById('modalPayroll').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
