<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-person-gear"></i> Tambah Pengguna</h4>
<?php echo ringkasanGalat($errors); ?>
<div class="card" style="max-width:560px;">
  <div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); ?>
      <div class="mb-3">
        <label class="form-label" for="karyawanSelect">Data Karyawan<?php echo bintang(); ?></label>
        <select name="karyawan_id" id="karyawanSelect" class="form-select<?php echo fc($errors, 'karyawan_id'); ?>" required>
          <option value="">Pilih karyawan</option>
          <?php foreach ($karyawanList as $k): ?>
            <option value="<?php echo $k['id']; ?>" <?php echo (string)($_POST['karyawan_id'] ?? '') === (string)$k['id'] ? 'selected' : ''; ?>><?php echo e($k['kode_karyawan'] . ' - ' . $k['nama'] . ' (' . $k['jabatan'] . ')'); ?></option>
          <?php endforeach; ?>
        </select>
        <?php echo fe($errors, 'karyawan_id'); ?>
        <div class="form-text">Hanya karyawan aktif yang belum memiliki akun. Role akun mengikuti jabatan karyawan. Tambahkan karyawan baru (termasuk Admin/Pemilik) di menu Data Karyawan.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="f_username">Username<?php echo bintang(); ?></label>
        <input type="text" name="username" id="f_username" class="form-control<?php echo fc($errors, 'username'); ?>" value="<?php echo e($_POST['username'] ?? ''); ?>" placeholder="Masukkan username untuk login, contoh dokter.andi" maxlength="50" autocomplete="off" required>
        <?php echo fe($errors, 'username'); ?><div class="form-text">3-50 karakter: huruf, angka, titik, atau garis bawah.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="pwd">Password Awal<?php echo bintang(); ?></label>
        <div class="input-group">
          <input type="password" name="password" id="pwd" class="form-control<?php echo fc($errors, 'password'); ?>" placeholder="Masukkan password awal, minimal 6 karakter" autocomplete="new-password" required minlength="6">
          <button class="btn btn-outline-secondary toggle-password" type="button" data-target="pwd"><i class="bi bi-eye"></i></button>
        </div>
        <?php echo fe($errors, 'password'); ?>
      </div>
      <div class="alert alert-secondary small py-2"><i class="bi bi-info-circle"></i> Pengguna baru wajib mengganti password saat login pertama.</div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
