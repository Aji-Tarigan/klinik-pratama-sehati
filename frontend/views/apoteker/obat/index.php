<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-capsule"></i> Stok Obat</h4>
<div class="card mb-3"><div class="card-body">
  <form class="row g-2" method="GET">
    <div class="col-12 col-md-4"><label class="form-label small">Cari</label><input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama atau kode obat" value="<?php echo e($q); ?>"></div>
    <div class="col-6 col-md-3"><label class="form-label small">Kategori</label><select name="jenis" class="form-select"><option value="">Semua</option><?php foreach ($jenisList as $j): ?><option value="<?php echo e($j); ?>" <?php echo $jenis === $j ? 'selected' : ''; ?>><?php echo e($j); ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-3"><label class="form-label small">Kondisi</label><select name="stok" class="form-select">
      <?php foreach (['' => 'Semua', 'menipis' => 'Stok menipis', 'habis' => 'Stok habis', 'segera' => 'Kedaluwarsa ≤ 30 hari', 'kedaluwarsa' => 'Sudah kedaluwarsa'] as $v => $l): ?><option value="<?php echo $v; ?>" <?php echo $stokF === $v ? 'selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <div class="col-12 col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle"><thead><tr><th>Kode</th><th>Nama Obat</th><th>Kategori</th><th class="text-end">Harga</th><th class="text-end">Stok</th><th class="text-end">Minimum</th><th>Kedaluwarsa</th><th>Kondisi</th><th></th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="9" class="text-center text-muted py-4">Tidak ada obat sesuai filter</td></tr><?php endif; ?>
  <?php foreach ($list as $o): $st = statusStok($o['stok'], $o['stok_minimum']);
        $exp = $o['tanggal_kadaluarsa']; $expired = $exp && $exp < date('Y-m-d'); $segera = $exp && !$expired && $exp <= date('Y-m-d', strtotime('+30 days')); ?>
    <tr>
      <td><?php echo e($o['kode_obat']); ?></td><td><?php echo e($o['nama_obat']); ?></td><td><?php echo e($o['jenis'] ?: '-'); ?></td>
      <td class="text-end"><?php echo formatRupiah($o['harga_satuan']); ?></td>
      <td class="text-end fw-semibold"><?php echo e(labelStok($o)); ?></td><td class="text-end"><?php echo (int)$o['stok_minimum']; ?></td>
      <td class="text-nowrap"><?php echo formatTanggal($exp); ?><?php echo $expired ? ' <span class="badge text-bg-danger">Kedaluwarsa</span>' : ($segera ? ' <span class="badge text-bg-warning">Segera</span>' : ''); ?></td>
      <td><span class="badge text-bg-<?php echo $st['class']; ?>"><?php echo $st['label']; ?></span></td>
      <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?php echo BASE_URL; ?>stok_log.php?obat_id=<?php echo e($o['id']); ?>">Riwayat stok</a></td>
    </tr>
  <?php endforeach; ?></tbody></table>
  <?php if ($totalPages > 1): ?><nav><ul class="pagination pagination-sm justify-content-end mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?<?php echo e($qs . '&page=' . $i); ?>"><?php echo $i; ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
  <div class="text-muted small mt-2"><?php echo $total; ?> obat aktif. Perubahan data master obat dilakukan administrator.</div>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
