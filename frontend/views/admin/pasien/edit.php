<?php
require __DIR__ . '/../../../layouts/header.php';
?>

<h4 class="page-title mb-3"><i class="bi bi-pencil-square"></i> Edit Pasien - <?php echo e($pasien['no_rm']); ?></h4>

<?php echo ringkasanGalat($errors); ?>

<div class="card">
  <div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. No. RM (<?php echo e($pasien['no_rm']); ?>) diberikan sistem dan tidak dapat diubah.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); ?>
      <?php require __DIR__ . '/../../../components/form_pasien.php'; ?>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
