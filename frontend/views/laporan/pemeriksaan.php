<?php
require __DIR__ . '/../../layouts/header.php';
?>
<?php require __DIR__ . '/../../layouts/laporan_header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <h4 class="page-title mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Pemeriksaan / RME</h4>
  <?php echo laporanTombolHtml(); ?>
</div>
<div class="card mb-3 no-print">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-3"><input type="date" name="awal" class="form-control" value="<?php echo e($awal); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
      <div class="col-md-3"><input type="date" name="akhir" class="form-control" value="<?php echo e($akhir); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
      <?php echo laporanFilterExtraHtml(); ?>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-sm table-hover">
      <thead><tr><th>No</th><th>Tanggal</th><th>No RM</th><th>Pasien</th><th>Dokter</th><th>Pelayanan</th><th>Keluhan</th><th>Pemeriksaan</th><th>Diagnosa</th><th>Tindakan</th><th>Catatan</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($data)): ?>
        <tr><td colspan="12" class="text-center text-muted py-4">Tidak ada data pada periode ini</td></tr>
      <?php else: $no=1; foreach ($data as $d): ?>
        <tr>
          <td><?php echo $no++; ?></td>
          <td><?php echo formatTanggal($d['tanggal']); ?></td>
          <td><?php echo e($d['no_rm']); ?></td>
          <td><?php echo e($d['nama']); ?></td>
          <td><?php echo e($d['dokter']); ?></td>
          <td><?php echo e($d['nama_pelayanan']); ?></td>
          <td><?php echo e($d['keluhan']); ?></td>
          <td><?php echo e($d['pemeriksaan'] ?: '-'); ?></td>
          <td><?php echo e($d['diagnosa']); ?></td>
          <td><?php echo e($d['tindakan'] ?: '-'); ?></td>
          <td><?php echo e($d['catatan'] ?: '-'); ?></td>
          <td><?php echo badgeStatusPelayanan($d['status_pelayanan']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
