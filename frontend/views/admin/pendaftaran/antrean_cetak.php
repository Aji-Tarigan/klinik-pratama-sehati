<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6 col-lg-4">
    <div class="card text-center" id="slipAntrean">
      <div class="card-body py-4">
        <div class="text-muted small"><?php echo e(APP_NAME); ?></div>
        <div class="text-muted small mb-3">Nomor Antrean</div>
        <div class="display-1 fw-bold text-primary lh-1"><?php echo e($pd['no_antrean']); ?></div>
        <hr>
        <div class="fw-semibold"><?php echo e($pd['nama_pasien']); ?></div>
        <div class="small text-muted">No RM <?php echo e($pd['no_rm']); ?></div>
        <div class="small mt-2"><?php echo e($pd['nama_pelayanan']); ?> &middot; <?php echo e($pd['nama_dokter']); ?></div>
        <div class="small text-muted"><?php echo formatTanggal($pd['tanggal']); ?></div>
        <div class="small mt-3">Silakan menunggu panggilan di ruang pengkajian.</div>
      </div>
    </div>
    <div class="d-flex gap-2 justify-content-center mt-3 d-print-none">
      <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
      <a href="tambah.php" class="btn btn-outline-primary">Pendaftaran Baru</a>
      <a href="index.php" class="btn btn-outline-secondary">Daftar Pendaftaran</a>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
