<?php
require __DIR__ . '/../../../layouts/header.php';
$ro = $bolehEdit ? '' : 'readonly disabled';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-clipboard2-pulse"></i> Pengkajian Pasien</h4>
  <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali ke antrean</a>
</div>

<?php echo ringkasanGalat($errors); ?>
<?php if (!$bolehEdit): ?>
  <div class="alert alert-secondary"><i class="bi bi-lock"></i> Pengkajian ini hanya dapat dilihat karena status pasien sudah <strong><?php echo e($pd['status_pelayanan']); ?></strong>.</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header fw-semibold">Identitas Pasien</div>
      <div class="card-body">
        <div class="display-6 fw-bold text-primary lh-1 mb-2"><?php echo e($pd['no_antrean']); ?></div>
        <div class="fs-5 fw-bold"><?php echo e($pd['nama_pasien']); ?></div>
        <div class="text-muted mb-2">No RM <strong><?php echo e($pd['no_rm']); ?></strong></div>
        <div class="small">Umur / JK: <?php echo umurLabel($pd['tanggal_lahir']); ?> / <?php echo e($pd['jenis_kelamin']); ?></div>
        <div class="small">Pelayanan: <?php echo e($pd['nama_pelayanan']); ?></div>
        <div class="small">Dokter: <?php echo e($pd['nama_dokter'] ?: '-'); ?></div>
        <div class="small">Penjamin: <?php echo e($pd['jenis_penjamin']); ?></div>
        <div class="mt-2"><?php echo badgeStatusPelayanan($pd['status_pelayanan']); ?></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header fw-semibold">Riwayat Penting</div>
      <div class="card-body">
        <?php if (empty($riwayat)): ?>
          <div class="text-muted small">Belum ada riwayat kunjungan dengan rekam medis.</div>
        <?php else: foreach ($riwayat as $rw): ?>
          <div class="border-bottom pb-2 mb-2 small">
            <div class="fw-semibold"><?php echo formatTanggal($rw['tanggal']); ?></div>
            <div>Keluhan: <?php echo e($rw['keluhan'] ?: '-'); ?></div>
            <div>Diagnosis: <?php echo e($rw['diagnosa'] ?: '-'); ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header fw-semibold">Pemeriksaan Awal &amp; Tanda Vital</div>
      <div class="card-body">
        <form method="POST" novalidate>
          <?php echo csrfField(); ?>
          <?php echo formTokenField(); ?>
          <input type="hidden" name="pendaftaran_id" value="<?php echo $id; ?>">
          <div class="row g-3">
            <div class="col-6 col-md-4">
              <label class="form-label">Tekanan Darah (mmHg) <span class="text-danger">*</span></label>
              <input type="text" name="tekanan_darah" class="form-control<?php echo fc($errors, 'tekanan_darah'); ?>" placeholder="Masukkan tekanan darah, contoh 120/80" maxlength="8" value="<?php echo e($nilai['tekanan_darah'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'tekanan_darah'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">Suhu (°C) <span class="text-danger">*</span></label>
              <input type="text" inputmode="decimal" name="suhu" class="form-control<?php echo fc($errors, 'suhu'); ?>" placeholder="Masukkan suhu tubuh, contoh 36.5" value="<?php echo e($nilai['suhu'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'suhu'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">Denyut Nadi (x/menit) <span class="text-danger">*</span></label>
              <input type="text" inputmode="numeric" name="nadi" class="form-control<?php echo fc($errors, 'nadi'); ?>" placeholder="Masukkan denyut nadi, contoh 80" value="<?php echo e($nilai['nadi'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'nadi'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">Frekuensi Napas (x/menit) <span class="text-danger">*</span></label>
              <input type="text" inputmode="numeric" name="frekuensi_napas" class="form-control<?php echo fc($errors, 'frekuensi_napas'); ?>" placeholder="Masukkan frekuensi napas, contoh 20" value="<?php echo e($nilai['frekuensi_napas'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'frekuensi_napas'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">Saturasi O₂ (%)</label>
              <input type="text" inputmode="numeric" name="spo2" class="form-control<?php echo fc($errors, 'spo2'); ?>" placeholder="Masukkan saturasi oksigen, contoh 98" value="<?php echo e($nilai['spo2'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'spo2'); ?>
              <div class="form-text">Jika diperlukan.</div>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">GCS - Eye (E)</label>
              <input type="text" inputmode="numeric" name="gcs_e" class="form-control<?php echo fc($errors, 'gcs_e'); ?>" placeholder="Masukkan nilai 1-4" value="<?php echo e($nilai['gcs_e'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'gcs_e'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">GCS - Verbal (V)</label>
              <input type="text" inputmode="numeric" name="gcs_v" class="form-control<?php echo fc($errors, 'gcs_v'); ?>" placeholder="Masukkan nilai 1-5" value="<?php echo e($nilai['gcs_v'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'gcs_v'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">GCS - Motorik (M)</label>
              <input type="text" inputmode="numeric" name="gcs_m" class="form-control<?php echo fc($errors, 'gcs_m'); ?>" placeholder="Masukkan nilai 1-6" value="<?php echo e($nilai['gcs_m'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'gcs_m'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">Skala Nyeri (0-10)</label>
              <input type="text" inputmode="numeric" name="skala_nyeri" class="form-control<?php echo fc($errors, 'skala_nyeri'); ?>" placeholder="Masukkan skala nyeri, contoh 3" value="<?php echo e($nilai['skala_nyeri'] ?? ''); ?>" <?php echo $ro; ?>>
              <?php echo fe($errors, 'skala_nyeri'); ?>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label">Jenis Anamnesis <span class="text-danger">*</span></label>
              <select name="jenis_anamnesis" class="form-select<?php echo fc($errors, 'jenis_anamnesis'); ?>" <?php echo $ro; ?>>
                <option value="">Pilih jenis anamnesis</option>
                <?php foreach ($jenisAnamnesisList as $kd): ?>
                  <option value="<?php echo $kd; ?>" <?php echo ($nilai['jenis_anamnesis'] ?? '') === $kd ? 'selected' : ''; ?>><?php echo $kd; ?></option>
                <?php endforeach; ?>
              </select>
              <?php echo fe($errors, 'jenis_anamnesis'); ?>
            </div>
            <div class="col-12">
              <label class="form-label">Keluhan Utama <span class="text-danger">*</span></label>
              <textarea name="keluhan_utama" class="form-control<?php echo fc($errors, 'keluhan_utama'); ?>" rows="3" maxlength="1000" placeholder="Masukkan keluhan utama pasien" <?php echo $ro; ?>><?php echo e($nilai['keluhan_utama']); ?></textarea>
              <?php echo fe($errors, 'keluhan_utama'); ?>
            </div>
            <div class="col-12">
              <label class="form-label">Anamnesis</label>
              <textarea name="anamnesis" class="form-control<?php echo fc($errors, 'anamnesis'); ?>" rows="2" maxlength="2000" placeholder="Masukkan anamnesis (opsional)" <?php echo $ro; ?>><?php echo e($nilai['anamnesis']); ?></textarea>
              <?php echo fe($errors, 'anamnesis'); ?>
            </div>
            <div class="col-12">
              <label class="form-label">Telaah</label>
              <textarea name="telaah" class="form-control<?php echo fc($errors, 'telaah'); ?>" rows="2" maxlength="2000" placeholder="Masukkan telaah (opsional)" <?php echo $ro; ?>><?php echo e($nilai['telaah']); ?></textarea>
              <?php echo fe($errors, 'telaah'); ?>
            </div>
            <div class="col-12">
              <label class="form-label">Obat yang Sedang Dikonsumsi</label>
              <textarea name="obat_yang_sedang_dikonsumsi" class="form-control<?php echo fc($errors, 'obat_yang_sedang_dikonsumsi'); ?>" rows="2" maxlength="2000" placeholder="Masukkan obat yang sedang dikonsumsi (opsional)" <?php echo $ro; ?>><?php echo e($nilai['obat_yang_sedang_dikonsumsi']); ?></textarea>
              <?php echo fe($errors, 'obat_yang_sedang_dikonsumsi'); ?>
            </div>
            <div class="col-12">
              <label class="form-label">Pemeriksaan Fisik</label>
              <textarea name="pemeriksaan_fisik" class="form-control<?php echo fc($errors, 'pemeriksaan_fisik'); ?>" rows="2" maxlength="2000" placeholder="Masukkan hasil pemeriksaan fisik (opsional)" <?php echo $ro; ?>><?php echo e($nilai['pemeriksaan_fisik']); ?></textarea>
              <?php echo fe($errors, 'pemeriksaan_fisik'); ?>
            </div>
            <div class="col-12">
              <label class="form-label">Pemeriksaan Penunjang</label>
              <textarea name="pemeriksaan_penunjang" class="form-control<?php echo fc($errors, 'pemeriksaan_penunjang'); ?>" rows="2" maxlength="2000" placeholder="Masukkan hasil pemeriksaan penunjang (opsional)" <?php echo $ro; ?>><?php echo e($nilai['pemeriksaan_penunjang']); ?></textarea>
              <?php echo fe($errors, 'pemeriksaan_penunjang'); ?>
            </div>
            <div class="col-12">
              <label class="form-label">Catatan Pengkajian</label>
              <textarea name="catatan" class="form-control<?php echo fc($errors, 'catatan'); ?>" rows="2" maxlength="2000" placeholder="Masukkan catatan pengkajian (opsional)" <?php echo $ro; ?>><?php echo e($nilai['catatan']); ?></textarea>
              <?php echo fe($errors, 'catatan'); ?>
            </div>
          </div>
          <?php if ($bolehEdit): ?>
          <?php $masihDikaji = ($pd['status_pelayanan'] === 'Sedang Dikaji'); ?>
          <div class="mt-4 d-flex gap-2 flex-wrap">
            <?php if ($masihDikaji): ?>
              <button type="submit" name="aksi" value="simpan" class="btn btn-outline-primary"><i class="bi bi-save"></i> Simpan Draft</button>
              <button type="submit" name="aksi" value="selesai" class="btn btn-success" onclick="return confirm('Simpan pengkajian dan teruskan pasien ke antrean dokter? Semua tanda vital wajib terisi.');"><i class="bi bi-check2-circle"></i> Simpan Pengkajian &amp; Kirim ke Dokter</button>
            <?php else: ?>
              <button type="submit" name="aksi" value="simpan" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan Pengkajian</button>
            <?php endif; ?>
          </div>
          <?php if ($masihDikaji): ?>
          <div class="form-text mt-2">
            <strong>Simpan Draft</strong>: menyimpan sementara; pasien tetap di tahap pengkajian dan belum terlihat oleh dokter.<br>
            <strong>Simpan Pengkajian &amp; Kirim ke Dokter</strong>: menyimpan pengkajian lengkap lalu meneruskan pasien ke antrean dokter.
          </div>
          <?php endif; ?>
          <?php endif; ?>
          <?php if ($pg): ?><div class="text-muted small mt-3">Terakhir disimpan: <?php echo formatTanggal($pg['tanggal_pengkajian'], true); ?></div><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
