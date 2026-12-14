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
    <form class="row g-2 align-items-end" method="GET">
      <div class="col-md-3">
        <label class="form-label small mb-1">Dari Tanggal</label>
        <input type="date" name="awal" class="form-control" value="<?php echo e($awal); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai">
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1">Sampai Tanggal</label>
        <input type="date" name="akhir" class="form-control" value="<?php echo e($akhir); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir">
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <option value="Lunas" <?php echo $statusFilter === 'Lunas' ? 'selected' : ''; ?>>Lunas</option>
          <option value="Belum Lunas" <?php echo $statusFilter === 'Belum Lunas' ? 'selected' : ''; ?>>Belum Lunas</option>
        </select>
      </div>
      <?php echo laporanFilterExtraHtml(); ?>
      <div class="col-md-3"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Terapkan Periode</button></div>
    </form>
    <div class="d-flex gap-2 mt-2 flex-wrap">
      <a class="btn btn-sm btn-light border" href="?awal=<?php echo date('Y-m-d'); ?>&akhir=<?php echo date('Y-m-d'); ?>">Hari Ini</a>
      <a class="btn btn-sm btn-light border" href="?awal=<?php echo date('Y-m-d', strtotime('-6 days')); ?>&akhir=<?php echo date('Y-m-d'); ?>">7 Hari Terakhir</a>
      <a class="btn btn-sm btn-light border" href="?awal=<?php echo date('Y-m-01'); ?>&akhir=<?php echo date('Y-m-d'); ?>">Bulan Ini</a>
      <a class="btn btn-sm btn-light border" href="?awal=<?php echo date('Y-m-01', strtotime('first day of last month')); ?>&akhir=<?php echo date('Y-m-t', strtotime('last day of last month')); ?>">Bulan Lalu</a>
      <a class="btn btn-sm btn-light border" href="?awal=<?php echo date('Y-01-01'); ?>&akhir=<?php echo date('Y-m-d'); ?>">Tahun Ini</a>
    </div>
  </div>
</div>

<div class="row g-3 mb-3 no-print">
  <div class="col-6 col-md-3">
    <div class="stat-card stat-blue">
      <div class="stat-label">Total Keseluruhan</div>
      <div class="stat-value" style="font-size:1.2rem;"><?php echo formatRupiah($totalKeseluruhan); ?></div>
      <div class="stat-trend neutral"><?php echo count($data); ?> transaksi</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-green">
      <div class="stat-label">Total Lunas</div>
      <div class="stat-value" style="font-size:1.2rem;"><?php echo formatRupiah($totalLunas); ?></div>
      <div class="stat-trend up"><?php echo $jumlahLunas; ?> transaksi</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-orange">
      <div class="stat-label">Total Belum Lunas</div>
      <div class="stat-value" style="font-size:1.2rem;"><?php echo formatRupiah($totalBelumLunas); ?></div>
      <div class="stat-trend down"><?php echo $jumlahBelumLunas; ?> transaksi</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-purple">
      <div class="stat-label">Periode</div>
      <div class="stat-value" style="font-size:1rem;"><?php echo formatTanggal($awal); ?></div>
      <div class="stat-trend neutral">s/d <?php echo formatTanggal($akhir); ?></div>
    </div>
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
      <?php if (!empty($data)): ?>
      <tfoot>
        <tr class="table-light fw-bold">
          <td colspan="7" class="text-end">TOTAL PERIODE INI</td>
          <td><?php echo formatRupiah($totalKeseluruhan); ?></td>
          <td colspan="2"></td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
