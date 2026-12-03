/**
 * js/script.js
 * Jam real-time, polling live monitoring (HR), toggle sidebar mobile,
 * dan konfirmasi sebelum submit aksi penting.
 */

document.addEventListener('DOMContentLoaded', function () {
  initJamRealTime();
  initToggleSidebar();
  initKonfirmasiForm();
  initLiveMonitoring();
});

/* ---------- Jam real-time (topbar & kartu presensi) ---------- */
function initJamRealTime() {
  const hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
  const bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  function tick() {
    const now = new Date();
    const jam = String(now.getHours()).padStart(2, '0') + ':' +
                String(now.getMinutes()).padStart(2, '0') + ':' +
                String(now.getSeconds()).padStart(2, '0');
    const tanggal = hariList[now.getDay()] + ', ' + now.getDate() + ' ' + bulanList[now.getMonth()] + ' ' + now.getFullYear();

    document.querySelectorAll('[data-live-clock]').forEach(function (el) {
      el.textContent = jam;
    });
    document.querySelectorAll('[data-live-date]').forEach(function (el) {
      el.textContent = tanggal;
    });
  }
  tick();
  setInterval(tick, 1000);
}

/* ---------- Toggle sidebar (mobile) ---------- */
function initToggleSidebar() {
  const btn = document.getElementById('menu-toggle');
  const shell = document.getElementById('app-shell');
  if (!btn || !shell) return;
  btn.addEventListener('click', function () {
    shell.classList.toggle('sidebar-open');
  });
}

/* ---------- Konfirmasi sebelum submit form beraksi (approve/reject/logout) ---------- */
function initKonfirmasiForm() {
  document.querySelectorAll('[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      const pesan = form.getAttribute('data-confirm') || 'Yakin ingin melanjutkan?';
      if (!confirm(pesan)) {
        e.preventDefault();
      }
    });
  });
}

/* ---------- Live monitoring HR: polling data via fetch tiap 15 detik ---------- */
function initLiveMonitoring() {
  const table = document.getElementById('live-monitoring-body');
  if (!table) return;

  const endpoint = table.getAttribute('data-endpoint');
  const updatedLabel = document.getElementById('live-monitoring-updated');

  function renderBadge(status) {
    const map = {
      belum_masuk: ['Belum Masuk', 'badge--belum-masuk'],
      bekerja: ['Sedang Bekerja', 'badge--bekerja'],
      istirahat: ['Istirahat', 'badge--istirahat'],
      pulang: ['Sudah Pulang', 'badge--pulang'],
      cuti: ['Cuti Hari Ini', 'badge--cuti'],
    };
    const item = map[status] || [status, ''];
    return '<span class="badge ' + item[1] + '">' + item[0] + '</span>';
  }

  function muat() {
    fetch(endpoint, { headers: { 'X-Requested-With': 'fetch' } })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (!data || !Array.isArray(data.karyawan)) return;

        if (data.karyawan.length === 0) {
          table.innerHTML = '<tr><td colspan="5" class="data-table__empty">Belum ada data karyawan aktif.</td></tr>';
        } else {
          table.innerHTML = data.karyawan.map(function (k) {
            return '<tr>' +
              '<td><div class="cell-user">' +
                '<div class="cell-user__avatar">' + k.inisial + '</div>' +
                '<div><div class="cell-user__name">' + k.nama + '</div>' +
                '<div class="cell-user__nip">' + k.nip + ' &middot; ' + k.departemen + '</div></div>' +
              '</div></td>' +
              '<td>' + (k.jam_masuk || '-') + '</td>' +
              '<td>' + (k.jam_keluar || '-') + '</td>' +
              '<td>' + renderBadge(k.status_kerja) + '</td>' +
              '<td>' + k.status_absen_label + '</td>' +
            '</tr>';
          }).join('');
        }

        if (updatedLabel) {
          const now = new Date();
          updatedLabel.textContent = 'Diperbarui ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0');
        }
      })
      .catch(function () {
        if (updatedLabel) updatedLabel.textContent = 'Gagal memuat data terbaru';
      });
  }

  muat();
  setInterval(muat, 15000);
}
