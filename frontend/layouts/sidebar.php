<?php
/**
 * Menampilkan sidebar sesuai role. Gunakan variabel $activeMenu di setiap
 * halaman untuk menandai menu aktif, contoh: $activeMenu = 'pasien';
 */
$activeMenu = $activeMenu ?? '';
$base = BASE_URL;
$sidebarUnread = jumlahNotifikasiBelumDibaca($_SESSION['user_id']);

function navItem($base, $href, $icon, $label, $key, $activeMenu, $badge = 0)
{
    $active = $activeMenu === $key ? 'active' : '';
    $badgeHtml = $badge > 0 ? '<span class="badge rounded-pill bg-danger ms-auto">' . ($badge > 99 ? '99+' : $badge) . '</span>' : '';
    echo '<a href="' . $base . $href . '" class="nav-link ' . $active . '" title="' . htmlspecialchars($label, ENT_QUOTES) . '"><i class="bi ' . $icon . '"></i> <span class="nav-label">' . htmlspecialchars($label, ENT_QUOTES) . '</span>' . $badgeHtml . '</a>';
}

ob_start();
if ($_SESSION['role'] === 'admin') {
    echo '<div class="nav flex-column">';
    navItem($base, 'admin/dashboard/index.php', 'bi-speedometer2', 'Dashboard', 'dashboard', $activeMenu);

    echo '<div class="nav-section-title">Data Master</div>';
    navItem($base, 'admin/pasien/index.php', 'bi-people', 'Data Pasien', 'pasien', $activeMenu);
    navItem($base, 'admin/karyawan/index.php', 'bi-person-badge', 'Data Karyawan', 'karyawan', $activeMenu);
    navItem($base, 'admin/pelayanan/index.php', 'bi-hospital', 'Data Pelayanan', 'pelayanan', $activeMenu);
    navItem($base, 'admin/obat/index.php', 'bi-capsule', 'Data Obat', 'obat', $activeMenu);
    navItem($base, 'admin/kamar/index.php', 'bi-door-open', 'Data Kamar', 'kamar', $activeMenu);
    navItem($base, 'admin/pengguna/index.php', 'bi-person-gear', 'Pengguna', 'pengguna', $activeMenu);

    echo '<div class="nav-section-title">Transaksi</div>';
    navItem($base, 'admin/pendaftaran/index.php', 'bi-clipboard-plus', 'Pendaftaran', 'pendaftaran', $activeMenu);
    navItem($base, 'admin/pemeriksaan/index.php', 'bi-heart-pulse', 'Pemeriksaan + RME', 'pemeriksaan', $activeMenu);
    navItem($base, 'admin/resep/index.php', 'bi-prescription2', 'Resep', 'resep', $activeMenu);
    navItem($base, 'admin/rawat_inap/index.php', 'bi-building', 'Rawat Inap', 'rawat_inap', $activeMenu);
    navItem($base, 'admin/pembayaran/index.php', 'bi-cash-stack', 'Pembayaran', 'pembayaran', $activeMenu);
    navItem($base, 'stok_log.php', 'bi-clock-history', 'Riwayat Stok', 'obat_log', $activeMenu);

    echo '<div class="nav-section-title">Lainnya</div>';
    navItem($base, 'admin/login_logs/index.php', 'bi-clock-history', 'Riwayat Login', 'login_logs', $activeMenu);
    navItem($base, 'audit_log.php', 'bi-journal-text', 'Log Aktivitas', 'audit_log', $activeMenu);
    navItem($base, 'notifikasi.php', 'bi-bell', 'Notifikasi', 'notifikasi', $activeMenu, $sidebarUnread);

    echo '<div class="nav-section-title">Laporan</div>';
    navItem($base, 'admin/laporan/pasien.php', 'bi-file-earmark-bar-graph', 'Laporan Pasien / Kunjungan', 'lap_pasien', $activeMenu);
    navItem($base, 'admin/laporan/pemeriksaan.php', 'bi-file-earmark-bar-graph', 'Laporan Pemeriksaan / RME', 'lap_pemeriksaan', $activeMenu);
    navItem($base, 'admin/laporan/resep.php', 'bi-file-earmark-bar-graph', 'Laporan Resep / Obat', 'lap_resep', $activeMenu);
    navItem($base, 'admin/laporan/pembayaran.php', 'bi-file-earmark-bar-graph', 'Laporan Pembayaran / Pendapatan', 'lap_pembayaran', $activeMenu);
    navItem($base, 'admin/laporan/rawat_inap.php', 'bi-file-earmark-bar-graph', 'Laporan Rawat Inap', 'lap_rawat_inap', $activeMenu);
    navItem($base, 'laporan_pelayanan.php', 'bi-file-earmark-bar-graph', 'Laporan Pelayanan', 'lap_pelayanan', $activeMenu);
    navItem($base, 'laporan_penggunaan_obat.php', 'bi-file-earmark-bar-graph', 'Laporan Penggunaan Obat', 'lap_obat', $activeMenu);
    echo '</div>';
} elseif ($_SESSION['role'] === 'pemilik') {
    echo '<div class="nav flex-column">';
    navItem($base, 'pemilik/dashboard/index.php', 'bi-speedometer2', 'Dashboard', 'dashboard', $activeMenu);

    echo '<div class="nav-section-title">Monitoring</div>';
    navItem($base, 'pemilik/monitoring/pasien.php', 'bi-people', 'Pasien', 'mon_pasien', $activeMenu);
    navItem($base, 'pemilik/monitoring/pemeriksaan.php', 'bi-heart-pulse', 'Pemeriksaan', 'mon_pemeriksaan', $activeMenu);
    navItem($base, 'pemilik/monitoring/rawat_inap.php', 'bi-building', 'Rawat Inap', 'mon_rawat_inap', $activeMenu);
    navItem($base, 'pemilik/monitoring/pembayaran.php', 'bi-cash-stack', 'Pembayaran', 'mon_pembayaran', $activeMenu);
    navItem($base, 'pemilik/monitoring/obat.php', 'bi-capsule', 'Obat', 'mon_obat', $activeMenu);

    echo '<div class="nav-section-title">Laporan</div>';
    navItem($base, 'pemilik/laporan/pasien.php', 'bi-file-earmark-bar-graph', 'Laporan Pasien / Kunjungan', 'lap_pasien', $activeMenu);
    navItem($base, 'pemilik/laporan/pemeriksaan.php', 'bi-file-earmark-bar-graph', 'Laporan Pemeriksaan / RME', 'lap_pemeriksaan', $activeMenu);
    navItem($base, 'pemilik/laporan/resep.php', 'bi-file-earmark-bar-graph', 'Laporan Resep / Obat', 'lap_resep', $activeMenu);
    navItem($base, 'pemilik/laporan/pembayaran.php', 'bi-file-earmark-bar-graph', 'Laporan Pembayaran / Pendapatan', 'lap_pembayaran', $activeMenu);
    navItem($base, 'pemilik/laporan/rawat_inap.php', 'bi-file-earmark-bar-graph', 'Laporan Rawat Inap', 'lap_rawat_inap', $activeMenu);
    navItem($base, 'laporan_pelayanan.php', 'bi-file-earmark-bar-graph', 'Laporan Pelayanan', 'lap_pelayanan', $activeMenu);
    navItem($base, 'laporan_penggunaan_obat.php', 'bi-file-earmark-bar-graph', 'Laporan Penggunaan Obat', 'lap_obat', $activeMenu);

    echo '<div class="nav-section-title">Lainnya</div>';
    navItem($base, 'pemilik/login_logs/index.php', 'bi-clock-history', 'Riwayat Login', 'login_logs', $activeMenu);
    navItem($base, 'audit_log.php', 'bi-journal-text', 'Log Aktivitas', 'audit_log', $activeMenu);
    navItem($base, 'notifikasi.php', 'bi-bell', 'Notifikasi', 'notifikasi', $activeMenu, $sidebarUnread);
    echo '</div>';
} else {
    // perawat, dokter, apoteker: menu kerja ditambahkan per modul pada paket berikutnya
    $role = $_SESSION['role'];
    echo '<div class="nav flex-column">';
    navItem($base, $role . '/dashboard/index.php', 'bi-speedometer2', 'Dashboard', 'dashboard', $activeMenu);
    if ($role === 'dokter') {
        echo '<div class="nav-section-title">Pelayanan</div>';
        navItem($base, 'dokter/antrean/index.php', 'bi-people', 'Antrean Pasien', 'antrean', $activeMenu);
        navItem($base, 'dokter/pasien/index.php', 'bi-search', 'Cari Pasien / RME', 'pasien', $activeMenu);
        navItem($base, 'dokter/rawat_inap/index.php', 'bi-hospital', 'Rawat Inap', 'ri_dokter', $activeMenu);
    }
    if ($role === 'apoteker') {
        echo '<div class="nav-section-title">Farmasi</div>';
        navItem($base, 'apoteker/resep/index.php', 'bi-prescription2', 'Antrean Resep', 'resep', $activeMenu);
        navItem($base, 'apoteker/obat/index.php', 'bi-capsule', 'Stok Obat', 'stok', $activeMenu);
    }
    if ($role === 'perawat') {
        echo '<div class="nav-section-title">Pelayanan</div>';
        navItem($base, 'perawat/pengkajian/index.php', 'bi-clipboard2-pulse', 'Antrean Pengkajian', 'pengkajian', $activeMenu);
        navItem($base, 'perawat/rawat_inap/index.php', 'bi-heart-pulse', 'Pemantauan Rawat Inap', 'ri_perawat', $activeMenu);
    }
    echo '<div class="nav-section-title">Lainnya</div>';
    navItem($base, 'notifikasi.php', 'bi-bell', 'Notifikasi', 'notifikasi', $activeMenu, $sidebarUnread);
    echo '</div>';
}
$menuHtml = ob_get_clean();
?>
<aside class="sidebar d-none d-lg-block">
  <?php echo $menuHtml; ?>
  <div class="px-3 mt-2">
    <button type="button" id="sidebarCollapseBtn" class="btn btn-sm btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2">
      <i class="bi bi-chevron-double-left" id="sidebarCollapseIcon"></i><span class="nav-label">Ciutkan Menu</span>
    </button>
  </div>
</aside>

<div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarOffcanvas">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title"><i class="bi bi-hospital"></i> Klinik Pratama Sehati</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body p-0">
    <?php echo $menuHtml; ?>
  </div>
</div>
