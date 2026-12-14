<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="page-title mb-0"><i class="bi bi-list-nested"></i> Kelola Layanan Tambahan</h4>
  <a href="index.php" class="btn btn-outline-secondary">Kembali</a>
</div>
<?php echo ringkasanGalat($errors); ?>
<div class="card mb-3"><div class="card-body">
  <p class="text-muted small">Tarif layanan tambahan adalah <strong>biaya tindakan tambahan</strong> di luar tarif pelayanan. Biaya tindakan pada tagihan dihitung dari tindakan yang dikonfirmasi dokter.</p>
  <form method="POST" novalidate class="row g-3"><?php echo csrfField(); ?><input type="hidden" name="aksi" value="tambah">
    <?php echo formField(['name' => 'nama', 'label' => 'Nama Layanan Tambahan', 'required' => true, 'value' => $d['nama'], 'errors' => $errors, 'placeholder' => 'Masukkan nama layanan tambahan, contoh Cabut Gigi', 'maxlength' => 100, 'col' => 'col-md-4']);
      echo formField(['name' => 'tarif', 'label' => 'Tarif Tindakan (Rp)', 'required' => true, 'value' => $d['tarif'], 'errors' => $errors, 'placeholder' => 'Masukkan tarif tindakan, contoh 150000', 'inputmode' => 'numeric', 'col' => 'col-md-3']);
      echo formField(['name' => 'keterangan', 'label' => 'Keterangan', 'value' => $d['keterangan'], 'errors' => $errors, 'placeholder' => 'Masukkan keterangan (opsional)', 'maxlength' => 255, 'col' => 'col-md-4']); ?>
    <div class="col-md-1 align-self-end"><button class="btn btn-primary w-100" type="submit">Tambah</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body table-responsive">
  <table class="table align-middle">
    <thead><tr><th>Layanan Tambahan</th><th style="width:200px;">Tarif Tindakan (Rp)</th><th>Keterangan</th><th></th></tr></thead>
    <tbody>
    <?php if (!$subList): ?><tr><td colspan="4" class="text-center text-muted py-4">Belum ada layanan tambahan</td></tr>
    <?php else: foreach ($subList as $sb): ?>
      <tr>
        <td><?php echo e($sb['nama']); ?></td>
        <td><input type="text" name="tarif" form="fs<?php echo (int)$sb['id']; ?>" class="form-control form-control-sm<?php echo fc($errors, 'tarif_' . $sb['id']); ?>" inputmode="numeric" placeholder="Masukkan tarif tindakan" value="<?php echo e(isset($_POST['id']) && (int)$_POST['id'] === (int)$sb['id'] ? ($_POST['tarif'] ?? '') : (string)(int)$sb['tarif']); ?>"><?php echo fe($errors, 'tarif_' . $sb['id']); ?></td>
        <td><input type="text" name="keterangan" form="fs<?php echo (int)$sb['id']; ?>" class="form-control form-control-sm" maxlength="255" placeholder="Masukkan keterangan" value="<?php echo e($sb['keterangan'] ?? ''); ?>"></td>
        <td class="text-end">
          <form method="POST" id="fs<?php echo (int)$sb['id']; ?>" novalidate class="d-inline"><?php echo csrfField(); ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?php echo (int)$sb['id']; ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit">Simpan</button></form>
          <form method="POST" novalidate class="d-inline" onsubmit="return confirm('Hapus layanan tambahan ini? Hanya bisa jika belum pernah dipakai.');"><?php echo csrfField(); ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?php echo (int)$sb['id']; ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus"><i class="bi bi-trash"></i></button></form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div></div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
