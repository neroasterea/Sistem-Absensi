# Sistem Kehadiran Karyawan (PHP + MySQL)

Aplikasi web presensi karyawan dengan 2 peran:
- **HR (admin):** live monitoring kehadiran, kelola tiket pengajuan cuti, log & rekap presensi (+ export CSV)
- **Karyawan (user):** absen masuk/pulang, tombol mulai/selesai istirahat, pengajuan tiket cuti

## Struktur Folder

```
absensi-karyawan/
├── config/database.php      # Konfigurasi koneksi database (PDO)
├── includes/                # auth.php, functions.php, header.php, footer.php
├── css/                     # style.css, login.css, dashboard.css
├── js/script.js             # Jam real-time, live monitoring, konfirmasi aksi
├── hr/                      # Halaman khusus role HR
├── karyawan/                # Halaman khusus role Karyawan
├── uploads/cuti/            # Lampiran pengajuan cuti
├── database.sql             # Skema database + data awal
├── index.php                # Halaman login
├── login-process.php
└── logout.php
```

## Cara Instalasi (XAMPP / Laragon)

1. Salin folder `absensi-karyawan` ke dalam `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka phpMyAdmin, buat database baru lalu **import** file `database.sql`
   (perintah `CREATE DATABASE` sudah termasuk di dalam file, jadi bisa langsung diimport tanpa membuat database manual).
3. Sesuaikan kredensial database di `config/database.php` jika perlu (default: host `localhost`, user `root`, password kosong).
4. Pastikan folder `uploads/cuti/` memiliki izin tulis (writable) untuk upload lampiran cuti.
5. Buka `http://localhost/absensi-karyawan/` di browser.

## Akun Demo

Semua akun memakai password: **password123**

| Peran     | Email                     |
|-----------|----------------------------|
| HR        | hr@perusahaan.com          |
| Karyawan  | andi@perusahaan.com        |
| Karyawan  | budi@perusahaan.com        |
| Karyawan  | citra@perusahaan.com       |

## Alur Presensi Karyawan

1. **Absen Masuk** → status otomatis "Hadir" atau "Terlambat" (dibandingkan jam masuk standar 08:00, bisa diubah lewat `JAM_MASUK_STANDAR` di `config/database.php`).
2. **Mulai Istirahat / Selesai Istirahat** → dicatat di tabel `istirahat_log`, status kerja berubah sementara ke "Istirahat".
3. **Absen Pulang** → mencatat jam keluar dan menutup sesi hari itu.

## Catatan Pengembangan Lanjutan

- Jam kerja standar & toleransi keterlambatan bisa diatur di `config/database.php`.
- Live monitoring HR melakukan polling otomatis setiap 15 detik lewat `hr/live-monitoring-data.php` (JSON).
- Untuk menandai karyawan yang tidak hadir tanpa keterangan ("alpha") secara otomatis, tambahkan cron job harian yang mengecek karyawan tanpa baris `presensi` di akhir hari kerja.
