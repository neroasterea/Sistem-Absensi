<?php
/**
 * includes/auth.php
 * Helper session, login guard, dan role guard.
 * File ini HARUS di-include sebelum ada output HTML apapun.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Mengecek apakah user sudah login.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Memaksa user harus login, jika belum -> redirect ke halaman login.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . baseUrlAuth() . 'index.php');
        exit;
    }
}

/**
 * Memaksa role tertentu yang boleh mengakses halaman.
 * @param string $role 'hr' atau 'karyawan'
 */
function requireRole(string $role): void
{
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . baseUrlAuth() . ($_SESSION['role'] === 'hr' ? 'hr/dashboard.php' : 'karyawan/dashboard.php'));
        exit;
    }
}

/**
 * Path relatif ke root project, dipakai untuk redirect dari dalam folder hr/ atau karyawan/.
 */
function baseUrlAuth(): string
{
    $inSubfolder = (strpos($_SERVER['SCRIPT_NAME'], '/hr/') !== false)
        || (strpos($_SERVER['SCRIPT_NAME'], '/karyawan/') !== false);
    return $inSubfolder ? '../' : '';
}

/**
 * Data user yang sedang login.
 */
function currentUser(): array
{
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'nama'  => $_SESSION['nama'] ?? '',
        'role'  => $_SESSION['role'] ?? '',
        'nip'   => $_SESSION['nip'] ?? '',
    ];
}
