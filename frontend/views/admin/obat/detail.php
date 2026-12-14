<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="page-title mb-0"><i class="bi bi-eye"></i> Detail Obat</h4>
  <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>
<div class="card" style="max-width:560px;">
  <div class="card-body">
    <h5><?php echo e($o['nama_obat']); ?> <span class="badge text-bg-primary"><?php echo e($o['kode_obat']); ?></span></h5>
    <table class="table table-borderless table-sm mb-0">
      <tr><th style="width:160px;">Jenis</th><td><?php echo e($o['jenis'] ?: '-'); ?></td></tr>
      <tr><th>Satuan Stok (Kemasan)</th><td><?php echo e($o['satuan'] ?: '-'); ?></td></tr>
      <tr><th>Harga Satuan</th><td><?php echo formatRupiah($o['harga_satuan']); ?><?php if ($o['satuan']): ?> per <?php echo e($o['satuan']); ?><?php endif; ?></td></tr>
      <tr><th>Bentuk &amp; Satuan</th><td><?php echo e($o['bentuk'] ?: '-'); ?> / <?php echo e(satuanResep($o) ?: '-'); ?></td></tr>
      <tr><th>Stok</th><td><?php echo (int)$o['stok']; ?></td></tr>
      <tr><th>Stok Minimum</th><td><?php echo (int)$o['stok_minimum']; ?></td></tr>
      <tr><th>Status Stok</th><td><span class="badge text-bg-<?php echo $s['class']; ?>"><?php echo $s['label']; ?></span></td></tr>
      <tr><th>Kedaluwarsa</th><td><?php echo formatTanggal($o['tanggal_kedaluwarsa']); ?></td></tr>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
