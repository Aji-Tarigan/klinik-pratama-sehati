<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-clipboard2-pulse"></i> Antrean Pengkajian</h4>
</div>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-6 col-md-3"><label class="form-label small">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?php echo e($tanggal); ?>" placeholder="Pilih tanggal" title="Pilih tanggal"></div>
      <div class="col-6 col-md-6"><label class="form-label small">Cari</label><input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama, No RM, atau No antrean" value="<?php echo e($q); ?>"></div>
      <div class="col-12 col-md-3 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Antrean</th><th>No RM</th><th>Pasien</th><th>Umur / JK</th><th>Pelayanan</th><th>Dokter</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pasien pada antrean pengkajian</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td class="fw-bold text-primary"><?php echo e($r['no_antrean']); ?></td>
          <td><?php echo e($r['no_rm']); ?></td>
          <td><?php echo e($r['nama']); ?></td>
          <td><?php echo umurLabel($r['tanggal_lahir']); ?> / <?php echo e($r['jenis_kelamin']); ?></td>
          <td><?php echo e($r['nama_pelayanan']); ?></td>
          <td><?php echo e($r['nama_dokter'] ?: '-'); ?></td>
          <td><?php echo badgeStatusPelayanan($r['status_pelayanan']); ?></td>
          <td class="text-end text-nowrap">
            <?php if ($r['status_pelayanan'] === 'Menunggu Pengkajian'): ?>
              <?php echo postButton('perawat/pengkajian/panggil.php', ['id' => $r['id']], 'Panggil', 'btn-primary', 'Panggil pasien ' . $r['no_antrean'] . ' untuk pengkajian?', 'bi-megaphone'); ?>
            <?php elseif ($r['status_pelayanan'] === 'Sedang Dikaji'): ?>
              <a href="form.php?pendaftaran_id=<?php echo $r['id']; ?>" class="btn btn-sm btn-success"><i class="bi bi-pencil-square"></i> <?php echo $r['status_pengkajian'] ? 'Lanjutkan' : 'Isi Pengkajian'; ?></a>
            <?php else: ?>
              <a href="form.php?pendaftaran_id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> Lihat / Ubah</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
