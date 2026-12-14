<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-capsule"></i> Data Obat</h4>
  <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Obat</a>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-6">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control" placeholder="Cari berdasarkan nama atau kode obat" value="<?php echo e($search); ?>">
        </div>
      </div>
      <div class="col-md-3">
        <select name="status_stok" class="form-select">
          <option value="">Semua Status Stok</option>
          <option value="Aman" <?php echo $statusStokFilter === 'Aman' ? 'selected' : ''; ?>>Aman</option>
          <option value="Hampir Habis" <?php echo $statusStokFilter === 'Hampir Habis' ? 'selected' : ''; ?>>Hampir Habis</option>
          <option value="Habis" <?php echo $statusStokFilter === 'Habis' ? 'selected' : ''; ?>>Habis</option>
        </select>
      </div>
      <div class="col-md-3"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Kode</th><th>Nama Obat</th><th>Jenis</th><th class="text-end">Harga</th><th>Stok</th><th>Status Stok</th><th>Bentuk</th><th>Kedaluwarsa</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($obatList)): ?>
        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data obat</td></tr>
      <?php else: foreach ($obatList as $o): $s = statusStok($o['stok'], $o['stok_minimum']); ?>
        <tr>
          <td class="fw-semibold"><?php echo e($o['kode_obat']); ?></td>
          <td><?php echo e($o['nama_obat']); ?></td>
          <td><?php echo e($o['jenis'] ?: '-'); ?></td>
          <td class="text-end"><?php echo formatRupiah($o['harga_satuan']); ?><?php if ($o['satuan']): ?> <small class="text-muted">/ <?php echo e($o['satuan']); ?></small><?php endif; ?></td>
          <td><?php echo e(labelStok($o)); ?></td>
          <td><span class="badge text-bg-<?php echo $s['class']; ?>"><?php echo $s['label']; ?></span></td>
          <td><?php echo e($o['bentuk'] ?: '-'); ?></td>
          <td><?php echo formatTanggal($o['tanggal_kedaluwarsa']); ?></td>
          <td class="text-end">
            <a href="detail.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
            <a href="edit.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i></a>
            <?php echo postButton('admin/obat/hapus.php', ['id' => $o['id']], '', 'btn-outline-danger', 'Hapus obat ini? Hanya bisa jika belum pernah dipakai.', 'bi-trash', 'Hapus obat'); ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
