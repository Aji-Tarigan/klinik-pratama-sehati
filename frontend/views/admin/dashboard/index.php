<?php
require __DIR__ . '/../../../layouts/header.php';

$jamSekarang = (int)date('H');
if ($jamSekarang < 11) $sapaan = 'Selamat Pagi';
elseif ($jamSekarang < 15) $sapaan = 'Selamat Siang';
elseif ($jamSekarang < 18) $sapaan = 'Selamat Sore';
else $sapaan = 'Selamat Malam';
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
  <div>
    <h4 class="page-title mb-1"><?php echo $sapaan; ?>, <?php echo e($_SESSION['nama']); ?> <span style="font-size:1.2rem;">👋</span></h4>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="../pendaftaran/tambah.php" class="btn btn-primary"><i class="bi bi-clipboard-plus"></i> Pendaftaran Baru</a>
    <a href="../pasien/tambah.php" class="btn btn-outline-primary"><i class="bi bi-person-plus"></i> Pasien Baru</a>
  </div>
</div>
<script>
  (function(){
    var hariList=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    var bulanList=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var d=new Date();
    var el=document.getElementById('liveDateFull');
    if (el) el.textContent = hariList[d.getDay()]+', '+d.getDate()+' '+bulanList[d.getMonth()]+' '+d.getFullYear();
  })();
</script>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg">
    <div class="stat-card stat-blue">
      <div class="d-flex align-items-center gap-3 mb-2">
        <div class="stat-icon"><i class="bi bi-people"></i></div>
        <div class="stat-label">Total Pasien</div>
      </div>
      <div class="stat-value"><?php echo $totalPasien; ?></div>
      <div class="stat-trend <?php echo $trenPasien['dir']; ?>"><i class="bi bi-arrow-<?php echo $trenPasien['dir'] === 'down' ? 'down' : 'up'; ?>"></i> <?php echo $trenPasien['text']; ?></div>
    </div>
  </div>
  <div class="col-6 col-lg">
    <div class="stat-card stat-teal">
      <div class="d-flex align-items-center gap-3 mb-2">
        <div class="stat-icon"><i class="bi bi-clipboard-plus"></i></div>
        <div class="stat-label">Pasien Hari Ini</div>
      </div>
      <div class="stat-value"><?php echo $pasienHariIni; ?></div>
      <div class="stat-trend <?php echo $trenPasienHariIni['dir']; ?>"><i class="bi bi-arrow-<?php echo $trenPasienHariIni['dir'] === 'down' ? 'down' : 'up'; ?>"></i> <?php echo $trenPasienHariIni['text']; ?></div>
    </div>
  </div>
  <div class="col-6 col-lg">
    <div class="stat-card stat-purple">
      <div class="d-flex align-items-center gap-3 mb-2">
        <div class="stat-icon"><i class="bi bi-heart-pulse"></i></div>
        <div class="stat-label">Pemeriksaan Hari Ini</div>
      </div>
      <div class="stat-value"><?php echo $pemeriksaanHariIni; ?></div>
      <div class="stat-trend <?php echo $trenPemeriksaan['dir']; ?>"><i class="bi bi-arrow-<?php echo $trenPemeriksaan['dir'] === 'down' ? 'down' : 'up'; ?>"></i> <?php echo $trenPemeriksaan['text']; ?></div>
    </div>
  </div>
  <div class="col-6 col-lg">
    <div class="stat-card stat-orange">
      <div class="d-flex align-items-center gap-3 mb-2">
        <div class="stat-icon"><i class="bi bi-hospital"></i></div>
        <div class="stat-label">Pasien Rawat Inap</div>
      </div>
      <div class="stat-value"><?php echo $rawatInapAktif; ?></div>
      <div class="stat-trend neutral"><i class="bi bi-door-open"></i> <?php echo $rawatInapMasukHariIni; ?> masuk hari ini</div>
    </div>
  </div>
  <div class="col-12 col-lg">
    <div class="stat-card stat-green">
      <div class="d-flex align-items-center gap-3 mb-2">
        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
        <div class="stat-label">Pendapatan Hari Ini</div>
      </div>
      <div class="stat-value" style="font-size:1.25rem;"><?php echo formatRupiah($pendapatanHariIni); ?></div>
      <div class="stat-trend <?php echo $trenPendapatan['dir']; ?>"><i class="bi bi-arrow-<?php echo $trenPendapatan['dir'] === 'down' ? 'down' : 'up'; ?>"></i> <?php echo $trenPendapatan['text']; ?></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <?php echo statCard('Pendaftaran Hari Ini', $pendaftaranHariIni, 'bi-clipboard-plus', 'blue'); ?>
  <?php echo statCard('Menunggu Pengkajian', $menungguPengkajian, 'bi-hourglass-split', 'orange'); ?>
  <?php echo statCard('Menunggu Dokter', $menungguDokter, 'bi-person-badge', 'purple'); ?>
  <?php echo statCard('Resep Belum Diproses', $resepBelumDiproses, 'bi-prescription2', 'teal'); ?>
  <?php echo statCard('Belum Lunas (' . formatRupiah($belumLunasNominal) . ')', $belumLunasJml, 'bi-wallet2', 'red'); ?>
  <?php echo statCard('Pasien Bulan Ini', $pasienBulanIniUnik, 'bi-people', 'green'); ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-5">
    <div class="card section-card h-100">
      <div class="card-header">
        <div class="section-title"><span class="section-icon" style="background:#e7f1fd;color:#1565c0;"><i class="bi bi-people"></i></span> Pasien Hari Ini</div>
        <a href="../pendaftaran/index.php" class="see-all">Lihat Semua</a>
      </div>
      <div class="card-body table-responsive" style="max-height:340px; overflow-y:auto;">
        <table class="table table-sm table-hover mb-0">
          <thead><tr><th>No</th><th>No RM</th><th>Pasien</th><th>Pelayanan</th><th>Status</th><th>Penjamin</th></tr></thead>
          <tbody>
          <?php if (empty($pasienHariIniList)): ?>
            <tr><td colspan="6" class="text-center text-muted py-3">Belum ada pendaftaran hari ini</td></tr>
          <?php else: $no = 1; foreach ($pasienHariIniList as $r): ?>
            <tr>
              <td><?php echo $no++; ?></td>
              <td><?php echo e($r['no_rm']); ?></td>
              <td><?php echo e($r['nama']); ?></td>
              <td><?php echo e($r['nama_pelayanan']); ?></td>
              <td><?php echo badgeStatusPelayanan($r['status_pelayanan']); ?></td>
              <td><?php echo e($r['jenis_penjamin']); ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-3">
    <div class="card section-card h-100">
      <div class="card-header">
        <div class="section-title"><span class="section-icon" style="background:#e7f1fd;color:#1565c0;"><i class="bi bi-bar-chart"></i></span> Status Pelayanan</div>
      </div>
      <div class="card-body">
        <?php foreach ($statusRingkas as $status => $jumlah): $meta = $statusMeta[$status]; ?>
          <div class="status-row">
            <div class="status-label">
              <span class="status-dot" style="background:<?php echo $meta['color']; ?>;"><i class="bi <?php echo $meta['icon']; ?>"></i></span>
              <?php echo e($status); ?>
            </div>
            <span class="status-count" style="background:<?php echo $meta['color']; ?>;"><?php echo $jumlah; ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card section-card h-100">
      <div class="card-header">
        <div class="section-title"><span class="section-icon" style="background:#fdeaea;color:#d32f2f;"><i class="bi bi-hospital"></i></span> Rawat Inap Aktif</div>
        <a href="../rawat_inap/index.php" class="see-all">Lihat Semua</a>
      </div>
      <div class="card-body table-responsive" style="max-height:340px; overflow-y:auto;">
        <table class="table table-sm mb-0">
          <thead><tr><th>No RM</th><th>Pasien</th><th>Kamar</th><th>Masuk</th></tr></thead>
          <tbody>
          <?php if (empty($rawatInapList)): ?>
            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada pasien rawat inap</td></tr>
          <?php else: foreach ($rawatInapList as $r): ?>
            <tr>
              <td><?php echo e($r['no_rm']); ?></td>
              <td><?php echo e($r['nama']); ?></td>
              <td><span class="badge text-bg-danger"><?php echo e($r['kamar']); ?></span></td>
              <td><?php echo formatTanggal($r['tanggal_masuk']); ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card section-card h-100">
      <div class="card-header">
        <div class="section-title"><span class="section-icon" style="background:#e3f8ea;color:#2e7d32;"><i class="bi bi-cash-stack"></i></span> Pembayaran Hari Ini</div>
        <a href="../pembayaran/index.php" class="see-all">Lihat Semua</a>
      </div>
      <div class="card-body table-responsive" style="max-height:300px; overflow-y:auto;">
        <table class="table table-sm table-hover mb-0">
          <thead><tr><th>No</th><th>Pasien</th><th>Total</th><th>Metode</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (empty($pembayaranHariIniList)): ?>
            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pembayaran hari ini</td></tr>
          <?php else: $no = 1; foreach ($pembayaranHariIniList as $r): ?>
            <tr>
              <td><?php echo $no++; ?></td>
              <td><?php echo e($r['nama']); ?><div class="text-muted small"><?php echo e($r['nama_pelayanan']); ?></div></td>
              <td><?php echo formatRupiah($r['total']); ?></td>
              <td><?php echo e($r['metode_pembayaran']); ?></td>
              <td><span class="badge text-bg-<?php echo $r['status_pembayaran'] === 'Lunas' ? 'success' : 'warning'; ?>"><?php echo e($r['status_pembayaran']); ?></span></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card section-card h-100">
      <div class="card-header">
        <div class="section-title"><span class="section-icon" style="background:#f1e9fc;color:#7b1fa2;"><i class="bi bi-graph-up"></i></span> Ringkasan Kunjungan &amp; Pendapatan</div>
        <form method="GET" id="formRentang">
          <select name="rentang" class="form-select form-select-sm" onchange="document.getElementById('formRentang').submit()" style="width:auto;">
            <option value="7" <?php echo $rentang === 7 ? 'selected' : ''; ?>>7 Hari Terakhir</option>
            <option value="14" <?php echo $rentang === 14 ? 'selected' : ''; ?>>14 Hari Terakhir</option>
            <option value="30" <?php echo $rentang === 30 ? 'selected' : ''; ?>>30 Hari Terakhir</option>
          </select>
        </form>
      </div>
      <div class="card-body">
        <div class="chart-box" style="height:260px;"><canvas id="chartRingkasan"></canvas></div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  new Chart(document.getElementById('chartRingkasan'), {
    type: 'line',
    data: {
      labels: <?php echo json_encode($labelHari); ?>,
      datasets: [
        { label: 'Jumlah Pasien', data: <?php echo json_encode($dataPasien); ?>, borderColor: '#1565c0', backgroundColor: 'rgba(21,101,192,.12)', fill: true, tension: .35, yAxisID: 'y' },
        { label: 'Pendapatan (Juta)', data: <?php echo json_encode($dataPendapatan); ?>, borderColor: '#00b8a9', backgroundColor: 'rgba(0,184,169,.12)', fill: true, tension: .35, yAxisID: 'y1' }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'top', align: 'end', labels: { boxWidth: 10, font: { size: 11 } } } },
      scales: {
        y:  { beginAtZero: true, position: 'left' },
        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
      }
    }
  });
});
</script>

<div class="row g-3 mb-3">
  <div class="col-lg-5">
    <div class="card section-card h-100">
      <div class="card-header"><div class="section-title"><span class="section-icon" style="background:#e7f1fd;color:#1565c0;"><i class="bi bi-pie-chart"></i></span> Kunjungan per Pelayanan (Bulan Ini)</div></div>
      <div class="card-body"><div class="chart-box" style="height:240px;"><canvas id="chartPelayananAdmin"></canvas></div>
        <?php if (!$perPelayananBulan): ?><div class="text-muted text-center small">Belum ada kunjungan bulan ini</div><?php endif; ?></div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var el = document.getElementById('chartPelayananAdmin');
  <?php if ($perPelayananBulan): ?>
  new Chart(el, { type: 'doughnut',
    data: { labels: <?php echo json_encode(array_column($perPelayananBulan, 'nama')); ?>, datasets: [{ data: <?php echo json_encode(array_map('intval', array_column($perPelayananBulan, 'jml'))); ?>, backgroundColor: ['#1565c0','#00b8a9','#7b1fa2','#f57c00','#2e7d32','#d81b60'] }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } } } } });
  <?php endif; ?>
});
</script>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
