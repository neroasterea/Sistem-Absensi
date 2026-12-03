<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = currentUser();

$deptFilter = trim($_GET['dept'] ?? '');
$q = trim($_GET['q'] ?? '');

$allUsers = $pdo->query("SELECT id, nip, nama, email, role, jabatan, departemen, no_telepon FROM users WHERE status_aktif = 1 ORDER BY role ASC, departemen ASC, nama ASC")->fetchAll();
$depts = array_unique(array_filter(array_map(fn($u) => $u['departemen'], $allUsers)));

$filtered = array_filter($allUsers, function ($u) use ($deptFilter, $q) {
    if ($deptFilter !== '' && $u['departemen'] !== $deptFilter) return false;
    if ($q !== '') {
        $hay = strtolower($u['nama'] . ' ' . $u['nip'] . ' ' . $u['jabatan'] . ' ' . $u['departemen']);
        if (strpos($hay, strtolower($q)) === false) return false;
    }
    return true;
});

// Group by departemen untuk Org Chart
$orgGroups = [];
foreach ($allUsers as $u) {
    $d = $u['departemen'] ?: 'Manajemen';
    $orgGroups[$d][] = $u;
}

$pageTitle = 'Direktori & Struktur Organisasi';
$pageSubtitle = 'Bagan hierarki departemen perusahaan dan direktori kontak seluruh tim';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Bagan Struktur Organisasi Visual -->
<div class="card-enterprise">
  <div class="card-enterprise__header">
    <div>
      <h3 class="card-enterprise__title">Bagan Struktur Organisasi Perusahaan</h3>
      <span class="card__meta">PT Nusantara Prima Digital — <?= count($allUsers) ?> SDM Aktif</span>
    </div>
  </div>

  <div style="text-align:center;margin-bottom:20px;">
    <div style="display:inline-block;background:linear-gradient(135deg,#0B132B,#1E3A8A);color:#fff;padding:12px 24px;border-radius:10px;box-shadow:0 6px 16px rgba(15,23,42,0.18);">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#93C5FD;">Direksi &amp; Manajemen Pusat</div>
      <div style="font-size:15px;font-weight:800;margin-top:2px;">PT Nusantara Prima Digital</div>
    </div>
    <div style="width:2px;height:22px;background:#CBD5E1;margin:0 auto;"></div>
    <div style="height:2px;background:#CBD5E1;max-width:85%;margin:0 auto 18px;"></div>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(210px, 1fr));gap:16px;">
    <?php foreach ($orgGroups as $deptName => $members): ?>
      <div style="border:1px solid var(--color-border);border-top:3px solid var(--color-primary-600);border-radius:10px;padding:14px;background:var(--color-slate-50);">
        <div style="font-size:12px;font-weight:800;text-transform:uppercase;color:var(--color-primary-600);margin-bottom:10px;letter-spacing:0.4px;">
          <?= esc($deptName) ?> (<?= count($members) ?>)
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($members as $m): ?>
            <div style="background:#fff;border:1px solid var(--color-border);padding:8px 10px;border-radius:8px;display:flex;align-items:center;gap:8px;" class="org-node-card">
              <div class="user-cell__avatar" style="width:28px;height:28px;font-size:11px;"><?= esc(strtoupper(substr($m['nama'], 0, 1))) ?></div>
              <div style="min-width:0;">
                <div style="font-size:12px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($m['nama']) ?></div>
                <div style="font-size:10.5px;color:var(--color-slate-500);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($m['jabatan'] ?: 'Staff') ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Filter Direktori -->
<div class="filter-bar-corp">
  <form method="get" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;flex:1;">
    <div class="form-group-corp" style="flex:1;min-width:200px;">
      <label class="form-label">Cari Nama / NIP / Jabatan</label>
      <input type="text" name="q" class="form-control" value="<?= esc($q) ?>" placeholder="Ketik kata kunci...">
    </div>
    <div class="form-group-corp">
      <label class="form-label">Departemen</label>
      <select name="dept" class="form-control">
        <option value="">Semua Departemen</option>
        <?php foreach ($depts as $dp): ?>
          <option value="<?= esc($dp) ?>" <?= $deptFilter === $dp ? 'selected' : '' ?>><?= esc($dp) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn--primary">Cari</button>
    <a href="direktori.php" class="btn btn--outline">Reset</a>
  </form>
</div>

<!-- Grid Kartu Direktori Karyawan -->
<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));gap:16px;">
  <?php foreach ($filtered as $emp): ?>
    <div class="card-enterprise" style="margin-bottom:0 !important;padding:18px !important;">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
        <div class="user-cell__avatar" style="width:44px;height:44px;font-size:16px;"><?= esc(strtoupper(substr($emp['nama'], 0, 1))) ?></div>
        <div style="min-width:0;">
          <div style="font-weight:800;font-size:14px;color:var(--color-slate-900);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($emp['nama']) ?></div>
          <div style="font-size:12px;color:var(--color-primary-600);font-weight:600;"><?= esc($emp['jabatan'] ?: 'Karyawan') ?></div>
        </div>
      </div>
      <div style="font-size:12px;color:var(--color-slate-600);display:flex;flex-direction:column;gap:4px;">
        <div><strong>NIP:</strong> <?= esc($emp['nip']) ?> &middot; <?= esc($emp['departemen']) ?></div>
        <div><strong>Email:</strong> <?= esc($emp['email']) ?></div>
        <div><strong>Telp:</strong> <?= esc($emp['no_telepon'] ?: '-') ?></div>
      </div>
      <?php if ($user['role'] === 'hr' && $emp['role'] === 'karyawan'): ?>
        <div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--color-border);">
          <a href="hr/detail-karyawan.php?id=<?= $emp['id'] ?>" class="btn btn--outline btn--sm" style="width:100%;">Buka Profil 360&deg; &rarr;</a>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
