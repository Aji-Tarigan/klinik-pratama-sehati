<?php
/** Kolom form obat (tambah.php & edit.php). Butuh $data, $errors, $modeEdit (bool), dan $o (baris obat) saat edit. */
?>
<div class="row g-3">
  <?php echo formField(['name' => 'nama_obat', 'label' => 'Nama Obat', 'required' => true, 'value' => $data['nama_obat'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan nama obat beserta kekuatan, contoh Paracetamol 500 mg', 'maxlength' => 100, 'col' => 'col-md-6']); ?>
  <?php echo formField(['name' => 'jenis', 'label' => 'Jenis Obat', 'required' => true, 'value' => $data['jenis'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan jenis obat, contoh Antibiotik, Analgesik', 'maxlength' => 50, 'col' => 'col-md-3']); ?>
  <?php echo formField(['name' => 'bentuk', 'label' => 'Bentuk Obat', 'type' => 'select', 'required' => true, 'value' => $data['bentuk'] ?? '', 'errors' => $errors,
      'prompt' => 'Pilih bentuk obat', 'options' => array_combine(BENTUK_OBAT, BENTUK_OBAT), 'col' => 'col-md-3']); ?>
  <?php echo formField(['name' => 'satuan', 'label' => 'Satuan Stok', 'required' => true, 'value' => $data['satuan'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan satuan stok, contoh Strip, Botol', 'maxlength' => 30, 'col' => 'col-md-3', 'hint' => 'Satuan penyimpanan stok dan penulisan resep.']); ?>
  <?php echo formField(['name' => 'harga_satuan', 'label' => 'Harga Satuan (Rp)', 'required' => true, 'value' => $data['harga_satuan'] ?? '0', 'errors' => $errors,
      'placeholder' => 'Masukkan harga per satuan stok, contoh 5000', 'inputmode' => 'numeric', 'maxlength' => 12, 'col' => 'col-md-3', 'hint' => 'Harga jual per satuan stok; dipakai otomatis pada tagihan pasien umum.']); ?>

  <?php if (!$modeEdit): ?>
    <?php echo formField(['name' => 'stok', 'label' => 'Stok Awal', 'required' => true, 'value' => $data['stok'] ?? '0', 'errors' => $errors,
        'placeholder' => 'Masukkan jumlah stok awal', 'inputmode' => 'numeric', 'attrs' => 'data-digits', 'maxlength' => 7, 'col' => 'col-md-3']); ?>
  <?php else: ?>
    <div class="col-md-3">
      <label class="form-label">Stok Saat Ini (otomatis)</label>
      <input type="text" class="form-control fw-bold" value="<?php echo e(labelStok($o)); ?>" disabled placeholder="Diisi otomatis oleh sistem">
      <div class="form-text">Berubah otomatis oleh farmasi.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="f_penyesuaian">Penyesuaian Stok (+/-)</label>
      <div class="input-group">
        <input type="text" name="penyesuaian" id="f_penyesuaian" class="form-control<?php echo fc($errors, 'penyesuaian'); ?>" placeholder="Masukkan penyesuaian, contoh 50 atau -5" value="<?php echo e($data['penyesuaian'] ?? ''); ?>" inputmode="numeric">
        <span class="input-group-text"><?php echo e($o['satuan'] ?: 'satuan'); ?></span>
      </div>
      <?php echo fe($errors, 'penyesuaian'); ?>
    </div>
    <?php echo formField(['name' => 'alasan_penyesuaian', 'label' => 'Alasan Penyesuaian', 'value' => $data['alasan_penyesuaian'] ?? '', 'errors' => $errors,
        'placeholder' => 'Masukkan alasan, contoh barang masuk / stok opname / rusak', 'maxlength' => 200, 'col' => 'col-md-6', 'hint' => 'Wajib diisi bila ada penyesuaian stok.']); ?>
  <?php endif; ?>

  <?php echo formField(['name' => 'stok_minimum', 'label' => 'Stok Minimum', 'required' => true, 'value' => $data['stok_minimum'] ?? '10', 'errors' => $errors,
      'placeholder' => 'Masukkan batas stok minimum', 'inputmode' => 'numeric', 'attrs' => 'data-digits', 'maxlength' => 7, 'col' => 'col-md-3']); ?>
  <?php echo formField(['name' => 'tanggal_kedaluwarsa', 'label' => 'Tanggal Kedaluwarsa', 'type' => 'date', 'required' => true, 'value' => $data['tanggal_kedaluwarsa'] ?? '', 'errors' => $errors,
      'placeholder' => 'Pilih tanggal kedaluwarsa', 'col' => 'col-md-3', 'attrs' => 'title="Pilih tanggal kedaluwarsa"']); ?>
  <?php echo formField(['name' => 'keterangan', 'label' => 'Keterangan', 'value' => $data['keterangan'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan keterangan tambahan (opsional)', 'maxlength' => 255, 'col' => 'col-12']); ?>
</div>
