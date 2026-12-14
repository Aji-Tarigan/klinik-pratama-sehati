<?php
require __DIR__ . '/../../../layouts/header.php';
?>

<h4 class="page-title mb-3"><i class="bi bi-people"></i> Tambah Pasien</h4>

<?php echo ringkasanGalat($errors); ?>

<div class="card">
  <div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. No. RM dibuat otomatis oleh sistem saat data disimpan.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); ?>
      <?php echo formTokenField(); ?>
      <?php require __DIR__ . '/../../../components/form_pasien.php'; ?>
      <div class="mt-4 d-flex gap-2 flex-wrap">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <button type="submit" name="lanjut_daftar" value="1" class="btn btn-success"><i class="bi bi-clipboard-plus"></i> Simpan &amp; Daftarkan Kunjungan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
