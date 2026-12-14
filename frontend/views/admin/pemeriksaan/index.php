<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-heart-pulse"></i> Pemeriksaan + Rekam Medis</h4>
  <a href="../pendaftaran/index.php" class="btn btn-outline-primary"><i class="bi bi-clipboard-plus"></i> Lihat Antrian Pendaftaran</a>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-4">
        <label class="form-label small">Filter Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?php echo e($tanggalFilter); ?>" placeholder="Pilih tanggal" title="Pilih tanggal">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Tanggal</th><th>Pasien</th><th>Pelayanan</th><th>Dokter</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data pemeriksaan</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td><?php echo formatTanggal($r['tanggal']); ?></td>
          <td><?php echo e($r['nama_pasien']); ?><div class="text-muted small"><?php echo e($r['no_rm']); ?></div></td>
          <td><?php echo e($r['nama_pelayanan']); ?></td>
          <td><?php echo e($r['dokter']); ?></td>
          <td><?php echo badgeStatusPelayanan($r['status_pelayanan']); ?></td>
          <td class="text-end">
            <a href="detail.php?id=<?php echo $r['rm_id']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> Detail</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
