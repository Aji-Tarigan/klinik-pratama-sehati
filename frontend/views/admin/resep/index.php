<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-prescription2"></i> Resep</h4>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Tanggal</th><th>Pasien</th><th>Dokter</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada resep</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td><?php echo formatTanggal($r['tanggal']); ?></td>
          <td><?php echo e($r['nama_pasien']); ?><div class="text-muted small"><?php echo e($r['no_rm']); ?></div></td>
          <td><?php echo e($r['dokter']); ?></td>
          <td><?php echo badgeStatusResep($r['status']); ?></td>
          <td class="text-end"><a href="detail.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> Detail</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
