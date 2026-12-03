<?php
/**
 * includes/functions.php
 * Kumpulan fungsi bantu enterprise HRIS: format tampilan, badge status,
 * kalkulasi presensi, lembur SPKL, kuota cuti, dan SOP industri perusahaan.
 */

if (!defined('JAM_MASUK_STANDAR')) {
    define('JAM_MASUK_STANDAR', '08:00:00');
}
if (!defined('JAM_PULANG_STANDAR')) {
    define('JAM_PULANG_STANDAR', '17:00:00');
}

/**
 * Format tanggal ke Bahasa Indonesia (contoh: Senin, 24 November 2026 atau 24 November 2026)
 */
function formatTanggalIndo(?string $tanggal, bool $denganHari = false): string
{
    if (empty($tanggal)) return '-';
    $hari = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => "Jum'at", 'Saturday' => 'Sabtu'
    ];
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($tanggal);
    $tglStr = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($denganHari) {
        $namaHari = $hari[date('l', $ts)] ?? '';
        return "{$namaHari}, {$tglStr}";
    }
    return $tglStr;
}

/**
 * Format jam HH:MM WIB
 */
function formatJam(?string $jam): string
{
    if (empty($jam)) return '-';
    return substr($jam, 0, 5) . ' WIB';
}

/**
 * Format jam sederhana HH:MM
 */
function formatJamSimple(?string $jam): string
{
    if (empty($jam)) return '-';
    return substr($jam, 0, 5);
}

/**
 * Menghitung durasi kerja efektif antara jam masuk dan jam keluar (dalam jam dan menit).
 */
function hitungDurasiKerja(?string $jamMasuk, ?string $jamKeluar): string
{
    if (empty($jamMasuk) || empty($jamKeluar)) {
        return '-';
    }
    $t1 = strtotime($jamMasuk);
    $t2 = strtotime($jamKeluar);
    if ($t2 < $t1) return '-';

    $diff = $t2 - $t1;
    // Pengurangan 1 jam istirahat otomatis jika kerja lebih dari 5 jam (SOP Ketenagakerjaan UU Cipta Kerja)
    if ($diff >= 18000) {
        $diff -= 3600;
    }

    $jam = floor($diff / 3600);
    $menit = floor(($diff % 3600) / 60);

    if ($jam > 0 && $menit > 0) {
        return "{$jam}j {$menit}m";
    } elseif ($jam > 0) {
        return "{$jam} Jam";
    }
    return "{$menit} Menit";
}

/**
 * Menghitung selisih keterlambatan dalam menit jika jam masuk melebihi jam masuk standar.
 */
function hitungKeterlambatanTeks(?string $jamMasuk, string $jamStandar = JAM_MASUK_STANDAR): string
{
    if (empty($jamMasuk)) return '-';
    $aktual = strtotime($jamMasuk);
    $standar = strtotime($jamStandar);
    if ($aktual <= $standar) {
        return 'Tepat Waktu';
    }
    $selisihMenit = ceil(($aktual - $standar) / 60);
    return "Terlambat {$selisihMenit} Menit";
}

/**
 * Menghitung kuota dan saldo cuti tahunan karyawan
 */
function ambilSaldoCuti(PDO $pdo, int $userId): array
{
    $tahun = (int)date('Y');
    
    // Ambil kuota default karyawan dari tabel users
    $stmtUser = $pdo->prepare("SELECT kuota_cuti FROM users WHERE id = ?");
    $stmtUser->execute([$userId]);
    $kuotaAwal = (int)($stmtUser->fetchColumn() ?: 12);

    $stmt = $pdo->prepare("SELECT tanggal_mulai, tanggal_selesai FROM cuti 
                           WHERE user_id = ? AND jenis_cuti = 'cuti_tahunan' AND status = 'disetujui' 
                           AND YEAR(tanggal_mulai) = ?");
    $stmt->execute([$userId, $tahun]);
    $cutiList = $stmt->fetchAll();

    $hariTerpakai = 0;
    foreach ($cutiList as $c) {
        $hariTerpakai += selisihHari($c['tanggal_mulai'], $c['tanggal_selesai']);
    }

    $sisa = max(0, $kuotaAwal - $hariTerpakai);

    return [
        'kuota'    => $kuotaAwal,
        'terpakai' => $hariTerpakai,
        'sisa'     => $sisa,
        'tahun'    => $tahun
    ];
}

/**
 * Mengembalikan badge presensi status
 */
function badgeStatusAbsen(string $status): string
{
    $map = [
        'hadir'      => 'badge badge--hadir',
        'terlambat'  => 'badge badge--terlambat',
        'alpha'      => 'badge badge--alpha',
        'cuti'       => 'badge badge--cuti',
        'izin'       => 'badge badge--izin',
    ];
    return $map[$status] ?? 'badge';
}

/**
 * Status kerja saat ini (live tracking)
 */
function labelStatusKerja(string $status): array
{
    $map = [
        'belum_masuk' => ['label' => 'Belum Masuk', 'class' => 'badge badge--belum-masuk'],
        'bekerja'     => ['label' => 'Sedang Bekerja', 'class' => 'badge badge--bekerja'],
        'istirahat'   => ['label' => 'Istirahat Kerja', 'class' => 'badge badge--istirahat'],
        'pulang'      => ['label' => 'Sudah Pulang', 'class' => 'badge badge--pulang'],
    ];
    return $map[$status] ?? ['label' => $status, 'class' => 'badge'];
}

/**
 * Badge status approval (cuti & lembur)
 */
function badgeStatusCuti(string $status): string
{
    $map = [
        'pending'   => 'badge badge--pending',
        'disetujui' => 'badge badge--disetujui',
        'ditolak'   => 'badge badge--ditolak',
    ];
    return $map[$status] ?? 'badge';
}

/**
 * Label jenis cuti resmi
 */
function labelJenisCuti(string $jenis): string
{
    $map = [
        'cuti_tahunan'    => 'Cuti Tahunan',
        'sakit'           => 'Izin Sakit',
        'izin'            => 'Izin Keperluan Pribadi',
        'cuti_melahirkan' => 'Cuti Melahirkan',
        'lainnya'         => 'Cuti Khusus / Lainnya',
    ];
    return $map[$jenis] ?? $jenis;
}

/**
 * Badge tipe kehadiran WFO / WFH / Dinas
 */
function badgeTipeKehadiran(string $tipe): string
{
    $tipe = strtoupper($tipe);
    if ($tipe === 'WFH') {
        return '<span class="badge-tipe badge-tipe--wfh">WFH</span>';
    } elseif ($tipe === 'DINAS') {
        return '<span class="badge-tipe badge-tipe--dinas">Dinas Luar</span>';
    }
    return '<span class="badge-tipe badge-tipe--wfo">WFO</span>';
}

/**
 * Menentukan status absen berdasarkan jam masuk
 */
function tentukanStatusAbsen(string $jamMasukAktual, string $jamMasukStandar = JAM_MASUK_STANDAR): string
{
    return (strtotime($jamMasukAktual) > strtotime($jamMasukStandar)) ? 'terlambat' : 'hadir';
}

/**
 * Kode tiket cuti
 */
function generateKodeTiket(): string
{
    return 'CT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

/**
 * Kode SPKL lembur
 */
function generateKodeLembur(): string
{
    return 'SPKL-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

/**
 * Menghitung selisih hari inklusif
 */
function selisihHari(string $mulai, string $selesai): int
{
    $a = new DateTime($mulai);
    $b = new DateTime($selesai);
    return (int)$a->diff($b)->days + 1;
}

/**
 * Escape HTML
 */
function esc(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka ke Rupiah (Rp 1.500.000)
 */
function formatRupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Ambil seluruh konfigurasi perusahaan dari tabel pengaturan
 */
function ambilSemuaPengaturan(PDO $pdo): array
{
    try {
        $stmt = $pdo->query('SELECT nama_kunci, nilai FROM pengaturan');
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Catat aktivitas ke Audit Trail Sistem
 */
function catatAuditLog(PDO $pdo, string $modul, string $aksi, string $deskripsi, ?array $user = null): void
{
    try {
        if ($user === null && function_exists('currentUser')) {
            $user = currentUser();
        }
        $userId = $user['id'] ?? null;
        $namaUser = $user['nama'] ?? 'System';
        $roleUser = $user['role'] ?? 'system';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare('INSERT INTO audit_log (user_id, nama_user, role_user, modul, aksi, deskripsi, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $namaUser, $roleUser, $modul, $aksi, $deskripsi, $ip]);
    } catch (Throwable $e) {
        // Jangan gagalkan transaksi utama jika audit log gagal
    }
}

/**
 * Hitung jarak antara dua koordinat GPS dalam meter (Haversine Formula)
 */
function hitungJarakMeter(float $lat1, float $lon1, float $lat2, float $lon2): int
{
    $earthRadius = 6371000; // meter
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return (int)round($earthRadius * $c);
}

/**
 * Generate Kode Slip Gaji (PAY-202611-K0001-XXXX)
 */
function generateKodeSlip(int $bulan, int $tahun, string $nip): string
{
    $periode = sprintf('%04d%02d', $tahun, $bulan);
    return 'PAY-' . $periode . '-' . preg_replace('/[^A-Z0-9]/i', '', $nip) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

/**
 * Generate Kode Klaim Reimbursement
 */
function generateKodeKlaim(): string
{
    return 'RMB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

/**
 * Label kategori reimbursement
 */
function labelKategoriReimburse(string $kat): string
{
    $map = [
        'transportasi' => 'Transportasi & Bensin Dinas',
        'makan_lembur' => 'Uang Makan & Lembur',
        'medis'        => 'Kesehatan & Medis',
        'alat_kerja'   => 'Perlengkapan & Alat Kerja',
        'lainnya'      => 'Operasional Lainnya',
    ];
    return $map[$kat] ?? ucfirst($kat);
}

/**
 * Badge status reimbursement
 */
function badgeStatusReimburse(string $status): string
{
    $map = [
        'pending'    => 'badge badge--pending',
        'disetujui'  => 'badge badge--disetujui',
        'dibayarkan' => 'badge badge--hadir',
        'ditolak'    => 'badge badge--ditolak',
    ];
    return $map[$status] ?? 'badge';
}

/**
 * Badge status payroll
 */
function badgeStatusPayroll(string $status): string
{
    $map = [
        'draft'     => 'badge badge--pending',
        'disetujui' => 'badge badge--disetujui',
        'dibayar'   => 'badge badge--hadir',
    ];
    return $map[$status] ?? 'badge';
}

/**
 * Ambil jadwal shift karyawan pada tanggal tertentu (fallback ke jam standar)
 */
function ambilShiftKaryawanHariIni(PDO $pdo, int $userId, string $tanggal): ?array
{
    try {
        $stmt = $pdo->prepare('SELECT s.* FROM jadwal_shift js JOIN shifts s ON js.shift_id = s.id WHERE js.user_id = ? AND js.tanggal = ? LIMIT 1');
        $stmt->execute([$userId, $tanggal]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Nama bulan dalam Bahasa Indonesia
 */
function namaBulanIndo(int $bulan): string
{
    $list = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    return $list[$bulan] ?? '-';
}

/**
 * Kirim notifikasi internal ke user
 */
function kirimNotifikasi(PDO $pdo, int $userId, string $judul, string $pesan, string $linkUrl = ''): void
{
    try {
        $stmt = $pdo->prepare('INSERT INTO notifikasi (user_id, judul, pesan, link_url) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $judul, $pesan, $linkUrl]);
    } catch (Throwable $e) {
        // Abaikan jika gagal
    }
}

/**
 * Hitung Grade KPI dari nilai akhir (0-100)
 */
function hitungGradeKPI(float $nilai): string
{
    if ($nilai >= 90) return 'A';
    if ($nilai >= 80) return 'B';
    if ($nilai >= 65) return 'C';
    return 'D';
}

/**
 * Badge warna Grade KPI
 */
function badgeGradeKPI(string $grade): string
{
    $map = [
        'A' => 'badge badge--hadir',
        'B' => 'badge badge--bekerja',
        'C' => 'badge badge--terlambat',
        'D' => 'badge badge--ditolak',
    ];
    return $map[$grade] ?? 'badge';
}
