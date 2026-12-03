<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('karyawan');
$user = currentUser();

$stmt = $pdo->prepare("SELECT tp.*, t.kode_training, t.judul_training, t.penyelenggara, t.tanggal_mulai, t.tanggal_selesai, t.kategori
                       FROM training_peserta tp JOIN training_program t ON tp.training_id = t.id
                       WHERE tp.user_id = ? ORDER BY t.tanggal_mulai DESC");
$stmt->execute([$user['id']]);
$myTraining = $stmt->fetchAll();

// Cek kelengkapan onboarding mandiri
$stmtU = $pdo->prepare("SELECT no_telepon, alamat, nomor_rekening FROM users WHERE id = ?");
$stmtU->execute([$user['id']]);
$uRow = $stmtU->fetch();
$hasPresensi = (int)$pdo->query("SELECT COUNT(*) FROM presensi WHERE user_id = " . (int)$user['id'])->fetchColumn() > 0;

$pageTitle = 'Pelatihan, Sertifikat & Onboarding';
$pageSubtitle = 'Daftar program pengembangan kompetensi dan checklist kelengkapan onboarding karyawan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">Checklist Onboarding &amp; Kepatuhan Karyawan</h3>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
    <?php
      $checks = [
        ['label' => 'Aktivasi Akun & NIP HRIS', 'done' => true],
        ['label' => 'Lengkapi Kontak & Rekening Payroll', 'done' => !empty($uRow['no_telepon']) && !empty($uRow['nomor_rekening'])],
        ['label' => 'Presensi Pertama di Terminal', 'done' => $hasPresensi],
        ['label' => 'Sertifikasi / Training Kompetensi', 'done' => count(array_filter($myTraining, fn($t) => $t['status'] === 'Lulus')) > 0],
      ];
      foreach ($checks as $c):
    ?>
      <div style="padding:12px 14px;border-radius:8px;border:1px solid <?= $c['done'] ? 'rgba(16,185,129,0.4)' : 'var(--color-border)' ?>;display:flex;align-items:center;gap:10px;background:<?= $c['done'] ? 'rgba(16,185,129,0.12)' : 'var(--color-slate-50)' ?>;">
        <span style="width:22px;height:22px;border-radius:50%;background:<?= $c['done'] ? '#10B981' : '#64748B' ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex-shrink:0;">
          <?= $c['done'] ? '&#10003;' : '&bull;' ?>
        </span>
        <span style="font-size:12.5px;font-weight:600;color:var(--color-slate-900);"><?= esc($c['label']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <h3 class="card-enterprise__title">Riwayat Pelatihan &amp; Sertifikat Saya</h3>
  </div>
  <?php if (empty($myTraining)): ?>
    <p style="text-align:center;padding:32px;color:var(--color-slate-500);">Anda belum terdaftar pada program pelatihan apa pun.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-corp">
        <thead>
          <tr><th>Program Pelatihan</th><th>Penyelenggara</th><th>Tanggal</th><th>Status</th><th>Sertifikat</th></tr>
        </thead>
        <tbody>
          <?php foreach ($myTraining as $t): ?>
            <tr>
              <td><strong><?= esc($t['judul_training']) ?></strong><div style="font-size:11px;color:var(--color-slate-500);"><?= esc($t['kategori']) ?></div></td>
              <td><?= esc($t['penyelenggara']) ?></td>
              <td><?= formatTanggalIndo($t['tanggal_mulai']) ?></td>
              <td><span class="badge <?= $t['status'] === 'Lulus' ? 'badge--hadir' : 'badge--bekerja' ?>"><?= esc($t['status']) ?></span></td>
              <td>
                <?php if ($t['nomor_sertifikat']): ?>
                  <span class="ticket-card__code"><?= esc($t['nomor_sertifikat']) ?></span>
                  <div style="font-size:11px;color:var(--color-slate-500);">Exp: <?= formatTanggalIndo($t['berlaku_hingga']) ?></div>
                <?php else: ?>
                  <span style="color:var(--color-slate-400);">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
