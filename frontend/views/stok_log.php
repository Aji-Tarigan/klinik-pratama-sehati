<?php
require __DIR__ . '/../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-clock-history"></i> Riwayat Stok Obat</h4>
<div class="card mb-3"><div class="card-body"><form class="row g-2" method="GET">
  <div class="col-12 col-md-4"><label class="form-label small">Obat</label><select name="obat_id" class="form-select"><option value="">Semua obat</option><?php foreach ($obatList as $o): ?><option value="<?php echo $o['id']; ?>" <?php echo $obatId === (string)$o['id'] ? 'selected' : ''; ?>><?php echo e($o['nama_obat']); ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><label class="form-label small">Jenis</label><select name="jenis" class="form-select"><option value="">Semua</option><?php foreach (['Keluar', 'Masuk', 'Koreksi'] as $j): ?><option <?php echo $jenis === $j ? 'selected' : ''; ?>><?php echo $j; ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><label class="form-label small">Dari</label><input type="date" name="dari" class="form-control" value="<?php echo e($dari); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
  <div class="col-6 col-md-2"><label class="form-label small">Sampai</label><input type="date" name="sampai" class="form-control" value="<?php echo e($sampai); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
  <div class="col-6 col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
</form></div></div>
<div class="card"><div class="card-body table-responsive"><table class="table table-hover align-middle small">
  <thead><tr><th>Waktu</th><th>Obat</th><th>Jenis</th><th class="text-end">Jumlah</th><th class="text-end">Sebelum</th><th class="text-end">Sesudah</th><th>Satuan</th><th>Keterangan</th><th>Oleh</th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="9" class="text-center text-muted py-4">Tidak ada perubahan stok pada rentang ini</td></tr><?php endif; ?>
  <?php foreach ($list as $l): ?>
    <tr><td class="text-nowrap"><?php echo formatTanggal($l['created_at'], true); ?></td><td><?php echo e($l['nama_obat']); ?></td>
      <td><span class="badge text-bg-<?php echo $l['jenis'] === 'Keluar' ? 'danger' : ($l['jenis'] === 'Masuk' ? 'success' : 'warning'); ?>"><?php echo e($l['jenis']); ?></span></td>
      <td class="text-end"><?php echo (int)$l['jumlah']; ?></td><td class="text-end"><?php echo (int)$l['stok_sebelum']; ?></td><td class="text-end fw-semibold"><?php echo (int)$l['stok_sesudah']; ?></td><td><?php echo e($l['satuan_tampil'] ?: '(belum diatur)'); ?></td>
      <td><?php echo e($l['keterangan'] ?? ''); ?></td><td><?php echo e($l['username'] ?? '-'); ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php if ($totalPages > 1): ?><nav><ul class="pagination pagination-sm justify-content-end mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?<?php echo e($qs . '&page=' . $i); ?>"><?php echo $i; ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
