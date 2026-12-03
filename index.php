<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (isLoggedIn()) {
    header('Location: ' . ($_SESSION['role'] === 'hr' ? 'hr/dashboard.php' : 'karyawan/dashboard.php'));
    exit;
}

$error = '';
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — Sistem Kehadiran Karyawan</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/login.css">
</head>
<body>
<div id="login-page">

  <section id="login-brand">
    <div class="brand-mark">SK</div>
    <h1>Satu sistem untuk presensi, istirahat, dan cuti karyawan.</h1>
    <p>HR memantau kehadiran seluruh tim secara langsung, sementara karyawan cukup satu klik untuk absen masuk, istirahat, dan mengajukan cuti.</p>
    <div class="login-clock">
      <span data-live-clock>--:--:--</span>
      <span data-live-date>-</span>
    </div>
  </section>

  <section id="login-form-panel">
    <div class="login-box">
      <h2>Masuk ke akun Anda</h2>
      <p class="login-box__subtitle">Gunakan email dan kata sandi yang terdaftar.</p>

      <?php if ($error): ?>
        <div class="alert alert--danger"><?= esc($error) ?></div>
      <?php endif; ?>

      <form action="login-process.php" method="post">
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email" placeholder="nama@perusahaan.com" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label" for="password">Kata Sandi</label>
          <input class="form-control" type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn--accent btn--block">Masuk</button>
      </form>

      <div class="login-demo">
        <strong>Akun demo</strong> (setelah import database.sql)<br>
        HR &mdash; hr@perusahaan.com<br>
        Karyawan &mdash; andi@perusahaan.com<br>
        Kata sandi semua akun: <strong>password123</strong>
      </div>
    </div>
  </section>

</div>
<script src="js/script.js"></script>
</body>
</html>
