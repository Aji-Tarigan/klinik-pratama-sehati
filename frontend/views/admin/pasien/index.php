<?php
require __DIR__ . '/../../../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-people"></i> Data Pasien</h4>
  <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Pasien</a>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-8">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control" placeholder="Cari berdasarkan nama, NIK, atau No RM" value="<?php echo e($search); ?>">
        </div>
      </div>
      <div class="col-md-3">
        <button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Cari</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr><th>No RM</th><th>Nama</th><th>NIK</th><th>JK</th><th>No Telepon</th><th class="text-end">Aksi</th></tr>
      </thead>
      <tbody>
      <?php if (empty($pasienList)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data pasien</td></tr>
      <?php else: foreach ($pasienList as $p): ?>
        <tr>
          <td><span class="fw-semibold"><?php echo e($p['no_rm']); ?></span></td>
          <td><?php echo e($p['nama']); ?></td>
          <td><?php echo e($p['nik'] ?: '-'); ?></td>
          <td><?php echo $p['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
          <td><?php echo e($p['no_telepon'] ?: '-'); ?></td>
          <td class="text-end">
            <a href="detail.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
            <a href="edit.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
