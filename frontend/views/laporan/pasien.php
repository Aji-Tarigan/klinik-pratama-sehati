<?php
require __DIR__ . '/../../layouts/header.php';
?>
<?php require __DIR__ . '/../../layouts/laporan_header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <h4 class="page-title mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Pasien</h4>
  <?php echo laporanTombolHtml(); ?>
</div>

<div class="card mb-3 no-print">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-3"><label class="form-label small">Dari Tanggal</label><input type="date" name="awal" class="form-control" value="<?php echo e($awal); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
      <div class="col-md-3"><label class="form-label small">Sampai Tanggal</label><input type="date" name="akhir" class="form-control" value="<?php echo e($akhir); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
      <div class="col-md-4"><label class="form-label small">Cari Pasien</label><input type="text" name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Cari berdasarkan nama atau No RM"></div>
      <?php echo laporanFilterExtraHtml(STATUS_PELAYANAN, $statusF); ?>
      <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>

<div class="row g-2 mb-3 no-print">
  <div class="col-md-4"><div class="kpi-card"><div class="kpi-value"><?php echo $totalKunjungan; ?></div><div class="kpi-label">Total Kunjungan</div></div></div>
  <div class="col-md-4"><div class="kpi-card"><div class="kpi-value"><?php echo $pasienBaru; ?></div><div class="kpi-label">Pasien Baru</div></div></div>
  <div class="col-md-4"><div class="kpi-card"><div class="kpi-value"><?php echo $pasienLama; ?></div><div class="kpi-label">Pasien Lama</div></div></div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-sm table-hover">
      <thead><tr><th>No</th><th>Tanggal</th><th>No RM</th><th>Nama</th><th>NIK</th><th>JK</th><th>Pelayanan</th><th>Dokter</th><th>Keluhan</th><th>Diagnosa</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($data)): ?>
        <tr><td colspan="11" class="text-center text-muted py-4">Tidak ada data pada periode ini</td></tr>
      <?php else: $no=1; foreach ($data as $d): ?>
        <tr>
          <td><?php echo $no++; ?></td>
          <td><?php echo formatTanggal($d['tanggal']); ?></td>
          <td><?php echo e($d['no_rm']); ?></td>
          <td><?php echo e($d['nama']); ?></td>
          <td><?php echo e($d['nik'] ?: '-'); ?></td>
          <td><?php echo $d['jenis_kelamin'] === 'L' ? 'L' : 'P'; ?></td>
          <td><?php echo e($d['nama_pelayanan']); ?></td>
          <td><?php echo e($d['dokter']); ?></td>
          <td><?php echo e($d['keluhan'] ?: '-'); ?></td>
          <td><?php echo e($d['diagnosa'] ?: '-'); ?></td>
          <td><?php echo badgeStatusPelayanan($d['status_pelayanan']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="print-only-summary">
  <hr class="print-header-divider">
  <div class="d-flex justify-content-between flex-wrap gap-2">
    <div>Jumlah Data Dicetak: <strong><?php echo count($data); ?></strong></div>
    <div>
      Jumlah Pasien: <strong><?php echo $jumlahPasienUnik; ?></strong> &nbsp;|&nbsp;
      Total Kunjungan: <strong><?php echo $totalKunjungan; ?></strong> &nbsp;|&nbsp;
      Pasien Baru: <strong><?php echo $pasienBaru; ?></strong> &nbsp;|&nbsp;
      Pasien Lama: <strong><?php echo $pasienLama; ?></strong>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
