<?php
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Struk Pembayaran <?php echo e($noStruk); ?> - <?php echo e(APP_NAME); ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
  :root {
    --clinic-blue: #1565c0;
    --clinic-blue-dark: #0d47a1;
    --clinic-border: #e5eaf1;
    --clinic-muted: #6b7280;
  }
  * { box-sizing: border-box; }
  body {
    background: #eef1f6;
    font-family: "Segoe UI", Roboto, -apple-system, sans-serif;
    color: #1f2430;
    margin: 0;
    padding: 24px 12px;
  }
  .toolbar {
    max-width: 340px;
    margin: 0 auto 14px;
    display: flex;
    gap: 8px;
  }
  .toolbar button, .toolbar a {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: .5rem .75rem;
    border-radius: .5rem;
    border: 1px solid var(--clinic-blue);
    background: #fff;
    color: var(--clinic-blue-dark);
    font-size: .85rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
  }
  .toolbar button.primary { background: var(--clinic-blue); color: #fff; }

  .struk {
    max-width: 340px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid var(--clinic-border);
    border-radius: .5rem;
    box-shadow: 0 2px 10px rgba(20,40,80,.08);
    padding: 18px 16px;
    font-size: .82rem;
    line-height: 1.45;
  }
  .struk-center { text-align: center; }
  .struk-logo {
    width: 48px; height: 48px;
    border-radius: 50%;
    object-fit: contain;
    margin: 0 auto 6px;
  }
  .struk-clinic-name { font-weight: 700; font-size: 1rem; color: var(--clinic-blue-dark); }
  .struk-clinic-addr { font-size: .7rem; color: var(--clinic-muted); margin-top: 2px; }

  .struk-divider { border: none; border-top: 1px dashed #b9c2d0; margin: 12px 0; }
  .struk-title { text-align: center; font-weight: 700; letter-spacing: .05em; font-size: .88rem; margin-bottom: 4px; }

  .struk-row { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 2px; }
  .struk-row .label { color: var(--clinic-muted); }
  .struk-row .value { font-weight: 600; text-align: right; }

  .struk-items table { width: 100%; border-collapse: collapse; font-size: .8rem; }
  .struk-items td { padding: 3px 0; vertical-align: top; }
  .struk-items td.amount { text-align: right; white-space: nowrap; }

  .struk-total-row { display: flex; justify-content: space-between; font-weight: 700; font-size: 1.02rem; margin-top: 6px; }

  .struk-status {
    text-align: center;
    font-weight: 700;
    letter-spacing: .06em;
    padding: 6px 8px;
    border-radius: .4rem;
    margin: 10px 0;
    font-size: .85rem;
  }
  .struk-status.lunas { background: #e6f4ea; color: #1e7e34; }
  .struk-status.belum { background: #fff4e5; color: #b45309; }

  .struk-footer { text-align: center; margin-top: 12px; font-size: .78rem; color: var(--clinic-muted); }
  .struk-footer .thanks { font-weight: 600; color: #1f2430; margin-bottom: 2px; }

  @media print {
    @page { margin: 0; size: auto; }
    html, body { background: #fff !important; padding: 0 !important; margin: 0 !important; }
    .toolbar { display: none !important; }
    .struk {
      max-width: 80mm;
      width: 80mm;
      margin: 0 auto;
      border: none;
      box-shadow: none;
      border-radius: 0;
      padding: 8mm 4mm;
    }
  }

  /* Versi A4: saat class ini aktif (dipilih dari toolbar), struk dibuat lebih lebar & rapi untuk kertas biasa */
  body.mode-a4 .struk { max-width: 480px; padding: 28px 32px; font-size: .9rem; }
  @media print {
    body.mode-a4 .struk { max-width: 100%; width: 100%; padding: 18mm; }
  }
</style>
</head>
<body>

<div class="toolbar">
  <button type="button" class="primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
  <button type="button" onclick="document.body.classList.toggle('mode-a4')"><i class="bi bi-file-earmark"></i> Mode A4</button>
  <a href="detail.php?id=<?php echo $pb['id']; ?>"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="struk">
  <div class="struk-center">
    <img class="struk-logo" src="<?php echo ASSET_URL; ?>images/logo.png" alt="<?php echo e(APP_NAME); ?>">
    <div class="struk-clinic-name"><?php echo mb_strtoupper(e(APP_NAME)); ?></div>
    <div class="struk-clinic-addr">Jl. Kesehatan No. 1, Kota Anda &middot; (021) 000-0000</div>
  </div>

  <hr class="struk-divider">
  <div class="struk-title">BUKTI PEMBAYARAN</div>

  <div class="struk-row"><span class="label">No. Pembayaran</span><span class="value"><?php echo e($noStruk); ?></span></div>
  <div class="struk-row"><span class="label">Tanggal</span><span class="value"><?php echo formatTanggal($pb['tanggal'], true); ?></span></div>
  <div class="struk-row"><span class="label">Kasir</span><span class="value"><?php echo e($pb['nama_penerima'] ?? ($_SESSION['nama'] ?? '-')); ?></span></div>

  <hr class="struk-divider">
  <div class="struk-row"><span class="label">No. RM</span><span class="value"><?php echo e($pb['no_rm']); ?></span></div>
  <div class="struk-row"><span class="label">Nama Pasien</span><span class="value"><?php echo e($pb['nama_pasien']); ?></span></div>
  <div class="struk-row"><span class="label">Jenis Pelayanan</span><span class="value"><?php echo e($pb['nama_pelayanan']); ?></span></div>
  <?php if ($namaDokter): ?><div class="struk-row"><span class="label">Dokter</span><span class="value"><?php echo e($namaDokter); ?></span></div><?php endif; ?>
  <div class="struk-row"><span class="label">Penjamin</span><span class="value"><?php echo e($pb['jenis_penjamin']); ?></span></div>

  <hr class="struk-divider">
  <div class="struk-items">
    <table>
      <?php if ((float)$pb['biaya_pemeriksaan'] > 0): ?>
      <tr><td>Pemeriksaan</td><td class="amount"><?php echo formatRupiah($pb['biaya_pemeriksaan']); ?></td></tr>
      <?php endif; ?>
      <?php if ((float)$pb['biaya_tindakan'] > 0): ?>
      <tr><td>Tindakan</td><td class="amount"><?php echo formatRupiah($pb['biaya_tindakan']); ?></td></tr>
      <?php endif; ?>
      <?php if ((float)$pb['biaya_lainnya'] > 0): ?>
      <tr><td>Lainnya</td><td class="amount"><?php echo formatRupiah($pb['biaya_lainnya']); ?></td></tr>
      <?php endif; ?>
      <?php if ((float)$pb['biaya_obat'] > 0): ?>
      <tr><td>Obat</td><td class="amount"><?php echo formatRupiah($pb['biaya_obat']); ?></td></tr>
      <?php endif; ?>
      <?php if ((float)$pb['biaya_rawat_inap'] > 0): ?>
      <tr><td>Rawat Inap</td><td class="amount"><?php echo formatRupiah($pb['biaya_rawat_inap']); ?></td></tr>
      <?php endif; ?>
      <?php if ($bpjs): ?>
      <tr><td colspan="2" class="text-muted">Seluruh biaya ditanggung BPJS</td></tr>
      <?php elseif ((float)$pb['biaya_pemeriksaan'] <= 0 && (float)$pb['biaya_obat'] <= 0 && (float)$pb['biaya_rawat_inap'] <= 0): ?>
      <tr><td colspan="2" class="text-muted">Belum ada rincian biaya</td></tr>
      <?php endif; ?>
    </table>
  </div>
  <hr class="struk-divider">

  <div class="struk-total-row"><span>TOTAL</span><span><?php echo formatRupiah($pb['total']); ?></span></div>

  <?php if ($lunas): ?>
  <div class="struk-row mt-2"><span class="label">Metode Pembayaran</span><span class="value"><?php echo e($pb['metode_pembayaran']); ?></span></div>
  <div class="struk-row"><span class="label">Dibayar</span><span class="value"><?php echo formatRupiah($pb['jumlah_dibayar']); ?></span></div>
  <div class="struk-row"><span class="label">Kembalian</span><span class="value"><?php echo formatRupiah($pb['kembalian']); ?></span></div>
  <div class="struk-row"><span class="label">Waktu Bayar</span><span class="value"><?php echo formatTanggal($pb['waktu_bayar'], true); ?></span></div>
  <?php endif; ?>

  <div class="struk-status <?php echo $lunas ? 'lunas' : 'belum'; ?>">
    STATUS: <?php echo $lunas ? 'LUNAS' : 'BELUM LUNAS'; ?>
  </div>

  <div class="struk-footer">
    <div class="thanks">Terima kasih</div>
    <div>Atas kunjungan Anda</div>
    <div style="margin-top:6px;"><?php echo e(APP_NAME); ?></div>
  </div>
</div>

</body>
</html>
