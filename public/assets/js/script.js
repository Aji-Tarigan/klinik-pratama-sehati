document.addEventListener('DOMContentLoaded', function () {
  // Toggle show/hide password
  document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-target');
      var input = document.getElementById(targetId);
      var icon = btn.querySelector('i');
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
      }
    });
  });

  // Confirm delete / aksi berbahaya
  document.querySelectorAll('.confirm-action').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var msg = form.getAttribute('data-confirm') || 'Apakah Anda yakin?';
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Auto-dismiss toast
  document.querySelectorAll('.toast').forEach(function (toastEl) {
    var toast = new bootstrap.Toast(toastEl, { delay: 4000 });
    toast.show();
  });

  // Aktifkan tooltip bila ada
  var tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
  tooltipTriggerList.forEach(function (el) { new bootstrap.Tooltip(el); });

  // Ciutkan/lebarkan sidebar jadi icon-only - berguna saat browser dibuka
  // setengah layar supaya konten utama tetap punya ruang yang cukup.
  var collapseBtn = document.getElementById('sidebarCollapseBtn');
  var collapseIcon = document.getElementById('sidebarCollapseIcon');
  function applySidebarState(collapsed) {
    document.body.classList.toggle('sidebar-collapsed', collapsed);
    if (collapseIcon) {
      collapseIcon.classList.toggle('bi-chevron-double-left', !collapsed);
      collapseIcon.classList.toggle('bi-chevron-double-right', collapsed);
    }
  }
  var savedState = localStorage.getItem('sidebarCollapsed') === '1';
  applySidebarState(savedState);
  if (collapseBtn) {
    collapseBtn.addEventListener('click', function () {
      var collapsed = !document.body.classList.contains('sidebar-collapsed');
      applySidebarState(collapsed);
      localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0');
    });
  }

  // ---------------------------------------------------------------
  // V3 - kemudahan pengisian form (validasi yang SAH tetap di server)
  // ---------------------------------------------------------------

  // Kolom angka murni (mis. NIK): buang karakter selain digit saat mengetik/menempel
  document.querySelectorAll('input[data-digits]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var bersih = inp.value.replace(/\D+/g, '');
      if (bersih !== inp.value) inp.value = bersih;
    });
  });

  // Kolom telepon: hanya angka, +, spasi, dan tanda hubung
  document.querySelectorAll('input[data-phone]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var bersih = inp.value.replace(/[^\d+\-\s]/g, '');
      if (bersih !== inp.value) inp.value = bersih;
    });
  });

  // Penghitung digit untuk kolom ber-data-digits-count (mis. "12/16 digit")
  document.querySelectorAll('[data-count-for]').forEach(function (el) {
    var inp = document.getElementById(el.getAttribute('data-count-for'));
    var maks = el.getAttribute('data-count-max');
    if (!inp) return;
    function hitung() { el.textContent = inp.value.length + '/' + maks + ' digit'; }
    inp.addEventListener('input', hitung); hitung();
  });

  // Pindahkan fokus ke kolom pertama yang bermasalah setelah validasi server gagal
  var salah = document.querySelector('.is-invalid');
  if (salah && typeof salah.focus === 'function') {
    try { salah.focus({ preventScroll: true }); } catch (e) { salah.focus(); }
    salah.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  // Cegah klik ganda: setelah form dikirim, tombol kirim dinonaktifkan.
  // Nama/nilai tombol yang ditekan (mis. aksi=selesai) dipertahankan lewat input tersembunyi,
  // karena tombol yang dinonaktifkan tidak ikut terkirim.
  document.querySelectorAll('form').forEach(function (form) {
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
    if (form.hasAttribute('data-allow-resubmit')) return;
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;               // dibatalkan oleh confirm()
      if (form.dataset.sudahDikirim === '1') { e.preventDefault(); return; }
      form.dataset.sudahDikirim = '1';
      var pengirim = e.submitter;
      if (pengirim && pengirim.name) {
        var h = document.createElement('input');
        h.type = 'hidden'; h.name = pengirim.name; h.value = pengirim.value;
        form.appendChild(h);
      }
      setTimeout(function () {
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (b) {
          b.disabled = true;
          if (!b.dataset.labelAsli) {
            b.dataset.labelAsli = b.innerHTML;
            if (b === pengirim) b.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Menyimpan...';
          }
        });
      }, 0);
    });
  });

  // Tombol "kembali" browser (cache halaman) tidak boleh meninggalkan tombol dalam keadaan mati
  window.addEventListener('pageshow', function (ev) {
    if (!ev.persisted) return;
    document.querySelectorAll('form').forEach(function (form) {
      form.dataset.sudahDikirim = '0';
      form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (b) {
        b.disabled = false;
        if (b.dataset.labelAsli) { b.innerHTML = b.dataset.labelAsli; delete b.dataset.labelAsli; }
      });
    });
  });

  // V3 - Pemberitahuan pembaruan data rawat inap: memeriksa server berkala; tidak memuat ulang otomatis agar isian form tidak hilang
  document.querySelectorAll('[data-pembaruan-url]').forEach(function (banner) {
    var url = banner.getAttribute('data-pembaruan-url'), terakhir = banner.getAttribute('data-token');
    setInterval(function () {
      fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && j.token && j.token !== terakhir) banner.classList.remove('d-none'); })
        .catch(function () {});
    }, 20000);
  });
});
