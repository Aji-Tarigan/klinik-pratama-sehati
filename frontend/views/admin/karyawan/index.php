<?php
require __DIR__ . '/../../../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-person-badge"></i> Data Karyawan</h4>
  <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Karyawan</a>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-6">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control" placeholder="Cari berdasarkan nama atau kode karyawan" value="<?php echo e($search); ?>">
        </div>
      </div>
      <div class="col-md-3">
        <select name="jabatan" class="form-select">
          <option value="">Semua jabatan</option>
          <?php foreach (['Dokter','Perawat','Admin','Apoteker','Pemilik'] as $j): ?>
            <option value="<?php echo $j; ?>" <?php echo $jabatanFilter === $j ? 'selected' : ''; ?>><?php echo $j; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Kode</th><th>Nama</th><th>Jabatan</th><th>Kategori</th><th>No HP</th><th>Pelayanan (dokter)</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($karyawanList)): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data karyawan</td></tr>
      <?php else: foreach ($karyawanList as $k): ?>
        <tr>
          <td class="fw-semibold"><?php echo e($k['kode_karyawan']); ?></td>
          <td><?php echo e($k['nama']); ?></td>
          <td><span class="badge text-bg-info"><?php echo e($k['jabatan']); ?></span></td>
          <td><?php echo e($k['kategori']); ?></td>
          <td><?php echo e($k['no_hp'] ?: '-'); ?></td>
          <td>
            <?php if ($k['jabatan'] === 'Dokter'):
                $plDok = ringkasPelayananDokter($k['id']);
                if ($k['kategori_dokter']): ?><div class="small text-muted"><?php echo e($k['kategori_dokter']); ?></div><?php endif;
                if (!$plDok): ?><span class="badge text-bg-warning">Belum diatur</span>
                <?php else: foreach ($plDok as $pd1): ?><span class="badge text-bg-light border" title="<?php echo e($pd1['nama_pelayanan']); ?>"><?php echo e($pd1['kode_pelayanan']); ?></span> <?php endforeach; endif;
            else: ?>-<?php endif; ?>
          </td>
          <td><span class="badge text-bg-<?php echo $k['status'] === 'Aktif' ? 'success' : 'secondary'; ?>"><?php echo e($k['status']); ?></span></td>
          <td class="text-end">
            <a href="edit.php?id=<?php echo $k['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
            <?php echo postButton('admin/karyawan/toggle_status.php', ['id' => $k['id']], '', 'btn-outline-' . ($k['status'] === 'Aktif' ? 'warning' : 'success'), 'Ubah status karyawan ini?', 'bi-power', 'Ubah status'); ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
