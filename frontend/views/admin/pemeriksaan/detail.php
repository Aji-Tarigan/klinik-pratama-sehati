<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="page-title mb-0"><i class="bi bi-eye"></i> Detail Pemeriksaan</h4>
  <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-body">
        <div class="row mb-3">
          <div class="col-md-3"><strong>Pasien</strong><div><?php echo e($rm['nama_pasien']); ?></div></div>
          <div class="col-md-3"><strong>No RM</strong><div><?php echo e($rm['no_rm']); ?></div></div>
          <div class="col-md-3"><strong>Tanggal</strong><div><?php echo formatTanggal($rm['tanggal']); ?></div></div>
          <div class="col-md-3"><strong>Dokter</strong><div><?php echo e($rm['dokter']); ?></div></div>
        </div>
        <div class="row mb-3">
          <div class="col-md-3"><strong>Status</strong><div><?php echo badgeStatusPelayanan($rm['status_pelayanan']); ?></div></div>
        </div>
        <table class="table table-borderless table-sm mb-0">
          <tr><th style="width:160px;">Pelayanan</th><td><?php echo e($rm['nama_pelayanan']); ?></td></tr>
          <tr><th>Keluhan</th><td><?php echo nl2br(e($rm['keluhan'])); ?></td></tr>
          <tr><th>Pemeriksaan</th><td><?php echo nl2br(e($rm['pemeriksaan'] ?: '-')); ?></td></tr>
          <tr><th>Riwayat Alergi</th><td><?php echo nl2br(e($rm['riwayat_alergi'] ?: '-')); ?></td></tr>
          <tr><th>Diagnosis Banding</th><td><?php echo nl2br(e($rm['diagnosis_banding'] ?: '-')); ?></td></tr>
          <tr><th>Rencana Terapi</th><td><?php echo nl2br(e($rm['rencana_terapi'] ?: '-')); ?></td></tr>
          <tr><th>Diagnosa</th><td><?php echo nl2br(e($rm['diagnosa'])); ?></td></tr>
          <tr><th>Tindakan</th><td><?php echo nl2br(e($rm['tindakan'] ?: '-')); ?></td></tr>
          <tr><th>Catatan</th><td><?php echo nl2br(e($rm['catatan'] ?: '-')); ?></td></tr>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-prescription2"></i> Resep</span>

      </div>
      <div class="card-body">
        <?php if ($resep): ?>
          <p class="mb-2">Status resep: <?php echo badgeStatusResep($resep['status']); ?></p>
          <a href="../resep/detail.php?id=<?php echo $resep['id']; ?>" class="btn btn-sm btn-outline-primary">Lihat Detail Resep</a>
        <?php else: ?>
          <p class="text-muted mb-0">Belum ada resep untuk pemeriksaan ini.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history"></i> Riwayat Pemeriksaan Pasien</div>
      <div class="card-body">
        <?php if (empty($riwayat)): ?>
          <p class="text-muted mb-0 small">Tidak ada riwayat pemeriksaan lain.</p>
        <?php else: foreach ($riwayat as $r): ?>
          <div class="mb-2 pb-2 border-bottom">
            <div class="small text-muted"><?php echo formatTanggal($r['tanggal']); ?></div>
            <div><?php echo e($r['diagnosa']); ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
