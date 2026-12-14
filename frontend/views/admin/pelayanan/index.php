<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="page-title mb-0"><i class="bi bi-hospital"></i> Data Pelayanan</h4>
  <div class="d-flex gap-2">
    <a href="sublayanan.php" class="btn btn-outline-primary"><i class="bi bi-list-nested"></i> Kelola Layanan Tambahan</a>
    <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Pelayanan</a>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Kategori</th><th>Nama Pelayanan</th><th>Keterangan</th><th class="text-end">Tarif</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data pelayanan</td></tr>
      <?php else: foreach ($list as $p): ?>
        <tr>
          <td class="fw-semibold"><?php echo e($p['kategori'] ?: '-'); ?></td>
          <td><?php echo e($p['nama_terapi']); ?></td>
          <td><?php echo e($p['keterangan'] ?: '-'); ?></td>
          <td class="text-end"><?php echo formatRupiah($p['tarif']); ?></td>
          <td class="text-end">
            <a href="edit.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i></a>
            <?php echo postButton('admin/pelayanan/hapus.php', ['id' => $p['id']], '', 'btn-outline-danger', 'Hapus pelayanan ini? Hanya bisa jika belum pernah dipakai.', 'bi-trash', 'Hapus pelayanan'); ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
