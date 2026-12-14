<?php
require __DIR__ . '/../../../layouts/header.php';
$aktif = fn($t) => $tab === $t ? ' active' : '';
$tampil = fn($t) => $tab === $t ? ' show active' : '';

/** Kolom form instruksi obat (baru maupun perubahan). $v = nilai awal, $e = galat. */
$formObat = function (array $v, array $e, $aksi, $iid = 0) use ($id, $obatSaran) {
    $p = ($iid ? "g{$iid}_" : 'n_');
    echo csrfField(), formTokenField(), '<input type="hidden" name="aksi" value="' . e($aksi) . '"><input type="hidden" name="rawat_inap_id" value="' . $id . '">';
    if ($iid) echo '<input type="hidden" name="instruksi_id" value="' . (int)$iid . '">';
    echo '<div class="row g-2">';
    echo formField(['name' => 'nama_obat', 'id' => $p . 'obat', 'label' => 'Nama Obat', 'required' => true, 'value' => $v['nama_obat'] ?? '', 'errors' => $e, 'placeholder' => 'Cari dan pilih obat atau ketik nama obat', 'maxlength' => 100, 'col' => 'col-md-4', 'attrs' => 'list="saranObat"']);
    echo formField(['name' => 'dosis', 'id' => $p . 'dosis', 'label' => 'Dosis', 'required' => true, 'value' => $v['dosis'] ?? '', 'errors' => $e, 'placeholder' => 'Masukkan dosis sekali pemberian, mis. 500 mg', 'maxlength' => 60, 'col' => 'col-md-2']);
    echo formField(['name' => 'rute', 'id' => $p . 'rute', 'label' => 'Rute Pemberian', 'required' => true, 'value' => $v['rute'] ?? '', 'errors' => $e, 'placeholder' => 'Masukkan rute, mis. Oral', 'maxlength' => 40, 'col' => 'col-md-2', 'attrs' => 'list="saranRute"']);
    echo formField(['name' => 'frekuensi', 'id' => $p . 'frek', 'label' => 'Frekuensi', 'required' => true, 'value' => $v['frekuensi'] ?? '', 'errors' => $e, 'placeholder' => 'Masukkan frekuensi, mis. 3x sehari', 'maxlength' => 60, 'col' => 'col-md-2']);
    echo formField(['name' => 'durasi_hari', 'id' => $p . 'dur', 'label' => 'Durasi (hari)', 'required' => true, 'value' => $v['durasi_hari'] ?? '', 'errors' => $e, 'placeholder' => 'Masukkan durasi dalam hari', 'inputmode' => 'numeric', 'maxlength' => 2, 'col' => 'col-md-2']);
    echo formField(['name' => 'jam_jadwal', 'id' => $p . 'jam', 'label' => 'Jam Pemberian', 'required' => true, 'value' => $v['jam_jadwal'] ?? '', 'errors' => $e, 'placeholder' => 'Masukkan jam pemberian, mis. 06:00, 14:00, 22:00', 'maxlength' => 100, 'col' => 'col-md-6', 'hint' => 'Jadwal dibuat otomatis mulai sekarang selama durasi; jam hari ini yang sudah lewat dilewati.']);
    echo formField(['name' => 'isi', 'id' => $p . 'isi', 'label' => 'Keterangan Klinis', 'value' => $v['isi'] ?? '', 'errors' => $e, 'placeholder' => 'Masukkan keterangan klinis bila diperlukan (opsional)', 'maxlength' => 1000, 'col' => 'col-md-6']);
    if ($iid) echo formField(['name' => 'alasan_perubahan', 'id' => $p . 'alasan', 'label' => 'Alasan Perubahan', 'required' => true, 'value' => $v['alasan_perubahan'] ?? '', 'errors' => $e, 'placeholder' => 'Masukkan alasan perubahan instruksi', 'maxlength' => 255, 'col' => 'col-12']);
    echo '</div>';
};
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-hospital"></i> Rawat Inap - Detail Pasien</h4>
  <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Daftar Pasien</a>
</div>
<?php if ($aktifEpisode) echo bannerPembaruan('pembaruan.php?id=' . $id, $id); ?>
<?php echo ringkasanGalat($errors); ?>
<datalist id="saranObat"><?php foreach ($obatSaran as $on): ?><option value="<?php echo e($on); ?>"><?php endforeach; ?></datalist>
<datalist id="saranRute"><option value="Oral"><option value="Intravena"><option value="Intramuskular"><option value="Subkutan"><option value="Topikal"></datalist>

<div class="card mb-3"><div class="card-body"><div class="row g-2">
  <div class="col-md-4"><div class="text-muted small">Pasien</div><div class="fw-semibold"><?php echo e($ep['nama_pasien']); ?></div><div class="small text-muted"><?php echo e($ep['no_rm']); ?> &middot; <?php echo umurLabel($ep['tanggal_lahir']); ?> &middot; <?php echo $ep['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></div></div>
  <div class="col-6 col-md-2"><div class="text-muted small">Kamar</div><div class="fw-semibold"><?php echo e($ep['kamar']); ?></div></div>
  <div class="col-6 col-md-3"><div class="text-muted small">Tanggal Masuk</div><div class="fw-semibold"><?php echo formatTanggal($ep['tanggal_masuk']); ?></div><div class="small text-muted"><?php echo (int)$ep['lama_rawat']; ?> hari rawat<?php echo $ep['tanggal_keluar'] ? ' &middot; keluar ' . formatTanggal($ep['tanggal_keluar']) : ''; ?></div></div>
  <div class="col-6 col-md-3"><div class="text-muted small">Status</div><span class="badge text-bg-<?php echo $stKelas; ?>"><?php echo e($stTeks); ?></span>
    <?php if (!$aktifEpisode): ?><div class="small text-muted mt-1">Episode ditutup; hanya baca.</div><?php endif; ?></div>
</div></div></div>

<ul class="nav nav-tabs mb-3" role="tablist">
  <?php foreach (['ringkasan' => ['Ringkasan', 'bi-speedometer2'], 'instruksi' => ['Instruksi Medis', 'bi-journal-medical'], 'evaluasi' => ['Evaluasi & Keputusan', 'bi-clipboard-check'], 'pemantauan' => ['Pemantauan Perawat', 'bi-activity'], 'obat' => ['Pemberian Obat', 'bi-capsule']] as $k => [$lbl, $ic]): ?>
    <li class="nav-item"><button class="nav-link<?php echo $aktif($k); ?>" data-bs-toggle="tab" data-bs-target="#tab-<?php echo $k; ?>" type="button" role="tab"><i class="bi <?php echo $ic; ?>"></i> <?php echo $lbl; ?><?php if ($k === 'ringkasan' && ($n = count(array_filter($laporan, fn($l) => $l['status'] === 'Baru')))): ?> <span class="badge text-bg-danger"><?php echo $n; ?></span><?php endif; ?></button></li>
  <?php endforeach; ?>
</ul>
<div class="tab-content">

<!-- ===== RINGKASAN ===== -->
<div class="tab-pane fade<?php echo $tampil('ringkasan'); ?>" id="tab-ringkasan">
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-semibold">Tanda Vital Terbaru</div><div class="card-body">
      <?php if ($vitals): $t = $vitals[0]; ?>
        <div class="small text-muted"><?php echo formatTanggal($t['waktu_periksa'], true); ?> &middot; <?php echo e($t['petugas']); ?></div>
        <div class="fs-5">TD <strong><?php echo (int)$t['sistolik'] . '/' . (int)$t['diastolik']; ?></strong> &middot; Suhu <strong><?php echo e($t['suhu']); ?>&deg;C</strong> &middot; Nadi <strong><?php echo (int)$t['denyut_nadi']; ?></strong> &middot; Napas <strong><?php echo (int)$t['frekuensi_napas']; ?></strong><?php echo $t['saturasi_oksigen'] !== null ? ' &middot; SpO2 <strong>' . (int)$t['saturasi_oksigen'] . '%</strong>' : ''; ?></div>
        <?php if ($t['catatan']): ?><div class="small"><?php echo e($t['catatan']); ?></div><?php endif; ?>
      <?php else: ?><div class="text-muted">Belum ada catatan tanda vital dari perawat.</div><?php endif; ?>
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-semibold">Perkembangan Terbaru dari Perawat</div><div class="card-body">
      <?php if ($perk): $p = $perk[0]; ?>
        <div class="small text-muted"><?php echo formatTanggal($p['waktu'], true); ?> &middot; <?php echo e($p['petugas']); ?></div>
        <div><strong>Kondisi:</strong> <?php echo nl2br(e($p['keluhan'])); ?></div><div><strong>Perkembangan:</strong> <?php echo nl2br(e($p['perkembangan'])); ?></div><div><strong>Tindakan:</strong> <?php echo nl2br(e($p['tindakan_keperawatan'])); ?></div>
      <?php else: ?><div class="text-muted">Belum ada catatan perkembangan.</div><?php endif; ?>
    </div></div></div>
    <div class="col-12"><div class="card"><div class="card-header fw-semibold">Laporan Perawat kepada Dokter</div><div class="card-body">
      <?php foreach ($laporan as $l): ?>
        <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-start gap-2">
          <div><div class="small text-muted"><?php echo formatTanggal($l['created_at'], true); ?> &middot; <?php echo e($l['petugas']); ?><?php echo $l['nama_obat'] ? ' &middot; obat: ' . e($l['nama_obat']) : ''; ?> &middot; <span class="badge text-bg-<?php echo $l['status'] === 'Baru' ? 'danger' : 'success'; ?>"><?php echo e($l['status']); ?></span></div><div><?php echo nl2br(e($l['isi'])); ?></div></div>
          <?php if ($l['status'] === 'Baru' && $aktifEpisode): ?><form method="POST"><?php echo csrfField(); ?><input type="hidden" name="aksi" value="tanggapi"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>"><input type="hidden" name="laporan_id" value="<?php echo (int)$l['id']; ?>"><button class="btn btn-sm btn-outline-success text-nowrap" type="submit"><i class="bi bi-check2"></i> Tandai Ditanggapi</button></form><?php endif; ?>
        </div>
      <?php endforeach; if (!$laporan): ?><div class="text-muted">Tidak ada laporan.</div><?php endif; ?>
    </div></div></div>
  </div>
</div>

<!-- ===== INSTRUKSI ===== -->
<div class="tab-pane fade<?php echo $tampil('instruksi'); ?>" id="tab-instruksi">
  <div class="card mb-3"><div class="card-header fw-semibold">Instruksi Aktif <span class="badge text-bg-primary"><?php echo count($instruksiAktif); ?></span></div><div class="card-body">
    <?php if (!$instruksiAktif): ?><div class="text-muted">Belum ada instruksi aktif.</div><?php endif; ?>
    <?php foreach ($instruksiAktif as $i): $sedangGanti = ($gantiId === (int)$i['id']); ?>
      <div class="border rounded p-2 mb-2">
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <div>
            <strong><?php echo $i['jenis'] === 'Obat' ? '<i class="bi bi-capsule"></i> ' . e($i['nama_obat']) : '<i class="bi bi-journal-medical"></i> Instruksi Medis'; ?></strong>
            <span class="badge text-bg-success">Aktif</span><?php echo $i['menggantikan_id'] ? ' <span class="badge text-bg-warning">Versi terbaru</span>' : ''; ?>
            <div class="small text-muted"><?php echo formatTanggal($i['dibuat_pada'], true); ?> &middot; <?php echo e($i['dokter']); ?></div>
            <?php if ($i['jenis'] === 'Obat'): ?><div>Dosis <strong><?php echo e($i['dosis']); ?></strong> &middot; rute <?php echo e($i['rute']); ?> &middot; <?php echo e($i['frekuensi']); ?> (jam <?php echo e(str_replace(',', ', ', $i['jam_jadwal'])); ?>) &middot; <?php echo (int)$i['durasi_hari']; ?> hari</div><?php endif; ?>
            <?php if ($i['isi']): ?><div><?php echo nl2br(e($i['isi'])); ?></div><?php endif; ?>
            <?php if ($i['alasan_perubahan']): ?><div class="small text-muted">Alasan perubahan: <?php echo e($i['alasan_perubahan']); ?></div><?php endif; ?>
          </div>
          <?php if ($aktifEpisode): ?><div class="d-flex gap-1 align-items-start">
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#ganti<?php echo (int)$i['id']; ?>"><i class="bi bi-pencil"></i> Ubah</button>
            <form method="POST" class="d-flex gap-1" onsubmit="return confirm('Hentikan instruksi ini? Jadwal yang belum tiba akan dibatalkan dan perawat diberi tahu. Riwayat tetap tersimpan.');">
              <?php echo csrfField(), formTokenField(); ?><input type="hidden" name="aksi" value="henti"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>"><input type="hidden" name="instruksi_id" value="<?php echo (int)$i['id']; ?>">
              <input type="text" name="alasan_henti" class="form-control form-control-sm" maxlength="255" placeholder="Masukkan alasan penghentian" style="min-width:210px;">
              <button class="btn btn-sm btn-outline-danger text-nowrap" type="submit"><i class="bi bi-stop-circle"></i> Hentikan</button>
            </form>
          </div>
          <div class="collapse w-100 <?php echo $sedangGanti ? 'show' : ''; ?>" id="ganti<?php echo (int)$i['id']; ?>">
            <hr><div class="fw-semibold small mb-2">Ubah instruksi (membuat versi baru; versi ini masuk riwayat)</div>
            <form method="POST" novalidate>
              <?php
              if ($i['jenis'] === 'Obat') {
                  $vv = $sedangGanti ? $in : ['nama_obat' => $i['nama_obat'], 'dosis' => $i['dosis'], 'rute' => $i['rute'], 'frekuensi' => $i['frekuensi'], 'durasi_hari' => $i['durasi_hari'], 'jam_jadwal' => str_replace(',', ', ', (string)$i['jam_jadwal']), 'isi' => $i['isi']];
                  $formObat($vv, $sedangGanti ? $errors : [], 'ganti', (int)$i['id']);
              } else {
                  echo csrfField(), formTokenField(), '<input type="hidden" name="aksi" value="ganti"><input type="hidden" name="rawat_inap_id" value="' . $id . '"><input type="hidden" name="instruksi_id" value="' . (int)$i['id'] . '"><div class="row g-2">';
                  echo formField(['name' => 'isi', 'id' => "g{$i['id']}_isi", 'label' => 'Isi Instruksi', 'type' => 'textarea', 'required' => true, 'value' => $sedangGanti ? $val('isi') : $i['isi'], 'errors' => $sedangGanti ? $errors : [], 'placeholder' => 'Masukkan isi instruksi medis', 'maxlength' => 1000, 'col' => 'col-md-8']);
                  echo formField(['name' => 'alasan_perubahan', 'id' => "g{$i['id']}_alasan", 'label' => 'Alasan Perubahan', 'required' => true, 'value' => $sedangGanti ? $val('alasan_perubahan') : '', 'errors' => $sedangGanti ? $errors : [], 'placeholder' => 'Masukkan alasan perubahan instruksi', 'maxlength' => 255, 'col' => 'col-md-4']);
                  echo '</div>';
              } ?>
              <button class="btn btn-primary btn-sm mt-2" type="submit" onclick="return confirm('Simpan perubahan instruksi? Perawat akan diberi notifikasi.');"><i class="bi bi-save"></i> Simpan Perubahan Instruksi</button>
            </form>
          </div><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div></div>

  <?php if ($aktifEpisode): ?>
  <div class="row g-3 mb-3">
    <div class="col-12"><div class="card"><div class="card-header fw-semibold">Instruksi Obat Baru</div><div class="card-body">
      <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. Penyerahan obat dan stok tetap melalui alur farmasi yang ada; instruksi ini menjadi jadwal pemberian untuk perawat.</p>
      <form method="POST" novalidate><?php $formObat(($in && ($in['aksi'] ?? '') === 'instruksi_obat') ? $in : [], ($in && ($in['aksi'] ?? '') === 'instruksi_obat') ? $errors : [], 'instruksi_obat'); ?>
        <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Simpan Instruksi Obat</button></form>
    </div></div></div>
    <div class="col-12"><div class="card"><div class="card-header fw-semibold">Instruksi Medis Baru</div><div class="card-body">
      <form method="POST" novalidate class="row g-2">
        <?php $im = ($in && ($in['aksi'] ?? '') === 'instruksi_medis'); echo csrfField(), formTokenField(); ?><input type="hidden" name="aksi" value="instruksi_medis"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>">
        <?php echo formField(['name' => 'isi', 'id' => 'medis_isi', 'label' => 'Isi Instruksi', 'type' => 'textarea', 'required' => true, 'value' => $im ? $val('isi') : '', 'errors' => $im ? $errors : [], 'placeholder' => 'Masukkan isi instruksi medis untuk perawat', 'maxlength' => 1000, 'col' => 'col-12']); ?>
        <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Simpan Instruksi Medis</button></div>
      </form>
    </div></div></div>
  </div>
  <?php endif; ?>

  <div class="card"><div class="card-header fw-semibold">Riwayat Instruksi <span class="badge text-bg-secondary"><?php echo count($instruksiRiwayat); ?></span></div><div class="card-body">
    <?php foreach ($instruksiRiwayat as $i): ?>
      <div class="border rounded p-2 mb-2 bg-light small">
        <span class="badge text-bg-<?php echo $i['status'] === 'Dihentikan' ? 'danger' : 'secondary'; ?>"><?php echo e($i['status']); ?></span>
        <strong><?php echo $i['jenis'] === 'Obat' ? e($i['nama_obat'] . ' ' . $i['dosis'] . ', ' . $i['frekuensi'] . ', jam ' . str_replace(',', ', ', $i['jam_jadwal'])) : 'Instruksi Medis'; ?></strong>
        <div class="text-muted">Dibuat <?php echo formatTanggal($i['dibuat_pada'], true); ?> oleh <?php echo e($i['dokter']); ?> &middot; berakhir <?php echo $i['diakhiri_pada'] ? formatTanggal($i['diakhiri_pada'], true) : '-'; ?><?php echo $i['pengakhir'] ? ' oleh ' . e($i['pengakhir']) : ''; ?></div>
        <?php if ($i['isi']): ?><div><?php echo nl2br(e($i['isi'])); ?></div><?php endif; ?>
        <?php if ($i['alasan_henti']): ?><div>Alasan penghentian: <?php echo e($i['alasan_henti']); ?></div><?php endif; ?>
      </div>
    <?php endforeach; if (!$instruksiRiwayat): ?><div class="text-muted">Belum ada riwayat.</div><?php endif; ?>
  </div></div>
</div>

<!-- ===== EVALUASI ===== -->
<div class="tab-pane fade<?php echo $tampil('evaluasi'); ?>" id="tab-evaluasi">
  <?php if ($aktifEpisode): $ev = ($in && ($in['aksi'] ?? '') === 'evaluasi'); ?>
  <div class="card mb-3"><div class="card-header fw-semibold">Evaluasi Baru &amp; Keputusan Rawat Inap</div><div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. Evaluasi disimpan sebagai catatan baru dengan waktu dan identitas dokter; evaluasi sebelumnya tidak dihapus. Admin hanya dapat memproses kepulangan setelah keputusan <strong>Boleh Pulang</strong>.</p>
    <form method="POST" novalidate onsubmit="var k = this.keputusan.value; if (k === 'Boleh Pulang') return confirm('Nyatakan pasien BOLEH PULANG? Admin akan dapat memproses kepulangan dan tagihan.');">
      <?php echo csrfField(), formTokenField(); ?><input type="hidden" name="aksi" value="evaluasi"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>">
      <div class="row g-3">
        <?php echo formField(['name' => 'hasil_evaluasi', 'label' => 'Hasil Evaluasi Kondisi Pasien', 'type' => 'textarea', 'required' => true, 'rows' => 3, 'value' => $ev ? $val('hasil_evaluasi') : '', 'errors' => $ev ? $errors : [], 'placeholder' => 'Masukkan hasil evaluasi berdasarkan pemantauan perawat dan pemeriksaan dokter', 'maxlength' => 2000, 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'diagnosis', 'label' => 'Diagnosis / Perkembangan Diagnosis', 'type' => 'textarea', 'rows' => 3, 'value' => $ev ? $val('diagnosis') : '', 'errors' => $ev ? $errors : [], 'placeholder' => 'Masukkan diagnosis atau perkembangan diagnosis bila ada (opsional)', 'maxlength' => 500, 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'rencana', 'label' => 'Rencana Perawatan Selanjutnya', 'type' => 'textarea', 'required' => true, 'rows' => 3, 'value' => $ev ? $val('rencana') : '', 'errors' => $ev ? $errors : [], 'placeholder' => 'Masukkan rencana perawatan selanjutnya', 'maxlength' => 2000, 'col' => 'col-md-8']); ?>
        <?php echo formField(['name' => 'keputusan', 'label' => 'Keputusan', 'type' => 'select', 'required' => true, 'value' => $ev ? $val('keputusan') : '', 'errors' => $ev ? $errors : [], 'prompt' => 'Pilih keputusan rawat inap', 'options' => array_combine(KEPUTUSAN_RI, KEPUTUSAN_RI), 'col' => 'col-md-4']); ?>
      </div>
      <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Simpan Evaluasi</button>
    </form>
  </div></div>
  <?php endif; ?>
  <div class="card"><div class="card-header fw-semibold">Riwayat Evaluasi Dokter</div><div class="card-body">
    <?php foreach ($evaluasi as $n => $ev1): ?>
      <div class="border rounded p-2 mb-2 <?php echo $n === 0 ? 'border-primary' : ''; ?>">
        <div class="small text-muted"><?php echo formatTanggal($ev1['waktu'], true); ?> &middot; <?php echo e($ev1['dokter']); ?> &middot; <span class="badge text-bg-<?php echo $ev1['keputusan'] === 'Boleh Pulang' ? 'success' : 'primary'; ?>"><?php echo e($ev1['keputusan']); ?></span><?php echo $n === 0 ? ' <span class="badge text-bg-dark">Terbaru</span>' : ''; ?></div>
        <div><strong>Hasil:</strong> <?php echo nl2br(e($ev1['hasil_evaluasi'])); ?></div>
        <?php if ($ev1['diagnosis']): ?><div><strong>Diagnosis:</strong> <?php echo nl2br(e($ev1['diagnosis'])); ?></div><?php endif; ?>
        <div><strong>Rencana:</strong> <?php echo nl2br(e($ev1['rencana'])); ?></div>
      </div>
    <?php endforeach; if (!$evaluasi): ?><div class="text-muted">Belum ada evaluasi.</div><?php endif; ?>
  </div></div>
</div>

<!-- ===== PEMANTAUAN PERAWAT (baca) ===== -->
<div class="tab-pane fade<?php echo $tampil('pemantauan'); ?>" id="tab-pemantauan">
  <div class="card mb-3"><div class="card-header fw-semibold">Riwayat Tanda Vital</div><div class="card-body table-responsive">
    <table class="table table-sm"><thead><tr><th>Waktu</th><th>TD</th><th>Suhu</th><th>Nadi</th><th>Napas</th><th>SpO2</th><th>BB</th><th>Catatan</th><th>Petugas</th></tr></thead><tbody>
    <?php foreach ($vitals as $t): ?><tr><td><?php echo formatTanggal($t['waktu_periksa'], true); ?></td><td><?php echo (int)$t['sistolik'] . '/' . (int)$t['diastolik']; ?></td><td><?php echo e($t['suhu']); ?></td><td><?php echo (int)$t['denyut_nadi']; ?></td><td><?php echo (int)$t['frekuensi_napas']; ?></td><td><?php echo $t['saturasi_oksigen'] !== null ? (int)$t['saturasi_oksigen'] . '%' : '-'; ?></td><td><?php echo $t['berat_badan'] !== null ? e($t['berat_badan']) : '-'; ?></td><td><?php echo e($t['catatan'] ?: '-'); ?></td><td><?php echo e($t['petugas']); ?></td></tr>
    <?php endforeach; if (!$vitals): ?><tr><td colspan="9" class="text-center text-muted py-3">Belum ada catatan</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card mb-3"><div class="card-header fw-semibold">Riwayat Asupan Makanan &amp; Minuman</div><div class="card-body table-responsive">
    <table class="table table-sm"><thead><tr><th>Waktu</th><th>Jenis</th><th>Makanan/Minuman</th><th>Jumlah</th><th>Keterangan</th><th>Petugas</th></tr></thead><tbody>
    <?php foreach ($asupan as $a): ?><tr><td><?php echo formatTanggal($a['waktu'], true); ?></td><td><?php echo e($a['jenis']); ?></td><td><?php echo e($a['nama_item']); ?></td><td><?php echo e($a['jumlah']); ?></td><td><?php echo e($a['keterangan'] ?: '-'); ?></td><td><?php echo e($a['petugas']); ?></td></tr>
    <?php endforeach; if (!$asupan): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada catatan</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card"><div class="card-header fw-semibold">Catatan Perkembangan dari Perawat</div><div class="card-body">
    <?php foreach ($perk as $p): ?><div class="border rounded p-2 mb-2"><div class="small text-muted"><?php echo formatTanggal($p['waktu'], true); ?> &middot; <?php echo e($p['petugas']); ?></div>
      <div><strong>Kondisi:</strong> <?php echo nl2br(e($p['keluhan'])); ?></div><div><strong>Perkembangan:</strong> <?php echo nl2br(e($p['perkembangan'])); ?></div><div><strong>Tindakan:</strong> <?php echo nl2br(e($p['tindakan_keperawatan'])); ?></div>
      <?php if ($p['respons_pasien']): ?><div><strong>Respons:</strong> <?php echo nl2br(e($p['respons_pasien'])); ?></div><?php endif; ?><?php if ($p['catatan']): ?><div><strong>Catatan:</strong> <?php echo nl2br(e($p['catatan'])); ?></div><?php endif; ?></div>
    <?php endforeach; if (!$perk): ?><div class="text-muted">Belum ada catatan</div><?php endif; ?></div></div>
</div>

<!-- ===== PEMBERIAN OBAT (baca) ===== -->
<div class="tab-pane fade<?php echo $tampil('obat'); ?>" id="tab-obat">
  <div class="card"><div class="card-header fw-semibold">Jadwal &amp; Catatan Pemberian Obat</div><div class="card-body table-responsive">
    <table class="table table-sm"><thead><tr><th>Jadwal</th><th>Obat</th><th>Status</th><th>Waktu Diberikan</th><th>Keterangan</th><th>Petugas</th></tr></thead><tbody>
    <?php foreach ($jadwal as $j): ?><tr><td><?php echo formatTanggal($j['jadwal'], true); ?></td><td><?php echo e($j['nama_obat'] . ' ' . $j['dosis']); ?><?php echo $j['status_instruksi'] !== 'Aktif' ? ' <span class="badge text-bg-secondary">' . e($j['status_instruksi']) . '</span>' : ''; ?></td><td><span class="badge text-bg-<?php echo $warnaJadwal[$j['status']]; ?>"><?php echo e($j['status']); ?></span></td><td><?php echo $j['waktu_diberikan'] ? formatTanggal($j['waktu_diberikan'], true) : '-'; ?></td><td><?php echo e($j['keterangan'] ?: '-'); ?></td><td><?php echo e($j['petugas'] ?? '-'); ?></td></tr>
    <?php endforeach; if (!$jadwal): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada jadwal obat</td></tr><?php endif; ?></tbody></table>
  </div></div>
</div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
