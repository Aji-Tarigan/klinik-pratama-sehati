<?php
require __DIR__ . '/../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-clock-history"></i> Riwayat Login</h4>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-4">
        <input type="date" name="tanggal" class="form-control" value="<?php echo e($tanggalFilter); ?>" placeholder="Pilih tanggal" title="Pilih tanggal">
      </div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
      <?php if ($tanggalFilter !== ''): ?><div class="col-md-2"><a href="index.php" class="btn btn-outline-secondary w-100">Reset</a></div><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>No</th><th>Nama</th><th>Role</th><th>Tanggal</th><th>Waktu</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada riwayat login</td></tr>
      <?php else: $no=1; foreach ($list as $l): ?>
        <tr>
          <td><?php echo $no++; ?></td>
          <td><?php echo e($l['nama'] ?: $l['username_input'] ?: '-'); ?></td>
          <td><?php echo $l['role'] ? ucfirst(e($l['role'])) : '-'; ?></td>
          <td><?php echo formatTanggal($l['tanggal']); ?></td>
          <td><?php echo e($l['waktu']); ?></td>
          <td><span class="badge text-bg-<?php echo $l['status'] === 'berhasil' ? 'success' : 'danger'; ?>"><?php echo ucfirst(e($l['status'])); ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
