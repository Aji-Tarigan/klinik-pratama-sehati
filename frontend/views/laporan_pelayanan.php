<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/laporan_header.php';

function tabelPelayanan(array $rows, $judul, $totKunj)
{ ?>
  <div class="card mb-3"><div class="card-header fw-semibold"><?php echo e($judul); ?></div><div class="card-body table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead><tr><th><?php echo e(explode(' ', $judul)[count(explode(' ', $judul)) - 1]); ?></th><th class="text-end">Kunjungan</th><th style="min-width:120px;">Proporsi</th><th class="text-end">Baru</th><th class="text-end">Lama</th><th class="text-end">Selesai</th><th class="text-end">Batal</th><th class="text-end">Pendapatan (Lunas)</th></tr></thead><tbody>
      <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-3">Tidak ada data pada periode ini</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): $pct = $totKunj > 0 ? round($r['kunjungan'] * 100 / $totKunj) : 0; ?>
        <tr><td><?php echo e($r['nama']); ?></td><td class="text-end fw-semibold"><?php echo (int)$r['kunjungan']; ?></td>
          <td><div class="progress" style="height:8px;"><div class="progress-bar" style="width:<?php echo $pct; ?>%"></div></div><small class="text-muted"><?php echo $pct; ?>%</small></td>
          <td class="text-end"><?php echo (int)$r['baru']; ?></td><td class="text-end"><?php echo (int)$r['lama']; ?></td><td class="text-end"><?php echo (int)$r['selesai']; ?></td><td class="text-end"><?php echo (int)$r['batal']; ?></td>
          <td class="text-end"><?php echo formatRupiah($r['pendapatan']); ?></td></tr>
      <?php endforeach; ?></tbody></table></div></div>
<?php } ?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Pelayanan</h4>
  <?php echo laporanTombolHtml(); ?>
</div>
<div class="card mb-3 no-print"><div class="card-body"><form class="row g-2" method="GET">
  <div class="col-6 col-md-3"><input type="date" name="awal" class="form-control" value="<?php echo e($awal); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
  <div class="col-6 col-md-3"><input type="date" name="akhir" class="form-control" value="<?php echo e($akhir); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
  <?php echo laporanFilterExtraHtml(); ?>
  <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
</form></div></div>
<div class="row g-3 mb-3">
  <?php echo statCard('Total Kunjungan', $totKunj, 'bi-people', 'blue'); ?>
  <?php echo statCard('Pelayanan Terbanyak', $perPelayanan ? $perPelayanan[0]['nama'] : '-', 'bi-star', 'purple'); ?>
  <?php echo statCard('Pendapatan (Lunas)', formatRupiah($totPend), 'bi-cash-coin', 'green'); ?>
</div>
<?php tabelPelayanan($perPelayanan, 'Per Pelayanan', $totKunj); tabelPelayanan($perDokter, 'Per Dokter', $totKunj); ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
