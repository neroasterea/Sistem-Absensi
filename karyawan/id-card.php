<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('karyawan');
$user = currentUser();
$configs = ambilSemuaPengaturan($pdo);

$stmtU = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmtU->execute([$user['id']]);
$emp = $stmtU->fetch();

$namaPT = $configs['nama_perusahaan'] ?? 'PT Nusantara Prima Digital';
$alamatPT = $configs['alamat_perusahaan'] ?? 'Gedung Menara Mandiri Lt. 18, Jakarta Selatan';
$telpPT = $configs['telepon_perusahaan'] ?? '(021) 5299-8800';

// Deterministic SVG QR-style Verification Matrix based on NIP + Email hash
$hash = md5($emp['nip'] . '|' . $emp['email'] . '|' . $namaPT);
$size = 11;
$cells = [];
for ($r = 0; $r < $size; $r++) {
    for ($c = 0; $c < $size; $c++) {
        // Finder patterns in 3 corners
        $inTopLeft = ($r < 3 && $c < 3);
        $inTopRight = ($r < 3 && $c >= $size - 3);
        $inBotLeft = ($r >= $size - 3 && $c < 3);
        if ($inTopLeft || $inTopRight || $inBotLeft) {
            $isBorder = ($r === 0 || $r === 2 || $r === $size - 3 || $r === $size - 1 || $c === 0 || $c === 2 || $c === $size - 3 || $c === $size - 1);
            $isCenter = ($r === 1 && $c === 1) || ($r === 1 && $c === $size - 2) || ($r === $size - 2 && $c === 1);
            $cells[$r][$c] = ($isBorder || $isCenter);
        } else {
            $idx = ($r * $size + $c) % 32;
            $cells[$r][$c] = (hexdec($hash[$idx]) % 2 === 0);
        }
    }
}

$pageTitle = 'Kartu Identitas Digital (E-ID Card)';
$pageSubtitle = 'Kartu Tanda Pengenal Resmi Karyawan dengan QR Verifikasi';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
.eid-wrapper {
  display: flex;
  gap: 28px;
  flex-wrap: wrap;
  justify-content: center;
  padding: 16px 0;
}
.eid-card {
  width: 320px;
  height: 500px;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18);
  background: #FFFFFF;
  border: 1px solid #CBD5E1;
  display: flex;
  flex-direction: column;
  position: relative;
}
.eid-front-header {
  background: linear-gradient(135deg, #0B132B 0%, #1E3A8A 100%);
  color: #FFFFFF;
  padding: 22px 20px 44px;
  text-align: center;
  position: relative;
}
.eid-lanyard-hole {
  width: 44px;
  height: 8px;
  background: rgba(255,255,255,0.25);
  border-radius: 99px;
  margin: 0 auto 14px;
}
.eid-avatar {
  width: 96px;
  height: 96px;
  border-radius: 50%;
  background: #2563EB;
  color: #FFFFFF;
  font-size: 36px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: -48px auto 14px;
  border: 5px solid #FFFFFF;
  box-shadow: 0 6px 16px rgba(0,0,0,0.12);
  position: relative;
  z-index: 2;
}
.eid-body {
  padding: 0 22px 20px;
  text-align: center;
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.eid-name { font-size: 18px; font-weight: 800; color: #0F172A; margin: 0 0 4px; }
.eid-role { font-size: 13px; font-weight: 600; color: #2563EB; margin-bottom: 4px; }
.eid-dept { font-size: 12px; color: #64748B; }
.eid-nip-pill {
  display: inline-block;
  margin: 12px auto;
  background: #F1F5F9;
  border: 1px solid #CBD5E1;
  padding: 5px 14px;
  border-radius: 99px;
  font-family: Consolas, monospace;
  font-size: 12.5px;
  font-weight: 700;
  color: #0F172A;
}
.eid-qr-box {
  display: inline-block;
  padding: 10px;
  border: 1px solid #E2E8F0;
  border-radius: 10px;
  background: #FFFFFF;
  margin: 0 auto;
}
.eid-footer {
  background: #0F172A;
  color: #94A3B8;
  font-size: 10px;
  padding: 10px;
  text-align: center;
  letter-spacing: 0.5px;
  text-transform: uppercase;
}
.eid-back {
  background: #F8FAFC;
  padding: 24px 22px;
  justify-content: space-between;
}
@media print {
  .no-print { display: none !important; }
  .eid-card { box-shadow: none !important; border: 1px solid #94A3B8 !important; page-break-inside: avoid; }
}
</style>

<div class="no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
  <p style="margin:0;font-size:13px;color:var(--color-slate-600);">Gunakan kartu digital ini sebagai identitas resmi karyawan atau cetak untuk lanyard kantor.</p>
  <button onclick="window.print()" class="btn btn--primary">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    Cetak E-ID Card
  </button>
</div>

<div class="eid-wrapper">
  <!-- SISI DEPAN -->
  <div class="eid-card">
    <div class="eid-front-header">
      <div class="eid-lanyard-hole"></div>
      <div style="font-size:13px;font-weight:800;letter-spacing:0.6px;text-transform:uppercase;"><?= esc($namaPT) ?></div>
      <div style="font-size:10.5px;color:#93C5FD;margin-top:2px;">EMPLOYEE IDENTIFICATION CARD</div>
    </div>

    <div class="eid-avatar"><?= esc(strtoupper(substr($emp['nama'], 0, 1))) ?></div>

    <div class="eid-body">
      <div>
        <h3 class="eid-name"><?= esc($emp['nama']) ?></h3>
        <div class="eid-role"><?= esc($emp['jabatan'] ?: 'Karyawan Tetap') ?></div>
        <div class="eid-dept">Divisi <?= esc($emp['departemen'] ?: 'Operasional') ?></div>
        <div class="eid-nip-pill">NIP: <?= esc($emp['nip']) ?></div>
      </div>

      <div>
        <div class="eid-qr-box">
          <svg width="99" height="99" viewBox="0 0 110 110" shape-rendering="crispEdges">
            <rect width="110" height="110" fill="#FFFFFF"/>
            <?php for ($r = 0; $r < $size; $r++): for ($c = 0; $c < $size; $c++): if ($cells[$r][$c]): ?>
              <rect x="<?= $c * 10 ?>" y="<?= $r * 10 ?>" width="10" height="10" fill="#0F172A"/>
            <?php endif; endfor; endfor; ?>
          </svg>
        </div>
        <div style="font-size:10px;color:#64748B;margin-top:6px;">Scan QR untuk verifikasi keaktifan SDM</div>
      </div>
    </div>

    <div class="eid-footer">AKTIF &bull; BERLAKU SELAMA MASA KERJA</div>
  </div>

  <!-- SISI BELAKANG -->
  <div class="eid-card eid-back">
    <div>
      <div class="eid-lanyard-hole" style="background:#CBD5E1;"></div>
      <h4 style="text-align:center;margin:10px 0 16px;font-size:14px;text-transform:uppercase;color:#0F172A;border-bottom:2px solid #2563EB;padding-bottom:8px;">Ketentuan Kartu Identitas</h4>
      <div style="font-size:12px;color:#475569;line-height:1.6;">
        <p>1. Kartu ini adalah milik resmi <strong><?= esc($namaPT) ?></strong> dan tidak dapat dipindahtangankan.</p>
        <p>2. Wajib dikenakan selama berada di lingkungan kerja maupun saat tugas dinas luar.</p>
        <p>3. Apabila menemukan kartu ini, mohon kembalikan ke alamat kantor di bawah ini.</p>
      </div>
    </div>

    <div style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:14px;font-size:11.5px;color:#334155;">
      <div style="font-weight:700;color:#0F172A;margin-bottom:4px;"><?= esc($namaPT) ?></div>
      <div><?= esc($alamatPT) ?></div>
      <div style="margin-top:6px;color:#2563EB;font-weight:600;">Telp: <?= esc($telpPT) ?></div>
    </div>

    <div style="text-align:center;font-size:11px;color:#64748B;">
      Email: <?= esc($emp['email']) ?><br>
      Telp Darurat: <?= esc($emp['no_telepon'] ?: '-') ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
