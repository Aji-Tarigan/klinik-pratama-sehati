<?php
require __DIR__ . '/../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="page-title mb-0"><i class="bi bi-bell"></i> Notifikasi</h4>
  <?php echo postButton('notifikasi.php', ['aksi' => 'baca_semua'], 'Tandai Semua Dibaca', 'btn-outline-primary', null, 'bi-check2-all'); ?>
</div>
<div class="card">
  <div class="card-body">
    <?php if (empty($list)): ?>
      <p class="text-muted text-center py-4 mb-0">Tidak ada notifikasi</p>
    <?php else: foreach ($list as $n): ?>
      <div class="d-flex justify-content-between align-items-start border-bottom py-2 <?php echo $n['status_baca'] === 'Belum Dibaca' ? 'bg-light' : ''; ?>">
        <div>
          <div class="fw-semibold"><?php echo e($n['judul']); ?></div>
          <div class="text-muted small"><?php echo e($n['pesan']); ?></div>
          <div class="text-muted" style="font-size:.75rem;"><?php echo formatTanggal($n['created_at'], true); ?></div>
        </div>
        <?php if ($n['status_baca'] === 'Belum Dibaca'): ?>
          <?php echo postButton('notifikasi.php', ['aksi' => 'baca', 'id' => $n['id']], 'Tandai Dibaca', 'btn-outline-secondary'); ?>
        <?php else: ?>
          <span class="badge text-bg-light text-muted">Dibaca</span>
        <?php endif; ?>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
