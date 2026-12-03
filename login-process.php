<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    $_SESSION['login_error'] = 'Email dan kata sandi wajib diisi.';
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, nip, nama, email, password, role, status_aktif FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$akun = $stmt->fetch();

if (!$akun || !password_verify($password, $akun['password'])) {
    $_SESSION['login_error'] = 'Email atau kata sandi salah.';
    header('Location: index.php');
    exit;
}

if ((int)$akun['status_aktif'] !== 1) {
    $_SESSION['login_error'] = 'Akun Anda tidak aktif. Hubungi HR.';
    header('Location: index.php');
    exit;
}

// Login berhasil
$_SESSION['user_id'] = $akun['id'];
$_SESSION['nip']     = $akun['nip'];
$_SESSION['nama']    = $akun['nama'];
$_SESSION['role']    = $akun['role'];

header('Location: ' . ($akun['role'] === 'hr' ? 'hr/dashboard.php' : 'karyawan/dashboard.php'));
exit;
