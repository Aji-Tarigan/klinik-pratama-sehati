<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-hospital"></i> Tambah Pelayanan</h4>
<?php echo ringkasanGalat($errors); ?>
<div class="alert alert-secondary small py-2">Tambahkan pelayanan baru hanya bila benar-benar ada di klinik. Dokter yang menangani diatur di Data Karyawan.</div>
<div class="card">
  <div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); ?>
      <?php echo formTokenField(); ?>
      <div class="row g-3">
        <?php echo formField(['name' => 'nama_terapi', 'label' => 'Nama Pelayanan', 'required' => true, 'value' => $d['nama_terapi'], 'errors' => $errors,
            'placeholder' => 'Masukkan nama pelayanan', 'maxlength' => 100]); ?>
        <?php echo formField(['name' => 'kategori', 'label' => 'Kategori', 'value' => $d['kategori'], 'errors' => $errors,
            'placeholder' => 'Masukkan kategori pelayanan, contoh Rawat Jalan (opsional)', 'maxlength' => 50, 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'tarif', 'label' => 'Tarif Pelayanan (Rp)', 'required' => true, 'value' => $d['tarif'], 'errors' => $errors,
            'placeholder' => 'Masukkan tarif dalam rupiah, contoh 50000', 'inputmode' => 'numeric', 'hint' => 'Menjadi biaya pelayanan pada tagihan otomatis.', 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'keterangan', 'label' => 'Keterangan', 'value' => $d['keterangan'], 'errors' => $errors,
            'placeholder' => 'Masukkan keterangan/lokasi pelayanan (opsional)', 'maxlength' => 255]); ?>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
