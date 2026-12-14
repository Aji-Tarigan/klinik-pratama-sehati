<?php
require __DIR__ . '/../../../layouts/header.php';
$aktif = fn($t) => $tab === $t ? ' active' : '';
$tampil = fn($t) => $tab === $t ? ' show active' : '';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="page-title mb-0"><i class="bi bi-heart-pulse"></i> Pemantauan Rawat Inap</h4>
  <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Daftar Pasien</a>
</div>
<?php echo bannerPembaruan('pembaruan.php?id=' . $id, $id); ?>
<?php echo ringkasanGalat($errors); ?>

<div class="card mb-3"><div class="card-body">
  <div class="row g-2">
    <div class="col-md-4"><div class="text-muted small">Pasien</div><div class="fw-semibold"><?php echo e($ep['nama_pasien']); ?></div><div class="small text-muted"><?php echo e($ep['no_rm']); ?> &middot; <?php echo umurLabel($ep['tanggal_lahir']); ?> &middot; <?php echo $ep['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></div></div>
    <div class="col-6 col-md-2"><div class="text-muted small">Kamar</div><div class="fw-semibold"><?php echo e($ep['kamar']); ?></div></div>
    <div class="col-6 col-md-2"><div class="text-muted small">Tanggal Masuk</div><div class="fw-semibold"><?php echo formatTanggal($ep['tanggal_masuk']); ?></div><div class="small text-muted">Hari ke-<?php echo (int)$ep['lama_rawat']; ?></div></div>
    <div class="col-6 col-md-2"><div class="text-muted small">Dokter PJ</div><div class="fw-semibold"><?php echo e($ep['nama_dokter'] ?? '-'); ?></div></div>
    <div class="col-6 col-md-2"><div class="text-muted small">Status</div><span class="badge text-bg-<?php echo $stKelas; ?>"><?php echo e($stTeks); ?></span></div>
  </div>
  <?php if ($keputusan && $keputusan['keputusan'] === 'Boleh Pulang'): ?>
    <div class="alert alert-success mt-3 mb-0 py-2"><i class="bi bi-check-circle"></i> Dokter menyatakan pasien <strong>boleh pulang</strong> (<?php echo formatTanggal($keputusan['waktu'], true); ?>). Pencatatan tetap dapat dilakukan sampai admin menutup episode rawat inap.</div>
  <?php endif; ?>
</div></div>

<ul class="nav nav-tabs mb-3" role="tablist">
  <?php foreach (['instruksi' => ['Instruksi Dokter', 'bi-journal-medical'], 'vital' => ['Tanda Vital', 'bi-thermometer-half'], 'asupan' => ['Asupan', 'bi-cup-straw'], 'obat' => ['Pemberian Obat', 'bi-capsule'], 'perkembangan' => ['Perkembangan', 'bi-clipboard2-pulse']] as $k => [$lbl, $ic]): ?>
    <li class="nav-item"><button class="nav-link<?php echo $aktif($k); ?>" data-bs-toggle="tab" data-bs-target="#tab-<?php echo $k; ?>" type="button" role="tab"><i class="bi <?php echo $ic; ?>"></i> <?php echo $lbl; ?><?php if ($k === 'obat' && ($n = count(array_filter($jadwalBerjalan, fn($j) => $j['jadwal'] <= $sekarang)))): ?> <span class="badge text-bg-warning"><?php echo $n; ?></span><?php endif; ?></button></li>
  <?php endforeach; ?>
</ul>

<div class="tab-content">
<!-- ===== INSTRUKSI DOKTER (hanya baca untuk perawat) ===== -->
<div class="tab-pane fade<?php echo $tampil('instruksi'); ?>" id="tab-instruksi">
  <?php if ($keputusan): ?>
  <div class="card mb-3"><div class="card-header fw-semibold">Evaluasi Dokter Terbaru</div><div class="card-body">
    <div class="small text-muted mb-1"><?php echo formatTanggal($keputusan['waktu'], true); ?> &middot; <?php echo e($keputusan['nama_dokter']); ?> &middot; <span class="badge text-bg-<?php echo $keputusan['keputusan'] === 'Boleh Pulang' ? 'success' : 'primary'; ?>"><?php echo e($keputusan['keputusan']); ?></span></div>
    <div><strong>Hasil:</strong> <?php echo nl2br(e($keputusan['hasil_evaluasi'])); ?></div>
    <div><strong>Rencana perawatan:</strong> <?php echo nl2br(e($keputusan['rencana'])); ?></div>
  </div></div>
  <?php endif; ?>
  <div class="card mb-3"><div class="card-header fw-semibold">Instruksi Aktif <span class="badge text-bg-primary"><?php echo count($instruksiAktif); ?></span></div><div class="card-body">
    <?php if (!$instruksiAktif): ?><div class="text-muted">Belum ada instruksi aktif dari dokter.</div><?php endif; ?>
    <?php foreach ($instruksiAktif as $i): ?>
      <div class="border rounded p-2 mb-2">
        <div class="d-flex justify-content-between flex-wrap">
          <strong><?php echo $i['jenis'] === 'Obat' ? '<i class="bi bi-capsule"></i> ' . e($i['nama_obat']) : '<i class="bi bi-journal-medical"></i> Instruksi Medis'; ?></strong>
          <span class="small text-muted"><?php echo formatTanggal($i['dibuat_pada'], true); ?> &middot; <?php echo e($i['dokter']); ?></span>
        </div>
        <?php if ($i['jenis'] === 'Obat'): ?>
          <div>Dosis <strong><?php echo e($i['dosis']); ?></strong> &middot; rute <?php echo e($i['rute']); ?> &middot; <?php echo e($i['frekuensi']); ?> (jam <?php echo e(str_replace(',', ', ', $i['jam_jadwal'])); ?>) &middot; <?php echo (int)$i['durasi_hari']; ?> hari</div>
        <?php endif; ?>
        <?php if ($i['isi']): ?><div><?php echo nl2br(e($i['isi'])); ?></div><?php endif; ?>
        <?php if ($i['menggantikan_id']): ?><div class="small"><span class="badge text-bg-warning">Perubahan</span> <?php echo e($i['alasan_perubahan'] ?: 'Menggantikan instruksi sebelumnya'); ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div></div>
  <div class="card mb-3"><div class="card-body">
    <a class="small" data-bs-toggle="collapse" href="#riwayatInstruksi" role="button">Riwayat instruksi (diganti/dihentikan) <span class="badge text-bg-secondary"><?php echo count($instruksiRiwayat); ?></span></a>
    <div class="collapse mt-2" id="riwayatInstruksi">
      <?php foreach ($instruksiRiwayat as $i): ?>
        <div class="border rounded p-2 mb-2 bg-light small">
          <span class="badge text-bg-<?php echo $i['status'] === 'Dihentikan' ? 'danger' : 'secondary'; ?>"><?php echo e($i['status']); ?></span>
          <strong><?php echo $i['jenis'] === 'Obat' ? e($i['nama_obat'] . ' ' . $i['dosis']) : 'Instruksi Medis'; ?></strong>
          &middot; dibuat <?php echo formatTanggal($i['dibuat_pada'], true); ?> oleh <?php echo e($i['dokter']); ?>
          <?php if ($i['isi']): ?><div><?php echo nl2br(e($i['isi'])); ?></div><?php endif; ?>
          <?php if ($i['diakhiri_pada']): ?><div class="text-muted">Berakhir <?php echo formatTanggal($i['diakhiri_pada'], true); ?><?php echo $i['alasan_henti'] ? ' - ' . e($i['alasan_henti']) : ''; ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$instruksiRiwayat): ?><div class="text-muted small">Belum ada riwayat.</div><?php endif; ?>
    </div>
  </div></div>
</div>

<!-- ===== TANDA VITAL ===== -->
<div class="tab-pane fade<?php echo $tampil('vital'); ?>" id="tab-vital">
  <div class="card mb-3"><div class="card-header fw-semibold">Tambah Catatan Tanda Vital</div><div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. Setiap pencatatan disimpan sebagai catatan baru; catatan sebelumnya tidak berubah. Petugas dicatat otomatis (<?php echo e($_SESSION['nama'] ?? ''); ?>).</p>
    <?php $ev = $tab === 'vital' ? $errors : []; $vv = fn($k, $d = '') => $tab === 'vital' ? $val($k, $d) : $d; ?>
    <form method="POST" novalidate>
      <?php echo csrfField(); echo formTokenField(); ?><input type="hidden" name="aksi" value="vital"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>">
      <div class="row g-3">
        <?php echo formField(['name' => 'waktu_periksa', 'label' => 'Tanggal & Waktu Pemeriksaan', 'type' => 'datetime-local', 'required' => true, 'value' => $vv('waktu_periksa', $defWaktu), 'errors' => $ev, 'placeholder' => 'Pilih tanggal dan waktu pemeriksaan', 'col' => 'col-md-4', 'hint' => 'Terisi otomatis saat ini; dapat diubah.', 'attrs' => 'title="Pilih tanggal dan waktu pemeriksaan"']); ?>
        <?php echo formField(['name' => 'tekanan_darah', 'label' => 'Tekanan Darah (mmHg)', 'required' => true, 'value' => $vv('tekanan_darah'), 'errors' => $ev, 'placeholder' => 'Masukkan tekanan darah, contoh 120/80', 'maxlength' => 8, 'col' => 'col-md-4']); ?>
        <?php echo formField(['name' => 'suhu', 'label' => 'Suhu Tubuh (°C)', 'required' => true, 'value' => $vv('suhu'), 'errors' => $ev, 'placeholder' => 'Masukkan suhu tubuh, contoh 36.5', 'inputmode' => 'decimal', 'maxlength' => 5, 'col' => 'col-md-4']); ?>
        <?php echo formField(['name' => 'denyut_nadi', 'label' => 'Denyut Nadi (x/menit)', 'required' => true, 'value' => $vv('denyut_nadi'), 'errors' => $ev, 'placeholder' => 'Masukkan denyut nadi, contoh 80', 'inputmode' => 'numeric', 'maxlength' => 3, 'col' => 'col-md-3']); ?>
        <?php echo formField(['name' => 'frekuensi_napas', 'label' => 'Frekuensi Napas (x/menit)', 'required' => true, 'value' => $vv('frekuensi_napas'), 'errors' => $ev, 'placeholder' => 'Masukkan frekuensi napas, contoh 20', 'inputmode' => 'numeric', 'maxlength' => 3, 'col' => 'col-md-3']); ?>
        <?php echo formField(['name' => 'saturasi_oksigen', 'label' => 'Saturasi Oksigen (%)', 'value' => $vv('saturasi_oksigen'), 'errors' => $ev, 'placeholder' => 'Masukkan saturasi oksigen bila diperlukan', 'inputmode' => 'numeric', 'maxlength' => 3, 'col' => 'col-md-3']); ?>
        <?php echo formField(['name' => 'berat_badan', 'label' => 'Berat Badan (kg)', 'value' => $vv('berat_badan'), 'errors' => $ev, 'placeholder' => 'Masukkan berat badan bila diperlukan', 'inputmode' => 'decimal', 'maxlength' => 6, 'col' => 'col-md-3']); ?>
        <?php echo formField(['name' => 'catatan', 'label' => 'Catatan Kondisi Pasien', 'type' => 'textarea', 'value' => $vv('catatan'), 'errors' => $ev, 'placeholder' => 'Masukkan catatan kondisi pasien (opsional)', 'maxlength' => 1000, 'col' => 'col-12']); ?>
      </div>
      <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Simpan Catatan Tanda Vital</button>
    </form>
  </div></div>
  <div class="card"><div class="card-header fw-semibold">Riwayat Tanda Vital</div><div class="card-body table-responsive">
    <table class="table table-sm table-hover align-middle"><thead><tr><th>Waktu</th><th>TD</th><th>Suhu</th><th>Nadi</th><th>Napas</th><th>SpO2</th><th>BB</th><th>Catatan</th><th>Petugas</th></tr></thead><tbody>
    <?php foreach ($vitals as $t): ?><tr><td><?php echo formatTanggal($t['waktu_periksa'], true); ?></td><td><?php echo (int)$t['sistolik'] . '/' . (int)$t['diastolik']; ?></td><td><?php echo e($t['suhu']); ?> &deg;C</td><td><?php echo (int)$t['denyut_nadi']; ?></td><td><?php echo (int)$t['frekuensi_napas']; ?></td><td><?php echo $t['saturasi_oksigen'] !== null ? (int)$t['saturasi_oksigen'] . '%' : '-'; ?></td><td><?php echo $t['berat_badan'] !== null ? e($t['berat_badan']) . ' kg' : '-'; ?></td><td><?php echo e($t['catatan'] ?: '-'); ?></td><td><?php echo e($t['petugas']); ?></td></tr>
    <?php endforeach; if (!$vitals): ?><tr><td colspan="9" class="text-center text-muted py-3">Belum ada catatan tanda vital</td></tr><?php endif; ?></tbody></table>
  </div></div>
</div>

<!-- ===== ASUPAN ===== -->
<div class="tab-pane fade<?php echo $tampil('asupan'); ?>" id="tab-asupan">
  <div class="card mb-3"><div class="card-header fw-semibold">Tambah Catatan Asupan</div><div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. Hanya diisi oleh petugas sesuai kenyataan; sistem tidak membuat data asupan otomatis.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); echo formTokenField(); ?><input type="hidden" name="aksi" value="asupan"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>">
      <div class="row g-3">
        <?php echo formField(['name' => 'waktu', 'label' => 'Tanggal & Waktu', 'type' => 'datetime-local', 'required' => true, 'value' => $tab === 'asupan' ? $val('waktu', $defWaktu) : $defWaktu, 'errors' => $tab === 'asupan' ? $errors : [], 'placeholder' => 'Pilih tanggal dan waktu', 'col' => 'col-md-3', 'attrs' => 'title="Pilih tanggal dan waktu"']); ?>
        <?php echo formField(['name' => 'jenis', 'label' => 'Jenis', 'type' => 'select', 'required' => true, 'value' => $tab === 'asupan' ? $val('jenis') : '', 'errors' => $tab === 'asupan' ? $errors : [], 'prompt' => 'Pilih jenis asupan', 'options' => ['Makanan' => 'Makanan', 'Minuman' => 'Minuman'], 'col' => 'col-md-3']); ?>
        <?php echo formField(['name' => 'nama_item', 'label' => 'Jenis Makanan/Minuman', 'required' => true, 'value' => $tab === 'asupan' ? $val('nama_item') : '', 'errors' => $tab === 'asupan' ? $errors : [], 'placeholder' => 'Masukkan jenis makanan atau minuman', 'maxlength' => 150, 'col' => 'col-md-3']); ?>
        <?php echo formField(['name' => 'jumlah', 'label' => 'Jumlah/Porsi', 'required' => true, 'value' => $tab === 'asupan' ? $val('jumlah') : '', 'errors' => $tab === 'asupan' ? $errors : [], 'placeholder' => 'Masukkan jumlah yang dikonsumsi, mis. 1/2 porsi atau 200 ml', 'maxlength' => 100, 'col' => 'col-md-3']); ?>
        <?php echo formField(['name' => 'keterangan', 'label' => 'Keterangan Asupan', 'value' => $tab === 'asupan' ? $val('keterangan') : '', 'errors' => $tab === 'asupan' ? $errors : [], 'placeholder' => 'Masukkan keterangan asupan pasien (opsional)', 'maxlength' => 500, 'col' => 'col-12']); ?>
      </div>
      <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Simpan Catatan Asupan</button>
    </form>
  </div></div>
  <div class="card"><div class="card-header fw-semibold">Riwayat Asupan</div><div class="card-body table-responsive">
    <table class="table table-sm table-hover"><thead><tr><th>Waktu</th><th>Jenis</th><th>Makanan/Minuman</th><th>Jumlah</th><th>Keterangan</th><th>Petugas</th></tr></thead><tbody>
    <?php foreach ($asupan as $a): ?><tr><td><?php echo formatTanggal($a['waktu'], true); ?></td><td><?php echo e($a['jenis']); ?></td><td><?php echo e($a['nama_item']); ?></td><td><?php echo e($a['jumlah']); ?></td><td><?php echo e($a['keterangan'] ?: '-'); ?></td><td><?php echo e($a['petugas']); ?></td></tr>
    <?php endforeach; if (!$asupan): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada catatan asupan</td></tr><?php endif; ?></tbody></table>
  </div></div>
</div>

<!-- ===== PEMBERIAN OBAT ===== -->
<div class="tab-pane fade<?php echo $tampil('obat'); ?>" id="tab-obat">
  <div class="alert alert-secondary py-2 small"><i class="bi bi-info-circle"></i> Jadwal dibuat dari instruksi dokter. Status <strong>Sudah Diberikan</strong> hanya dicatat perawat setelah obat benar-benar diberikan. Resep dan dosis tidak dapat diubah di sini; gunakan <em>Laporkan ke Dokter</em> bila ada masalah.</div>
  <div class="card mb-3"><div class="card-header fw-semibold">Jadwal Berjalan <span class="badge text-bg-warning"><?php echo count($jadwalBerjalan); ?></span></div><div class="card-body table-responsive">
    <table class="table table-sm align-middle"><thead><tr><th>Jadwal</th><th>Obat</th><th>Dosis / Rute</th><th>Status</th><th style="min-width:420px;">Catat Pelaksanaan</th></tr></thead><tbody>
    <?php foreach ($jadwalBerjalan as $j): $lewat = $j['jadwal'] <= $sekarang; ?>
      <tr class="<?php echo $lewat ? 'table-warning' : ''; ?>">
        <td><?php echo formatTanggal($j['jadwal'], true); ?><?php echo $lewat ? '<div class="small text-danger">Jadwal telah tiba</div>' : ''; ?></td>
        <td class="fw-semibold"><?php echo e($j['nama_obat']); ?><?php echo $j['status_instruksi'] !== 'Aktif' ? '<div class="small"><span class="badge text-bg-danger">Instruksi ' . e($j['status_instruksi']) . '</span></div>' : ''; ?></td>
        <td><?php echo e($j['dosis']); ?><div class="small text-muted"><?php echo e($j['rute']); ?></div></td>
        <td><span class="badge text-bg-<?php echo $warnaJadwal[$j['status']]; ?>"><?php echo e($j['status']); ?></span><?php echo $j['keterangan'] ? '<div class="small text-muted">' . e($j['keterangan']) . '</div>' : ''; ?></td>
        <td>
          <form method="POST" class="row g-1" novalidate>
            <?php echo csrfField(); echo formTokenField(); ?><input type="hidden" name="aksi" value="jadwal"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>"><input type="hidden" name="jadwal_id" value="<?php echo (int)$j['id']; ?>">
            <div class="col-4"><select name="status" class="form-select form-select-sm" title="Pilih status pemberian"><option value="">Pilih status pemberian</option>
              <?php foreach (['Sudah Diberikan', 'Ditunda', 'Tidak Diberikan'] as $sv): ?><option><?php echo $sv; ?></option><?php endforeach; ?></select></div>
            <div class="col-4"><input type="datetime-local" name="waktu_diberikan" value="<?php echo e($defWaktu); ?>" class="form-control form-control-sm" placeholder="Pilih waktu pemberian" title="Waktu pemberian (untuk status Sudah Diberikan)"></div>
            <div class="col-4"><input type="text" name="alasan" maxlength="255" class="form-control form-control-sm" placeholder="Masukkan alasan (wajib bila ditunda/tidak diberikan)"></div>
            <div class="col-12"><button class="btn btn-sm btn-primary" type="submit" onclick="return confirm('Simpan pencatatan pemberian obat ini?');"><i class="bi bi-check2"></i> Simpan</button></div>
          </form>
        </td>
      </tr>
    <?php endforeach; if (!$jadwalBerjalan): ?><tr><td colspan="5" class="text-center text-muted py-3">Tidak ada jadwal obat yang menunggu</td></tr><?php endif; ?></tbody></table>
  </div></div>
  <div class="card mb-3"><div class="card-header fw-semibold">Riwayat Pemberian Obat</div><div class="card-body table-responsive">
    <table class="table table-sm"><thead><tr><th>Jadwal</th><th>Obat</th><th>Status</th><th>Waktu Diberikan</th><th>Keterangan</th><th>Petugas</th></tr></thead><tbody>
    <?php foreach ($jadwalRiwayat as $j): ?><tr><td><?php echo formatTanggal($j['jadwal'], true); ?></td><td><?php echo e($j['nama_obat'] . ' ' . $j['dosis']); ?></td><td><span class="badge text-bg-<?php echo $warnaJadwal[$j['status']]; ?>"><?php echo e($j['status']); ?></span></td><td><?php echo $j['waktu_diberikan'] ? formatTanggal($j['waktu_diberikan'], true) : '-'; ?></td><td><?php echo e($j['keterangan'] ?: '-'); ?></td><td><?php echo e($j['petugas'] ?? '-'); ?></td></tr>
    <?php endforeach; if (!$jadwalRiwayat): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat pemberian</td></tr><?php endif; ?></tbody></table>
  </div></div>
  <div class="card"><div class="card-header fw-semibold">Laporkan Masalah ke Dokter</div><div class="card-body">
    <form method="POST" novalidate class="row g-3">
      <?php echo csrfField(); echo formTokenField(); ?><input type="hidden" name="aksi" value="lapor"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>">
      <?php $opsiIns = []; foreach ($instruksiObatAktif as $io) $opsiIns[$io['id']] = $io['nama_obat'] . ' ' . $io['dosis'];
        echo formField(['name' => 'instruksi_id', 'label' => 'Terkait Obat (opsional)', 'type' => 'select', 'value' => $tab === 'obat' ? $val('instruksi_id') : '', 'errors' => $tab === 'obat' ? $errors : [], 'prompt' => 'Pilih obat terkait (opsional)', 'options' => $opsiIns, 'col' => 'col-md-4']);
        echo formField(['name' => 'isi', 'label' => 'Isi Laporan', 'type' => 'textarea', 'required' => true, 'value' => $tab === 'obat' ? $val('isi') : '', 'errors' => $tab === 'obat' ? $errors : [], 'placeholder' => 'Masukkan masalah yang perlu diketahui dokter, mis. pasien mual setelah obat', 'maxlength' => 1000, 'col' => 'col-md-8']); ?>
      <div class="col-12"><button class="btn btn-outline-danger" type="submit" onclick="return confirm('Kirim laporan ini kepada dokter penanggung jawab?');"><i class="bi bi-send"></i> Kirim Laporan ke Dokter</button></div>
    </form>
    <?php if ($laporan): ?><hr><div class="small fw-semibold mb-1">Laporan terkirim</div>
      <?php foreach ($laporan as $l): ?><div class="small border-bottom py-1"><?php echo formatTanggal($l['created_at'], true); ?> &middot; <?php echo e($l['petugas']); ?> &middot; <span class="badge text-bg-<?php echo $l['status'] === 'Baru' ? 'warning' : 'success'; ?>"><?php echo e($l['status']); ?></span><div><?php echo nl2br(e($l['isi'])); ?></div></div><?php endforeach; ?>
    <?php endif; ?>
  </div></div>
</div>

<!-- ===== PERKEMBANGAN ===== -->
<div class="tab-pane fade<?php echo $tampil('perkembangan'); ?>" id="tab-perkembangan">
  <div class="card mb-3"><div class="card-header fw-semibold">Tambah Catatan Perkembangan</div><div class="card-body">
    <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. Dokter dapat langsung membaca catatan ini.</p>
    <form method="POST" novalidate>
      <?php echo csrfField(); echo formTokenField(); ?><input type="hidden" name="aksi" value="perkembangan"><input type="hidden" name="rawat_inap_id" value="<?php echo $id; ?>">
      <?php $ep_err = $tab === 'perkembangan' ? $errors : []; $pv = fn($k) => $tab === 'perkembangan' ? $val($k) : ''; ?>
      <div class="row g-3">
        <?php echo formField(['name' => 'waktu', 'label' => 'Tanggal & Waktu', 'type' => 'datetime-local', 'required' => true, 'value' => $tab === 'perkembangan' ? $val('waktu', $defWaktu) : $defWaktu, 'errors' => $ep_err, 'placeholder' => 'Pilih tanggal dan waktu', 'col' => 'col-md-4', 'attrs' => 'title="Pilih tanggal dan waktu"']); ?>
        <?php echo formField(['name' => 'keluhan', 'label' => 'Kondisi/Keluhan Pasien', 'type' => 'textarea', 'required' => true, 'value' => $pv('keluhan'), 'errors' => $ep_err, 'placeholder' => 'Masukkan kondisi atau keluhan pasien saat ini', 'maxlength' => 1000, 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'perkembangan', 'label' => 'Perkembangan Kondisi', 'type' => 'textarea', 'required' => true, 'value' => $pv('perkembangan'), 'errors' => $ep_err, 'placeholder' => 'Masukkan perkembangan kondisi pasien', 'maxlength' => 1000, 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'tindakan_keperawatan', 'label' => 'Tindakan Keperawatan', 'type' => 'textarea', 'required' => true, 'value' => $pv('tindakan_keperawatan'), 'errors' => $ep_err, 'placeholder' => 'Masukkan tindakan keperawatan yang dilakukan', 'maxlength' => 1000, 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'respons_pasien', 'label' => 'Respons Pasien', 'type' => 'textarea', 'value' => $pv('respons_pasien'), 'errors' => $ep_err, 'placeholder' => 'Masukkan respons pasien terhadap tindakan (opsional)', 'maxlength' => 1000, 'col' => 'col-md-6']); ?>
        <?php echo formField(['name' => 'catatan', 'label' => 'Catatan Tambahan', 'type' => 'textarea', 'value' => $pv('catatan'), 'errors' => $ep_err, 'placeholder' => 'Masukkan catatan tambahan (opsional)', 'maxlength' => 1000, 'col' => 'col-12']); ?>
      </div>
      <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Simpan Catatan Perkembangan</button>
    </form>
  </div></div>
  <div class="card"><div class="card-header fw-semibold">Riwayat Perkembangan</div><div class="card-body">
    <?php foreach ($perk as $p): ?>
      <div class="border rounded p-2 mb-2"><div class="small text-muted"><?php echo formatTanggal($p['waktu'], true); ?> &middot; <?php echo e($p['petugas']); ?></div>
        <div><strong>Kondisi:</strong> <?php echo nl2br(e($p['keluhan'])); ?></div><div><strong>Perkembangan:</strong> <?php echo nl2br(e($p['perkembangan'])); ?></div>
        <div><strong>Tindakan:</strong> <?php echo nl2br(e($p['tindakan_keperawatan'])); ?></div>
        <?php if ($p['respons_pasien']): ?><div><strong>Respons:</strong> <?php echo nl2br(e($p['respons_pasien'])); ?></div><?php endif; ?>
        <?php if ($p['catatan']): ?><div><strong>Catatan:</strong> <?php echo nl2br(e($p['catatan'])); ?></div><?php endif; ?></div>
    <?php endforeach; if (!$perk): ?><div class="text-muted text-center py-3">Belum ada catatan perkembangan</div><?php endif; ?>
  </div></div>
</div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
