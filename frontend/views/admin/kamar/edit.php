<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-door-open"></i> Ubah Kamar</h4>
<div class="card" style="max-width:520px;"><div class="card-body">
  <?php echo ringkasanGalat($errors); ?>
  <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
  <form method="POST" novalidate><?php echo csrfField(); ?>
    <div class="row g-3 mb-3">
      <?php echo formField(['name' => 'nomor_kamar', 'label' => 'Nomor Kamar', 'required' => false, 'readonly' => true, 'hint' => 'Nomor kamar tetap dan tidak dapat diubah.', 'value' => $d['nomor_kamar'], 'errors' => $errors, 'maxlength' => 20, 'col' => 'col-md-6']); ?>
      <?php echo formField(['name' => 'kapasitas', 'label' => 'Kapasitas (tempat tidur)', 'required' => true, 'value' => $d['kapasitas'], 'errors' => $errors, 'placeholder' => 'Masukkan jumlah tempat tidur', 'inputmode' => 'numeric', 'maxlength' => 3, 'col' => 'col-md-6']); ?>
      <?php echo formField(['name' => 'harga_per_hari', 'label' => 'Harga per Hari (Rp)', 'required' => true, 'value' => $d['harga_per_hari'], 'errors' => $errors, 'placeholder' => 'Masukkan harga kamar per hari, contoh 250000', 'inputmode' => 'numeric', 'maxlength' => 12, 'col' => 'col-md-6', 'hint' => 'Biaya rawat inap = harga per hari x lama menginap, dihitung otomatis.']); ?>
      <?php echo formField(['name' => 'nama_ruangan', 'label' => 'Nama Ruangan', 'required' => true, 'value' => $d['nama_ruangan'], 'errors' => $errors, 'placeholder' => 'Masukkan nama ruangan, contoh Kamar 1', 'maxlength' => 100, 'col' => 'col-12']); ?>
    </div>
    <div class="d-flex gap-2"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Simpan</button><a href="index.php" class="btn btn-outline-secondary">Batal</a></div>
  </form>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
