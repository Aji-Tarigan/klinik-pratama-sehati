<?php
require __DIR__ . '/../layouts/header.php';
$url = fn($t) => '?id=' . $id . '&tab=' . $t;
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
  <div>
    <h4 class="page-title mb-1"><i class="bi bi-person-vcard"></i> <?php echo e($pasien['nama']); ?></h4>
    <span class="badge text-bg-primary"><?php echo e($pasien['no_rm']); ?></span>
    <span class="text-muted small ms-2"><?php echo umurLabel($pasien['tanggal_lahir']); ?> / <?php echo e($pasien['jenis_kelamin']); ?></span>
  </div>
  <?php if ($role === 'admin'): ?>
    <div class="d-flex gap-2">
      <a href="<?php echo BASE_URL; ?>admin/pendaftaran/tambah.php?pasien_id=<?php echo $id; ?>" class="btn btn-primary btn-sm"><i class="bi bi-clipboard-plus"></i> Daftarkan Kunjungan</a>
      <a href="<?php echo BASE_URL; ?>admin/pasien/edit.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> Ubah</a>
    </div>
  <?php endif; ?>
</div>

<ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto">
  <?php foreach ($tabs as $key => [$label, $icon]): ?>
    <li class="nav-item"><a class="nav-link text-nowrap <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo e($url($key)); ?>"><i class="bi <?php echo $icon; ?>"></i> <?php echo e($label); ?></a></li>
  <?php endforeach; ?>
</ul>

<div class="card"><div class="card-body">
<?php if ($tab === 'data'): ?>
  <div class="row g-3">
    <?php foreach ([
      'NIK' => $pasien['nik'], 'Tanggal Lahir' => formatTanggal($pasien['tanggal_lahir']),
      'Jenis Kelamin' => $pasien['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan', 'No Telepon' => $pasien['no_telepon'],
      'Alamat' => $pasien['alamat'],
    ] as $lbl => $val): ?>
      <div class="col-md-6"><div class="text-muted small"><?php echo e($lbl); ?></div><div><?php echo e($val ?: '-'); ?></div></div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'rme'): ?>
  <form class="row g-2 mb-3" method="GET">
    <input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="tab" value="rme">
    <div class="col-6 col-md-3"><label class="form-label small">Dari tanggal</label><input type="date" name="dari" class="form-control" value="<?php echo e($dari); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
    <div class="col-6 col-md-3"><label class="form-label small">Sampai tanggal</label><input type="date" name="sampai" class="form-control" value="<?php echo e($sampai); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
    <div class="col-12 col-md-3 d-flex align-items-end gap-2"><button class="btn btn-outline-primary flex-fill" type="submit"><i class="bi bi-funnel"></i> Filter</button><a class="btn btn-outline-secondary" href="<?php echo e($url('rme')); ?>">Reset</a></div>
  </form>
  <?php if ($role === 'admin'): ?><div class="alert alert-secondary small py-2"><i class="bi bi-eye"></i> Administrator hanya dapat melihat rekam medis.</div><?php endif; ?>
  <?php echo renderRmeTimeline($data['rme'], 'd'); ?>

<?php elseif ($tab === 'pendaftaran'): ?>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Tanggal</th><th>Antrean</th><th>Pelayanan</th><th>Dokter</th><th>Jenis</th><th>Status</th></tr></thead><tbody>
    <?php if (!$data['pendaftaran']): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada pendaftaran</td></tr><?php endif; ?>
    <?php foreach ($data['pendaftaran'] as $r): ?>
      <tr><td><?php echo formatTanggal($r['tanggal']); ?></td><td class="fw-semibold"><?php echo e($r['no_antrean']); ?></td><td><?php echo e($r['nama_pelayanan']); ?></td>
          <td><?php echo e($r['dokter']); ?></td><td><?php echo e($r['jenis_penjamin']); ?></td><td><?php echo badgeStatusPelayanan($r['status_pelayanan']); ?></td></tr>
    <?php endforeach; ?></tbody></table></div>

<?php elseif ($tab === 'resep'): ?>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Tanggal</th><th>Obat</th><th>Status</th></tr></thead><tbody>
    <?php if (!$data['resep']): ?><tr><td colspan="3" class="text-center text-muted py-4">Belum ada resep</td></tr><?php endif; ?>
    <?php foreach ($data['resep'] as $r): ?>
      <tr><td class="text-nowrap"><?php echo formatTanggal($r['tanggal']); ?></td><td class="small"><?php echo e($r['obat'] ?: '-'); ?></td><td><?php echo badgeStatusResep($r['status']); ?></td></tr>
    <?php endforeach; ?></tbody></table></div>

<?php elseif ($tab === 'rawat_inap'): ?>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Kamar</th><th>Tanggal Masuk</th><th>Tanggal Keluar</th><th>Status</th></tr></thead><tbody>
    <?php if (!$data['rawat_inap']): ?><tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat rawat inap</td></tr><?php endif; ?>
    <?php foreach ($data['rawat_inap'] as $r): ?>
      <tr><td><?php echo e($r['kamar']); ?></td><td><?php echo formatTanggal($r['tanggal_masuk']); ?></td><td><?php echo formatTanggal($r['tanggal_keluar']); ?></td>
          <td><span class="badge text-bg-<?php echo $r['tanggal_keluar'] ? 'secondary' : 'danger'; ?>"><?php echo $r['tanggal_keluar'] ? 'Sudah keluar' : 'Dirawat'; ?></span></td></tr>
    <?php endforeach; ?></tbody></table></div>

<?php elseif ($tab === 'pembayaran'): ?>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Kunjungan</th><th>Total</th><th>Metode</th><th>Status</th><th></th></tr></thead><tbody>
    <?php if (!$data['pembayaran']): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada tagihan</td></tr><?php endif; ?>
    <?php foreach ($data['pembayaran'] as $r): ?>
      <tr><td><?php echo formatTanggal($r['tgl_kunjungan']); ?></td><td>Rp <?php echo number_format((float)$r['total'], 0, ',', '.'); ?></td><td><?php echo e($r['metode_pembayaran'] ?: '-'); ?></td>
          <td><span class="badge text-bg-<?php echo $r['status_pembayaran'] === 'Lunas' ? 'success' : 'warning'; ?>"><?php echo e($r['status_pembayaran']); ?></span></td>
          <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?php echo BASE_URL; ?>admin/pembayaran/detail.php?id=<?php echo (int)$r['id']; ?>">Detail</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
