<?php
require __DIR__ . '/../../../layouts/header.php';
?>

<?php
$jamSekarang = (int)date('H');
if ($jamSekarang < 11) $sapaan = 'Selamat Pagi';
elseif ($jamSekarang < 15) $sapaan = 'Selamat Siang';
elseif ($jamSekarang < 18) $sapaan = 'Selamat Sore';
else $sapaan = 'Selamat Malam';
?>
<h4 class="page-title mb-1"><i class="bi bi-speedometer2"></i> Dashboard Pemilik <span style="font-size:1.1rem;">👋</span></h4>
<p class="text-muted small mb-3"><?php echo $sapaan; ?>, <?php echo e($_SESSION['nama']); ?> — pantau performa klinik Anda secara menyeluruh di sini.</p>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-3">
        <label class="form-label small">Periode</label>
        <select name="periode" class="form-select" onchange="this.form.submit()">
          <option value="harian" <?php echo $periode==='harian'?'selected':''; ?>>Hari Ini</option>
          <option value="mingguan" <?php echo $periode==='mingguan'?'selected':''; ?>>Mingguan</option>
          <option value="bulanan" <?php echo $periode==='bulanan'?'selected':''; ?>>Bulanan</option>
          <option value="tahunan" <?php echo $periode==='tahunan'?'selected':''; ?>>Tahunan</option>
          <option value="custom" <?php echo $periode==='custom'?'selected':''; ?>>Custom</option>
        </select>
      </div>
      <?php if ($periode === 'custom'): ?>
      <div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="awal" class="form-control" value="<?php echo e($awal); ?>" placeholder="Pilih tanggal mulai" title="Pilih tanggal mulai"></div>
      <div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="akhir" class="form-control" value="<?php echo e($akhir); ?>" placeholder="Pilih tanggal akhir" title="Pilih tanggal akhir"></div>
      <?php endif; ?>
      <div class="col-md-3">
        <label class="form-label small">Pelayanan</label>
        <select name="pelayanan" class="form-select" onchange="this.form.submit()">
          <option value="0">Semua Pelayanan</option>
          <?php foreach ($pelayananList as $p): ?>
            <option value="<?php echo $p['id']; ?>" <?php echo $pelayananFilter === (int)$p['id'] ? 'selected' : ''; ?>><?php echo e($p['nama_pelayanan']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel"></i> Terapkan</button></div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="kpi-card d-flex align-items-center gap-3">
      <div class="kpi-icon kpi-icon-blue"><i class="bi bi-people"></i></div>
      <div><div class="kpi-value"><?php echo $kpiPasien; ?></div><div class="kpi-label">Total Pasien</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card d-flex align-items-center gap-3">
      <div class="kpi-icon kpi-icon-purple"><i class="bi bi-heart-pulse"></i></div>
      <div><div class="kpi-value"><?php echo $kpiPemeriksaan; ?></div><div class="kpi-label">Pemeriksaan</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card d-flex align-items-center gap-3">
      <div class="kpi-icon kpi-icon-red"><i class="bi bi-hospital"></i></div>
      <div><div class="kpi-value"><?php echo $kpiRawatInap; ?></div><div class="kpi-label">Rawat Inap</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card d-flex align-items-center gap-3">
      <div class="kpi-icon kpi-icon-green"><i class="bi bi-cash-stack"></i></div>
      <div><div class="kpi-value" style="font-size:1.15rem;"><?php echo formatRupiah($kpiPendapatan); ?></div><div class="kpi-label">Pendapatan</div></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <?php echo statCard('Total Kunjungan', $totalKunjunganP, 'bi-people', 'blue'); ?>
  <?php echo statCard('Pembayaran Belum Lunas (' . formatRupiah($belumLunasNomP) . ')', $belumLunasJmlP, 'bi-wallet2', 'red'); ?>
  <?php echo statCard('Jumlah Resep', $jumlahResepP, 'bi-prescription2', 'teal'); ?>
  <?php echo statCard('Obat Keluar (unit)', $obatKeluarP, 'bi-capsule', 'orange'); ?>
  <?php echo statCard('Obat Hampir Habis / Habis', $obatMenipisP, 'bi-exclamation-triangle', 'purple'); ?>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header bg-white fw-semibold">Tren Jumlah Pasien</div>
      <div class="card-body"><div class="chart-box"><canvas id="chartTren"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header bg-white fw-semibold">Pasien per Pelayanan</div>
      <div class="card-body"><div class="chart-box"><canvas id="chartPelayanan"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header bg-white fw-semibold">Status Pelayanan</div>
      <div class="card-body"><div class="chart-box"><canvas id="chartStatus"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header bg-white fw-semibold">Tren Pendapatan</div>
      <div class="card-body"><div class="chart-box"><canvas id="chartPendapatan"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header bg-white fw-semibold">Kondisi Stok Obat</div>
      <div class="card-body"><div class="chart-box"><canvas id="chartStok"></canvas></div></div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const clinicBlue = '#1565c0';
  const clinicBlueLight = '#90caf9';

  new Chart(document.getElementById('chartTren'), {
    type: 'line',
    data: {
      labels: <?php echo json_encode($trenLabel); ?>,
      datasets: [{ label: 'Pasien', data: <?php echo json_encode($trenData); ?>, borderColor: clinicBlue, backgroundColor: 'rgba(21,101,192,.15)', fill: true, tension: .3 }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
  });

  new Chart(document.getElementById('chartPelayanan'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode($perPelayananLabel); ?>,
      datasets: [{ label: 'Pasien', data: <?php echo json_encode($perPelayananData); ?>, backgroundColor: clinicBlue }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
  });

  new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
      labels: <?php echo json_encode($statusLabel); ?>,
      datasets: [{ data: <?php echo json_encode($statusData); ?>, backgroundColor: ['#ffc107','#0dcaf0','#198754','#dc3545'] }]
    },
    options: { responsive: true, maintainAspectRatio: false }
  });

  new Chart(document.getElementById('chartPendapatan'), {
    type: 'line',
    data: {
      labels: <?php echo json_encode($trenPendapatanLabel); ?>,
      datasets: [{ label: 'Pendapatan', data: <?php echo json_encode($trenPendapatanData); ?>, borderColor: '#198754', backgroundColor: 'rgba(25,135,84,.15)', fill: true, tension: .3 }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
  });

  new Chart(document.getElementById('chartStok'), {
    type: 'bar',
    data: {
      labels: ['Aman', 'Hampir Habis', 'Habis'],
      datasets: [{ data: [<?php echo $stokAman; ?>, <?php echo $stokHampir; ?>, <?php echo $stokHabis; ?>], backgroundColor: ['#198754','#ffc107','#dc3545'] }]
    },
    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
  });
});
</script>

<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
