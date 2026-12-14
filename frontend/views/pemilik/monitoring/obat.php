<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-capsule"></i> Monitoring Obat</h4>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Nama Obat</th><th>Stok</th><th>Status Stok</th><th>Kedaluwarsa</th><th>Bentuk</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data obat</td></tr>
      <?php else: foreach ($list as $o): $s = statusStok($o['stok'], $o['stok_minimum']); ?>
        <tr>
          <td><?php echo e($o['nama_obat']); ?></td>
          <td><?php echo e(labelStok($o)); ?></td>
          <td><span class="badge text-bg-<?php echo $s['class']; ?>"><?php echo $s['label']; ?></span></td>
          <td><?php echo formatTanggal($o['tanggal_kedaluwarsa']); ?></td>
          <td><?php echo e($o['bentuk'] ?: '-'); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
