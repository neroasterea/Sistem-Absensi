/**
 * js/script.js
 * Jam real-time, toggle lihat password (1 icon mata berganti), custom file upload,
 * live monitoring HR (polling), filter tabel instan, dan konfirmasi submit.
 */

document.addEventListener('DOMContentLoaded', function () {
  initJamRealTime();
  initToggleSidebar();
  initPasswordToggle();
  initDemoAutofill();
  initCustomFileInput();
  initKonfirmasiForm();
  initLiveMonitoring();
  initTableFilter();
  initCopyTiket();
  initDarkMode();
  initNotificationBell();
  initCommandPalette();
  initFloatingToasts();
});

/* ---------- Jam real-time (topbar, kartu presensi, login) ---------- */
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

/* ---------- Toggle Lihat / Sembunyikan Password (Cukup 1 Icon Mata) ---------- */
function initPasswordToggle() {
  const toggleBtn = document.getElementById('toggle-password-btn');
  if (!toggleBtn) return;
  const wrapper = toggleBtn.closest('.password-field-wrapper');
  if (!wrapper) return;
  const input = wrapper.querySelector('input');
  if (!input) return;

  const eyeSvg = document.getElementById('eye-icon-svg');

  toggleBtn.addEventListener('click', function () {
    if (input.type === 'password') {
      input.type = 'text';
      toggleBtn.setAttribute('aria-label', 'Sembunyikan kata sandi');
      toggleBtn.setAttribute('title', 'Sembunyikan kata sandi');
      if (eyeSvg) {
        eyeSvg.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
      }
    } else {
      input.type = 'password';
      toggleBtn.setAttribute('aria-label', 'Tampilkan kata sandi');
      toggleBtn.setAttribute('title', 'Tampilkan kata sandi');
      if (eyeSvg) {
        eyeSvg.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
      }
    }
  });
}

/* ---------- Custom File Input Display ---------- */
function initCustomFileInput() {
  const fileInput = document.getElementById('lampiran');
  const labelText = document.getElementById('file-chosen-text');
  if (!fileInput || !labelText) return;

  fileInput.addEventListener('change', function () {
    if (fileInput.files && fileInput.files.length > 0) {
      const file = fileInput.files[0];
      const sizeKb = Math.round(file.size / 1024);
      labelText.textContent = file.name + ' (' + sizeKb + ' KB)';
      labelText.classList.add('has-file');
    } else {
      labelText.textContent = 'Belum ada file dipilih';
      labelText.classList.remove('has-file');
    }
  });
}

/* ---------- Auto-Fill Akun Demo pada Login ---------- */
function initDemoAutofill() {
  const chips = document.querySelectorAll('[data-fill-email]');
  const emailInput = document.getElementById('email');
  const passInput = document.getElementById('password');

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      const email = chip.getAttribute('data-fill-email');
      const pass = chip.getAttribute('data-fill-pass');
      if (emailInput && email) emailInput.value = email;
      if (passInput && pass) passInput.value = pass;

      chips.forEach(function (c) { c.style.borderColor = ''; });
      chip.style.borderColor = 'var(--color-primary)';

      if (passInput) passInput.focus();
    });
  });
}

/* ---------- Toggle Sidebar (Mobile) ---------- */
function initToggleSidebar() {
  const btn = document.getElementById('menu-toggle');
  const shell = document.getElementById('app-shell');
  const overlay = document.getElementById('sidebar-overlay');
  if (!btn || !shell) return;

  btn.addEventListener('click', function () {
    shell.classList.toggle('sidebar-open');
  });

  // Close sidebar by tapping the overlay backdrop
  if (overlay) {
    overlay.addEventListener('click', function () {
      shell.classList.remove('sidebar-open');
    });
  }

  // Close sidebar on ESC key
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && shell.classList.contains('sidebar-open')) {
      shell.classList.remove('sidebar-open');
    }
  });
}

/* ---------- Konfirmasi Sebelum Submit Form Aksi Penting ---------- */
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

/* ---------- Live Monitoring HR: Polling Tiap 15 Detik ---------- */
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
          table.innerHTML = '<tr><td colspan="7" class="data-table__empty">Belum ada data karyawan aktif.</td></tr>';
        } else {
          table.innerHTML = data.karyawan.map(function (k) {
            let tipeHtml = '-';
            if (k.tipe_kehadiran === 'WFH') tipeHtml = '<span class="badge-tipe badge-tipe--wfh">WFH</span>';
            else if (k.tipe_kehadiran === 'Dinas') tipeHtml = '<span class="badge-tipe badge-tipe--dinas">Dinas Luar</span>';
            else if (k.tipe_kehadiran === 'WFO') tipeHtml = '<span class="badge-tipe badge-tipe--wfo">WFO</span>';

            let locHtml = '<span style="color:var(--corp-muted);">-</span>';
            if (k.jarak_meter !== null) {
              locHtml = '<span>' + k.jarak_meter + 'm</span>';
              if (k.latitude && k.longitude) {
                locHtml += ' &middot; <a href="https://maps.google.com/?q=' + k.latitude + ',' + k.longitude + '" target="_blank" style="color:var(--color-primary-600);">Peta</a>';
              }
            }
            if (k.foto_masuk) {
              locHtml += '<div><a href="../uploads/presensi/' + k.foto_masuk + '" target="_blank" style="color:#059669;font-weight:600;">Foto Selfie</a></div>';
            }

            let absenHtml = '<span style="color:var(--corp-muted);font-size:12px;">-</span>';
            if (k.status_absen === 'terlambat') absenHtml = '<span class="badge badge--danger">Terlambat</span>';
            else if (k.status_absen === 'hadir') absenHtml = '<span class="badge badge--success">Tepat Waktu</span>';

            return '<tr data-status="' + k.status_kerja + '" data-search="' + (k.nama + ' ' + k.departemen + ' ' + k.nip).toLowerCase() + '">' +
              '<td><div class="user-cell">' +
                '<div class="user-cell__avatar">' + k.inisial + '</div>' +
                '<div><div class="user-cell__name">' + k.nama + '</div>' +
                '<div class="user-cell__sub">NIP: ' + k.nip + ' &bull; ' + k.departemen + '</div></div>' +
              '</div></td>' +
              '<td>' + tipeHtml + '</td>' +
              '<td style="font-size:11.5px;">' + locHtml + '</td>' +
              '<td><strong>' + (k.jam_masuk || '-') + '</strong></td>' +
              '<td>' + (k.jam_keluar || '-') + '</td>' +
              '<td>' + renderBadge(k.status_kerja) + '</td>' +
              '<td>' + absenHtml + '</td>' +
            '</tr>';
          }).join('');

          // Re-trigger active filters if applied
          const searchInput = document.getElementById('search-karyawan');
          if (searchInput && searchInput.value) {
            searchInput.dispatchEvent(new Event('input'));
          }
        }

        if (updatedLabel) {
          const now = new Date();
          updatedLabel.innerHTML = '<span style="color:var(--color-success);">&#9679;</span> Diperbarui ' +
            String(now.getHours()).padStart(2, '0') + ':' +
            String(now.getMinutes()).padStart(2, '0') + ':' +
            String(now.getSeconds()).padStart(2, '0');
        }
      })
      .catch(function () {
        if (updatedLabel) updatedLabel.textContent = 'Gagal memuat data terbaru';
      });
  }

  muat();
  setInterval(muat, 15000);
}

/* ---------- Filter Tabel Instan (Search & Status) ---------- */
function initTableFilter() {
  const searchInput = document.getElementById('search-karyawan');
  const statusPills = document.querySelectorAll('.status-pill-btn');
  const tableBody = document.getElementById('live-monitoring-body');

  if (!tableBody) return;

  function filterRows() {
    const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const activePill = document.querySelector('.status-pill-btn.is-active');
    const targetStatus = activePill ? activePill.getAttribute('data-status-filter') : 'all';

    const rows = tableBody.querySelectorAll('tr[data-search]');
    let visibleCount = 0;

    rows.forEach(function (row) {
      const textMatch = !query || row.getAttribute('data-search').includes(query);
      const rowStatus = row.getAttribute('data-status');
      const statusMatch = targetStatus === 'all' || rowStatus === targetStatus;

      if (textMatch && statusMatch) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    const emptyRow = tableBody.querySelector('.filter-empty-row');
    if (visibleCount === 0 && rows.length > 0) {
      if (!emptyRow) {
        const tr = document.createElement('tr');
        tr.className = 'filter-empty-row';
        tr.innerHTML = '<td colspan="5" class="data-table__empty">Tidak ada data karyawan yang cocok dengan pencarian / filter.</td>';
        tableBody.appendChild(tr);
      }
    } else if (emptyRow) {
      emptyRow.remove();
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', filterRows);
  }

  statusPills.forEach(function (pill) {
    pill.addEventListener('click', function () {
      statusPills.forEach(function (p) { p.classList.remove('is-active'); });
      pill.classList.add('is-active');
      filterRows();
    });
  });
}

/* ---------- Salin Kode Tiket Cuti ke Clipboard ---------- */
function initCopyTiket() {
  document.querySelectorAll('[data-copy-tiket]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const kode = btn.getAttribute('data-copy-tiket');
      if (!kode) return;
      navigator.clipboard.writeText(kode).then(function () {
        const originalText = btn.innerHTML;
        btn.innerHTML = '&#10003; Tersalin!';
        setTimeout(function () {
          btn.innerHTML = originalText;
        }, 1800);
      });
    });
  });
}

/* ---------- Dark Mode / Light Mode Switcher ---------- */
function initDarkMode() {
  const btn = document.getElementById('theme-toggle-btn');
  if (!btn) return;

  function syncIcon() {
    const isDark = document.body.classList.contains('dark-mode');
    if (isDark) {
      btn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
      btn.title = 'Ganti ke Mode Terang';
    } else {
      btn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
      btn.title = 'Ganti ke Mode Gelap';
    }
  }

  syncIcon();
  btn.addEventListener('click', function () {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('hris_theme', isDark ? 'dark' : 'light');
    syncIcon();
  });
}

/* ---------- Notification Bell Dropdown ---------- */
function initNotificationBell() {
  const btn = document.getElementById('notif-bell-btn');
  const drop = document.getElementById('notif-dropdown');
  const badge = document.getElementById('notif-badge-count');
  if (!btn || !drop) return;

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    const opened = drop.classList.toggle('is-open');
    if (opened && badge) {
      const readUrl = btn.getAttribute('data-read-url');
      if (readUrl) {
        fetch(readUrl, { method: 'POST' }).then(function () {
          badge.style.display = 'none';
        }).catch(function () {});
      }
    }
  });

  document.addEventListener('click', function (e) {
    if (!drop.contains(e.target) && e.target !== btn) {
      drop.classList.remove('is-open');
    }
  });
}

/* ---------- Command Palette (Ctrl + K) ---------- */
function initCommandPalette() {
  const trigger = document.getElementById('cmd-trigger-btn');
  const backdrop = document.getElementById('cmd-backdrop');
  const input = document.getElementById('cmd-input');
  const results = document.getElementById('cmd-results');
  if (!backdrop || !input || !results) return;

  const navItems = Array.from(document.querySelectorAll('.sidebar__nav a.sidebar__item')).map(function (a) {
    return {
      title: a.textContent.replace(/\s+/g, ' ').trim(),
      href: a.getAttribute('href'),
      target: a.getAttribute('target') || '_self'
    };
  });

  function renderResults(q) {
    const query = (q || '').toLowerCase().trim();
    const filtered = navItems.filter(function (item) {
      return !query || item.title.toLowerCase().includes(query);
    });
    if (filtered.length === 0) {
      results.innerHTML = '<div style="padding:16px;text-align:center;font-size:12.5px;color:#64748B;">Menu tidak ditemukan.</div>';
      return;
    }
    results.innerHTML = filtered.map(function (item, idx) {
      return '<a href="' + item.href + '" target="' + item.target + '" class="cmd-item ' + (idx === 0 ? 'is-selected' : '') + '">' +
        '<span>' + item.title + '</span>' +
        '<span class="cmd-item__cat">Buka &rarr;</span>' +
      '</a>';
    }).join('');
  }

  function openCmd() {
    backdrop.classList.add('is-open');
    input.value = '';
    renderResults('');
    setTimeout(function () { input.focus(); }, 30);
  }

  function closeCmd() {
    backdrop.classList.remove('is-open');
  }

  if (trigger) trigger.addEventListener('click', openCmd);

  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (backdrop.classList.contains('is-open')) closeCmd();
      else openCmd();
    } else if (e.key === 'Escape' && backdrop.classList.contains('is-open')) {
      closeCmd();
    }
  });

  backdrop.addEventListener('click', function (e) {
    if (e.target === backdrop) closeCmd();
  });

  input.addEventListener('input', function () {
    renderResults(input.value);
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      const first = results.querySelector('.cmd-item');
      if (first) {
        e.preventDefault();
        first.click();
      }
    }
  });
}

/* ---------- Floating Toast Notifications ---------- */
function initFloatingToasts() {
  const container = document.getElementById('toast-container');
  if (!container) return;
  document.querySelectorAll('.alert--success, .alert-corp--success, .alert--danger, .alert-corp--danger').forEach(function (el) {
    const isErr = el.classList.contains('alert--danger') || el.classList.contains('alert-corp--danger');
    const text = el.textContent.replace(/\s+/g, ' ').trim();
    if (!text) return;
    const toast = document.createElement('div');
    toast.className = 'toast-item' + (isErr ? ' toast-item--danger' : '');
    toast.textContent = text;
    container.appendChild(toast);
    setTimeout(function () {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.3s ease';
      setTimeout(function () { toast.remove(); }, 350);
    }, 4500);
  });
}
