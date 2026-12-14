<?php
require __DIR__ . '/../../layouts/header.php';
?>
<?php require __DIR__ . '/../../layouts/laporan_header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <h4 class="page-title mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Resep / Obat</h4>
  <?php echo laporanTombolHtml(); ?>
</div>

<ul class="nav nav-tabs mb-3 no-print">
  <li class="nav-item"><a class="nav-link <?php echo $tab === 'resep' ? 'active' : ''; ?>" href="?tab=resep">Data Resep</a></li>
  <li class="nav-item"><a class="nav-link <?php echo $tab === 'obat' ? 'active' : ''; ?>" href="?tab=obat">Stok Obat</a></li>
</ul>

<?php if ($tab === 'resep'): ?>
<div class="card mb-3 no-print">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <input type="hidden" name="tab" value="resep">
      <div class="col-md-3"><input type="date" name="awal" class="form-control" value="<?php echo e($awal); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
      <div class="col-md-3"><input type="date" name="akhir" class="form-control" value="<?php echo e($akhir); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
      <?php echo laporanFilterExtraHtml(['Menunggu','Diproses','Selesai','Dibatalkan'], $statusR); ?>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <p class="fw-semibold d-none d-print-block">Data Resep</p>
    <table class="table table-sm table-hover">
      <thead><tr><th>No Resep</th><th>Tanggal</th><th>Pasien</th><th>No RM</th><th>Dokter</th><th>Obat</th><th>Jumlah</th><th>Aturan Pakai</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($dataResep)): ?>
        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data pada periode ini</td></tr>
      <?php else: foreach ($dataResep as $d): ?>
        <tr>
          <td>RS<?php echo str_pad($d['resep_id'], 4, '0', STR_PAD_LEFT); ?></td>
          <td><?php echo formatTanggal($d['tanggal']); ?></td>
          <td><?php echo e($d['nama']); ?></td>
          <td><?php echo e($d['no_rm']); ?></td>
          <td><?php echo e($d['dokter']); ?></td>
          <td><?php echo e($d['nama_obat']); ?></td>
          <td><?php echo e(labelJumlah($d['jumlah'], $d['satuan_resep'])); ?></td>
          <td><?php echo e($d['aturan_pakai'] ?: '-'); ?></td>
          <td><span class="badge text-bg-<?php echo $badgeResep[$d['status']] ?? 'secondary'; ?>"><?php echo e($d['status']); ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else: ?>
<div class="card mb-3 no-print">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <input type="hidden" name="tab" value="obat">
      <div class="col-md-4">
        <select name="filter" class="form-select">
          <option value="">Semua</option>
          <option value="Aman" <?php echo $filterObat === 'Aman' ? 'selected' : ''; ?>>Aman</option>
          <option value="Hampir Habis" <?php echo $filterObat === 'Hampir Habis' ? 'selected' : ''; ?>>Hampir Habis</option>
          <option value="Habis" <?php echo $filterObat === 'Habis' ? 'selected' : ''; ?>>Habis</option>
          <option value="Kadaluarsa" <?php echo $filterObat === 'Kadaluarsa' ? 'selected' : ''; ?>>Kadaluarsa</option>
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <p class="fw-semibold d-none d-print-block">Stok Obat</p>
    <table class="table table-sm table-hover">
      <thead><tr><th>Kode</th><th>Nama Obat</th><th>Jenis</th><th>Satuan</th><th>Stok</th><th>Status Stok</th><th>Bentuk</th><th>Kedaluwarsa</th></tr></thead>
      <tbody>
      <?php if (empty($dataObat)): ?>
        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data obat</td></tr>
      <?php else: foreach ($dataObat as $o): $s = statusStok($o['stok'], $o['stok_minimum']); ?>
        <tr>
          <td><?php echo e($o['kode_obat']); ?></td>
          <td><?php echo e($o['nama_obat']); ?></td>
          <td><?php echo e($o['jenis'] ?: '-'); ?></td>
          <td><?php echo e($o['satuan'] ?: '-'); ?></td>
          <td><?php echo e(labelStok($o)); ?></td>
          <td><span class="badge text-bg-<?php echo $s['class']; ?>"><?php echo $s['label']; ?></span></td>
          <td><?php echo e($o['bentuk'] ?: '-'); ?></td>
          <td><?php echo formatTanggal($o['tanggal_kedaluwarsa']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
