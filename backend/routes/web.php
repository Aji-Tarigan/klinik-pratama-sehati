<?php
/**
 * Tabel rute aplikasi. Kunci = URL (relatif terhadap BASE_URL), nilai:
 *   controller : berkas di backend/controllers/<controller>.php  (logika, query, validasi)
 *   view       : berkas di frontend/views/<view>.php              (HTML), opsional
 *   auth       : true = wajib login (middleware/auth.php); false = halaman publik
 *   roles      : daftar role yang boleh mengakses (middleware/role.php); kosong = semua role yang login
 *   redirect   : pengalihan permanen (URL lama yang halamannya sudah digabung)
 * Hanya URL yang terdaftar di sini yang dapat dijalankan; yang lain menghasilkan 404.
 * Dua URL boleh memakai controller/view yang sama (mis. laporan admin & pemilik) dengan role berbeda.
 */
return [
    // ---- admin ----
    'admin/dashboard/index.php' => ['controller' => 'admin/dashboard/index', 'view' => 'admin/dashboard/index', 'auth' => true, 'roles' => ['admin']],
    'admin/kamar/edit.php' => ['controller' => 'admin/kamar/edit', 'view' => 'admin/kamar/edit', 'auth' => true, 'roles' => ['admin']],
    'admin/kamar/index.php' => ['controller' => 'admin/kamar/index', 'view' => 'admin/kamar/index', 'auth' => true, 'roles' => ['admin']],
    'admin/kamar/tambah.php' => ['controller' => 'admin/kamar/tambah', 'view' => 'admin/kamar/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/karyawan/edit.php' => ['controller' => 'admin/karyawan/edit', 'view' => 'admin/karyawan/edit', 'auth' => true, 'roles' => ['admin']],
    'admin/karyawan/index.php' => ['controller' => 'admin/karyawan/index', 'view' => 'admin/karyawan/index', 'auth' => true, 'roles' => ['admin']],
    'admin/karyawan/tambah.php' => ['controller' => 'admin/karyawan/tambah', 'view' => 'admin/karyawan/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/karyawan/toggle_status.php' => ['controller' => 'admin/karyawan/toggle_status', 'auth' => true, 'roles' => ['admin']],
    'admin/laporan/obat.php' => ['redirect' => 'admin/laporan/resep.php?tab=obat', 'auth' => true],
    'admin/laporan/pasien.php' => ['controller' => 'laporan/pasien', 'view' => 'laporan/pasien', 'auth' => true, 'roles' => ['admin']],
    'admin/laporan/pembayaran.php' => ['controller' => 'admin/laporan/pembayaran', 'view' => 'admin/laporan/pembayaran', 'auth' => true, 'roles' => ['admin']],
    'admin/laporan/pemeriksaan.php' => ['controller' => 'laporan/pemeriksaan', 'view' => 'laporan/pemeriksaan', 'auth' => true, 'roles' => ['admin']],
    'admin/laporan/pendapatan.php' => ['redirect' => 'admin/laporan/pembayaran.php', 'auth' => true],
    'admin/laporan/rawat_inap.php' => ['controller' => 'laporan/rawat_inap', 'view' => 'laporan/rawat_inap', 'auth' => true, 'roles' => ['admin']],
    'admin/laporan/rekam_medis.php' => ['redirect' => 'admin/laporan/pemeriksaan.php', 'auth' => true],
    'admin/laporan/resep.php' => ['controller' => 'laporan/resep', 'view' => 'laporan/resep', 'auth' => true, 'roles' => ['admin']],
    'admin/login_logs/index.php' => ['controller' => 'login_logs/index', 'view' => 'login_logs/index', 'auth' => true, 'roles' => ['admin']],
    'admin/notifikasi/index.php' => ['redirect' => 'notifikasi.php', 'auth' => false],
    'admin/obat/detail.php' => ['controller' => 'admin/obat/detail', 'view' => 'admin/obat/detail', 'auth' => true, 'roles' => ['admin']],
    'admin/obat/edit.php' => ['controller' => 'admin/obat/edit', 'view' => 'admin/obat/edit', 'auth' => true, 'roles' => ['admin']],
    'admin/obat/hapus.php' => ['controller' => 'admin/obat/hapus', 'auth' => true, 'roles' => ['admin']],
    'admin/obat/index.php' => ['controller' => 'admin/obat/index', 'view' => 'admin/obat/index', 'auth' => true, 'roles' => ['admin']],
    'admin/obat/tambah.php' => ['controller' => 'admin/obat/tambah', 'view' => 'admin/obat/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/pasien/detail.php' => ['controller' => 'admin/pasien/detail', 'auth' => false],
    'admin/pasien/edit.php' => ['controller' => 'admin/pasien/edit', 'view' => 'admin/pasien/edit', 'auth' => true, 'roles' => ['admin']],
    'admin/pasien/index.php' => ['controller' => 'admin/pasien/index', 'view' => 'admin/pasien/index', 'auth' => true, 'roles' => ['admin']],
    'admin/pasien/tambah.php' => ['controller' => 'admin/pasien/tambah', 'view' => 'admin/pasien/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/pelayanan/edit.php' => ['controller' => 'admin/pelayanan/edit', 'view' => 'admin/pelayanan/edit', 'auth' => true, 'roles' => ['admin']],
    'admin/pelayanan/hapus.php' => ['controller' => 'admin/pelayanan/hapus', 'auth' => true, 'roles' => ['admin']],
    'admin/pelayanan/index.php' => ['controller' => 'admin/pelayanan/index', 'view' => 'admin/pelayanan/index', 'auth' => true, 'roles' => ['admin']],
    'admin/pelayanan/sublayanan.php' => ['controller' => 'admin/pelayanan/sublayanan', 'view' => 'admin/pelayanan/sublayanan', 'auth' => true, 'roles' => ['admin']],
    'admin/pelayanan/tambah.php' => ['controller' => 'admin/pelayanan/tambah', 'view' => 'admin/pelayanan/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/pembayaran/detail.php' => ['controller' => 'admin/pembayaran/detail', 'view' => 'admin/pembayaran/detail', 'auth' => true, 'roles' => ['admin']],
    'admin/pembayaran/edit.php' => ['controller' => 'admin/pembayaran/edit', 'view' => 'admin/pembayaran/edit', 'auth' => true, 'roles' => ['admin']],
    'admin/pembayaran/index.php' => ['controller' => 'admin/pembayaran/index', 'view' => 'admin/pembayaran/index', 'auth' => true, 'roles' => ['admin']],
    'admin/pembayaran/struk.php' => ['controller' => 'admin/pembayaran/struk', 'view' => 'admin/pembayaran/struk', 'auth' => true, 'roles' => ['admin']],
    'admin/pembayaran/tambah.php' => ['controller' => 'admin/pembayaran/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/pemeriksaan/detail.php' => ['controller' => 'admin/pemeriksaan/detail', 'view' => 'admin/pemeriksaan/detail', 'auth' => true, 'roles' => ['admin']],
    'admin/pemeriksaan/index.php' => ['controller' => 'admin/pemeriksaan/index', 'view' => 'admin/pemeriksaan/index', 'auth' => true, 'roles' => ['admin']],
    'admin/pemeriksaan/tambah.php' => ['controller' => 'admin/pemeriksaan/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/pendaftaran/antrean_cetak.php' => ['controller' => 'admin/pendaftaran/antrean_cetak', 'view' => 'admin/pendaftaran/antrean_cetak', 'auth' => true, 'roles' => ['admin']],
    'admin/pendaftaran/index.php' => ['controller' => 'admin/pendaftaran/index', 'view' => 'admin/pendaftaran/index', 'auth' => true, 'roles' => ['admin']],
    'admin/pendaftaran/tambah.php' => ['controller' => 'admin/pendaftaran/tambah', 'view' => 'admin/pendaftaran/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/pendaftaran/ubah_status.php' => ['controller' => 'admin/pendaftaran/ubah_status', 'auth' => true, 'roles' => ['admin']],
    'admin/pengguna/edit.php' => ['controller' => 'admin/pengguna/edit', 'view' => 'admin/pengguna/edit', 'auth' => true, 'roles' => ['admin']],
    'admin/pengguna/index.php' => ['controller' => 'admin/pengguna/index', 'view' => 'admin/pengguna/index', 'auth' => true, 'roles' => ['admin']],
    'admin/pengguna/tambah.php' => ['controller' => 'admin/pengguna/tambah', 'view' => 'admin/pengguna/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/pengguna/toggle_status.php' => ['controller' => 'admin/pengguna/toggle_status', 'auth' => true, 'roles' => ['admin']],
    'admin/rawat_inap/index.php' => ['controller' => 'admin/rawat_inap/index', 'view' => 'admin/rawat_inap/index', 'auth' => true, 'roles' => ['admin']],
    'admin/rawat_inap/keluar.php' => ['controller' => 'admin/rawat_inap/keluar', 'auth' => true, 'roles' => ['admin']],
    'admin/rawat_inap/tambah.php' => ['controller' => 'admin/rawat_inap/tambah', 'view' => 'admin/rawat_inap/tambah', 'auth' => true, 'roles' => ['admin']],
    'admin/resep/batalkan.php' => ['redirect' => 'admin/resep/index.php', 'auth' => true, 'roles' => ['admin']],
    'admin/resep/detail.php' => ['controller' => 'admin/resep/detail', 'view' => 'admin/resep/detail', 'auth' => true, 'roles' => ['admin']],
    'admin/resep/index.php' => ['controller' => 'admin/resep/index', 'view' => 'admin/resep/index', 'auth' => true, 'roles' => ['admin']],
    'admin/resep/tambah.php' => ['controller' => 'admin/resep/tambah', 'auth' => true, 'roles' => ['admin']],

    // ---- apoteker ----
    'apoteker/dashboard/index.php' => ['controller' => 'apoteker/dashboard/index', 'view' => 'apoteker/dashboard/index', 'auth' => true, 'roles' => ['apoteker']],
    'apoteker/obat/index.php' => ['controller' => 'apoteker/obat/index', 'view' => 'apoteker/obat/index', 'auth' => true, 'roles' => ['apoteker']],
    'apoteker/resep/aksi.php' => ['controller' => 'apoteker/resep/aksi', 'auth' => true, 'roles' => ['apoteker']],
    'apoteker/resep/detail.php' => ['controller' => 'apoteker/resep/detail', 'view' => 'apoteker/resep/detail', 'auth' => true, 'roles' => ['apoteker']],
    'apoteker/resep/index.php' => ['controller' => 'apoteker/resep/index', 'view' => 'apoteker/resep/index', 'auth' => true, 'roles' => ['apoteker']],

    // ---- (umum) ----
    'audit_log.php' => ['controller' => 'audit_log', 'view' => 'audit_log', 'auth' => true, 'roles' => ['admin', 'pemilik']],

    // ---- auth ----
    'auth/login.php' => ['controller' => 'auth/login', 'view' => 'auth/login', 'auth' => false],
    'auth/logout.php' => ['controller' => 'auth/logout', 'auth' => false],
    'auth/proses_login.php' => ['controller' => 'auth/proses_login', 'auth' => false],

    // ---- dokter ----
    'dokter/antrean/index.php' => ['controller' => 'dokter/antrean/index', 'view' => 'dokter/antrean/index', 'auth' => true, 'roles' => ['dokter']],
    'dokter/dashboard/index.php' => ['controller' => 'dokter/dashboard/index', 'view' => 'dokter/dashboard/index', 'auth' => true, 'roles' => ['dokter']],
    'dokter/pasien/index.php' => ['controller' => 'dokter/pasien/index', 'view' => 'dokter/pasien/index', 'auth' => true, 'roles' => ['dokter']],
    'dokter/pemeriksaan/form.php' => ['controller' => 'dokter/pemeriksaan/form', 'view' => 'dokter/pemeriksaan/form', 'auth' => true, 'roles' => ['dokter']],
    'dokter/pemeriksaan/mulai.php' => ['controller' => 'dokter/pemeriksaan/mulai', 'auth' => true, 'roles' => ['dokter']],
    'dokter/pemeriksaan/resep_pengganti.php' => ['controller' => 'dokter/pemeriksaan/resep_pengganti', 'view' => 'dokter/pemeriksaan/resep_pengganti', 'auth' => true, 'roles' => ['dokter']],
    'dokter/rawat_inap/detail.php' => ['controller' => 'dokter/rawat_inap/detail', 'view' => 'dokter/rawat_inap/detail', 'auth' => true, 'roles' => ['dokter']],
    'dokter/rawat_inap/index.php' => ['controller' => 'dokter/rawat_inap/index', 'view' => 'dokter/rawat_inap/index', 'auth' => true, 'roles' => ['dokter']],
    'dokter/rawat_inap/pembaruan.php' => ['controller' => 'dokter/rawat_inap/pembaruan', 'auth' => true, 'roles' => ['dokter']],

    // ---- (umum) ----
    'index.php' => ['controller' => 'index', 'auth' => false],
    'laporan_pelayanan.php' => ['controller' => 'laporan_pelayanan', 'view' => 'laporan_pelayanan', 'auth' => true, 'roles' => ['admin', 'pemilik']],
    'laporan_penggunaan_obat.php' => ['controller' => 'laporan_penggunaan_obat', 'view' => 'laporan_penggunaan_obat', 'auth' => true, 'roles' => ['admin', 'pemilik']],
    'notifikasi.php' => ['controller' => 'notifikasi', 'view' => 'notifikasi', 'auth' => true],
    'pasien_detail.php' => ['controller' => 'pasien_detail', 'view' => 'pasien_detail', 'auth' => true, 'roles' => ['admin', 'dokter', 'perawat']],

    // ---- pemilik ----
    'pemilik/dashboard/index.php' => ['controller' => 'pemilik/dashboard/index', 'view' => 'pemilik/dashboard/index', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/laporan/obat.php' => ['redirect' => 'pemilik/laporan/resep.php?tab=obat', 'auth' => true],
    'pemilik/laporan/pasien.php' => ['controller' => 'laporan/pasien', 'view' => 'laporan/pasien', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/laporan/pembayaran.php' => ['controller' => 'pemilik/laporan/pembayaran', 'view' => 'pemilik/laporan/pembayaran', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/laporan/pemeriksaan.php' => ['controller' => 'laporan/pemeriksaan', 'view' => 'laporan/pemeriksaan', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/laporan/pendapatan.php' => ['redirect' => 'pemilik/laporan/pembayaran.php', 'auth' => true],
    'pemilik/laporan/rawat_inap.php' => ['controller' => 'laporan/rawat_inap', 'view' => 'laporan/rawat_inap', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/laporan/rekam_medis.php' => ['redirect' => 'pemilik/laporan/pemeriksaan.php', 'auth' => true],
    'pemilik/laporan/resep.php' => ['controller' => 'laporan/resep', 'view' => 'laporan/resep', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/login_logs/index.php' => ['controller' => 'login_logs/index', 'view' => 'login_logs/index', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/monitoring/obat.php' => ['controller' => 'pemilik/monitoring/obat', 'view' => 'pemilik/monitoring/obat', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/monitoring/pasien.php' => ['controller' => 'pemilik/monitoring/pasien', 'view' => 'pemilik/monitoring/pasien', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/monitoring/pembayaran.php' => ['controller' => 'pemilik/monitoring/pembayaran', 'view' => 'pemilik/monitoring/pembayaran', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/monitoring/pemeriksaan.php' => ['controller' => 'pemilik/monitoring/pemeriksaan', 'view' => 'pemilik/monitoring/pemeriksaan', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/monitoring/rawat_inap.php' => ['controller' => 'pemilik/monitoring/rawat_inap', 'view' => 'pemilik/monitoring/rawat_inap', 'auth' => true, 'roles' => ['pemilik']],
    'pemilik/notifikasi/index.php' => ['redirect' => 'notifikasi.php', 'auth' => false],

    // ---- perawat ----
    'perawat/dashboard/index.php' => ['controller' => 'perawat/dashboard/index', 'view' => 'perawat/dashboard/index', 'auth' => true, 'roles' => ['perawat']],
    'perawat/pengkajian/form.php' => ['controller' => 'perawat/pengkajian/form', 'view' => 'perawat/pengkajian/form', 'auth' => true, 'roles' => ['perawat']],
    'perawat/pengkajian/index.php' => ['controller' => 'perawat/pengkajian/index', 'view' => 'perawat/pengkajian/index', 'auth' => true, 'roles' => ['perawat']],
    'perawat/pengkajian/panggil.php' => ['controller' => 'perawat/pengkajian/panggil', 'auth' => true, 'roles' => ['perawat']],
    'perawat/rawat_inap/index.php' => ['controller' => 'perawat/rawat_inap/index', 'view' => 'perawat/rawat_inap/index', 'auth' => true, 'roles' => ['perawat']],
    'perawat/rawat_inap/pantau.php' => ['controller' => 'perawat/rawat_inap/pantau', 'view' => 'perawat/rawat_inap/pantau', 'auth' => true, 'roles' => ['perawat']],
    'perawat/rawat_inap/pembaruan.php' => ['controller' => 'perawat/rawat_inap/pembaruan', 'auth' => true, 'roles' => ['perawat']],

    // ---- (umum) ----
    'profile.php' => ['controller' => 'profile', 'view' => 'profile', 'auth' => true],
    'stok_log.php' => ['controller' => 'stok_log', 'view' => 'stok_log', 'auth' => true, 'roles' => ['admin', 'apoteker']],
];
