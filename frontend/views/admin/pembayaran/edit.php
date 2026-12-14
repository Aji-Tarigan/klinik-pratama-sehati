<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-cash-stack"></i> Pembayaran <?php echo e($pb['no_transaksi']); ?></h4>
  <a href="detail.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary btn-sm">Lihat invoice</a>
</div>
<p class="text-muted">Pasien: <strong><?php echo e($pb['nama_pasien']); ?></strong> (<?php echo e($pb['no_rm']); ?>) &middot; <?php echo e($pb['no_antrean']); ?> &middot; <?php echo e($pb['nama_pelayanan']); ?><?php if ($namaDokter): ?> &middot; <?php echo e($namaDokter); ?><?php endif; ?>
  <?php if ($bpjs): ?>&middot; <span class="badge text-bg-info">BPJS</span><?php endif; ?>
  &middot; <span class="badge text-bg-<?php echo $lunas ? 'success' : 'warning'; ?>"><?php echo e($pb['status_pembayaran']); ?></span></p>
<?php echo ringkasanGalat($errors); ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card"><div class="card-header fw-semibold">Rincian Tagihan</div><div class="card-body">
      <table class="table table-sm mb-3">
        <tr><td>Biaya pelayanan</td><td class="text-end"><?php echo formatRupiah($pb['biaya_pemeriksaan']); ?></td></tr>
        <tr><td>Biaya tindakan <small class="text-muted">(otomatis dari tindakan dokter)</small>
          <?php foreach (tindakanTerkonfirmasi($pb['pendaftaran_id']) as $tk): ?><div class="small text-muted">- <?php echo e($tk['nama_snapshot']); ?> (<?php echo formatRupiah($tk['tarif_snapshot']); ?>)</div><?php endforeach; ?></td>
          <td class="text-end"><?php echo formatRupiah($pb['biaya_tindakan']); ?></td></tr>
        <tr><td>Biaya obat <small class="text-muted">(jumlah resep x harga di data obat)</small></td><td class="text-end"><?php echo formatRupiah($pb['biaya_obat']); ?></td></tr>
        <tr><td>Biaya rawat inap <small class="text-muted">(harga kamar per hari x lama menginap, otomatis)</small></td><td class="text-end"><?php echo formatRupiah($pb['biaya_rawat_inap']); ?></td></tr>
        <tr><td>Biaya lainnya</td><td class="text-end"><?php echo formatRupiah($pb['biaya_lainnya']); ?></td></tr>
        <tr class="table-light fw-bold fs-5"><td>Total</td><td class="text-end"><?php echo formatRupiah($totalSekarang); ?></td></tr>
      </table>
      <?php if ($bpjs): ?>
        <div class="alert alert-info py-2 small"><i class="bi bi-shield-check"></i> Penjamin <strong>BPJS</strong>: seluruh biaya (pelayanan, tindakan, obat, kamar, dan biaya lainnya) ditanggung, total tagihan <strong>Rp0</strong>.</div>
      <?php endif; ?>
      <?php if ($rincian): ?>
      <div class="fw-semibold small mb-1">Rincian per komponen</div>
      <table class="table table-sm table-bordered small mb-3">
        <thead class="table-light"><tr><th>Deskripsi</th><th class="text-center">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody><?php foreach ($rincian as $rc): ?>
          <tr><td><?php echo e($rc['nama']); ?></td><td class="text-center"><?php echo e($rc['qty']); ?></td><td class="text-end"><?php echo formatRupiah($rc['harga']); ?></td><td class="text-end"><?php echo formatRupiah($rc['subtotal']); ?></td></tr>
        <?php endforeach; ?></tbody>
      </table>
      <?php endif; ?>
      <?php if (!$lunas && !$bpjs): ?>
      <form method="POST" class="border rounded p-3 bg-light" novalidate><?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="aksi" value="rincian">
        <div class="fw-semibold small mb-2">Biaya yang diinput manual</div>
        <div class="row g-2">
          <div class="col-12"><label class="form-label small" for="f_biaya_lainnya">Biaya lainnya (Rp)<?php echo bintang(); ?></label><input type="text" inputmode="numeric" name="biaya_lainnya" id="f_biaya_lainnya" class="form-control<?php echo fc($errors, 'biaya_lainnya'); ?>" placeholder="Masukkan biaya lainnya dalam rupiah, isi 0 bila tidak ada" value="<?php echo e($isi['biaya_lainnya']); ?>"><?php echo fe($errors, 'biaya_lainnya'); ?></div>
        </div>
        <button class="btn btn-outline-primary btn-sm mt-2" type="submit">Simpan Rincian</button>
        <div class="form-text">Pelayanan, tindakan, obat, dan kamar dihitung otomatis dari data master (harga obat di Data Obat, harga kamar di Data Kamar). Hanya biaya lainnya yang diinput manual.</div>
      </form>
      <?php endif; ?>
    </div></div>
  </div>

  <div class="col-lg-6">
    <div class="card"><div class="card-header fw-semibold"><?php echo $lunas ? 'Pembayaran Diterima' : 'Terima Pembayaran'; ?></div><div class="card-body">
    <?php if ($lunas): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle"></i> Tagihan ini sudah <strong>Lunas</strong> dan terkunci (tidak dapat diubah).</div>
      <table class="table table-sm mb-0">
        <tr><td>Metode</td><td class="text-end"><?php echo e($pb['metode_pembayaran']); ?></td></tr>
        <tr><td>Jumlah dibayar</td><td class="text-end"><?php echo formatRupiah($pb['jumlah_dibayar']); ?></td></tr>
        <tr><td>Kembalian</td><td class="text-end"><?php echo formatRupiah($pb['kembalian']); ?></td></tr>
        <?php if (!empty($pb['catatan'])): ?><tr><td>Catatan</td><td class="text-end"><?php echo e($pb['catatan']); ?></td></tr><?php endif; ?>
        <tr><td>Waktu pembayaran</td><td class="text-end"><?php echo formatTanggal($pb['waktu_bayar'], true); ?></td></tr>
        <tr><td>Diterima oleh</td><td class="text-end"><?php echo e($pb['nama_penerima'] ?? '-'); ?></td></tr>
      </table>
      <a class="btn btn-outline-primary btn-sm mt-3" target="_blank" href="struk.php?id=<?php echo $id; ?>">Cetak Struk</a>
    <?php elseif (!in_array($pb['status_pelayanan'], ['Menunggu Pembayaran', 'Selesai'], true)): ?>
      <div class="alert alert-warning mb-0"><i class="bi bi-hourglass-split"></i> Pembayaran belum dapat dikonfirmasi: pasien masih berstatus <strong><?php echo e($pb['status_pelayanan']); ?></strong>. Tunggu obat diserahkan / pelayanan selesai.</div>
    <?php else: ?>
      <form method="POST" id="formTerima" novalidate onsubmit="return confirm('Konfirmasi pembayaran diterima? Tagihan akan berstatus LUNAS dan tidak dapat diubah.');">
        <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="aksi" value="terima">
        <?php echo formTokenField(); ?>
        <div class="mb-3"><label class="form-label">Total tagihan (otomatis)</label><input type="text" class="form-control fw-bold" value="<?php echo formatRupiah($totalSekarang); ?>" disabled placeholder="Dihitung otomatis oleh sistem"></div>
        <?php if ($bpjs): ?>
        <div class="alert alert-info py-2 small"><i class="bi bi-shield-check"></i> Pasien BPJS: tidak ada uang yang dibayarkan. Konfirmasi mencatat pembayaran Rp0 dengan metode BPJS.</div>
        <?php else: ?>
        <div class="mb-3"><label class="form-label" for="metode">Metode pembayaran<?php echo bintang(); ?></label>
          <select name="metode_pembayaran" class="form-select<?php echo fc($errors, 'metode_pembayaran'); ?>" id="metode"><option value="" disabled <?php echo $isi['metode_pembayaran'] === '' ? 'selected' : ''; ?>>Pilih metode pembayaran</option><?php foreach (METODE_BAYAR as $m): ?><option <?php echo ($isi['metode_pembayaran'] === '' ? $m === METODE_BAYAR[0] : $isi['metode_pembayaran'] === $m) ? 'selected' : ''; ?>><?php echo $m; ?></option><?php endforeach; ?></select><?php echo fe($errors, 'metode_pembayaran'); ?></div>
        <div class="mb-3"><label class="form-label" for="dibayar">Jumlah dibayar (Rp)<?php echo bintang(); ?></label>
          <input type="text" inputmode="numeric" name="jumlah_dibayar" id="dibayar" class="form-control<?php echo fc($errors, 'jumlah_dibayar'); ?>" placeholder="Masukkan jumlah uang yang dibayarkan, contoh 100000" value="<?php echo e($isi['jumlah_dibayar'] ?? (string)(int)$totalSekarang); ?>" required>
          <?php echo fe($errors, 'jumlah_dibayar'); ?>
          <div class="form-text" id="infoKembalian"></div><div class="form-text">Terisi otomatis sebesar total tagihan; ubah bila pelanggan membayar lebih.</div></div>
        <?php endif; ?>
        <div class="mb-3"><label class="form-label" for="f_catatan">Catatan</label>
          <textarea name="catatan" id="f_catatan" rows="2" maxlength="255" class="form-control<?php echo fc($errors, 'catatan'); ?>" placeholder="Masukkan catatan pembayaran (opsional)"><?php echo e($isi['catatan']); ?></textarea>
          <?php echo fe($errors, 'catatan'); ?></div>
        <button class="btn btn-success" type="submit"><i class="bi bi-check2-circle"></i> Konfirmasi Pembayaran</button>
      </form>
      <?php if (!$bpjs): ?>
      <script>
      (function () {
        var total = <?php echo json_encode((float)$totalSekarang); ?>, inp = document.getElementById('dibayar'), info = document.getElementById('infoKembalian'), met = document.getElementById('metode');
        function hitung() {
          var v = parseFloat(String(inp.value).replace(/\./g, '').replace(',', '.')) || 0, sel = v - total;
          info.textContent = sel >= 0 ? 'Kembalian: Rp ' + sel.toLocaleString('id-ID') : 'Kurang: Rp ' + Math.abs(sel).toLocaleString('id-ID');
          info.className = 'form-text ' + (sel >= 0 ? 'text-success' : 'text-danger');
        }
        inp.addEventListener('input', hitung); met.addEventListener('change', function () { if (met.value !== 'Tunai') inp.value = String(Math.round(total)); hitung(); }); hitung();
      })();
      </script>
      <?php endif; ?>
    <?php endif; ?>
    </div></div>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
