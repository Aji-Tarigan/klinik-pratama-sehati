<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-heart-pulse"></i> Pemantauan Rawat Inap</h4>
<div class="card mb-3"><div class="card-body">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label small mb-1">Pencarian</label>
      <input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama atau No RM pasien" value="<?php echo e($q); ?>"></div>
    <div class="col-md-2"><label class="form-label small mb-1">Masuk dari</label>
      <input type="date" name="dari" class="form-control" value="<?php echo e($dari); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
    <div class="col-md-2"><label class="form-label small mb-1">Masuk sampai</label>
      <input type="date" name="sampai" class="form-control" value="<?php echo e($sampai); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
    <div class="col-md-2"><label class="form-label small mb-1">Status</label>
      <select name="status" class="form-select"><option value="">Semua status</option>
        <option value="dirawat" <?php echo $st === 'dirawat' ? 'selected' : ''; ?>>Dirawat</option>
        <option value="siap" <?php echo $st === 'siap' ? 'selected' : ''; ?>>Siap Pulang</option></select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-search"></i> Cari</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr><th>No RM</th><th>Pasien</th><th>Kamar</th><th>Tanggal Masuk</th><th>Lama Rawat</th><th>Dokter PJ</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php if (!$list): ?><tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pasien rawat inap aktif</td></tr>
    <?php else: foreach ($list as $r): ?>
      <tr>
        <td><?php echo e($r['no_rm']); ?></td>
        <td class="fw-semibold"><?php echo e($r['nama_pasien']); ?>
          <?php if ((int)$r['obat_terlambat'] > 0): ?><span class="badge text-bg-warning" title="Jadwal obat yang belum dicatat"><?php echo (int)$r['obat_terlambat']; ?> obat perlu dicatat</span><?php endif; ?></td>
        <td><?php echo e($r['kamar']); ?></td>
        <td><?php echo formatTanggal($r['tanggal_masuk']); ?></td>
        <td><?php echo (int)$r['lama_rawat']; ?> hari</td>
        <td><?php echo e($r['nama_dokter'] ?? '-'); ?></td>
        <td><?php echo badgeEpisode($r); ?></td>
        <td class="text-end"><a class="btn btn-sm btn-primary" href="pantau.php?id=<?php echo (int)$r['id']; ?>"><i class="bi bi-activity"></i> Pantau</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
