<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-pencil-square"></i> Edit Karyawan - <?php echo e($k['kode_karyawan']); ?></h4>
<?php echo ringkasanGalat($errors); ?>
<div class="card">
  <div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. Kode karyawan (<?php echo e($k['kode_karyawan']); ?>) diberikan sistem.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); ?>
      <?php require __DIR__ . '/../../../components/form_karyawan.php'; ?>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
