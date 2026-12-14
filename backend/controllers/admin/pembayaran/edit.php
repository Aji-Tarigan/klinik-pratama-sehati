<?php
/** Kelola tagihan: ubah rincian biaya (selama Belum Lunas) dan konfirmasi penerimaan pembayaran. */

$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

function muatTagihan($db, $id)
{
    $stmt = $db->prepare("
      SELECT " . SQL_TAGIHAN_KOLOM . ", pd.status_pendaftaran AS status_pelayanan, pd.no_antrean, pd.jenis_penjamin, p.nama_pasien AS nama_pasien, p.no_rm, pl.nama_terapi AS nama_pelayanan, u.nama AS nama_penerima
      FROM " . SQL_TAGIHAN_FROM . "
      JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran
      JOIN pasien p ON p.no_rm = pd.no_rm
      JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
      LEFT JOIN karyawan u ON u.kode_karyawan = pb.kode_admin
      WHERE t.id_tagihan = ? AND t.status_tagihan <> 'Draft'");
    $stmt->execute([$id]);
    return $stmt->fetch();
}
$pb = muatTagihan($db, $id);
if (!$pb) { flash('danger', 'Data pembayaran tidak ditemukan.'); redirect('admin/pembayaran/index.php'); }
// Tagihan Belum Lunas mengikuti data master terbaru (harga obat, harga kamar, tarif pelayanan, lama menginap)
if ($pb['status_pembayaran'] === 'Belum Lunas') { segarkanBiayaObat($pb['pendaftaran_id']); $pb = muatTagihan($db, $id); }
$bpjs = $pb['jenis_penjamin'] === 'BPJS';   // BPJS: seluruh biaya Rp0

$errors = [];
$isi = ['biaya_lainnya' => (string)(int)$pb['biaya_lainnya'], 'jumlah_dibayar' => null, 'metode_pembayaran' => '', 'catatan' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $aksi = $_POST['aksi'] ?? '';
    $ok = false; $pesan = null;
    if ($aksi === 'rincian') {
        // Hanya biaya lainnya yang diinput manual. Tarif pelayanan, tindakan, harga obat, dan biaya kamar otomatis
        // dari data master (input apa pun untuk itu diabaikan). Pasien BPJS: biaya lainnya tidak dapat diisi.
        $isi['biaya_lainnya'] = trim((string)($_POST['biaya_lainnya'] ?? ''));
        [$nLain, $g2] = v_nominal($isi['biaya_lainnya'], 'Biaya lainnya', true);
        tambahGalat($errors, 'biaya_lainnya', $g2);
        if (!$errors) [$ok, $pesan] = perbaruiRincianTagihan($id, $nLain);
    } elseif ($aksi === 'terima') {
        $isi['jumlah_dibayar'] = trim((string)($_POST['jumlah_dibayar'] ?? ''));
        $isi['metode_pembayaran'] = (string)($_POST['metode_pembayaran'] ?? '');
        $isi['catatan'] = trim((string)($_POST['catatan'] ?? ''));
        tambahGalat($errors, 'catatan', v_teks($isi['catatan'], 'Catatan', false, 0, 255));
        if ($bpjs) {   // BPJS: metode & jumlah ditetapkan sistem (BPJS, Rp0)
            $isi['metode_pembayaran'] = METODE_BPJS; $nBayar = 0.0;
        } else {
            tambahGalat($errors, 'metode_pembayaran', v_pilihan($isi['metode_pembayaran'], 'Metode pembayaran', METODE_BAYAR));
            [$nBayar, $g3] = v_nominal($isi['jumlah_dibayar'], 'Jumlah dibayar', true);
            tambahGalat($errors, 'jumlah_dibayar', $g3);
        }
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) {
                flash('warning', 'Konfirmasi pembayaran ini sudah diproses sebelumnya. Tidak ada pembayaran ganda yang dibuat.');
                redirect('admin/pembayaran/edit.php?id=' . $id);
            }
            [$ok, $pesan] = terimaPembayaran($id, $isi['metode_pembayaran'], $nBayar, (string)$_SESSION['user_id'], $isi['catatan']);
        }
    } else {
        $errors[] = 'Aksi tidak dikenal.';
    }
    if ($ok) {
        flash('success', $pesan);
        redirect($aksi === 'terima' ? 'admin/pembayaran/detail.php?id=' . $id : 'admin/pembayaran/edit.php?id=' . $id);
    }
    if ($pesan !== null) $errors[$aksi === 'terima' ? 'jumlah_dibayar' : 'biaya_lainnya'] = $pesan;
    $pb = muatTagihan($db, $id);
}

$lunas = $pb['status_pembayaran'] === 'Lunas';
$rincian = ambilRincianTagihan($id, $pb['pendaftaran_id']);   // satu baris per komponen biaya
$namaDokter = namaDokterPendaftaran($pb['pendaftaran_id']);
$totalSekarang = totalTagihan($pb);
$pageTitle = 'Kelola Pembayaran'; $activeMenu = 'pembayaran';
