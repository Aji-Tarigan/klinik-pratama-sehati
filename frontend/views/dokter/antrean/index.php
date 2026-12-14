<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-people"></i> Antrean Pasien</h4>
<?php if ($dokterId <= 0): ?>
  <div class="alert alert-danger">Akun Anda belum terhubung ke data karyawan dokter. Hubungi administrator.</div>
<?php endif; ?>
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
      <thead><tr><th>Antrean</th><th>No RM</th><th>Pasien</th><th>Umur</th><th>JK</th><th>Keluhan Utama</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pasien dalam antrean Anda</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td class="fw-bold text-primary"><?php echo e($r['no_antrean']); ?></td>
          <td><?php echo e($r['no_rm']); ?></td>
          <td><?php echo e($r['nama']); ?><?php if ($r['gcs_total'] !== null && (int)$r['gcs_total'] <= 8): ?> <span class="badge text-bg-danger">Gawat</span><?php endif; ?></td>
          <td><?php echo umurLabel($r['tanggal_lahir']); ?></td>
          <td><?php echo e($r['jenis_kelamin']); ?></td>
          <td class="small text-truncate" style="max-width:240px;"><?php echo e($r['keluhan_utama'] ?: '-'); ?></td>
          <td><?php echo badgeStatusPelayanan($r['status_pelayanan']); ?></td>
          <td class="text-end text-nowrap">
            <?php if ($r['status_pelayanan'] === 'Menunggu Dokter'): ?>
              <?php echo postButton('dokter/pemeriksaan/mulai.php', ['id' => $r['id']], 'Periksa', 'btn-primary', 'Panggil dan mulai periksa pasien ' . $r['no_antrean'] . '?', 'bi-stethoscope'); ?>
            <?php else: ?>
              <a href="../pemeriksaan/form.php?pendaftaran_id=<?php echo $r['id']; ?>" class="btn btn-sm btn-success"><i class="bi bi-pencil-square"></i> Lanjutkan</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
