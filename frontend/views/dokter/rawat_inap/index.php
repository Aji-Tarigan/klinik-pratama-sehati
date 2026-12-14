<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-hospital"></i> Rawat Inap - Pasien Saya</h4>
<?php if ($kar <= 0): ?><div class="alert alert-warning">Akun Anda belum terhubung dengan data karyawan dokter.</div><?php endif; ?>
<div class="card mb-3"><div class="card-body">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label small mb-1">Pencarian</label>
      <input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama atau No RM pasien" value="<?php echo e($q); ?>"></div>
    <div class="col-md-2"><label class="form-label small mb-1">Masuk dari</label>
      <input type="date" name="dari" class="form-control" value="<?php echo e($dari); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
    <div class="col-md-2"><label class="form-label small mb-1">Masuk sampai</label>
      <input type="date" name="sampai" class="form-control" value="<?php echo e($sampai); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
    <div class="col-md-2"><label class="form-label small mb-1">Status</label>
      <select name="status" class="form-select"><option value="">Semua yang sedang dirawat</option>
        <option value="dirawat" <?php echo $sf === 'dirawat' ? 'selected' : ''; ?>>Dirawat</option>
        <option value="siap" <?php echo $sf === 'siap' ? 'selected' : ''; ?>>Siap Pulang</option>
        <option value="selesai" <?php echo $sf === 'selesai' ? 'selected' : ''; ?>>Riwayat (selesai)</option></select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-search"></i> Cari</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr><th>No RM</th><th>Pasien</th><th>Kamar</th><th>Masuk</th><th>Lama Rawat</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>
    <?php if (!$list): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pasien rawat inap</td></tr>
    <?php else: foreach ($list as $r): ?>
      <tr>
        <td><?php echo e($r['no_rm']); ?></td>
        <td class="fw-semibold"><?php echo e($r['nama_pasien']); ?>
          <?php if ((int)$r['laporan_baru'] > 0): ?><span class="badge text-bg-danger" title="Laporan perawat belum ditanggapi"><?php echo (int)$r['laporan_baru']; ?> laporan baru</span><?php endif; ?></td>
        <td><?php echo e($r['kamar']); ?></td>
        <td><?php echo formatTanggal($r['tanggal_masuk']); ?><?php echo $r['tanggal_keluar'] ? '<div class="small text-muted">keluar ' . formatTanggal($r['tanggal_keluar']) . '</div>' : ''; ?></td>
        <td><?php echo (int)$r['lama_rawat']; ?> hari</td>
        <td><?php echo badgeEpisode($r); ?></td>
        <td class="text-end"><a class="btn btn-sm btn-primary" href="detail.php?id=<?php echo (int)$r['id']; ?>"><i class="bi bi-eye"></i> Lihat</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
