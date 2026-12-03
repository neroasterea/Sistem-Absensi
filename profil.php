<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = currentUser();

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'update_profil') {
        $telp   = trim($_POST['no_telepon'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $bank   = trim($_POST['nama_bank'] ?? '');
        $rek    = trim($_POST['nomor_rekening'] ?? '');

        $pdo->prepare("UPDATE users SET no_telepon = ?, alamat = ?, nama_bank = ?, nomor_rekening = ? WHERE id = ?")
            ->execute([$telp, $alamat, $bank, $rek, $user['id']]);
        catatAuditLog($pdo, 'Profil', 'Update Profil', 'Memperbarui data kontak & rekening bank pribadi.');
        $_SESSION['flash_success'] = 'Data profil dan rekening bank berhasil diperbarui.';
        header('Location: profil.php');
        exit;
    }

    if ($aksi === 'ganti_password') {
        $pwLama = $_POST['password_lama'] ?? '';
        $pwBaru = $_POST['password_baru'] ?? '';
        $pwKonf = $_POST['password_konfirmasi'] ?? '';

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$user['id']]);
        $hashLama = $stmt->fetchColumn();

        if (!password_verify($pwLama, $hashLama)) {
            $_SESSION['flash_error'] = 'Kata sandi lama tidak sesuai.';
        } elseif (strlen($pwBaru) < 6) {
            $_SESSION['flash_error'] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($pwBaru !== $pwKonf) {
            $_SESSION['flash_error'] = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $hashBaru = password_hash($pwBaru, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashBaru, $user['id']]);
            catatAuditLog($pdo, 'Keamanan', 'Ganti Password', 'Mengubah kata sandi akun secara mandiri.');
            $_SESSION['flash_success'] = 'Kata sandi berhasil diperbarui.';
        }
        header('Location: profil.php');
        exit;
    }
}

$stmtU = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmtU->execute([$user['id']]);
$emp = $stmtU->fetch();

$pageTitle = 'Profil & Keamanan Akun';
$pageSubtitle = 'Kelola informasi kontak, rekening payroll, dan ubah kata sandi akun secara mandiri';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
  <div class="alert alert--success"><span><?= esc($flashSuccess) ?></span></div>
<?php endif; ?>
<?php if ($flashError): ?>
  <div class="alert alert--danger"><span><?= esc($flashError) ?></span></div>
<?php endif; ?>

<div class="form-card-layout">
  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">Informasi Pribadi &amp; Rekening Payroll</h3>
    </div>
    <form method="post">
      <input type="hidden" name="aksi" value="update_profil">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" class="form-control" value="<?= esc($emp['nama']) ?>" disabled>
        </div>
        <div class="form-group">
          <label class="form-label">NIP / Email Kantor</label>
          <input type="text" class="form-control" value="<?= esc($emp['nip']) ?> — <?= esc($emp['email']) ?>" disabled>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Jabatan</label>
          <input type="text" class="form-control" value="<?= esc($emp['jabatan']) ?>" disabled>
        </div>
        <div class="form-group">
          <label class="form-label">Departemen</label>
          <input type="text" class="form-control" value="<?= esc($emp['departemen']) ?>" disabled>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Nomor Telepon / WhatsApp Aktif</label>
        <input type="text" name="no_telepon" class="form-control" value="<?= esc($emp['no_telepon']) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Alamat Tempat Tinggal</label>
        <textarea name="alamat" class="form-control"><?= esc($emp['alamat']) ?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Bank Payroll</label>
          <input type="text" name="nama_bank" class="form-control" value="<?= esc($emp['nama_bank'] ?? 'Bank Central Asia (BCA)') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nomor Rekening</label>
          <input type="text" name="nomor_rekening" class="form-control" value="<?= esc($emp['nomor_rekening']) ?>">
        </div>
      </div>
      <button type="submit" class="btn btn--primary">Simpan Perubahan Profil</button>
    </form>
  </div>

  <div class="card-enterprise">
    <div class="card-enterprise__header">
      <h3 class="card-enterprise__title">Ubah Kata Sandi Akun</h3>
    </div>
    <form method="post">
      <input type="hidden" name="aksi" value="ganti_password">
      <div class="form-group">
        <label class="form-label">Kata Sandi Saat Ini *</label>
        <input type="password" name="password_lama" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Kata Sandi Baru (Min. 6 Karakter) *</label>
        <input type="password" name="password_baru" class="form-control" minlength="6" required>
      </div>
      <div class="form-group">
        <label class="form-label">Konfirmasi Kata Sandi Baru *</label>
        <input type="password" name="password_konfirmasi" class="form-control" minlength="6" required>
      </div>
      <button type="submit" class="btn btn--outline" style="width:100%;">Perbarui Kata Sandi</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
