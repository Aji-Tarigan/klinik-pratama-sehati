<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-cash-stack"></i> Pembayaran</h4>
<div class="row g-3 mb-3">
  <?php echo statCard('Tagihan Belum Lunas', $totalBelumLunas, 'bi-hourglass-split', 'orange'); ?>
  <?php echo statCard('Nominal Belum Lunas', formatRupiah($nominalBelumLunas), 'bi-wallet2', 'red'); ?>
  <?php echo statCard('Diterima Hari Ini', formatRupiah($lunasHariIni), 'bi-check2-circle', 'green'); ?>
</div>
<?php if ($belumBayar): ?>
<div class="alert alert-warning"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Belum memiliki tagihan:</div>
  <?php foreach ($belumBayar as $b) echo postButton('admin/pembayaran/tambah.php', ['pendaftaran_id' => $b['id']], $b['nama'] . ' (' . $b['no_rm'] . ') - Buat Tagihan', 'btn-warning me-1 mb-1', 'Buat tagihan untuk pasien ini?'); ?></div>
<?php endif; ?>
<div class="card mb-3"><div class="card-body"><form class="row g-2" method="GET">
  <div class="col-12 col-md-3"><label class="form-label small">Cari</label><input type="text" name="q" class="form-control" placeholder="Cari berdasarkan No transaksi, nama, atau No RM" value="<?php echo e($q); ?>"></div>
  <div class="col-6 col-md-2"><label class="form-label small">Status</label><select name="status" class="form-select"><option value="">Semua</option><option <?php echo $status === 'Belum Lunas' ? 'selected' : ''; ?>>Belum Lunas</option><option <?php echo $status === 'Lunas' ? 'selected' : ''; ?>>Lunas</option></select></div>
  <div class="col-6 col-md-2"><label class="form-label small">Dari</label><input type="date" name="dari" class="form-control" value="<?php echo e($dari); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
  <div class="col-6 col-md-2"><label class="form-label small">Sampai</label><input type="date" name="sampai" class="form-control" value="<?php echo e($sampai); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
  <div class="col-6 col-md-3 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
</form></div></div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle"><thead><tr><th>No Transaksi</th><th>Tanggal</th><th>Pasien</th><th class="text-end">Total</th><th>Metode</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pembayaran</td></tr><?php endif; ?>
  <?php foreach ($list as $r): ?>
    <tr>
      <td class="fw-semibold small"><?php echo e($r['no_transaksi']); ?></td><td class="text-nowrap"><?php echo formatTanggal($r['tanggal'], true); ?></td>
      <td><?php echo e($r['nama_pasien']); ?><div class="small text-muted"><?php echo e($r['no_rm']); ?></div></td>
      <td class="text-end"><?php echo formatRupiah($r['total']); ?></td><td><?php echo $r['status_pembayaran'] === 'Lunas' ? e($r['metode_pembayaran']) : '-'; ?></td>
      <td><span class="badge text-bg-<?php echo $r['status_pembayaran'] === 'Lunas' ? 'success' : 'warning'; ?>"><?php echo e($r['status_pembayaran']); ?></span></td>
      <td class="text-end text-nowrap">
        <a href="detail.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Invoice"><i class="bi bi-receipt"></i></a>
        <?php if ($r['status_pembayaran'] === 'Belum Lunas'): ?><a href="edit.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-primary">Kelola / Bayar</a>
        <?php else: ?><a href="struk.php?id=<?php echo $r['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Struk"><i class="bi bi-printer"></i></a><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?></tbody></table>
  <?php if ($totalPages > 1): ?><nav><ul class="pagination pagination-sm justify-content-end mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?<?php echo e($qs . '&page=' . $i); ?>"><?php echo $i; ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
