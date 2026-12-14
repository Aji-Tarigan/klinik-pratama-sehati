<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-door-open"></i> Data Kamar Rawat Inap</h4>
  <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Kamar</a>
</div>
<div class="card"><div class="card-body table-responsive">
  <table class="table table-hover align-middle"><thead><tr><th>Nomor Kamar</th><th>Nama Ruangan</th><th class="text-end">Kapasitas</th><th class="text-end">Harga / Hari</th><th>Status</th><th>Pasien Saat Ini</th><th class="text-end">Aksi</th></tr></thead><tbody>
  <?php foreach ($list as $k): ?>
    <tr>
      <td class="fw-semibold"><?php echo e($k['nomor_kamar']); ?></td>
      <td><?php echo e($k['nama_ruangan']); ?></td><td class="text-end"><?php echo (int)$k['terisi']; ?> / <?php echo (int)$k['kapasitas']; ?></td>
      <td class="text-end"><?php echo formatRupiah($k['harga_per_hari']); ?></td>
      <?php [$stLabel, $stKelas] = statusKamar($k); ?>
      <td><span class="badge text-bg-<?php echo $stKelas; ?>"><?php echo e($stLabel); ?></span></td>
      <td><?php echo $k['pasien'] ? e($k['pasien']) : '-'; ?></td>
      <td class="text-end"><a href="edit.php?id=<?php echo e($k['id']); ?>" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a></td>
    </tr>
  <?php endforeach; ?></tbody></table>
  <div class="text-muted small">Jumlah terisi dihitung otomatis dari pasien yang sedang dirawat. Harga per hari dipakai otomatis pada tagihan rawat inap (harga x lama menginap).</div>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
