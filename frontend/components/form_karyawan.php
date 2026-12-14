<?php
/** Kolom form karyawan (tambah.php & edit.php). Butuh $data, $errors, $pelayananDipilih (id[]), $daftarPelayanan, $kategoriSaran (disiapkan controller). */
?>
<div class="row g-3">
  <?php echo formField(['name' => 'nama', 'label' => 'Nama Lengkap', 'required' => true, 'value' => $data['nama'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan nama lengkap karyawan', 'maxlength' => 100]); ?>
  <?php echo formField(['name' => 'jabatan', 'label' => 'Jabatan', 'type' => 'select', 'required' => true, 'value' => $data['jabatan'] ?? '', 'errors' => $errors,
      'prompt' => 'Pilih jabatan', 'options' => array_combine(['Dokter', 'Perawat', 'Admin', 'Apoteker', 'Pemilik'], ['Dokter', 'Perawat', 'Admin', 'Apoteker', 'Pemilik']), 'col' => 'col-md-6']); ?>
  <?php echo formField(['name' => 'no_hp', 'label' => 'Nomor HP', 'required' => true, 'value' => $data['no_hp'] ?? '', 'errors' => $errors,
      'placeholder' => 'Masukkan nomor HP aktif, contoh 081234567890', 'maxlength' => 20, 'inputmode' => 'tel', 'attrs' => 'data-phone']); ?>
</div>

<div id="blokDokter" class="border rounded p-3 mt-3" style="display:none;">
  <div class="fw-semibold mb-2"><i class="bi bi-stethoscope"></i> Data Dokter</div>
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label" for="f_kategori_dokter">Kategori Dokter</label>
      <input type="text" name="kategori_dokter" id="f_kategori_dokter" class="form-control<?php echo fc($errors, 'kategori_dokter'); ?>" list="saranKategori"
             value="<?php echo e($data['kategori_dokter'] ?? ''); ?>" placeholder="Masukkan atau pilih kategori dokter (opsional)" maxlength="60">
      <datalist id="saranKategori"><?php foreach ($kategoriSaran as $ks): ?><option value="<?php echo e($ks); ?>"><?php endforeach; ?></datalist>
      <?php echo fe($errors, 'kategori_dokter'); ?>
      <div class="form-text">Contoh: Dokter Umum, Dokter Gigi. Isi sesuai data klinik.</div>
    </div>
    <div class="col-12">
      <label class="form-label">Pelayanan yang Ditangani<?php echo bintang(); ?></label>
      <div class="row g-2<?php echo isset($errors['pelayanan']) ? ' border border-danger rounded p-2' : ''; ?>">
        <?php foreach ($daftarPelayanan as $pl): ?>
          <div class="col-md-6 col-lg-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="pelayanan[]" id="pl_<?php echo (int)$pl['id']; ?>" value="<?php echo (int)$pl['id']; ?>"
                     <?php echo in_array((int)$pl['id'], $pelayananDipilih, true) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="pl_<?php echo (int)$pl['id']; ?>"><?php echo e($pl['nama_pelayanan']); ?></label>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php echo fe($errors, 'pelayanan'); ?>
      <div class="form-text">Dokter hanya muncul pada pendaftaran untuk pelayanan yang dicentang di sini.</div>
    </div>
  </div>
</div>
<script>
(function () {
  var jab = document.getElementById('f_jabatan'), blok = document.getElementById('blokDokter');
  function sync() { blok.style.display = jab.value === 'Dokter' ? '' : 'none'; }
  jab.addEventListener('change', sync); sync();
})();
</script>
