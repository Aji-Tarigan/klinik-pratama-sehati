<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-search"></i> Cari Pasien &amp; Riwayat RME</h4>
<div class="card mb-3"><div class="card-body">
  <form method="GET" class="row g-2">
    <div class="col-md-9"><input type="text" name="q" class="form-control form-control-lg" placeholder="Cari berdasarkan No RM, NIK, atau nama pasien" value="<?php echo e($q); ?>" autofocus></div>
    <div class="col-md-3"><button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-search"></i> Cari</button></div>
  </form>
</div></div>
<?php if ($q !== ''): ?>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle mb-0">
    <thead><tr><th>No RM</th><th>Nama</th><th>NIK</th><th>Umur / JK</th><th>Kunjungan Terakhir</th><th></th></tr></thead><tbody>
    <?php if (!$list): ?><tr><td colspan="6" class="text-center text-muted py-4">Pasien tidak ditemukan</td></tr><?php endif; ?>
    <?php foreach ($list as $r): ?>
      <tr><td class="fw-semibold"><?php echo e($r['no_rm']); ?></td><td><?php echo e($r['nama']); ?></td><td><?php echo e($r['nik'] ?: '-'); ?></td>
          <td><?php echo umurLabel($r['tanggal_lahir']); ?> / <?php echo e($r['jenis_kelamin']); ?></td><td><?php echo formatTanggal($r['kunjungan_terakhir']); ?></td>
          <td class="text-end"><a class="btn btn-sm btn-primary" href="<?php echo BASE_URL; ?>pasien_detail.php?id=<?php echo e($r['id']); ?>&tab=rme">Buka RME</a></td></tr>
    <?php endforeach; ?></tbody></table>
</div></div>
<?php endif; ?>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
