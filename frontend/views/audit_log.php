<?php
require __DIR__ . '/../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-journal-text"></i> Log Aktivitas</h4>
<div class="card mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-6 col-md-2"><label class="form-label">Dari</label><input type="date" name="dari" class="form-control" value="<?php echo e($dari); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
      <div class="col-6 col-md-2"><label class="form-label">Sampai</label><input type="date" name="sampai" class="form-control" value="<?php echo e($sampai); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
      <div class="col-6 col-md-2">
        <label class="form-label">Role</label>
        <select name="role" class="form-select">
          <option value="">Semua</option>
          <?php foreach (['admin','perawat','dokter','apoteker','pemilik'] as $r): ?>
            <option value="<?php echo $r; ?>" <?php echo $roleF === $r ? 'selected' : ''; ?>><?php echo e(roleLabel($r)); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-4"><label class="form-label">Cari</label><input type="text" name="q" class="form-control" placeholder="Cari berdasarkan aktivitas, username, atau detail" value="<?php echo e($q); ?>"></div>
      <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle small">
      <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Objek</th><th>Detail</th><th>IP</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada aktivitas pada rentang ini</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td class="text-nowrap"><?php echo formatTanggal($r['created_at'], true); ?></td>
          <td><?php echo e($r['username'] ?? '-'); ?><div class="text-muted"><?php echo $r['role'] ? e(roleLabel($r['role'])) : ''; ?></div></td>
          <td><?php echo e($r['aktivitas']); ?></td>
          <td><?php echo e(trim(($r['entitas'] ?? '') . ' ' . ($r['entitas_id'] ?? ''))); ?></td>
          <td><?php echo e($r['detail'] ?? ''); ?></td>
          <td class="text-nowrap"><?php echo e($r['ip_address'] ?? ''); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
    <?php if ($totalPages > 1): ?>
    <nav><ul class="pagination pagination-sm justify-content-end mb-0">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?<?php echo e($qs . '&page=' . $i); ?>"><?php echo $i; ?></a></li>
      <?php endfor; ?>
    </ul></nav>
    <?php endif; ?>
    <div class="text-muted small mt-2"><?php echo $total; ?> aktivitas ditemukan.</div>
  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
