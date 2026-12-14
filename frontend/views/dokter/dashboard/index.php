<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-speedometer2"></i> Dashboard Dokter</h4>
<div class="row g-3 mb-4">
  <?php echo statCard('Pasien Menunggu', $menunggu, 'bi-hourglass-split', 'orange'); ?>
  <?php echo statCard('Sedang Diperiksa', $diperiksa, 'bi-heart-pulse', 'blue'); ?>
  <?php echo statCard('Selesai Hari Ini', $selesai, 'bi-check2-circle', 'green'); ?>
  <?php echo statCard('Pasien Rawat Inap', $rawatInap, 'bi-building', 'purple'); ?>
  <?php echo statCard('Resep Hari Ini', $resepHariIni, 'bi-prescription2', 'teal'); ?>
</div>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center"><span class="fw-semibold">Antrean Pasien Hari Ini</span><a href="<?php echo BASE_URL; ?>dokter/antrean/index.php" class="btn btn-sm btn-primary">Buka Antrean</a></div>
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Antrean</th><th>No RM</th><th>Nama</th><th>Umur</th><th>JK</th><th>Pelayanan</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($antrean)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pasien dalam antrean</td></tr>
      <?php else: foreach ($antrean as $a): ?>
        <tr>
          <td class="fw-bold text-primary"><?php echo e($a['no_antrean']); ?></td>
          <td><?php echo e($a['no_rm']); ?></td>
          <td><?php echo e($a['nama']); ?></td>
          <td><?php echo umurLabel($a['tanggal_lahir']); ?></td>
          <td><?php echo e($a['jenis_kelamin']); ?></td>
          <td><?php echo e($a['nama_pelayanan']); ?></td>
          <td><?php echo badgeStatusPelayanan($a['status_pelayanan']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
