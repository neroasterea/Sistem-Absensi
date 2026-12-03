<?php
/**
 * includes/functions.php
 * Kumpulan fungsi bantu: format tampilan, badge status, kalkulasi presensi, dsb.
 */

/**
 * Format tanggal ke Bahasa Indonesia, contoh: 22 September 2026
 */
function formatTanggalIndo(?string $tanggal): string
{
    if (empty($tanggal)) return '-';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($tanggal);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Format jam HH:MM, mengembalikan '-' jika kosong.
 */
function formatJam(?string $jam): string
{
    if (empty($jam)) return '-';
    return substr($jam, 0, 5);
}

/**
 * Mengembalikan kelas CSS badge sesuai status absensi.
 */
function badgeStatusAbsen(string $status): string
{
    $map = [
        'hadir'      => 'badge badge--hadir',
        'terlambat'  => 'badge badge--terlambat',
        'alpha'      => 'badge badge--alpha',
        'cuti'       => 'badge badge--cuti',
    ];
    return $map[$status] ?? 'badge';
}

/**
 * Mengembalikan label + kelas CSS badge sesuai status kerja saat ini (live monitoring).
 */
function labelStatusKerja(string $status): array
{
    $map = [
        'belum_masuk' => ['label' => 'Belum Masuk', 'class' => 'badge badge--belum-masuk'],
        'bekerja'     => ['label' => 'Sedang Bekerja', 'class' => 'badge badge--bekerja'],
        'istirahat'   => ['label' => 'Istirahat', 'class' => 'badge badge--istirahat'],
        'pulang'      => ['label' => 'Sudah Pulang', 'class' => 'badge badge--pulang'],
    ];
    return $map[$status] ?? ['label' => $status, 'class' => 'badge'];
}

/**
 * Mengembalikan label + kelas CSS badge sesuai status pengajuan cuti.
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
 * Label jenis cuti yang mudah dibaca.
 */
function labelJenisCuti(string $jenis): string
{
    $map = [
        'cuti_tahunan'    => 'Cuti Tahunan',
        'sakit'           => 'Sakit',
        'izin'            => 'Izin',
        'cuti_melahirkan' => 'Cuti Melahirkan',
        'lainnya'         => 'Lainnya',
    ];
    return $map[$jenis] ?? $jenis;
}

/**
 * Menentukan status absen (hadir/terlambat) berdasarkan jam masuk aktual
 * dibandingkan jam masuk standar perusahaan.
 */
function tentukanStatusAbsen(string $jamMasukAktual, string $jamMasukStandar = JAM_MASUK_STANDAR): string
{
    return (strtotime($jamMasukAktual) > strtotime($jamMasukStandar)) ? 'terlambat' : 'hadir';
}

/**
 * Menghasilkan kode tiket unik untuk pengajuan cuti, contoh: CT-20260922-4F2A
 */
function generateKodeTiket(): string
{
    return 'CT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

/**
 * Menghitung selisih hari (inklusif) antara dua tanggal.
 */
function selisihHari(string $mulai, string $selesai): int
{
    $a = new DateTime($mulai);
    $b = new DateTime($selesai);
    return $a->diff($b)->days + 1;
}

/**
 * Escape output HTML secara singkat.
 */
function esc(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
