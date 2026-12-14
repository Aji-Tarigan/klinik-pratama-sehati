<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-prescription2"></i> Resep #<?php echo (int)$r['id']; ?> <?php echo badgeStatusResep($r['status']); ?></h4>
  <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>
<div class="row g-3">
  <div class="col-lg-4"><div class="card h-100"><div class="card-body">
    <div class="display-6 fw-bold text-primary lh-1"><?php echo e($r['no_antrean']); ?></div>
    <div class="fs-5 fw-bold mt-2"><?php echo e($r['nama_pasien']); ?></div>
    <div class="text-muted">No RM <strong><?php echo e($r['no_rm']); ?></strong> &middot; <?php echo umurLabel($r['tanggal_lahir']); ?> / <?php echo e($r['jenis_kelamin']); ?></div>
    <hr>
    <div class="small">Dokter: <?php echo e($r['nama_dokter'] ?? '-'); ?></div>
    <div class="small">Tanggal resep: <?php echo formatTanggal($r['tanggal']); ?></div>
    <?php if ($r['alasan_batal']): ?><div class="small text-danger">Alasan batal: <?php echo e($r['alasan_batal']); ?></div><?php endif; ?>
  </div></div></div>
  <div class="col-lg-8"><div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table align-middle">
      <thead><tr><th>Obat (dosis)</th><th class="text-end">Jumlah &amp; Satuan</th><th>Aturan Pakai</th><th>Dosis</th><th>Durasi</th><?php if ($r['status'] === 'Menunggu'): ?><th>Stok</th><?php endif; ?></tr></thead><tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?php echo e($it['nama_obat']); ?></td>
          <td class="text-end fw-semibold"><?php echo e(labelJumlah($it['jumlah'], $it['satuan_tampil'])); ?></td>
          <td><?php echo e($it['aturan_pakai'] ?: '-'); ?></td>
          <td><?php echo e($it['dosis'] ?: '-'); ?></td><td><?php echo e($it['durasi'] ?: '-'); ?></td>
          <?php if ($r['status'] === 'Menunggu'): ?><td><?php echo $it['masalah'] ? '<span class="badge text-bg-danger">' . e($it['masalah']) . '</span> <small class="text-muted">(' . e($it['stok_tampil']) . ')</small>' : '<span class="badge text-bg-success">Cukup</span> <small class="text-muted">(' . e($it['stok_tampil']) . ')</small>'; ?></td><?php endif; ?>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>

    <div class="d-flex gap-2 flex-wrap">
      <?php if ($r['status'] === 'Menunggu'): ?>
        <form method="POST" action="aksi.php" onsubmit="return confirm('Proses resep ini? Stok obat akan langsung dikurangi.');" class="d-inline">
          <?php echo csrfField(); ?><input type="hidden" name="resep_id" value="<?php echo $id; ?>"><input type="hidden" name="aksi" value="proses">
          <button class="btn btn-primary" type="submit" <?php echo $bisaProses ? '' : 'disabled'; ?>><i class="bi bi-capsule"></i> Proses &amp; Siapkan Obat</button>
        </form>
        <?php if (!$bisaProses): ?><span class="text-danger small align-self-center">Ada obat yang stoknya kurang / tidak dapat dipakai. Batalkan resep atau hubungi dokter.</span><?php endif; ?>
      <?php elseif ($r['status'] === 'Diproses'): ?>
        <form method="POST" action="aksi.php" onsubmit="return confirm('Tandai obat sudah diserahkan kepada pasien?');" class="d-inline">
          <?php echo csrfField(); ?><input type="hidden" name="resep_id" value="<?php echo $id; ?>"><input type="hidden" name="aksi" value="serahkan">
          <button class="btn btn-success" type="submit"><i class="bi bi-bag-check"></i> Serahkan Obat</button>
        </form>
      <?php endif; ?>
      <?php if (in_array($r['status'], ['Menunggu', 'Diproses'], true)): ?>
        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#formBatal"><i class="bi bi-x-circle"></i> Batalkan Resep</button>
      <?php endif; ?>
    </div>
    <?php if (in_array($r['status'], ['Menunggu', 'Diproses'], true)): ?>
    <div class="collapse mt-3" id="formBatal">
      <form method="POST" action="aksi.php" class="border rounded p-3 bg-light" onsubmit="return confirm('Batalkan resep ini?<?php echo $r['status'] === 'Diproses' ? ' Stok obat akan dikembalikan.' : ''; ?>');">
        <?php echo csrfField(); ?><input type="hidden" name="resep_id" value="<?php echo $id; ?>"><input type="hidden" name="aksi" value="batal">
        <label class="form-label">Alasan pembatalan <span class="text-danger">*</span></label>
        <input type="text" name="alasan" class="form-control mb-2" maxlength="255" required placeholder="Masukkan alasan pembatalan resep">
        <?php if ($r['status'] === 'Diproses'): ?><div class="form-text mb-2">Stok yang sudah dikurangi akan dikembalikan otomatis.</div><?php endif; ?>
        <button class="btn btn-danger" type="submit">Ya, Batalkan</button>
      </form>
    </div>
    <?php endif; ?>
  </div></div></div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
