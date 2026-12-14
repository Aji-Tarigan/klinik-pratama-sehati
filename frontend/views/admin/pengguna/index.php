<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="page-title mb-0"><i class="bi bi-person-gear"></i> Pengguna Sistem</h4>
  <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Pengguna</a>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Karyawan</th><th>Status</th><th>Terakhir Login</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data pengguna</td></tr>
      <?php endif; ?>
      <?php foreach ($list as $u): ?>
        <tr>
          <td><?php echo e($u['nama']); ?></td>
          <td><?php echo e($u['username']); ?></td>
          <td><span class="badge text-bg-info"><?php echo e(roleLabel($u['role'])); ?></span></td>
          <td><?php echo $u['nama_karyawan'] ? e($u['kode_karyawan'] . ' - ' . $u['nama_karyawan']) : '<span class="text-muted">-</span>'; ?></td>
          <td><span class="badge text-bg-<?php echo $u['status'] === 'aktif' ? 'success' : 'secondary'; ?>"><?php echo ucfirst(e($u['status'])); ?></span><?php if ($u['wajib_ganti_password']): ?> <span class="badge text-bg-warning" title="Belum mengganti password bawaan">Password bawaan</span><?php endif; ?></td>
          <td><?php echo formatTanggal($u['terakhir_login'], true); ?></td>
          <td class="text-end">
            <a href="edit.php?id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
            <?php if ($u['id'] != $_SESSION['user_id']): ?>
            <?php echo postButton('admin/pengguna/toggle_status.php', ['id' => $u['id']], '', 'btn-outline-' . ($u['status'] === 'aktif' ? 'warning' : 'success'), 'Ubah status pengguna ini?', 'bi-power', 'Ubah status'); ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
