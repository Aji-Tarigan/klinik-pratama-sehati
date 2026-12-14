<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-prescription2"></i> Antrean &amp; Riwayat Resep</h4>
<div class="card mb-3"><div class="card-body">
  <form class="row g-2" method="GET">
    <div class="col-6 col-md-2"><label class="form-label small">Status</label>
      <select name="status" class="form-select">
        <?php foreach (['aktif' => 'Antrean (Menunggu + Diproses)', 'semua' => 'Semua', 'Menunggu' => 'Menunggu', 'Diproses' => 'Diproses', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'] as $v => $l): ?>
          <option value="<?php echo e($v); ?>" <?php echo $status === $v ? 'selected' : ''; ?>><?php echo e($l); ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Dari</label><input type="date" name="dari" class="form-control" value="<?php echo e($dari); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Sampai</label><input type="date" name="sampai" class="form-control" value="<?php echo e($sampai); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
    <div class="col-6 col-md-4"><label class="form-label small">Cari</label><input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama pasien, No RM, atau No antrean" value="<?php echo e($q); ?>"></div>
    <div class="col-12 col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr><th>Resep</th><th>Tanggal</th><th>Antrean</th><th>No RM</th><th>Pasien</th><th>Dokter</th><th>Obat</th><th>Status</th><th></th></tr></thead><tbody>
    <?php if (!$list): ?><tr><td colspan="9" class="text-center text-muted py-4">Tidak ada resep</td></tr><?php endif; ?>
    <?php foreach ($list as $r): ?>
      <tr>
        <td class="fw-semibold">#<?php echo (int)$r['id']; ?></td><td class="text-nowrap"><?php echo formatTanggal($r['tanggal']); ?></td>
        <td class="fw-bold text-primary"><?php echo e($r['no_antrean']); ?></td><td><?php echo e($r['no_rm']); ?></td><td><?php echo e($r['nama_pasien']); ?></td>
        <td><?php echo e($r['nama_dokter'] ?? '-'); ?></td><td><?php echo (int)$r['jml_item']; ?> item</td><td><?php echo badgeStatusResep($r['status']); ?></td>
        <td class="text-end"><a class="btn btn-sm btn-<?php echo in_array($r['status'], ['Menunggu','Diproses'], true) ? 'primary' : 'outline-secondary'; ?>" href="detail.php?id=<?php echo (int)$r['id']; ?>"><?php echo $r['status'] === 'Menunggu' ? 'Proses' : ($r['status'] === 'Diproses' ? 'Serahkan' : 'Detail'); ?></a></td>
      </tr>
    <?php endforeach; ?></tbody></table>
  <?php if ($totalPages > 1): ?><nav><ul class="pagination pagination-sm justify-content-end mb-0">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?<?php echo e($qs . '&page=' . $i); ?>"><?php echo $i; ?></a></li><?php endfor; ?>
  </ul></nav><?php endif; ?>
  <div class="text-muted small mt-2"><?php echo $total; ?> resep.</div>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
