<?php
require __DIR__ . '/../../../layouts/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
  <h4 class="page-title mb-0"><i class="bi bi-receipt"></i> Detail Pembayaran</h4>
  <div class="d-flex gap-2">
    <?php if ($pb['status_pembayaran'] === 'Belum Lunas'): ?>
      <a href="edit.php?id=<?php echo $pb['id']; ?>" class="btn btn-primary btn-sm"><i class="bi bi-cash-coin"></i> Kelola / Terima Pembayaran</a>
    <?php endif; ?>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Cetak</button>
    <a href="struk.php?id=<?php echo $pb['id']; ?>" target="_blank" class="btn btn-outline-primary btn-sm">🖨️ Cetak Struk</a>
    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
  </div>
</div>

<div class="invoice-print-only">
  <div class="invoice-box">
    <div class="invoice-header">
      <div class="invoice-brand">
        <img class="invoice-logo" src="<?php echo ASSET_URL; ?>images/logo.png" alt="<?php echo e(APP_NAME); ?>">
        <div>
          <div class="invoice-clinic-name"><?php echo e(APP_NAME); ?></div>
          <div class="invoice-clinic-addr">Jl. Kesehatan No. 1, Kota Anda &middot; (021) 000-0000</div>
        </div>
      </div>
      <div class="invoice-meta">
        <div class="invoice-title">INVOICE</div>
        <div>No. <strong><?php echo e($pb['no_transaksi']); ?></strong></div>
        <div>Tanggal: <strong><?php echo formatTanggal($pb['tanggal'], true); ?></strong></div>
        <div class="mt-1">
          <span class="badge text-bg-<?php echo $pb['status_pembayaran'] === 'Lunas' ? 'success' : 'warning'; ?>"><?php echo mb_strtoupper(e($pb['status_pembayaran'])); ?></span>
        </div>
      </div>
    </div>

    <div class="invoice-billto">
      <div>
        <div class="invoice-section-label">Ditagihkan Kepada</div>
        <div class="fw-semibold"><?php echo e($pb['nama_pasien']); ?></div>
        <div class="text-muted small">No. RM: <?php echo e($pb['no_rm']); ?></div>
      </div>
      <div class="text-md-end">
        <div class="invoice-section-label">Detail Kunjungan</div>
        <div class="small">Pelayanan: <strong><?php echo e($pb['nama_pelayanan']); ?></strong></div>
        <div class="small">Dokter: <strong><?php echo e($pb['nama_dokter'] ?: '-'); ?></strong></div>
        <div class="small">Penjamin: <strong><?php echo e($pb['jenis_penjamin']); ?></strong><?php if ($pb['jenis_penjamin'] === 'BPJS'): ?> (ditanggung, Rp0)<?php endif; ?></div>
        <div class="small">Tgl. Kunjungan: <strong><?php echo formatTanggal($pb['tanggal_kunjungan']); ?></strong></div>
        <div class="small">Metode Bayar: <strong><?php echo e($pb['metode_pembayaran']); ?></strong></div>
      </div>
    </div>
  </div>

  <div class="invoice-box">
    <div class="invoice-section-label mb-2"><i class="bi bi-cash-stack"></i> Rincian Biaya</div>
    <table class="table table-sm invoice-items-table mb-0">
      <thead>
        <tr><th>Deskripsi</th><th class="text-center">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr>
      </thead>
      <tbody>
      <?php if (empty($invoiceItems)): ?>
        <tr><td colspan="4" class="text-center text-muted py-3">Belum ada rincian biaya</td></tr>
      <?php else: foreach ($invoiceItems as $it): ?>
        <tr>
          <td><?php echo e($it['nama']); ?></td>
          <td class="text-center"><?php echo e((string)$it['qty']); ?></td>
          <td class="text-end"><?php echo formatRupiah($it['harga']); ?></td>
          <td class="text-end"><?php echo formatRupiah($it['subtotal']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
      <tfoot>
        <tr class="invoice-total-row">
          <td colspan="3" class="text-end fw-bold">TOTAL</td>
          <td class="text-end fw-bold fs-5"><?php echo formatRupiah($pb['total']); ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <div class="invoice-footer">
    <div>Terima kasih atas kepercayaan Anda menggunakan layanan <?php echo e(APP_NAME); ?>.</div>
    <div class="invoice-signature">
      <div class="invoice-signature-box">
        <div class="mb-5">Kasir</div>
        <div>(<?php echo e($_SESSION['nama'] ?? '-'); ?>)</div>
      </div>
      <div class="invoice-signature-box">
        <div class="mb-5">Pasien</div>
        <div>(<?php echo e($pb['nama_pasien']); ?>)</div>
      </div>
    </div>
  </div>
</div>

<div class="card mb-3 no-print">
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-3"><div class="text-muted small">No. RM</div><div class="fw-semibold"><?php echo e($pb['no_rm']); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Nama Pasien</div><div class="fw-semibold"><?php echo e($pb['nama_pasien']); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Pelayanan</div><div class="fw-semibold"><?php echo e($pb['nama_pelayanan']); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Dokter</div><div class="fw-semibold"><?php echo e($pb['nama_dokter'] ?: '-'); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Penjamin</div><div class="fw-semibold"><?php echo e($pb['jenis_penjamin']); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Tanggal Kunjungan</div><div class="fw-semibold"><?php echo formatTanggal($pb['tanggal_kunjungan']); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">No. Transaksi</div><div class="fw-semibold"><?php echo e($pb['no_transaksi']); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Tanggal Pembayaran</div><div class="fw-semibold"><?php echo formatTanggal($pb['tanggal'], true); ?></div></div>
      <div class="col-md-3"><div class="text-muted small">Metode</div><div class="fw-semibold"><?php echo e($pb['metode_pembayaran']); ?></div></div>
      <?php if (!empty($pb['catatan'])): ?><div class="col-12"><div class="text-muted small">Catatan pembayaran</div><div><?php echo e($pb['catatan']); ?></div></div><?php endif; ?>
      <div class="col-md-3"><div class="text-muted small">Status</div><div><span class="badge text-bg-<?php echo $pb['status_pembayaran'] === 'Lunas' ? 'success' : 'warning'; ?>"><?php echo e($pb['status_pembayaran']); ?></span></div></div>
    </div>
  </div>
</div>

<?php if (!empty($riwayatRawatInap)): ?>
<div class="card mb-3 no-print">
  <div class="card-header bg-white fw-semibold"><i class="bi bi-hospital"></i> Riwayat Rawat Inap</div>
  <div class="card-body table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Kamar</th><th>Tanggal Masuk</th><th>Tanggal Keluar</th></tr></thead>
      <tbody>
      <?php foreach ($riwayatRawatInap as $ri): ?>
        <tr>
          <td><?php echo e($ri['kamar']); ?></td>
          <td><?php echo formatTanggal($ri['tanggal_masuk']); ?></td>
          <td><?php echo $ri['tanggal_keluar'] ? formatTanggal($ri['tanggal_keluar']) : '<span class="badge text-bg-danger">Masih Dirawat</span>'; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($rincianObat)): ?>
<div class="card mb-3 no-print">
  <div class="card-header bg-white fw-semibold"><i class="bi bi-capsule"></i> Rincian Obat (Resep)</div>
  <div class="card-body table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Obat</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th><th>Status Resep</th></tr></thead>
      <tbody>
      <?php foreach ($rincianObat as $ro): ?>
        <tr>
          <td><?php echo e($ro['nama_obat']); ?></td>
          <td><?php echo e(labelJumlah($ro['jumlah'], $ro['satuan'])); ?></td>
          <td><?php echo formatRupiahDesimal($ro['harga']); ?> <span class="small text-muted">/ <?php echo e($ro['satuan']); ?></span></td>
          <td><?php echo formatRupiah($ro['subtotal']); ?></td>
          <td><span class="badge text-bg-<?php echo ['Dibuat'=>'warning','Diproses'=>'info','Selesai'=>'success','Dibatalkan'=>'secondary'][$ro['status_resep']] ?? 'secondary'; ?>"><?php echo e($ro['status_resep']); ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card no-print">
  <div class="card-header bg-white fw-semibold"><i class="bi bi-cash-stack"></i> Rincian Biaya</div>
  <div class="card-body">
    <table class="table table-sm mb-0">
      <tbody>
        <tr><td>Biaya Pelayanan</td><td class="text-end"><?php echo formatRupiah($pb['biaya_pemeriksaan']); ?></td></tr>
        <tr><td>Biaya Tindakan</td><td class="text-end"><?php echo formatRupiah($pb['biaya_tindakan']); ?></td></tr>
        <tr><td>Biaya Lainnya</td><td class="text-end"><?php echo formatRupiah($pb['biaya_lainnya']); ?></td></tr>
        <tr><td>Biaya Obat</td><td class="text-end"><?php echo formatRupiah($pb['biaya_obat']); ?></td></tr>
        <tr><td>Biaya Rawat Inap</td><td class="text-end"><?php echo formatRupiah($pb['biaya_rawat_inap']); ?></td></tr>
        <tr class="table-light fw-bold fs-5"><td>Total</td><td class="text-end"><?php echo formatRupiah($pb['total']); ?></td></tr>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../../layouts/footer.php'; ?>
