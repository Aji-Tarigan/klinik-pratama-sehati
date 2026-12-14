<?php
require __DIR__ . '/../../../layouts/header.php';
$ro = $bolehEdit ? '' : 'readonly disabled';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-stethoscope"></i> Pemeriksaan Dokter</h4>
  <a href="../antrean/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali ke antrean</a>
</div>
<?php echo ringkasanGalat($errors); ?>
<?php if (!$bolehEdit): ?>
  <div class="alert alert-secondary"><i class="bi bi-lock"></i> Rekam medis ini hanya dapat dilihat (status pasien: <strong><?php echo e($pd['status_pelayanan']); ?></strong>).</div>
  <?php if ($bolehPengganti): ?><div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2"><span>Resep sebelumnya dibatalkan<?php echo !empty($resepAda['alasan_batal']) ? ' (' . e($resepAda['alasan_batal']) . ')' : ''; ?>.</span><a class="btn btn-sm btn-primary" href="resep_pengganti.php?pendaftaran_id=<?php echo $id; ?>"><i class="bi bi-prescription2"></i> Buat Resep Pengganti</a></div><?php endif; ?>
<?php endif; ?>

<div class="row g-3">
  <div class="col-xl-5">
    <div class="card mb-3">
      <div class="card-header fw-semibold">Data Pasien</div>
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div>
            <div class="fs-5 fw-bold"><?php echo e($pd['nama_pasien']); ?></div>
            <div class="text-muted">No RM <strong><?php echo e($pd['no_rm']); ?></strong> &middot; <?php echo umurLabel($pd['tanggal_lahir']); ?> / <?php echo e($pd['jenis_kelamin']); ?></div>
          </div>
          <div class="display-6 fw-bold text-primary lh-1"><?php echo e($pd['no_antrean']); ?></div>
        </div>
        <div class="small mt-2"><?php echo e($pd['nama_pelayanan']); ?> &middot; Penjamin: <?php echo e($pd['jenis_penjamin']); ?></div>
        <a href="<?php echo BASE_URL; ?>pasien_detail.php?id=<?php echo e($pd['pasien_id']); ?>&tab=rme" class="btn btn-sm btn-outline-primary mt-2" target="_blank"><i class="bi bi-folder2-open"></i> Buka RME lengkap</a>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header fw-semibold">Hasil Pengkajian</div>
      <div class="card-body">
        <?php if (!$pg): ?>
          <div class="text-muted small">Belum ada data pengkajian.</div>
        <?php else: ?>
          <div class="row g-2 text-center mb-2">
            <?php foreach ([
              ['TD', $pg['tekanan_darah'], 'mmHg'], ['Suhu', $pg['suhu'], '°C'], ['Nadi', $pg['nadi'], '/mnt'],
              ['RR', $pg['frekuensi_napas'], '/mnt'], ['SpO₂', $pg['spo2'], '%'],
              ['GCS', ($pg['gcs_e'] !== null && $pg['gcs_v'] !== null && $pg['gcs_m'] !== null) ? 'E' . $pg['gcs_e'] . 'V' . $pg['gcs_v'] . 'M' . $pg['gcs_m'] : null, ''],
              ['Nyeri', $pg['skala_nyeri'], '/10'],
              ['Anamnesis', $pg['jenis_anamnesis'] ? substr($pg['jenis_anamnesis'], 0, 4) . '.' : null, ''],
            ] as [$lbl, $val, $sat]): ?>
              <div class="col-3"><div class="border rounded py-1"><div class="text-muted" style="font-size:.7rem;"><?php echo $lbl; ?></div><div class="fw-semibold small"><?php echo $val !== null && $val !== '' ? e($val) . ' <span class="text-muted fw-normal">' . $sat . '</span>' : '-'; ?></div></div></div>
            <?php endforeach; ?>
          </div>
          <div class="small"><span class="text-muted">Keluhan utama:</span> <?php echo e($pg['keluhan_utama']); ?></div>
          <?php foreach (['anamnesis' => 'Anamnesis', 'telaah' => 'Telaah', 'obat_yang_sedang_dikonsumsi' => 'Obat dikonsumsi', 'pemeriksaan_fisik' => 'Pemeriksaan fisik', 'pemeriksaan_penunjang' => 'Pemeriksaan penunjang', 'catatan' => 'Catatan perawat'] as $kk => $ll): ?>
            <?php if (!empty($pg[$kk])): ?><div class="small"><span class="text-muted"><?php echo $ll; ?>:</span> <?php echo e($pg[$kk]); ?></div><?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header fw-semibold">Riwayat RME Terakhir</div>
      <div class="card-body"><?php echo renderRmeTimeline($riwayat, 'f'); ?></div>
    </div>
  </div>

  <div class="col-xl-7">
    <div class="card">
      <div class="card-header fw-semibold">Form Pemeriksaan</div>
      <div class="card-body">
        <form method="POST" novalidate>
          <?php echo csrfField(); ?>
          <?php if ($bolehEdit) echo formTokenField(); ?>
          <input type="hidden" name="pendaftaran_id" value="<?php echo $id; ?>">
          <div class="mb-3"><label class="form-label">Riwayat Alergi</label>
            <textarea name="riwayat_alergi" class="form-control" rows="2" <?php echo $ro; ?> placeholder="Masukkan riwayat alergi pasien (obat, makanan, dll.)"><?php echo e($f['riwayat_alergi']); ?></textarea></div>
          <div class="mb-3"><label class="form-label">Keluhan Utama <span class="text-danger">*</span></label>
            <textarea name="keluhan_utama" class="form-control<?php echo fc($errors, 'keluhan_utama'); ?>" rows="2" placeholder="Masukkan keluhan pasien" <?php echo $ro; ?>><?php echo e($f['keluhan_utama']); ?></textarea><?php echo fe($errors, 'keluhan_utama'); ?><div class="form-text">Terisi otomatis dari pengkajian perawat; dokter dapat mengubahnya.</div></div>
          <div class="mb-3"><label class="form-label">Diagnosis Banding</label>
            <textarea name="diagnosis_banding" class="form-control" rows="2" placeholder="Masukkan diagnosis banding (opsional)" <?php echo $ro; ?>><?php echo e($f['diagnosis_banding']); ?></textarea></div>
          <div class="mb-3"><label class="form-label">Diagnosis <span class="text-danger">*</span></label>
            <textarea name="diagnosis" class="form-control<?php echo fc($errors, 'diagnosis'); ?>" rows="2" placeholder="Masukkan diagnosis pasien" <?php echo $ro; ?>><?php echo e($f['diagnosis']); ?></textarea><?php echo fe($errors, 'diagnosis'); ?></div>
          <div class="mb-3">
            <label class="form-label">Tindakan Tambahan yang Dilakukan</label>
            <?php if (!$subOpsi): ?>
              <div class="form-text mt-0">Belum ada layanan tambahan pada master data, sehingga tidak ada biaya tindakan otomatis.</div>
            <?php else: ?>
              <div class="row g-2<?php echo isset($errors['sublayanan_tindakan']) ? ' border border-danger rounded p-2' : ''; ?>">
                <?php foreach ($subOpsi as $sb): ?>
                  <div class="col-md-4"><div class="form-check">
                    <input class="form-check-input" type="checkbox" name="sublayanan_tindakan[]" id="tind_<?php echo (int)$sb['id']; ?>" value="<?php echo (int)$sb['id']; ?>"
                           <?php echo in_array((int)$sb['id'], $tindakanDipilih, true) ? 'checked' : ''; ?> <?php echo $ro; ?>>
                    <label class="form-check-label" for="tind_<?php echo (int)$sb['id']; ?>"><?php echo e($sb['nama']); ?></label>
                  </div></div>
                <?php endforeach; ?>
              </div>
              <?php echo fe($errors, 'sublayanan_tindakan'); ?>
              <div class="form-text">Centang hanya tindakan yang benar-benar dilakukan. Biaya tindakan pada tagihan dihitung otomatis dari pilihan ini.</div>
            <?php endif; ?>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6"><label class="form-label">Catatan Tindakan</label>
              <textarea name="tindakan" class="form-control" rows="2" placeholder="Masukkan tindakan yang dilakukan (opsional)" <?php echo $ro; ?>><?php echo e($f['tindakan']); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Rencana Terapi</label>
              <textarea name="rencana_terapi" class="form-control" rows="2" placeholder="Masukkan rencana terapi / instruksi untuk pasien (opsional)" <?php echo $ro; ?>><?php echo e($f['rencana_terapi']); ?></textarea></div>
          </div>
          <div class="mb-3"><label class="form-label">Catatan Dokter</label>
            <textarea name="catatan" class="form-control" rows="2" placeholder="Masukkan catatan dokter (opsional)" <?php echo $ro; ?>><?php echo e($f['catatan']); ?></textarea></div>

          <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <label class="form-label fw-semibold mb-0"><i class="bi bi-prescription2"></i> Resep Obat</label>
              <?php if ($bolehEdit): ?><button type="button" class="btn btn-sm btn-outline-primary" id="btnTambahObat"><i class="bi bi-plus-lg"></i> Tambah Obat</button><?php endif; ?>
            </div>
            <div id="resepRows">
              <?php $barisAwal = $resepItems ?: ($bolehEdit ? [['obat_id' => '', 'jumlah' => '', 'aturan_pakai' => '', 'dosis' => '', 'durasi' => '']] : []); ?>
              <?php foreach ($barisAwal as $ri):
                  $oSel = $obatById[(string)($ri['obat_id'] ?: '')] ?? null; ?>
                <div class="resep-row border rounded p-2 mb-2">
                  <div class="row g-2">
                    <div class="col-lg-5">
                      <label class="form-label small mb-1">Nama Obat</label>
                      <select name="obat_id[]" class="form-select obat-select" <?php echo $ro; ?>>
                        <option value="">Cari dan pilih obat</option>
                        <?php foreach ($obatList as $o): ?>
                          <option value="<?php echo $o['id']; ?>" data-satuan="<?php echo e(satuanResep($o)); ?>" data-info="" data-tersedia="<?php echo (int)$o['stok']; ?>" data-stoklabel="<?php echo e(labelStok($o)); ?>"
                            <?php echo (string)$ri['obat_id'] === (string)$o['id'] ? 'selected' : ''; ?>><?php echo e($o['nama_obat'] . ' (stok ' . labelStok($o) . ')'); ?></option>
                        <?php endforeach; ?>
                        <?php if ($ri['obat_id'] !== '' && !isset($obatById[(string)$ri['obat_id']])): ?><option value="<?php echo e($ri['obat_id']); ?>" selected data-satuan="" data-info="" data-tersedia="" data-stoklabel=""><?php echo e($ri['nama_obat_snapshot'] ?? 'Obat'); ?></option><?php endif; ?>
                      </select>
                    </div>
                    <div class="col-5 col-lg-3">
                      <label class="form-label small mb-1">Jumlah &amp; Satuan</label>
                      <div class="input-group">
                        <input type="number" name="jumlah[]" class="form-control jumlah-input" min="1" max="999" placeholder="Masukkan jumlah obat" value="<?php echo e($ri['jumlah']); ?>" <?php echo $ro; ?>>
                        <span class="input-group-text satuan-addon"><?php echo $oSel ? e(satuanResep($oSel) ?: '?') : 'Satuan'; ?></span>
                      </div>
                    </div>
                    <div class="col-7 col-lg-4">
                      <label class="form-label small mb-1">Aturan Pakai</label>
                      <div class="input-group"><input type="text" name="aturan_pakai[]" class="form-control" maxlength="100" placeholder="Masukkan aturan penggunaan obat, mis. 3x1 sesudah makan" value="<?php echo e($ri['aturan_pakai']); ?>" <?php echo $ro; ?>>
                      <?php if ($bolehEdit): ?><button type="button" class="btn btn-outline-danger btn-hapus-obat" title="Hapus baris"><i class="bi bi-x-lg"></i></button><?php endif; ?></div>
                    </div>
                  </div>
                  <div class="row g-2 mt-0">
                    <div class="col-6 col-lg-5"><label class="form-label small mb-1">Dosis</label>
                      <input type="text" name="dosis[]" class="form-control" maxlength="60" placeholder="Masukkan dosis, mis. 500 mg" value="<?php echo e($ri['dosis'] ?? ''); ?>" <?php echo $ro; ?>></div>
                    <div class="col-6 col-lg-3"><label class="form-label small mb-1">Durasi</label>
                      <input type="text" name="durasi[]" class="form-control" maxlength="40" placeholder="Masukkan durasi, mis. 5 hari" value="<?php echo e($ri['durasi'] ?? ''); ?>" <?php echo $ro; ?>></div>
                  </div>
                  <div class="small text-muted mt-1 info-obat"><?php echo $oSel ? 'Tersedia ' . e(labelStok($oSel)) : ''; ?></div>
                  <div class="small text-danger peringatan-stok" style="display:none;"></div>
                </div>
              <?php endforeach; ?>
              <?php if (!$barisAwal): ?><div class="text-muted small">Tidak ada resep.</div><?php endif; ?>
            </div>
            <div class="form-text">Jumlah ditulis dalam satuan yang tertera di samping kolom jumlah (satuan resep obat). Resep dikirim ke apoteker saat pemeriksaan diselesaikan; stok diperiksa dan dikurangi oleh apoteker.</div>
          </div>

          <div class="border rounded p-3 mb-3 bg-light">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="rekomendasi_rawat_inap" value="1" id="chkRI" <?php echo $f['rekomendasi_rawat_inap'] ? 'checked' : ''; ?> <?php echo $ro; ?>>
              <label class="form-check-label fw-semibold" for="chkRI">Rekomendasikan rawat inap</label>
            </div>
            <div id="blokAlasanRI" class="mt-2" style="display:none;">
              <label class="form-label small">Alasan rawat inap <span class="text-danger">*</span></label>
              <textarea name="alasan_rawat_inap" class="form-control<?php echo fc($errors, 'alasan_rawat_inap'); ?>" rows="2" placeholder="Masukkan alasan rekomendasi rawat inap" <?php echo $ro; ?>><?php echo e($f['alasan_rawat_inap']); ?></textarea><?php echo fe($errors, 'alasan_rawat_inap'); ?>
              <div class="form-text">Setelah pemeriksaan diselesaikan, administrasi akan memilihkan kamar.</div>
            </div>
          </div>

          <?php if ($bolehEdit): ?>
          <div class="d-flex gap-2 flex-wrap">
            <button type="submit" name="aksi" value="simpan" class="btn btn-outline-primary"><i class="bi bi-save"></i> Simpan Draft</button>
            <button type="submit" name="aksi" value="selesai" class="btn btn-success" onclick="return confirm('Selesaikan pemeriksaan? Setelah selesai, rekam medis tidak dapat diubah.');"><i class="bi bi-check2-circle"></i> Selesaikan Pemeriksaan</button>
          </div>
          <?php endif; ?>
          <?php if ($rm): ?><div class="text-muted small mt-3">Terakhir disimpan: <?php echo formatTanggal($rm['tanggal_rme'], true); ?> &middot; <?php echo e($rm['status']); ?></div><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var chk = document.getElementById('chkRI'), blok = document.getElementById('blokAlasanRI');
  function sync() { blok.style.display = chk.checked ? '' : 'none'; }
  chk.addEventListener('change', sync); sync();

  var rows = document.getElementById('resepRows'), btn = document.getElementById('btnTambahObat');
  if (btn) {
    btn.addEventListener('click', function () {
      var first = rows.querySelector('.resep-row');
      if (!first) { location.reload(); return; }
      var clone = first.cloneNode(true);
      clone.querySelector('select').selectedIndex = 0;
      clone.querySelectorAll('input').forEach(function (i) { i.value = ''; });
      rows.appendChild(clone);
      perbarui(clone);
    });
    rows.addEventListener('click', function (ev) {
      var b = ev.target.closest('.btn-hapus-obat');
      if (!b) return;
      var all = rows.querySelectorAll('.resep-row');
      if (all.length > 1) b.closest('.resep-row').remove();
      else { var r = b.closest('.resep-row'); r.querySelector('select').selectedIndex = 0; r.querySelectorAll('input').forEach(function (i) { i.value = ''; }); perbarui(r); }
    });
    rows.addEventListener('change', function (ev) { var r = ev.target.closest('.resep-row'); if (r) perbarui(r); });
    rows.addEventListener('input', function (ev) { var r = ev.target.closest('.resep-row'); if (r) perbarui(r); });
  }
  // Perbarui satuan, info konversi, dan peringatan stok pada satu baris resep
  function perbarui(row) {
    var sel = row.querySelector('.obat-select'); if (!sel) return;
    var opt = sel.options[sel.selectedIndex], add = row.querySelector('.satuan-addon'), info = row.querySelector('.info-obat'), per = row.querySelector('.peringatan-stok');
    var jml = parseInt(row.querySelector('.jumlah-input').value, 10) || 0;
    if (!sel.value || !opt) { add.textContent = 'Satuan'; info.textContent = ''; per.style.display = 'none'; return; }
    add.textContent = opt.getAttribute('data-satuan') || '?';
    info.textContent = 'Tersedia ' + (opt.getAttribute('data-stoklabel') || '');
    var tersedia = parseInt(opt.getAttribute('data-tersedia'), 10);
    if (!isNaN(tersedia) && jml > tersedia) {
      per.textContent = 'Jumlah melebihi stok tersedia (' + tersedia + ' ' + (opt.getAttribute('data-satuan') || '') + '). Apoteker tidak dapat memproses resep ini sampai stok ditambah.';
      per.style.display = '';
    } else { per.style.display = 'none'; }
  }
  document.querySelectorAll('.resep-row').forEach(perbarui);
})();
</script>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
