<?php
/**
 * Membutuhkan variabel opsional sebelum di-include:
 * $pageTitle   - judul halaman (tab browser & breadcrumb)
 * $activeMenu  - kunci menu aktif untuk sidebar (lihat sidebar.php)
 */
$pageTitle  = $pageTitle ?? APP_NAME;
$unreadCount = jumlahNotifikasiBelumDibaca($_SESSION['user_id']);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($pageTitle); ?> - <?php echo e(APP_NAME); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?php echo ASSET_URL; ?>css/style.css">
<link rel="icon" type="image/png" href="<?php echo ASSET_URL; ?>images/logo.png">
</head>
<body>

<nav class="navbar topbar px-3">
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-light d-lg-none me-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
      <i class="bi bi-list fs-5"></i>
    </button>
    <a class="navbar-brand brand d-flex align-items-center gap-2 mb-0" href="<?php echo BASE_URL . dashboardPath($_SESSION['role']); ?>">
      <span class="brand-icon"><img src="<?php echo ASSET_URL; ?>images/logo.png" alt="<?php echo e(APP_NAME); ?>"></span>
      <span class="d-none d-sm-flex flex-column lh-1">
        <span>Klinik Pratama Sehati</span>
      </span>
    </a>
  </div>

  <div class="d-flex align-items-center gap-3 ms-auto">
    <div class="dropdown">
      <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown">
        <i class="bi bi-bell fs-5"></i>
        <?php if ($unreadCount > 0): ?>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notif-badge">
          <?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?>
        </span>
        <?php endif; ?>
      </button>
      <div class="dropdown-menu dropdown-menu-end p-2" style="width:320px;">
        <h6 class="dropdown-header d-flex justify-content-between">
          Notifikasi
          <a href="<?php echo BASE_URL; ?>notifikasi.php" class="small">Lihat semua</a>
        </h6>
        <?php
          $notifs = notifikasiTerbaru($_SESSION['user_id'], 5);
          if (empty($notifs)): ?>
            <div class="text-center text-muted small py-3">Tidak ada notifikasi</div>
          <?php else: foreach ($notifs as $n): ?>
            <div class="dropdown-item small py-2 <?php echo $n['status_baca'] === 'Belum Dibaca' ? 'bg-light' : ''; ?>" style="white-space:normal;">
              <div class="fw-semibold"><?php echo e($n['judul']); ?></div>
              <div class="text-muted"><?php echo e($n['pesan']); ?></div>
              <div class="text-muted" style="font-size:.72rem;"><?php echo formatTanggal($n['created_at'], true); ?></div>
            </div>
          <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="dropdown">
      <button class="btn btn-light d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
        <span class="avatar-circle"><?php echo e(mb_strtoupper(mb_substr($_SESSION['nama'], 0, 1))); ?></span>
        <span class="d-none d-md-flex flex-column align-items-start lh-1">
          <span class="fw-semibold" style="font-size:.85rem;"><?php echo e($_SESSION['nama']); ?></span>
          <span class="text-muted" style="font-size:.72rem;"><?php echo e(roleLabel($_SESSION['role'])); ?></span>
        </span>
        <i class="bi bi-chevron-down small"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><h6 class="dropdown-header">
          <?php echo e($_SESSION['nama']); ?><br>
          <span class="text-muted fw-normal small">@<?php echo e($currentUser['username']); ?> &middot; <?php echo e(roleLabel($_SESSION['role'])); ?></span>
        </h6></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php"><i class="bi bi-person-circle me-2"></i>Profile</a></li>
        <li>
          <form method="POST" action="<?php echo BASE_URL; ?>auth/logout.php" class="m-0">
            <?php echo csrfField(); ?>
            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
          </form>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="page-subbar no-print">
  <a href="<?php echo BASE_URL . dashboardPath($_SESSION['role']); ?>" class="breadcrumb-link">
    <i class="bi bi-house-door-fill"></i> <?php echo e($pageTitle); ?>
  </a>
  <div class="subbar-meta">
    <span class="subbar-pill"><i class="bi bi-calendar3"></i> <span id="liveDate">-</span></span>
    <span class="subbar-pill"><i class="bi bi-clock"></i> <span id="liveClock">-</span></span>
  </div>
</div>
<script>
(function () {
  var hariList = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  var bulanList = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  function pad(n) { return n.toString().padStart(2, '0'); }
  function tick() {
    var d = new Date();
    var dateEl = document.getElementById('liveDate');
    var clockEl = document.getElementById('liveClock');
    if (dateEl) dateEl.textContent = hariList[d.getDay()] + ', ' + d.getDate() + ' ' + bulanList[d.getMonth()] + ' ' + d.getFullYear();
    if (clockEl) clockEl.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes());
  }
  tick();
  setInterval(tick, 30000);
})();
</script>

<div class="app-wrapper">
  <?php require __DIR__ . '/sidebar.php'; ?>

  <div class="main-content">
    <?php if ($flash): ?>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1080;">
      <div class="toast align-items-center text-bg-<?php echo e($flash['type']); ?> border-0" role="alert">
        <div class="d-flex">
          <div class="toast-body"><?php echo e($flash['message']); ?></div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($_SESSION['role'] === 'pemilik'): ?>
    <?php endif; ?>
