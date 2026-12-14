<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-hospital"></i> Pendaftaran Rawat Inap</h4>
<div class="card mb-3" style="max-width:560px;"><div class="card-body">
  <div class="fw-bold fs-5"><?php echo e($pd['nama_pasien']); ?> <span class="text-muted fs-6">(<?php echo e($pd['no_rm']); ?>)</span></div>
  <div class="small">Dokter: <?php echo e($pd['nama_dokter']); ?></div>
  <?php if ($pd['alasan_rawat_inap']): ?><div class="small mt-1"><span class="text-muted">Alasan rekomendasi dokter:</span> <?php echo e($pd['alasan_rawat_inap']); ?></div><?php endif; ?>
</div></div>
<div style="max-width:560px;"><?php echo ringkasanGalat($errors); ?></div>
<div class="card" style="max-width:560px;"><div class="card-body">
  <?php if (empty($kamarTersedia)): ?>
    <div class="alert alert-danger mb-0"><i class="bi bi-exclamation-octagon"></i> <strong>Kamar penuh.</strong> Tidak ada kamar berstatus Tersedia. Tunggu pasien keluar atau atur status kamar di menu Kamar.</div>
  <?php else: ?>
  <form method="POST" novalidate><?php echo csrfField(); ?><input type="hidden" name="pendaftaran_id" value="<?php echo $pendaftaran_id; ?>">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
    <div class="row g-3 mb-3">
      <div class="col-12"><label class="form-label" for="f_kamar_id">Kamar Tersedia<?php echo bintang(); ?></label>
        <select name="kamar_id" id="f_kamar_id" class="form-select<?php echo fc($errors, 'kamar_id'); ?>" required><option value="">Pilih kamar yang tersedia</option>
        <?php foreach ($kamarTersedia as $k): ?><option value="<?php echo e($k['id']); ?>" <?php echo $kamarDipilih === (string)$k['id'] ? 'selected' : ''; ?>><?php echo e($k['nama'] . ' (sisa ' . max(0, (int)$k['kapasitas'] - (int)$k['terisi']) . ' dari ' . (int)$k['kapasitas'] . ' tempat tidur)'); ?></option><?php endforeach; ?></select><?php echo fe($errors, 'kamar_id'); ?></div>
      <?php echo formField(['name' => 'tanggal_masuk', 'label' => 'Tanggal Masuk', 'type' => 'date', 'required' => true, 'value' => $tglTampil, 'errors' => $errors, 'placeholder' => 'Pilih tanggal masuk', 'col' => 'col-12', 'hint' => 'Terisi otomatis hari ini; dapat diubah.', 'attrs' => 'title="Pilih tanggal masuk"']); ?>
      <?php echo formField(['name' => 'kondisi', 'label' => 'Alasan Rawat Inap', 'value' => $kondisiTampil, 'errors' => $errors, 'placeholder' => 'Masukkan alasan rawat inap (opsional)', 'maxlength' => 1000, 'col' => 'col-12']); ?>
    </div>
    <div class="d-flex gap-2"><button type="submit" class="btn btn-primary" onclick="return confirm('Tempatkan pasien di kamar ini?');"><i class="bi bi-check-lg"></i> Simpan</button><a href="index.php" class="btn btn-outline-secondary">Batal</a></div>
  </form>
  <?php endif; ?>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
