<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-people"></i> Monitoring Pasien</h4>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-6"><input type="text" name="search" class="form-control" placeholder="Cari berdasarkan nama, NIK, atau No RM" value="<?php echo e($search); ?>"></div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-search"></i></button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>No RM</th><th>Nama</th><th>NIK</th><th>JK</th><th>No Telepon</th><th>Tanggal Lahir</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data pasien</td></tr>
      <?php else: foreach ($list as $p): ?>
        <tr>
          <td class="fw-semibold"><?php echo e($p['no_rm']); ?></td>
          <td><?php echo e($p['nama']); ?></td>
          <td><?php echo e($p['nik'] ?: '-'); ?></td>
          <td><?php echo $p['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
          <td><?php echo e($p['no_telepon'] ?: '-'); ?></td>
          <td><?php echo formatTanggal($p['tanggal_lahir']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
