<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/laporan_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Penggunaan Obat</h4>
  <?php echo laporanTombolHtml(); ?>
</div>
<div class="card mb-3 no-print"><div class="card-body"><form class="row g-2" method="GET">
  <div class="col-6 col-md-2"><input type="date" name="awal" class="form-control" value="<?php echo e($awal); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
  <div class="col-6 col-md-2"><input type="date" name="akhir" class="form-control" value="<?php echo e($akhir); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
  <?php echo laporanFilterExtraHtml(); ?>
  <div class="col-6 col-md-2"><select name="kategori" class="form-select"><option value="">Semua kategori</option><?php foreach ($kategoriList as $k): ?><option <?php echo $kategori === $k ? 'selected' : ''; ?>><?php echo e($k); ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama atau kode obat" value="<?php echo e($q); ?>"></div>
  <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
</form></div></div>
<div class="row g-3 mb-3">
  <?php echo statCard('Jenis Obat Keluar', count($data), 'bi-capsule', 'blue'); ?>
  <?php echo statCard('Total Unit Keluar', $totKeluar, 'bi-box-arrow-up', 'orange'); ?>
  <?php echo statCard('Nilai Obat Keluar', formatRupiah($totNilai), 'bi-cash-coin', 'green'); ?>
</div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-sm table-hover align-middle mb-0">
    <thead><tr><th>Kode</th><th>Nama Obat</th><th>Kategori</th><th class="text-end">Resep</th><th style="min-width:140px;">Jumlah Keluar</th><th class="text-end">Nilai</th><th class="text-end">Stok Saat Ini</th></tr></thead><tbody>
    <?php if (!$data): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada penggunaan obat pada periode ini</td></tr><?php endif; ?>
    <?php foreach ($data as $d): ?>
      <tr><td><?php echo e($d['kode_obat']); ?></td><td><?php echo e($d['nama_obat']); ?></td><td><?php echo e($d['jenis'] ?: '-'); ?></td><td class="text-end"><?php echo (int)$d['jumlah_resep']; ?></td>
        <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px;"><div class="progress-bar bg-warning" style="width:<?php echo round($d['jumlah_keluar'] * 100 / $maks); ?>%"></div></div><span class="fw-semibold"><?php echo (int)$d['jumlah_keluar'] . ' ' . e($d['satuan']); ?></span></div></td>
        <td class="text-end"><?php echo formatRupiah($d['nilai']); ?></td><td class="text-end"><?php echo e(labelStok(['stok' => $d['stok'], 'satuan' => $d['satuan_stok']])); ?></td></tr>
    <?php endforeach; ?></tbody></table>
  <div class="text-muted small mt-2">Hanya resep yang sudah diproses apoteker (stok benar-benar keluar). Resep dibatalkan tidak dihitung.</div>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
