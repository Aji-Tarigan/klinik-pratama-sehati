<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-prescription2"></i> Resep Pengganti</h4>
<p class="text-muted">Pasien: <strong><?php echo e($pd['nama_pasien']); ?></strong> (<?php echo e($pd['no_rm']); ?>) &middot; <?php echo e($pd['no_antrean']); ?></p>
<?php echo ringkasanGalat($errors); ?>
<div class="card" style="max-width:860px;"><div class="card-body">
  <form method="POST" novalidate><?php echo csrfField(); ?><?php echo formTokenField(); ?><input type="hidden" name="pendaftaran_id" value="<?php echo $id; ?>">
    <div id="rows">
      <div class="resep-row border rounded p-2 mb-2">
        <div class="row g-2">
          <div class="col-lg-5"><label class="form-label small mb-1">Nama Obat</label>
            <select name="obat_id[]" class="form-select obat-select"><option value="">Cari dan pilih obat</option>
              <?php foreach ($obatList as $o): ?><option value="<?php echo $o['id']; ?>" data-satuan="<?php echo e(satuanResep($o)); ?>" data-info="" data-tersedia="<?php echo (int)$o['stok']; ?>" data-stoklabel="<?php echo e(labelStok($o)); ?>"><?php echo e($o['nama_obat'] . ' (stok ' . labelStok($o) . ')'); ?></option><?php endforeach; ?>
            </select></div>
          <div class="col-5 col-lg-3"><label class="form-label small mb-1">Jumlah &amp; Satuan</label>
            <div class="input-group"><input type="number" name="jumlah[]" class="form-control jumlah-input" min="1" max="999" placeholder="Masukkan jumlah obat"><span class="input-group-text satuan-addon">Satuan</span></div></div>
          <div class="col-7 col-lg-4"><label class="form-label small mb-1">Aturan Pakai</label>
            <input type="text" name="aturan_pakai[]" class="form-control" maxlength="100" placeholder="Masukkan aturan penggunaan obat, mis. 3x1 sesudah makan"></div>
        </div>
        <div class="row g-2 mt-0">
          <div class="col-6 col-lg-5"><label class="form-label small mb-1">Dosis</label>
            <input type="text" name="dosis[]" class="form-control" maxlength="60" placeholder="Masukkan dosis, mis. 500 mg" value="" ></div>
          <div class="col-6 col-lg-3"><label class="form-label small mb-1">Durasi</label>
            <input type="text" name="durasi[]" class="form-control" maxlength="40" placeholder="Masukkan durasi, mis. 5 hari" value="" ></div>
        </div>
        <div class="small text-muted mt-1 info-obat"></div>
        <div class="small text-danger peringatan-stok" style="display:none;"></div>
      </div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="tambah"><i class="bi bi-plus-lg"></i> Tambah Obat</button>
    <div class="d-flex gap-2"><button class="btn btn-primary" type="submit" onclick="return confirm('Kirim resep pengganti ke farmasi?');">Kirim ke Farmasi</button><a class="btn btn-outline-secondary" href="<?php echo BASE_URL . $kembali; ?>">Batal</a></div>
  </form>
</div></div>
<script>
(function () {
  var rows = document.getElementById('rows');
  function perbarui(row) {
    var sel = row.querySelector('.obat-select'), opt = sel.options[sel.selectedIndex], add = row.querySelector('.satuan-addon'),
        info = row.querySelector('.info-obat'), per = row.querySelector('.peringatan-stok'), jml = parseInt(row.querySelector('.jumlah-input').value, 10) || 0;
    if (!sel.value) { add.textContent = 'Satuan'; info.textContent = ''; per.style.display = 'none'; return; }
    add.textContent = opt.getAttribute('data-satuan') || '?';
    info.textContent = 'Tersedia ' + opt.getAttribute('data-stoklabel');
    var t = parseInt(opt.getAttribute('data-tersedia'), 10);
    if (!isNaN(t) && jml > t) { per.textContent = 'Jumlah melebihi stok tersedia (' + t + ' ' + opt.getAttribute('data-satuan') + ').'; per.style.display = ''; } else per.style.display = 'none';
  }
  document.getElementById('tambah').addEventListener('click', function () {
    var r = rows.querySelector('.resep-row').cloneNode(true); r.querySelector('select').selectedIndex = 0;
    r.querySelectorAll('input').forEach(function (i) { i.value = ''; }); rows.appendChild(r); perbarui(r);
  });
  rows.addEventListener('change', function (e) { perbarui(e.target.closest('.resep-row')); });
  rows.addEventListener('input', function (e) { perbarui(e.target.closest('.resep-row')); });
})();
</script>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
