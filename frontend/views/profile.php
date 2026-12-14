<?php
require __DIR__ . '/../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-person-circle"></i> Profile Saya</h4>
<?php if ((int)$currentUser['wajib_ganti_password'] === 1): ?>
<div class="alert alert-warning"><i class="bi bi-shield-exclamation"></i> Anda masih memakai password bawaan. Demi keamanan data pasien, <strong>ganti password sekarang</strong> sebelum menggunakan menu lain.</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card text-center">
      <div class="card-body py-4">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
             style="width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,#1565c0,#00b8a9);color:#fff;font-size:2.1rem;font-weight:700;">
          <?php echo e(mb_strtoupper(mb_substr($currentUser['nama'], 0, 1))); ?>
        </div>
        <h5 class="mb-1"><?php echo e($currentUser['nama']); ?></h5>
        <div class="text-muted small mb-2">@<?php echo e($currentUser['username']); ?></div>
        <span class="badge text-bg-primary mb-1"><?php echo e(roleLabel($currentUser['role'])); ?></span>
        <span class="badge text-bg-<?php echo $currentUser['status'] === 'aktif' ? 'success' : 'secondary'; ?>"><?php echo ucfirst(e($currentUser['status'])); ?></span>

        <hr>
        <div class="row text-start small">
          <div class="col-6">
            <div class="text-muted">Total Login</div>
            <div class="fw-semibold fs-5"><?php echo $totalLogin; ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted">Login Sebelumnya</div>
            <div class="fw-semibold"><?php echo $loginSebelumnya ? formatTanggal($loginSebelumnya, true) : '-'; ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-info-circle"></i> Informasi Akun</div>
      <div class="card-body">
        <table class="table table-borderless mb-0">
          <tr><th style="width:160px;">Nama</th><td><?php echo e($currentUser['nama']); ?></td></tr>
          <tr><th>Username</th><td><?php echo e($currentUser['username']); ?></td></tr>
          <tr><th>Role</th><td><?php echo e(roleLabel($currentUser['role'])); ?></td></tr>
          <tr><th>Status Akun</th><td><span class="badge text-bg-<?php echo $currentUser['status'] === 'aktif' ? 'success' : 'secondary'; ?>"><?php echo ucfirst(e($currentUser['status'])); ?></span></td></tr>
        </table>
        <p class="text-muted small mb-0 mt-2"><i class="bi bi-info-circle"></i> Untuk mengubah nama atau username, hubungi Administrator.</p>
      </div>
    </div>

    <div class="card">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-shield-lock"></i> Ubah Password</div>
      <div class="card-body">
        <?php echo ringkasanGalat($errors); ?>
        <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
        <form method="POST" style="max-width:420px;" novalidate>
          <?php echo csrfField(); ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold" for="pl">Password Lama<?php echo bintang(); ?></label>
            <input type="password" name="password_lama" id="pl" class="form-control" placeholder="Masukkan password saat ini" autocomplete="current-password" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold" for="pb">Password Baru<?php echo bintang(); ?></label>
            <input type="password" name="password_baru" id="pb" class="form-control" placeholder="Masukkan password baru, minimal 6 karakter" autocomplete="new-password" minlength="6" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold" for="pk">Konfirmasi Password Baru<?php echo bintang(); ?></label>
            <input type="password" name="password_konfirmasi" id="pk" class="form-control" placeholder="Ketik ulang password baru" autocomplete="new-password" minlength="6" required>
          </div>
          <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan Password Baru</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
