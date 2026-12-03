<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('hr');

$modulFilter = trim($_GET['modul'] ?? '');
$q = trim($_GET['q'] ?? '');

$where = [];
$params = [];
if ($modulFilter !== '') {
    $where[] = "modul = ?";
    $params[] = $modulFilter;
}
if ($q !== '') {
    $where[] = "(nama_user LIKE ? OR aksi LIKE ? OR deskripsi LIKE ?)";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT * FROM audit_log {$sqlWhere} ORDER BY dibuat_pada DESC LIMIT 100");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$modulList = $pdo->query("SELECT DISTINCT modul FROM audit_log ORDER BY modul ASC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Audit Trail & Log Aktivitas';
$pageSubtitle = 'Rekam jejak keamanan dan akuntabilitas seluruh aktivitas sistem HRIS';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="filter-bar-corp">
  <form method="get" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;flex:1;">
    <div class="form-group-corp">
      <label class="form-label">Filter Modul</label>
      <select name="modul" class="form-control">
        <option value="">Semua Modul</option>
        <?php foreach ($modulList as $m): ?>
          <option value="<?= esc($m) ?>" <?= $modulFilter === $m ? 'selected' : '' ?>><?= esc($m) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group-corp" style="flex:1;min-width:200px;">
      <label class="form-label">Cari Aktivitas / Nama</label>
      <input type="text" name="q" class="form-control" value="<?= esc($q) ?>" placeholder="Cari user, aksi, atau deskripsi...">
    </div>
    <button type="submit" class="btn btn--primary">Filter Log</button>
    <a href="audit-log.php" class="btn btn--outline">Reset</a>
  </form>
</div>

<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Riwayat Audit Aktivitas Sistem (100 Terbaru)</h3>
      <span class="card__meta">Mencatat setiap perubahan payroll, approval cuti/lembur, presensi, dan konfigurasi</span>
    </div>
  </div>

  <?php if (empty($logs)): ?>
    <p style="text-align:center;padding:36px;color:var(--color-slate-500);">Belum ada catatan log aktivitas.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table-corp">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pengguna</th>
            <th>Modul</th>
            <th>Aksi</th>
            <th>Deskripsi Aktivitas</th>
            <th>IP Address</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td style="font-size:12px;white-space:nowrap;"><?= date('d/m/Y H:i:s', strtotime($l['dibuat_pada'])) ?></td>
              <td>
                <div style="font-weight:700;font-size:12.5px;"><?= esc($l['nama_user']) ?></div>
                <div style="font-size:11px;color:var(--color-slate-500);"><?= strtoupper(esc($l['role_user'])) ?></div>
              </td>
              <td><span class="badge badge--bekerja"><?= esc($l['modul']) ?></span></td>
              <td><strong><?= esc($l['aksi']) ?></strong></td>
              <td style="font-size:12.5px;color:var(--color-slate-700);"><?= esc($l['deskripsi']) ?></td>
              <td style="font-family:Consolas,monospace;font-size:11.5px;color:var(--color-slate-500);"><?= esc($l['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
