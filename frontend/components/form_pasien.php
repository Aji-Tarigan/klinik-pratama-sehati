<?php
/** Kolom form pasien (dipakai tambah.php & edit.php). Membutuhkan $data (array) dan $errors (array). */
?>
<div class="row g-3">
  <?php echo formField(['name' => 'nama_pasien', 'label' => 'Nama Lengkap', 'required' => true, 'value' => $data['nama_pasien'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan nama lengkap pasien', 'maxlength' => 100, 'col' => 'col-md-6']); ?>
  <div class="col-md-6">
    <label class="form-label" for="f_nik">NIK<?php echo bintang(); ?></label>
    <input type="text" name="nik" id="f_nik" class="form-control<?php echo fc($errors, 'nik'); ?>" required aria-required="true"
           value="<?php echo e($data['nik'] ?? ''); ?>" placeholder="Masukkan NIK 16 digit" maxlength="16" inputmode="numeric" autocomplete="off" data-digits>
    <?php echo fe($errors, 'nik'); ?>
    <div class="form-text">Tepat 16 digit angka. <span data-count-for="f_nik" data-count-max="16"></span></div>
  </div>
  <?php echo formField(['name' => 'tanggal_lahir', 'label' => 'Tanggal Lahir', 'type' => 'date', 'required' => true, 'value' => $data['tanggal_lahir'] ?? '', 'errors' => $errors,
      'placeholder' => 'Pilih tanggal lahir', 'col' => 'col-md-6', 'attrs' => 'max="' . date('Y-m-d') . '" title="Pilih tanggal lahir"']); ?>
  <?php echo formField(['name' => 'jenis_kelamin', 'label' => 'Jenis Kelamin', 'type' => 'select', 'required' => true, 'value' => $data['jenis_kelamin'] ?? '', 'errors' => $errors,
      'prompt' => 'Pilih jenis kelamin', 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan'], 'col' => 'col-md-6']); ?>
  <?php echo formField(['name' => 'alamat', 'label' => 'Alamat', 'type' => 'textarea', 'required' => true, 'value' => $data['alamat'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan alamat lengkap pasien', 'maxlength' => 500, 'col' => 'col-12']); ?>
  <?php echo formField(['name' => 'no_hp', 'label' => 'Nomor Telepon', 'required' => true, 'value' => $data['no_hp'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan nomor telepon aktif, contoh 081234567890', 'maxlength' => 20, 'inputmode' => 'tel', 'attrs' => 'data-phone', 'col' => 'col-md-6']); ?>
</div>
