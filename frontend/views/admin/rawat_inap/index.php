<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-hospital"></i> Rawat Inap</h4>
<div class="row g-3 mb-3">
  <?php echo statCard('Sedang Dirawat', $sedangDirawat, 'bi-hospital', 'red'); ?>
  <?php echo statCard('Kamar Tersedia', $tersedia . ' / ' . count($kamarAll), 'bi-door-open', $tersedia === 0 ? 'orange' : 'green'); ?>
  <?php echo statCard('Menunggu Kamar', count($menungguKamar), 'bi-hourglass-split', 'purple'); ?>
</div>
<?php if ($tersedia === 0): ?><div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> <strong>Kamar penuh.</strong> Tidak ada kamar yang tersedia saat ini.</div><?php endif; ?>
<div class="row g-2 mb-3">
  <?php foreach ($kamarAll as $k): ?>
    <div class="col-6 col-md-3"><div class="border rounded p-2 bg-white">
      <div class="d-flex justify-content-between"><strong><?php echo e($k['nama']); ?></strong><span class="badge text-bg-<?php echo $k['warna']; ?>"><?php echo e($k['status']); ?></span></div>
      <div class="small text-muted"><?php echo e($k['nama_ruangan']); ?> &middot; terisi <?php echo (int)$k['terisi']; ?>/<?php echo (int)$k['kapasitas']; ?></div>
    </div></div>
  <?php endforeach; ?>
</div>
<?php if ($menungguKamar): ?>
<div class="alert alert-warning">
  <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Rekomendasi dokter menunggu penempatan kamar:</div>
  <?php foreach ($menungguKamar as $m): ?>
    <a href="tambah.php?pendaftaran_id=<?php echo $m['id']; ?>" class="btn btn-sm btn-warning me-1 mb-1" title="<?php echo e($m['alasan_rawat_inap'] ?? ''); ?>"><?php echo e($m['nama'] . ' (' . $m['no_rm'] . ')'); ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card mb-3"><div class="card-body"><form class="row g-2" method="GET">
  <div class="col-12 col-md-6"><input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama, No RM, atau kamar" value="<?php echo e($q); ?>"></div>
  <div class="col-6 col-md-3"><select name="status" class="form-select"><option value="">Semua</option><option value="dirawat" <?php echo $st === 'dirawat' ? 'selected' : ''; ?>>Sedang dirawat</option><option value="selesai" <?php echo $st === 'selesai' ? 'selected' : ''; ?>>Sudah keluar</option></select></div>
  <div class="col-6 col-md-3"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
</form></div></div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle"><thead><tr><th>Pasien</th><th>Kamar</th><th>Dokter</th><th>Masuk</th><th>Keluar</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada data rawat inap</td></tr><?php endif; ?>
  <?php foreach ($list as $r): ?>
    <tr>
      <td><?php echo e($r['nama_pasien']); ?><div class="text-muted small"><?php echo e($r['no_rm']); ?></div></td>
      <td><span class="badge text-bg-info"><?php echo e($r['kamar']); ?></span></td><td><?php echo e($r['nama_dokter'] ?? '-'); ?></td>
      <td><?php echo formatTanggal($r['tanggal_masuk']); ?></td><td><?php echo $r['tanggal_keluar'] ? formatTanggal($r['tanggal_keluar']) : '-'; ?></td>
      <td><span class="badge text-bg-<?php echo $r['tanggal_keluar'] ? 'success' : 'danger'; ?>"><?php echo $r['tanggal_keluar'] ? 'Sudah keluar' : 'Dirawat'; ?></span></td>
      <td class="text-end"><?php if (!$r['tanggal_keluar']) {
        if ($r['keputusan_terakhir'] === 'Boleh Pulang') echo postButton('admin/rawat_inap/keluar.php', ['id' => $r['id']], 'Pasien Keluar', 'btn-outline-success', 'Tandai pasien ini keluar? Kamar akan tersedia dan tagihan dibuat.');
        else echo '<span class="badge text-bg-secondary" title="Kepulangan dapat diproses setelah dokter menyatakan Boleh Pulang">Menunggu keputusan dokter</span>';
    } ?></td>
    </tr>
  <?php endforeach; ?></tbody></table>
  <?php if ($totalPages > 1): ?><nav><ul class="pagination pagination-sm justify-content-end mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?<?php echo e($qs . '&page=' . $i); ?>"><?php echo $i; ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
