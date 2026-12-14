<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-hospital"></i> Monitoring Rawat Inap</h4>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Pasien</th><th>No RM</th><th>Kamar</th><th>Tanggal Masuk</th><th>Tanggal Keluar</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data rawat inap</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td><?php echo e($r['nama']); ?></td>
          <td><?php echo e($r['no_rm']); ?></td>
          <td><span class="badge text-bg-info"><?php echo e($r['kamar']); ?></span></td>
          <td><?php echo formatTanggal($r['tanggal_masuk']); ?></td>
          <td><?php echo $r['tanggal_keluar'] ? formatTanggal($r['tanggal_keluar']) : '-'; ?></td>
          <td><span class="badge text-bg-<?php echo $r['tanggal_keluar'] ? 'success' : 'danger'; ?>"><?php echo $r['tanggal_keluar'] ? 'Selesai' : 'Dirawat'; ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
