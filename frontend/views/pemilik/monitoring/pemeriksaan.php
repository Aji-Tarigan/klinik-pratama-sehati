<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-heart-pulse"></i> Monitoring Pemeriksaan</h4>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-4"><input type="date" name="tanggal" class="form-control" value="<?php echo e($tanggalFilter); ?>" placeholder="Pilih tanggal" title="Pilih tanggal"></div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i></button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Tanggal</th><th>Pasien</th><th>Dokter</th><th>Pelayanan</th><th>Diagnosa</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data pemeriksaan</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td><?php echo formatTanggal($r['tanggal']); ?></td>
          <td><?php echo e($r['nama']); ?><div class="text-muted small"><?php echo e($r['no_rm']); ?></div></td>
          <td><?php echo e($r['dokter']); ?></td>
          <td><?php echo e($r['nama_pelayanan']); ?></td>
          <td><?php echo e($r['diagnosa']); ?></td>
          <td><?php echo badgeStatusPelayanan($r['status_pelayanan']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
