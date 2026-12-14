<?php
/**
 * Kop cetak (letterhead) untuk seluruh halaman Laporan.
 * Hanya tampil saat dicetak / Save as PDF (disembunyikan di layar biasa),
 * supaya hasil cetak terlihat profesional (bukan hanya tabel polos)
 * dan tidak bergantung pada header/footer bawaan browser.
 *
 * Variabel opsional yang akan dipakai bila tersedia di scope pemanggil:
 * $pageTitle     - judul laporan (mis. "Laporan Pembayaran")
 * $awal, $akhir  - rentang tanggal filter yang sedang aktif
 */
$judulCetak = $pageTitle ?? 'Laporan';
$periodeAwal  = $awal  ?? null;
$periodeAkhir = $akhir ?? null;
?>
<div class="print-letterhead">
  <img class="print-logo" src="<?php echo ASSET_URL; ?>images/logo.png" alt="<?php echo e(APP_NAME); ?>">
  <div class="print-clinic-name"><?php echo e(APP_NAME); ?></div>
</div>
<hr class="print-header-divider">
<div class="print-meta-row">
  <div class="print-meta-title"><?php echo mb_strtoupper(e($judulCetak)); ?></div>
  <div class="print-meta-info">
    <?php if ($periodeAwal && $periodeAkhir): ?>
      <div>Periode:<br><?php echo formatTanggal($periodeAwal); ?> s/d <?php echo formatTanggal($periodeAkhir); ?></div>
    <?php endif; ?>
    <div class="mt-1">Dicetak oleh:<br><?php echo e($_SESSION['nama'] ?? '-'); ?></div>
  </div>
</div>
<hr class="print-header-divider">
