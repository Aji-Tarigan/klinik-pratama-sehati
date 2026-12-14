<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-cash-stack"></i> Monitoring Pembayaran</h4>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-4">
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <option value="Lunas" <?php echo $statusFilter==='Lunas'?'selected':''; ?>>Lunas</option>
          <option value="Belum Lunas" <?php echo $statusFilter==='Belum Lunas'?'selected':''; ?>>Belum Lunas</option>
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i></button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Tanggal</th><th>Pasien</th><th>Total</th><th>Metode</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data pembayaran</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td><?php echo formatTanggal($r['tanggal'], true); ?></td>
          <td><?php echo e($r['nama']); ?><div class="text-muted small"><?php echo e($r['no_rm']); ?></div></td>
          <td><?php echo formatRupiah($r['total']); ?></td>
          <td><?php echo e($r['metode_pembayaran']); ?></td>
          <td><span class="badge text-bg-<?php echo $r['status_pembayaran']==='Lunas'?'success':'warning'; ?>"><?php echo e($r['status_pembayaran']); ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
