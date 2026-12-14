<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-speedometer2"></i> Dashboard Farmasi</h4>
<div class="row g-3 mb-4">
  <?php echo statCard('Resep Masuk (Menunggu)', $resepMasuk, 'bi-inbox', 'blue'); ?>
  <?php echo statCard('Resep Diproses', $diproses, 'bi-hourglass-split', 'orange'); ?>
  <?php echo statCard('Resep Selesai Hari Ini', $selesai, 'bi-check2-circle', 'green'); ?>
  <?php echo statCard('Obat Hampir Habis', $hampirHabis, 'bi-exclamation-triangle', 'orange'); ?>
  <?php echo statCard('Obat Habis', $habis, 'bi-x-octagon', 'red'); ?>
  <?php echo statCard('Kedaluwarsa ≤ 30 hari', $kedaluwarsa, 'bi-calendar-x', 'purple'); ?>
</div>
<div class="card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center"><span class="fw-semibold">Antrean Resep</span><a href="<?php echo BASE_URL; ?>apoteker/resep/index.php" class="btn btn-sm btn-primary">Buka Antrean</a></div>
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Resep</th><th>Antrean</th><th>Pasien</th><th>Status</th><th></th></tr></thead><tbody>
      <?php if (empty($antreanResep)): ?><tr><td colspan="5" class="text-center text-muted py-3">Tidak ada resep dalam antrean</td></tr><?php endif; ?>
      <?php foreach ($antreanResep as $a): ?><tr><td>#<?php echo (int)$a['id']; ?></td><td class="fw-bold text-primary"><?php echo e($a['no_antrean']); ?></td><td><?php echo e($a['nama']); ?></td><td><?php echo badgeStatusResep($a['status']); ?></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?php echo BASE_URL; ?>apoteker/resep/detail.php?id=<?php echo (int)$a['id']; ?>">Buka</a></td></tr><?php endforeach; ?>
      </tbody></table>
  </div>
</div>
<div class="card">
  <div class="card-header fw-semibold">Obat Perlu Perhatian</div>
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Kode</th><th>Nama</th><th>Stok</th><th>Minimum</th><th>Kedaluwarsa</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($menipis)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Semua stok aman</td></tr>
      <?php else: foreach ($menipis as $o): $st = statusStok($o['stok'], $o['stok_minimum']); ?>
        <tr>
          <td><?php echo e($o['kode_obat']); ?></td><td><?php echo e($o['nama_obat']); ?></td>
          <td><?php echo e(labelStok($o)); ?></td><td><?php echo (int)$o['stok_minimum']; ?></td>
          <td><?php echo formatTanggal($o['tanggal_kadaluarsa']); ?></td>
          <td><span class="badge text-bg-<?php echo $st['class']; ?>"><?php echo $st['label']; ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
