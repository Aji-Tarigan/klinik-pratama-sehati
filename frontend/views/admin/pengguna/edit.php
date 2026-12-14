<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-pencil-square"></i> Edit Pengguna - <?php echo e($u['username']); ?></h4>
<?php echo ringkasanGalat($errors); ?>
<div class="card" style="max-width:560px;">
  <div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); ?>
      <div class="mb-3">
        <label class="form-label" for="f_nama">Nama Lengkap</label>
        <input type="text" id="f_nama" class="form-control" value="<?php echo e($data['nama']); ?>" disabled placeholder="Diubah di Data Karyawan">
      </div>
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" class="form-control" value="<?php echo e($data['username']); ?>" disabled placeholder="Username tidak dapat diubah">
      </div>
      <div class="mb-3">
        <label class="form-label" for="pwd">Password Baru <span class="text-muted small">(kosongkan jika tidak diubah)</span></label>
        <div class="input-group">
          <input type="password" name="password" id="pwd" class="form-control<?php echo fc($errors, 'password'); ?>" placeholder="Masukkan password baru, minimal 6 karakter" autocomplete="new-password" minlength="6">
          <button class="btn btn-outline-secondary toggle-password" type="button" data-target="pwd"><i class="bi bi-eye"></i></button>
        </div>
        <?php echo fe($errors, 'password'); ?>
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <input type="text" class="form-control" value="<?php echo e(roleLabel($data['role'])); ?>" disabled placeholder="Mengikuti jabatan karyawan">
        <div class="form-text">Role mengikuti jabatan karyawan; ubah jabatan di menu Data Karyawan.</div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
