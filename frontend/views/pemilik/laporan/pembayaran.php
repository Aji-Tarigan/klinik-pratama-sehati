<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<?php require __DIR__ . '/../../../layouts/laporan_header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <h4 class="page-title mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Pembayaran / Pendapatan</h4>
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
      <thead><tr><th>Tanggal</th><th>Pasien</th><th>No RM</th><th>Pelayanan</th><th>Biaya Periksa</th><th>Biaya Obat</th><th>Biaya Rawat Inap</th><th>Total</th><th>Metode</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($data)): ?>
        <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data pada periode ini</td></tr>
      <?php else: foreach ($data as $d): ?>
        <tr>
          <td><?php echo formatTanggal($d['tanggal']); ?></td>
          <td><?php echo e($d['nama']); ?></td>
          <td><?php echo e($d['no_rm']); ?></td>
          <td><?php echo e($d['nama_pelayanan']); ?></td>
          <td><?php echo formatRupiah($d['biaya_pemeriksaan']); ?></td>
          <td><?php echo formatRupiah($d['biaya_obat']); ?></td>
          <td><?php echo formatRupiah($d['biaya_rawat_inap']); ?></td>
          <td class="fw-semibold"><?php echo formatRupiah($d['total']); ?></td>
          <td><?php echo e($d['metode_pembayaran']); ?></td>
          <td><span class="badge text-bg-<?php echo $d['status_pembayaran'] === 'Lunas' ? 'success' : 'warning'; ?>"><?php echo e($d['status_pembayaran']); ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
