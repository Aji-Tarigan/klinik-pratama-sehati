<?php
/** Halaman 404 (rute tidak terdaftar). */
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Halaman tidak ditemukan - <?php echo e(APP_NAME); ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?php echo ASSET_URL; ?>css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;">
  <div class="text-center p-4">
    <h1 class="display-4 fw-bold">404</h1>
    <p class="text-muted">Halaman yang Anda cari tidak ditemukan.</p>
    <a href="<?php echo BASE_URL; ?>" class="btn btn-primary">Kembali ke Beranda</a>
  </div>
</body>
</html>
