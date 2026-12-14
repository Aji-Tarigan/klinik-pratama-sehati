<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<h4 class="page-title mb-3"><i class="bi bi-clipboard-plus"></i> Pendaftaran Kunjungan</h4>

<?php echo ringkasanGalat($errors); ?>

<?php if (!$pasien): ?>
<div class="card mb-3">
  <div class="card-header fw-semibold">1. Cari Pasien</div>
  <div class="card-body">
    <form method="GET" class="row g-2">
      <div class="col-md-9">
        <input type="text" name="q" class="form-control form-control-lg" placeholder="Cari berdasarkan No RM, NIK, nama, atau nomor telepon" value="<?php echo e($q); ?>" autofocus>
      </div>
      <div class="col-md-3"><button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-search"></i> Cari</button></div>
    </form>
    <div class="form-text">Pasien yang pernah berobat memakai No RM yang sama. Jangan membuat pasien baru jika datanya sudah ada.</div>

    <?php if ($q !== ''): ?>
      <hr>
      <?php if (empty($hasilCari)): ?>
        <div class="alert alert-warning mb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
          <span>Pasien dengan kata kunci <strong><?php echo e($q); ?></strong> tidak ditemukan.</span>
          <a href="<?php echo BASE_URL; ?>admin/pasien/tambah.php" class="btn btn-success btn-sm"><i class="bi bi-person-plus"></i> Buat Pasien Baru</a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-2">
            <thead><tr><th>No RM</th><th>Nama</th><th>NIK</th><th>Telepon</th><th>Umur</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($hasilCari as $h): ?>
              <tr>
                <td class="fw-semibold"><?php echo e($h['no_rm']); ?></td>
                <td><?php echo e($h['nama']); ?> <small class="text-muted">(<?php echo e($h['jenis_kelamin']); ?>)</small></td>
                <td><?php echo e($h['nik'] ?: '-'); ?></td>
                <td><?php echo e($h['no_telepon'] ?: '-'); ?></td>
                <td><?php echo umurLabel($h['tanggal_lahir']); ?></td>
                <td class="text-end">
                  <a href="?pasien_id=<?php echo urlencode($h['id']); ?>" class="btn btn-sm btn-primary">Pilih &amp; Daftarkan</a>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/pasien/tambah.php" class="small">Bukan pasien di atas? Buat pasien baru</a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php else: ?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header fw-semibold">Data Pasien</div>
      <div class="card-body">
        <div class="fs-5 fw-bold"><?php echo e($pasien['nama']); ?></div>
        <div class="text-muted mb-2">No RM <strong><?php echo e($pasien['no_rm']); ?></strong></div>
        <div class="small">NIK: <?php echo e($pasien['nik'] ?: '-'); ?></div>
        <div class="small">Umur / JK: <?php echo umurLabel($pasien['tanggal_lahir']); ?> / <?php echo e($pasien['jenis_kelamin']); ?></div>
        <div class="small">Telepon: <?php echo e($pasien['no_telepon'] ?: '-'); ?></div>
        <div class="small">Alamat: <?php echo e($pasien['alamat'] ?: '-'); ?></div>
        <a href="tambah.php" class="btn btn-sm btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Ganti pasien</a>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header fw-semibold">2. Data Kunjungan</div>
      <div class="card-body">
        <p class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi. Nomor antrean ditentukan otomatis oleh sistem.</p>
        <form method="POST" novalidate>
          <?php echo csrfField(); ?>
          <?php echo formTokenField(); ?>
          <input type="hidden" name="pasien_id" value="<?php echo e($pasien['id']); ?>">
          <?php
            $dokterTersedia = $petaDokter[$form['pelayanan_id']] ?? [];
            $opsiPelayanan = []; foreach ($pelayananList as $pl) $opsiPelayanan[$pl['id']] = $pl['nama_pelayanan'];
          ?>
          <div class="row g-3">
            <?php echo formField(['name' => 'tanggal', 'label' => 'Tanggal Kunjungan', 'type' => 'date', 'required' => true, 'value' => $form['tanggal'], 'errors' => $errors,
                'placeholder' => 'Pilih tanggal kunjungan', 'col' => 'col-md-3', 'hint' => 'Terisi otomatis hari ini; dapat diubah.', 'attrs' => 'title="Pilih tanggal kunjungan"']); ?>
            <?php echo formField(['name' => 'pelayanan_id', 'label' => 'Jenis Pelayanan', 'type' => 'select', 'required' => true, 'value' => (string)$form['pelayanan_id'], 'errors' => $errors,
                'prompt' => 'Pilih jenis pelayanan', 'options' => $opsiPelayanan, 'col' => 'col-md-3']); ?>
            <?php echo formField(['name' => 'jenis_penjamin', 'label' => 'Jenis Penjamin', 'type' => 'select', 'required' => true, 'value' => (string)$form['jenis_penjamin'], 'errors' => $errors,
                'prompt' => 'Pilih jenis penjamin', 'options' => array_combine(JENIS_PENJAMIN, JENIS_PENJAMIN), 'col' => 'col-md-3']); ?>
            <div class="col-md-3">
              <label class="form-label" for="f_kode_dokter">Dokter yang Menangani<?php echo bintang(); ?></label>
              <select name="kode_dokter" id="f_kode_dokter" class="form-select<?php echo fc($errors, 'kode_dokter'); ?>" required>
                <option value=""><?php echo $form['pelayanan_id'] > 0 ? ($dokterTersedia ? 'Pilih dokter' : '-') : 'Pilih jenis pelayanan terlebih dahulu'; ?></option>
                <?php foreach ($dokterTersedia as $d): ?>
                  <option value="<?php echo e($d['id']); ?>" <?php echo ($form['kode_dokter'] === (string)$d['id'] || count($dokterTersedia) === 1) ? 'selected' : ''; ?>><?php echo e($d['nama'] . ($d['kategori'] ? ' (' . $d['kategori'] . ')' : '')); ?></option>
                <?php endforeach; ?>
              </select>
              <?php echo fe($errors, 'kode_dokter'); ?>
              <div class="form-text text-danger" id="infoDokterKosong" style="<?php echo ($form['pelayanan_id'] > 0 && !$dokterTersedia) ? '' : 'display:none;'; ?>"><?php echo e(PESAN_DOKTER_BELUM_ADA); ?></div>
              <div class="form-text">Pilih dokter bila tersedia lebih dari satu; bila hanya satu, otomatis terpilih.</div>
            </div>
          </div>
          <script>
          (function () {
            var peta = <?php echo json_encode($petaDokter, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
            var selPl = document.getElementById('f_pelayanan_id'), selDk = document.getElementById('f_kode_dokter'), kosong = document.getElementById('infoDokterKosong');
            function isi() {
              var daftar = peta[selPl.value] || [], lama = selDk.value;
              selDk.innerHTML = '';
              var o0 = document.createElement('option'); o0.value = '';
              o0.textContent = !selPl.value ? 'Pilih jenis pelayanan terlebih dahulu' : (daftar.length ? 'Pilih dokter' : '-');
              selDk.appendChild(o0);
              daftar.forEach(function (d) {
                var o = document.createElement('option'); o.value = d.id; o.textContent = d.nama + (d.kategori ? ' (' + d.kategori + ')' : '');
                if (daftar.length === 1 || d.id === lama) o.selected = true;
                selDk.appendChild(o);
              });
              kosong.style.display = (selPl.value && daftar.length === 0) ? '' : 'none';
            }
            selPl.addEventListener('change', isi);
          })();
          </script>
          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-ticket-perforated"></i> Daftarkan &amp; Buat Nomor Antrean</button>
            <a href="index.php" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
