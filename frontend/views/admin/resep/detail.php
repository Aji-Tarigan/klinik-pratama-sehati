<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="page-title mb-0"><i class="bi bi-prescription2"></i> Detail Resep</h4>
  <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="card mb-3">
  <div class="card-body">
    <div class="row">
      <div class="col-md-3"><strong>Pasien</strong><div><?php echo e($resep['nama_pasien']); ?> (<?php echo e($resep['no_rm']); ?>)</div></div>
      <div class="col-md-3"><strong>Dokter</strong><div><?php echo e($resep['dokter']); ?></div></div>
      <div class="col-md-3"><strong>Tanggal</strong><div><?php echo formatTanggal($resep['tanggal']); ?></div></div>
      <div class="col-md-3"><strong>Status</strong><div><?php echo badgeStatusResep($resep['status']); ?></div></div>
    </div>
  </div>
</div>

<?php if ($resep['status'] === 'Menunggu'): ?>
  <div class="alert alert-warning"><i class="bi bi-hourglass-split"></i> Resep menunggu diproses apoteker. Stok belum dikurangi.</div>
<?php elseif ($resep['status'] === 'Diproses'): ?>
  <div class="alert alert-info"><i class="bi bi-check-circle"></i> Obat sedang disiapkan apoteker &mdash; stok sudah dikurangi.</div>
<?php elseif ($resep['status'] === 'Dibatalkan'): ?>
  <div class="alert alert-secondary"><i class="bi bi-x-circle"></i> Resep ini dibatalkan<?php echo !empty($resep['alasan_batal']) ? ': ' . e($resep['alasan_batal']) : ''; ?>.</div>
<?php endif; ?>

<div class="card">
  <div class="card-header bg-white fw-semibold">Daftar Obat</div>
  <div class="card-body table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Obat</th><th>Jumlah Diberikan</th><th>Aturan Pakai</th><th>Sisa Stok Saat Ini</th></tr></thead>
      <tbody>
      <?php if (empty($detail)): ?>
        <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada rincian obat</td></tr>
      <?php else: foreach ($detail as $d): ?>
        <tr>
          <td><?php echo e($d['nama_obat']); ?></td>
          <td><?php echo e(labelJumlah($d['jumlah'], $d['satuan'])); ?></td>
          <td><?php echo e($d['aturan_pakai'] ?: '-'); ?><?php if ($d['dosis'] || $d['durasi']): ?><div class="small text-muted"><?php echo e(trim(($d['dosis'] ? 'Dosis ' . $d['dosis'] : '') . ($d['dosis'] && $d['durasi'] ? ' · ' : '') . ($d['durasi'] ? 'Durasi ' . $d['durasi'] : ''))); ?></div><?php endif; ?></td>
          <td>
            <?php echo e(labelStok(['stok' => $d['stok'], 'satuan' => $d['satuan_stok']])); ?>
            <?php if ($d['stok'] <= 10): ?><span class="badge text-bg-warning ms-1">Menipis</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>


  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
