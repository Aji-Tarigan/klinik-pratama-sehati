<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-clipboard-plus"></i> Pendaftaran &amp; Antrean</h4>
  <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Pendaftaran Baru</a>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-6 col-md-2">
        <label class="form-label small">Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?php echo e($tanggalFilter); ?>" placeholder="Pilih tanggal" title="Pilih tanggal">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label small">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <?php foreach (STATUS_PELAYANAN as $s): ?>
            <option value="<?php echo e($s); ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small">Dokter</label>
        <select name="dokter_id" class="form-select">
          <option value="">Semua</option>
          <?php foreach ($dokterList as $d): ?>
            <option value="<?php echo e($d['id']); ?>" <?php echo $dokterFilter === (string)$d['id'] ? 'selected' : ''; ?>><?php echo e($d['nama']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label small">Cari</label>
        <input type="text" name="q" class="form-control" placeholder="Cari berdasarkan nama, No RM, atau No antrean" value="<?php echo e($q); ?>">
      </div>
      <div class="col-12 col-md-2 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-outline-primary flex-fill"><i class="bi bi-funnel"></i> Filter</button>
        <a href="?tanggal=" class="btn btn-outline-secondary" title="Semua tanggal">Semua</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr><th>Antrean</th><th>Tanggal</th><th>No RM</th><th>Pasien</th><th>Pelayanan</th><th>Dokter</th><th>Status</th><th class="text-end">Aksi</th></tr>
      </thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pendaftaran sesuai filter</td></tr>
      <?php else: foreach ($list as $r): ?>
        <tr>
          <td class="fw-bold text-primary"><?php echo e($r['no_antrean']); ?></td>
          <td class="text-nowrap"><?php echo formatTanggal($r['tanggal']); ?></td>
          <td><?php echo e($r['no_rm']); ?></td>
          <td><?php echo e($r['nama_pasien']); ?><div class="small text-muted"><?php echo e($r['jenis_penjamin']); ?></div></td>
          <td><?php echo e($r['nama_pelayanan']); ?></td>
          <td><?php echo e($r['nama_dokter'] ?: '-'); ?></td>
          <td><?php echo badgeStatusPelayanan($r['status_pelayanan']); ?></td>
          <td class="text-end text-nowrap">
            <a href="<?php echo BASE_URL; ?>pasien_detail.php?id=<?php echo e($r['pasien_id']); ?>" class="btn btn-sm btn-outline-secondary" title="Detail pasien"><i class="bi bi-person-vcard"></i></a>
            <a href="antrean_cetak.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Cetak nomor antrean"><i class="bi bi-printer"></i></a>
            <?php if ($r['status_pelayanan'] === 'Menunggu Pengkajian'): ?>
              <?php echo postButton('admin/pendaftaran/ubah_status.php', ['id' => $r['id'], 'status' => 'Dibatalkan'], 'Batalkan', 'btn-outline-danger', 'Batalkan pendaftaran ini? Gunakan hanya untuk salah daftar.'); ?>
            <?php elseif ($r['status_pelayanan'] === 'Menunggu Pembayaran'): ?>
              <a href="../pembayaran/index.php?q=<?php echo urlencode($r['no_rm']); ?>" class="btn btn-sm btn-outline-success">Pembayaran</a>
            <?php elseif ($r['status_pelayanan'] === 'Rawat Inap'): ?>
              <a href="../rawat_inap/tambah.php?pendaftaran_id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-danger">Input Kamar</a>
            <?php endif; ?>
          </td>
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
    <div class="text-muted small mt-2"><?php echo $total; ?> pendaftaran.</div>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
