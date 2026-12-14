#!/usr/bin/env python3
"""
Uji alur lengkap Klinik Pratama Sehati lewat HTTP (server PHP + database kosong hasil impor SQL harus berjalan):

  pasien baru -> pendaftaran -> pengkajian perawat -> pemeriksaan dokter (RME + resep + tindakan)
  -> apoteker proses/serah obat -> tagihan otomatis (harga dari master obat/kamar) -> terima pembayaran -> struk
  -> penjamin BPJS: seluruh biaya Rp0; dropdown dokter pada pendaftaran; biaya kamar = harga/hari x lama menginap
  -> alur RAWAT INAP (kamar, observasi perawat, instruksi & evaluasi dokter, jadwal obat, pulang) -> pembayaran

Pemakaian:  python3 tests/e2e_test.py http://localhost:8080/
Mengubah data (menambah pasien, dsb). Jalankan pada database uji, lalu impor ulang SQL bila perlu.
"""
import re, sys, subprocess, urllib.request, urllib.parse, http.cookiejar, datetime, html

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8080/').rstrip('/') + '/'
DB = 'klinik_pratama_sehati'
NEWPW = 'Sehati#2026'
ok = fail = 0

def sql(q):
    r = subprocess.run(['mysql', '-uroot', '-N', '-B', DB, '-e', q], capture_output=True, text=True)
    if r.returncode: raise Exception(r.stderr)
    return [l.split('\t') for l in r.stdout.strip().splitlines()]
def val(q):
    r = sql(q); return r[0][0] if r else None

def check(name, cond, extra=''):
    global ok, fail
    if cond: ok += 1; print('  ok   ' + name)
    else: fail += 1; print('  GAGAL ' + name + ' ' + str(extra))

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
def new_client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect)
def req(op, url, data=None):
    if not url.startswith('http'): url = BASE + url
    r = urllib.request.Request(url, data=urllib.parse.urlencode(data, doseq=True).encode() if data is not None else None)
    try:
        x = op.open(r, timeout=30); return x.status, x.read().decode('utf-8', 'replace'), x.headers
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', 'replace'), e.headers
def hidden(body):
    d = {}
    for m in re.finditer(r'<input[^>]*type="hidden"[^>]*>', body):
        n = re.search(r'name="([^"]+)"', m.group(0)); v = re.search(r'value="([^"]*)"', m.group(0))
        if n and n.group(1) not in d: d[n.group(1)] = html.unescape(v.group(1) if v else '')
    return d
def post(op, page, data, getpage=None):
    """Ambil halaman (untuk csrf & form_token) lalu kirim POST. Mengembalikan (status, redirect/Body)."""
    s, b, h = req(op, getpage or page)
    f = hidden(b); f.update(data)
    s, b, h = req(op, page, f)
    return s, (h.get('Location') or ''), b
def login(user, pw='sehati123'):
    op = new_client()
    s, b, h = req(op, 'auth/login.php')
    s, b, h = req(op, 'auth/proses_login.php', {'username': user, 'password': pw, 'csrf_token': hidden(b).get('csrf_token', '')})
    loc = h.get('Location') or ''
    if 'wajib=1' in loc:
        s, b, h = req(op, 'profile.php?wajib=1')
        f = hidden(b); f.update({'password_lama': pw, 'password_baru': NEWPW, 'password_konfirmasi': NEWPW})
        req(op, 'profile.php?wajib=1', f)
    return op

today = datetime.date.today().isoformat()
now = datetime.datetime.now().strftime('%Y-%m-%dT%H:%M')
print('== Login semua role')
admin, andi, rina, ani, pemilik = login('admin'), login('dokter.andi'), login('perawat.rina'), login('apoteker.ani'), login('pemilik')
s, b, h = req(admin, 'admin/dashboard/index.php'); check('admin dapat membuka dashboard', s == 200 and 'Dashboard' in b)

print('== Master data: obat, pelayanan, kamar, layanan tambahan')
s, loc, b = post(admin, 'admin/obat/tambah.php', {'nama_obat': 'Ibuprofen', 'jenis': 'Analgesik', 'bentuk': 'Tablet', 'satuan': 'Strip', 'harga_satuan': '7.500', 'stok': '30', 'stok_minimum': '5', 'tanggal_kedaluwarsa': '2028-01-31', 'keterangan': ''})
check('tambah obat -> redirect', s == 302, b[:200]); check('harga obat tersimpan di master obat (7500) & tampil di daftar obat', val("select harga_satuan from obat where nama_obat='Ibuprofen'") == '7500.00' and 'Rp 7.500' in req(admin, 'admin/obat/index.php')[1].replace('\xa0', ' '));
s, loc, b = post(admin, 'admin/obat/tambah.php', {'nama_obat': 'Obat Tanpa Harga', 'jenis': 'Uji', 'bentuk': 'Tablet', 'satuan': 'Strip', 'harga_satuan': '', 'stok': '1', 'stok_minimum': '1', 'tanggal_kedaluwarsa': '2028-01-31', 'keterangan': ''}); check('harga obat wajib diisi', s == 200 and val("select count(*) from obat where nama_obat='Obat Tanpa Harga'") == '0'); check('obat tersimpan + mutasi stok awal', val("select count(*) from obat where nama_obat='Ibuprofen'") == '1' and val("select count(*) from mutasi_obat m join obat o using(kode_obat) where o.nama_obat='Ibuprofen' and m.jenis_mutasi='Masuk'") == '1')
s, loc, b = post(admin, 'admin/kamar/tambah.php', {'nomor_kamar': 'K-09', 'nama_ruangan': 'Kamar Uji', 'kapasitas': '2', 'harga_per_hari': '150000'}); check('tambah kamar + harga per hari di master kamar', s == 302 and val("select concat(kapasitas,'|',harga_per_hari) from kamar where nomor_kamar='K-09'") == '2|150000.00', b[:200])
s, loc, b = post(admin, 'admin/pelayanan/tambah.php', {'nama_terapi': 'Poli Uji', 'kategori': 'Rawat Jalan', 'tarif': '50000', 'keterangan': ''}); check('tambah pelayanan', s == 302 and val("select tarif from pelayanan where nama_terapi='Poli Uji'") == '50000.00', b[:200])
s, loc, b = post(admin, 'admin/karyawan/tambah.php', {'nama': 'Dr. Uji', 'no_hp': '081299990000', 'jabatan': 'Dokter', 'kategori_dokter': 'Dokter Umum', 'pelayanan[]': ['1', '2']})
check('tambah karyawan dokter (+dokter, dokter_pelayanan)', s == 302 and val("select count(*) from dokter d join karyawan k using(kode_karyawan) where k.nama='Dr. Uji'") == '1'
      and val("select count(*) from dokter_pelayanan dp join dokter d on d.kode_karyawan=dp.kode_dokter join karyawan k on k.kode_karyawan=d.kode_karyawan where k.nama='Dr. Uji'") == '2', b[:300])
s, loc, b = post(admin, 'admin/pengguna/tambah.php', {'karyawan_id': val("select kode_karyawan from karyawan where nama='Dr. Uji'"), 'username': 'dokter.uji', 'password': 'rahasia1'})
check('buat akun pengguna dari karyawan', s == 302 and val("select count(*) from karyawan where username='dokter.uji'") == '1', b[:200])
kd_andi = val("select kode_karyawan from karyawan where username='dokter.andi'"); kd_uji = val("select kode_karyawan from karyawan where username='dokter.uji'")
s, loc, b = post(admin, 'admin/pelayanan/sublayanan.php', {'aksi': 'tambah', 'nama': 'Suntik Uji', 'tarif': '20000', 'keterangan': ''}); check('tambah layanan tambahan', val("select count(*) from layanan_tambahan where nama_layanan='Suntik Uji'") == '1', b[:200])

print('== Pasien & pendaftaran rawat jalan')
s, loc, b = post(admin, 'admin/pasien/tambah.php', {'nama_pasien': 'Siti Aminah', 'nik': '3171012345670001', 'tanggal_lahir': '1990-05-17', 'jenis_kelamin': 'P', 'alamat': 'Jl. Melati No. 5 Jakarta', 'no_hp': '081234567890'})
check('tambah pasien', s == 302 and val("select no_rm from pasien where nik='3171012345670001'") == 'RM001', b[:300])
s, loc, b = post(admin, 'admin/pasien/tambah.php', {'nama_pasien': 'Budi Santoso', 'nik': '3171012345670002', 'tanggal_lahir': '1985-01-02', 'jenis_kelamin': 'L', 'alamat': 'Jl. Mawar No. 9 Jakarta', 'no_hp': '081234567891'})
check('No RM berurutan (RM002)', val("select no_rm from pasien where nik='3171012345670002'") == 'RM002')
s, loc, b = post(admin, 'admin/pasien/tambah.php', {'nama_pasien': 'Siti Dobel', 'nik': '3171012345670001', 'tanggal_lahir': '1990-05-17', 'jenis_kelamin': 'P', 'alamat': 'Jl. Melati No. 5 Jakarta', 'no_hp': '081234567890'})
check('NIK ganda ditolak', s == 200 and val("select count(*) from pasien where nik='3171012345670001'") == '1')
s, b, h = req(admin, 'admin/pasien/tambah.php', {'nama_pasien': 'Tanpa CSRF', 'nik': '3171012345679999', 'tanggal_lahir': '1990-01-01', 'jenis_kelamin': 'L', 'alamat': 'Jl. Uji No. 1 Jakarta', 'no_hp': '081200000000', 'csrf_token': 'palsu'})
check('POST dengan token CSRF palsu ditolak (data tidak tersimpan)', val("select count(*) from pasien where nama_pasien='Tanpa CSRF'") == '0')
p1 = val("select no_rm from pasien where no_rm='RM001'"); p2 = val("select no_rm from pasien where no_rm='RM002'")
pl_kia = val("select id_pelayanan from pelayanan where nama_terapi='Poli KIA'")
# dropdown dokter: wajib dipilih dari dokter yang melayani pelayanan (bila >1 dokter wajib memilih)
ndok = int(val("select count(*) from dokter_pelayanan dp join karyawan k on k.kode_karyawan=dp.kode_dokter where dp.id_terapi=%s and k.status_aktif='Aktif'" % pl_kia))
s_, l_, b_ = post(admin, 'admin/pendaftaran/tambah.php?pasien_id=' + p1, {'pasien_id': p1, 'pelayanan_id': pl_kia, 'tanggal': today, 'jenis_penjamin': 'Umum', 'kode_dokter': 'K999'})
check('dokter yang tidak melayani pelayanan ditolak', s_ == 200 and val("select count(*) from pendaftaran where no_rm='%s'" % p1) == '0')
if ndok > 1:
    s_, l_, b_ = post(admin, 'admin/pendaftaran/tambah.php?pasien_id=' + p1, {'pasien_id': p1, 'pelayanan_id': pl_kia, 'tanggal': today, 'jenis_penjamin': 'Umum'})
    check('lebih dari satu dokter: dokter wajib dipilih', s_ == 200 and val("select count(*) from pendaftaran where no_rm='%s'" % p1) == '0')
s_, b_, h_ = req(admin, 'admin/pendaftaran/tambah.php?pasien_id=' + p1); check('form pendaftaran memuat dropdown Dokter yang Menangani', 'name="kode_dokter"' in b_)
s, loc, b = post(admin, 'admin/pendaftaran/tambah.php?pasien_id=' + p1, {'pasien_id': p1, 'pelayanan_id': pl_kia, 'tanggal': today, 'jenis_penjamin': 'Umum', 'kode_dokter': kd_andi})
check('pendaftaran dibuat, antrean A001', s == 302 and val("select no_antrean from pendaftaran where no_rm='%s'" % p1) == 'A001', b[:300])
pd1 = val("select id_pendaftaran from pendaftaran where no_rm='%s'" % p1)
check('status awal Menunggu Pengkajian + penjamin Umum', val("select concat(status_pendaftaran,'|',jenis_penjamin) from pendaftaran where id_pendaftaran=%s" % pd1) == 'Menunggu Pengkajian|Umum')
check('dokter yang dipilih tersimpan di pendaftaran', val("select kode_dokter from pendaftaran where id_pendaftaran=%s" % pd1) == kd_andi)

print('== Pengkajian perawat')
s, loc, b = post(rina, 'perawat/pengkajian/panggil.php', {'id': pd1}, getpage='perawat/pengkajian/index.php'); check('perawat memanggil pasien', val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd1) == 'Sedang Dikaji', (s, loc))
s, loc, b = post(rina, 'perawat/pengkajian/form.php?pendaftaran_id=' + pd1, {'aksi': 'selesai', 'pendaftaran_id': pd1, 'tekanan_darah': '120/80', 'suhu': '36.8', 'nadi': '80', 'frekuensi_napas': '20', 'spo2': '98',
    'gcs_e': '4', 'gcs_v': '5', 'gcs_m': '6', 'skala_nyeri': '2', 'jenis_anamnesis': 'Autoanamnesis', 'keluhan_utama': 'Pusing dan mual sejak kemarin', 'anamnesis': 'Pasien mengeluh pusing', 'telaah': '', 'obat_yang_sedang_dikonsumsi': '', 'pemeriksaan_fisik': 'Tampak lemas', 'pemeriksaan_penunjang': '', 'catatan': ''})
check('pengkajian selesai -> Menunggu Dokter', val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd1) == 'Menunggu Dokter', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
check('pengkajian tersimpan sesuai kolom ERD', val("select concat(tekanan_darah,'|',nadi,'|',spo2,'|',gcs_e,gcs_v,gcs_m,'|',jenis_anamnesis) from pengkajian where id_pendaftaran=%s" % pd1) == '120/80|80|98|456|Autoanamnesis')

print('== Pemeriksaan dokter (RME, tindakan, resep)')
s, loc, b = post(andi, 'dokter/pemeriksaan/mulai.php', {'id': pd1}, getpage='dokter/antrean/index.php')
check('dokter memulai pemeriksaan -> RME dibuat, kode_dokter terisi', val("select count(*) from rekam_medis where id_pendaftaran=%s and kode_dokter is not null" % pd1) == '1' and val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd1) == 'Sedang Diperiksa', (s, loc))
check('pendaftaran.id_rme & pengkajian.id_rme terhubung', val("select count(*) from pendaftaran p join rekam_medis r on r.id_rme=p.id_rme join pengkajian g on g.id_rme=r.id_rme where p.id_pendaftaran=%s" % pd1) == '1')
s, b2, h = req(rina, 'dokter/antrean/index.php'); check('perawat tidak boleh buka antrean dokter (403 + halaman akses ditolak tampil utuh)', s == 403 and 'Akses' in b2 and 'Fatal' not in b2 and '</html>' in b2)
s, b2, h = req(rina, 'admin/pasien/index.php'); check('perawat ditolak membuka halaman admin', s == 403)
s, b2, h = req(new_client(), 'admin/dashboard/index.php'); check('tanpa login diarahkan ke halaman login', s == 302 and 'auth/login.php' in (h.get('Location') or ''))
s, b2, h = req(admin, 'halaman-tidak-ada.php'); check('rute tidak terdaftar -> 404', s == 404)
s, b2, h = req(admin, 'admin/pasien'); check('URL tanpa ekstensi dikenali (admin/pasien)', s == 200)
ob1 = val("select kode_obat from obat where kode_obat='OB001'"); lt1 = val("select id_layanan_tambahan from layanan_tambahan where nama_layanan='Suntik Uji'")
s, loc, b = post(andi, 'dokter/pemeriksaan/form.php?pendaftaran_id=' + pd1, {'aksi': 'selesai', 'pendaftaran_id': pd1, 'riwayat_alergi': 'Tidak ada', 'keluhan_utama': 'Pusing dan mual', 'diagnosis_banding': 'Vertigo', 'diagnosis': 'Gastritis akut',
    'tindakan': 'Edukasi diet', 'sublayanan_tindakan[]': [lt1], 'rencana_terapi': 'Obat 3 hari, kontrol bila perlu', 'catatan': '', 'obat_id[]': [ob1], 'jumlah[]': ['2'], 'aturan_pakai[]': ['3 x 1 sesudah makan'], 'dosis[]': ['500 mg'], 'durasi[]': ['3 hari']})
check('RME diselesaikan -> Menunggu Obat', val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd1) == 'Menunggu Obat', (s, loc, re.sub('<[^>]+>', ' ', b)[:400]))
check('rekam_medis berisi kolom ERD', val("select concat(diagnosis,'|',diagnosis_banding,'|',riwayat_alergi) from rekam_medis where id_pendaftaran=%s" % pd1) == 'Gastritis akut|Vertigo|Tidak ada')
check('resep + detail_resep (dosis, durasi) tersimpan', val("select concat(r.status_resep,'|',d.dosis,'|',d.durasi,'|',d.jumlah) from resep r join detail_resep d using(id_resep) join rekam_medis m on m.id_rme=r.id_rme where m.id_pendaftaran=%s" % pd1) == 'Menunggu|500 mg|3 hari|2')
check('tindakan masuk detil_tagihan (tagihan Draft)', val("select concat(t.status_tagihan,'|',d.deskripsi,'|',d.harga_satuan) from tagihan t join detil_tagihan d using(id_tagihan) where t.id_pendaftaran=%s and d.id_layanan_tambahan is not null" % pd1) == 'Draft|Suntik Uji|20000.00')
check('draft tagihan tidak muncul di daftar pembayaran admin', 'INV-' not in req(admin, 'admin/pembayaran/index.php')[1])

print('== Farmasi')
rid = val("select r.id_resep from resep r join rekam_medis m on m.id_rme=r.id_rme where m.id_pendaftaran=%s" % pd1)
stok0 = int(val("select stok from obat where kode_obat='%s'" % ob1))
s, loc, b = post(ani, 'apoteker/resep/aksi.php', {'resep_id': rid, 'aksi': 'proses'}, getpage='apoteker/resep/detail.php?id=' + rid)
check('apoteker memproses resep: stok berkurang + mutasi Keluar', val("select status_resep from resep where id_resep=%s" % rid) == 'Diproses' and int(val("select stok from obat where kode_obat='%s'" % ob1)) == stok0 - 2
      and val("select count(*) from mutasi_obat where kode_obat='%s' and jenis_mutasi='Keluar' and jumlah=2" % ob1) == '1', (s, loc))
s, loc, b = post(ani, 'apoteker/resep/aksi.php', {'resep_id': rid, 'aksi': 'serahkan'}, getpage='apoteker/resep/detail.php?id=' + rid)
check('obat diserahkan -> Menunggu Pembayaran + tagihan Belum Lunas', val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd1) == 'Menunggu Pembayaran' and val("select status_tagihan from tagihan where id_pendaftaran=%s" % pd1) == 'Belum Lunas')
check('detil_tagihan: pelayanan + tindakan + obat', val("select count(*) from detil_tagihan d join tagihan t using(id_tagihan) where t.id_pendaftaran=%s" % pd1) == '3')

print('== Kasir (tagihan & pembayaran)')
tg = val("select id_tagihan from tagihan where id_pendaftaran=%s" % pd1)
check('harga obat diambil otomatis dari master obat (OB001 5000 x 2 = 10000)', val("select concat(harga_satuan,'|',subtotal) from detil_tagihan where id_tagihan=%s and kode_obat='%s'" % (tg, ob1)) == '5000.00|10000.00')
check('tagihan umum: tidak ada input harga obat manual (form hanya biaya lainnya)', 'name="harga[' not in req(admin, 'admin/pembayaran/edit.php?id=' + tg)[1])
s, loc, b = post(admin, 'admin/pembayaran/edit.php?id=' + tg, {'aksi': 'rincian', 'biaya_lainnya': '5000', 'harga[999]': '1'})
total = float(val("select total_tagihan from tagihan where id_tagihan=%s" % tg))
check('rincian: obat 5000 x 2 + tindakan 20000 + pelayanan 0 + biaya lainnya manual 5000 = 35000', total == 35000.0, total)
s, b, h = req(admin, 'admin/pembayaran/detail.php?id=' + tg); check('invoice: hanya dokter yang dipilih tampil (Andi), bukan seluruh dokter tersedia', 'Andi' in b and 'Dr. Uji' not in b, '')
s, loc, b = post(admin, 'admin/pembayaran/edit.php?id=' + tg, {'aksi': 'terima', 'metode_pembayaran': 'Tunai', 'jumlah_dibayar': '30000', 'catatan': ''})
check('pembayaran kurang ditolak', val("select status_tagihan from tagihan where id_tagihan=%s" % tg) == 'Belum Lunas')
s, loc, b = post(admin, 'admin/pembayaran/edit.php?id=' + tg, {'aksi': 'terima', 'metode_pembayaran': 'Tunai', 'jumlah_dibayar': '50000', 'catatan': 'lunas'})
check('pembayaran diterima: tagihan Lunas, pendaftaran Selesai, resep Selesai', val("select status_tagihan from tagihan where id_tagihan=%s" % tg) == 'Lunas' and val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd1) == 'Selesai'
      and val("select status_resep from resep where id_resep=%s" % rid) == 'Selesai' and val("select concat(jumlah_bayar,'|',metode_pembayaran) from pembayaran where id_tagihan=%s" % tg) == '50000.00|Tunai', (s, loc))
s, b, h = req(admin, 'admin/pembayaran/struk.php?id=' + tg); check('struk dapat dibuka (kembalian 15.000)', s == 200 and 'INV-' in b and '15.000' in b)
s, b, h = req(admin, 'admin/pembayaran/detail.php?id=' + tg); check('detail pembayaran menampilkan rincian', s == 200 and 'Suntik Uji' in b)

print('== Rawat inap')
pl_ktgd = val("select id_pelayanan from pelayanan where nama_terapi='KTGD'")
post(admin, 'admin/pendaftaran/tambah.php?pasien_id=' + p2, {'pasien_id': p2, 'pelayanan_id': pl_ktgd, 'tanggal': today, 'jenis_penjamin': 'Umum', 'kode_dokter': kd_andi})
pd2 = val("select id_pendaftaran from pendaftaran where no_rm='%s'" % p2)
post(rina, 'perawat/pengkajian/panggil.php', {'id': pd2}, getpage='perawat/pengkajian/index.php')
post(rina, 'perawat/pengkajian/form.php?pendaftaran_id=' + pd2, {'aksi': 'selesai', 'pendaftaran_id': pd2, 'tekanan_darah': '150/95', 'suhu': '38.5', 'nadi': '98', 'frekuensi_napas': '24', 'spo2': '95', 'gcs_e': '4', 'gcs_v': '5', 'gcs_m': '6', 'skala_nyeri': '5', 'jenis_anamnesis': 'Alloanamnesis', 'keluhan_utama': 'Demam tinggi 3 hari', 'catatan': ''})
post(andi, 'dokter/pemeriksaan/mulai.php', {'id': pd2}, getpage='dokter/antrean/index.php')
post(andi, 'dokter/pemeriksaan/form.php?pendaftaran_id=' + pd2, {'aksi': 'selesai', 'pendaftaran_id': pd2, 'riwayat_alergi': '', 'keluhan_utama': 'Demam tinggi 3 hari', 'diagnosis': 'Observasi febris', 'rencana_terapi': 'Rawat inap untuk observasi', 'catatan': '', 'rekomendasi_rawat_inap': '1', 'alasan_rawat_inap': 'Demam tinggi perlu observasi 24 jam'})
check('dokter merekomendasikan rawat inap -> status Rawat Inap', val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd2) == 'Rawat Inap' and val("select jenis_pelayanan from pendaftaran where id_pendaftaran=%s" % pd2) == 'Rawat Inap')
kamar = val("select nomor_kamar from kamar where nomor_kamar='K-09'")
s, loc, b = post(admin, 'admin/rawat_inap/tambah.php?pendaftaran_id=' + pd2, {'pendaftaran_id': pd2, 'kamar_id': kamar, 'tanggal_masuk': today, 'kondisi': 'Demam tinggi perlu observasi 24 jam'})
check('admin menempatkan pasien di kamar (kapasitas 2)', val("select concat(status_rawat_inap,'|',alasan_rawat_inap) from rawat_inap where id_pendaftaran=%s" % pd2) == 'Dirawat|Demam tinggi perlu observasi 24 jam', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
ri = val("select id_rawat_inap from rawat_inap where id_pendaftaran=%s" % pd2)
pantau = 'perawat/rawat_inap/pantau.php?id=' + ri
s, loc, b = post(rina, pantau, {'aksi': 'vital', 'rawat_inap_id': ri, 'waktu_periksa': now, 'tekanan_darah': '140/90', 'suhu': '38.2', 'denyut_nadi': '92', 'frekuensi_napas': '22', 'saturasi_oksigen': '96', 'berat_badan': '65', 'catatan': 'Demam'})
check('observasi: tanda vital -> observasi_rawat_inap', val("select concat(tekanan_darah,'|',suhu,'|',nadi) from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Tanda Vital'" % ri) == '140/90|38.2|92', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
s, loc, b = post(rina, pantau, {'aksi': 'asupan', 'rawat_inap_id': ri, 'waktu': now, 'jenis': 'Minuman', 'nama_item': 'Air putih', 'jumlah': '300 ml', 'keterangan': ''})
check('observasi: asupan', val("select count(*) from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Asupan' and nama_asupan='Air putih'" % ri) == '1', (s, loc))
s, loc, b = post(rina, pantau, {'aksi': 'perkembangan', 'rawat_inap_id': ri, 'waktu': now, 'keluhan': 'Masih demam', 'perkembangan': 'Suhu mulai turun', 'tindakan_keperawatan': 'Kompres hangat', 'respons_pasien': 'Nyaman', 'catatan': ''})
check('observasi: perkembangan', val("select count(*) from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Perkembangan'" % ri) == '1', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
detail = 'dokter/rawat_inap/detail.php?id=' + ri
s, loc, b = post(andi, detail, {'aksi': 'instruksi_obat', 'rawat_inap_id': ri, 'nama_obat': 'Paracetamol', 'dosis': '500 mg', 'rute': 'Oral', 'frekuensi': '3x sehari', 'jam_jadwal': '08:00, 14:00, 20:00', 'durasi_hari': '2', 'isi': ''})
check('instruksi obat dokter + jadwal obat dibuat', val("select count(*) from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Instruksi Obat' and status_catatan='Aktif'" % ri) == '1'
      and int(val("select count(*) from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Jadwal Obat' and status_catatan='Menunggu'" % ri)) >= 4, (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
jid = val("select id_observasi from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Jadwal Obat' order by jadwal limit 1" % ri)
s, loc, b = post(rina, pantau + '&tab=obat', {'aksi': 'jadwal', 'rawat_inap_id': ri, 'jadwal_id': jid, 'status': 'Sudah Diberikan', 'waktu_diberikan': now, 'alasan': ''})
check('perawat mencatat pemberian obat', val("select status_catatan from observasi_rawat_inap where id_observasi=%s" % jid) == 'Sudah Diberikan', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
s, loc, b = post(rina, pantau + '&tab=obat', {'aksi': 'lapor', 'rawat_inap_id': ri, 'isi': 'Pasien mengeluh mual setelah minum obat', 'instruksi_id': ''})
check('perawat melapor ke dokter', val("select status_catatan from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Laporan'" % ri) == 'Baru')
lid = val("select id_observasi from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Laporan'" % ri)
s, loc, b = post(andi, detail, {'aksi': 'tanggapi', 'rawat_inap_id': ri, 'laporan_id': lid})
check('dokter menanggapi laporan', val("select status_catatan from observasi_rawat_inap where id_observasi=%s" % lid) == 'Ditanggapi')
s, loc, b = post(admin, 'admin/rawat_inap/keluar.php', {'id': ri}, getpage='admin/rawat_inap/index.php')
check('pasien belum boleh pulang sebelum evaluasi dokter', val("select status_rawat_inap from rawat_inap where id_rawat_inap=%s" % ri) == 'Dirawat')
s, loc, b = post(andi, detail, {'aksi': 'evaluasi', 'rawat_inap_id': ri, 'hasil_evaluasi': 'Demam turun, kondisi stabil', 'diagnosis': 'Febris teratasi', 'rencana': 'Pulang, kontrol 3 hari lagi', 'keputusan': 'Boleh Pulang'})
check('evaluasi dokter: Boleh Pulang', val("select keputusan from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Evaluasi'" % ri) == 'Boleh Pulang', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
s, loc, b = post(admin, 'admin/rawat_inap/keluar.php', {'id': ri}, getpage='admin/rawat_inap/index.php')
check('pasien keluar: rawat_inap Selesai, kondisi_keluar, jadwal ditutup', val("select concat(status_rawat_inap,'|',if(tanggal_keluar is null,'x','ok'),'|',if(kondisi_keluar is null,'x','ok')) from rawat_inap where id_rawat_inap=%s" % ri) == 'Selesai|ok|ok'
      and val("select count(*) from observasi_rawat_inap where id_rawat_inap=%s and jenis_observasi='Jadwal Obat' and status_catatan in ('Menunggu','Ditunda')" % ri) == '0', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))
check('tagihan rawat inap dibuat (pelayanan + kamar)', val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd2) in ('Menunggu Pembayaran',) and int(val("select count(*) from detil_tagihan d join tagihan t using(id_tagihan) where t.id_pendaftaran=%s and d.keterangan='Rawat inap'" % pd2)) == 1)
tg2 = val("select id_tagihan from tagihan where id_pendaftaran=%s" % pd2)
rk = sql("select jumlah, harga_satuan, subtotal from detil_tagihan where id_tagihan=%s and keterangan='Rawat inap'" % tg2)[0]
check('biaya kamar otomatis = harga/hari master (150000) x lama menginap (min 1 hari)', rk[1] == '150000.00' and float(rk[2]) == float(rk[0]) * 150000 and int(rk[0]) >= 1, rk)
s, b, h = req(admin, 'admin/pembayaran/edit.php?id=' + tg2); check('tidak ada input biaya kamar manual', 'name="harga[' not in b and 'Kamar K-09' in b)
post(admin, 'admin/kamar/edit.php?id=K-09', {'id': 'K-09', 'nama_ruangan': 'Kamar Uji', 'kapasitas': '2', 'harga_per_hari': '200000'})
rk = sql("select jumlah, harga_satuan, subtotal from detil_tagihan where id_tagihan=%s and keterangan='Rawat inap'" % tg2)[0]
check('ubah harga kamar di master -> tagihan Belum Lunas mengikuti (200000 x hari)', rk[1] == '200000.00' and float(rk[2]) == float(rk[0]) * 200000, rk)
check('nomor kamar (PK) tidak dapat diubah lewat form edit', val("select count(*) from kamar where nomor_kamar='K-09'") == '1')
post(admin, 'admin/pembayaran/edit.php?id=' + tg2, {'aksi': 'rincian', 'biaya_lainnya': '0'})
s, loc, b = post(admin, 'admin/pembayaran/edit.php?id=' + tg2, {'aksi': 'terima', 'metode_pembayaran': 'QRIS', 'jumlah_dibayar': val("select total_tagihan from tagihan where id_tagihan=%s" % tg2).split('.')[0], 'catatan': ''})
check('pembayaran rawat inap lunas', val("select status_tagihan from tagihan where id_tagihan=%s" % tg2) == 'Lunas', (s, loc, re.sub('<[^>]+>', ' ', b)[:300]))

print('== Notifikasi, log & laporan')
check('notifikasi terkirim', int(val("select count(*) from notifikasi")) > 5)
check('audit_log tercatat', int(val("select count(*) from audit_log")) > 20)
check('login_logs tercatat', int(val("select count(*) from login_logs where status='berhasil'")) >= 5)
s, b, h = req(admin, 'notifikasi.php'); check('halaman notifikasi', s == 200)
for page, who in [('audit_log.php', admin), ('stok_log.php', ani), ('admin/login_logs/index.php', admin), ('laporan_pelayanan.php', pemilik), ('laporan_penggunaan_obat.php', pemilik),
                  ('admin/laporan/pasien.php', admin), ('admin/laporan/pembayaran.php', admin), ('admin/laporan/rawat_inap.php', admin), ('admin/laporan/resep.php', admin)]:
    s, b, h = req(who, page)
    check('laporan/halaman ' + page, s == 200 and not re.search(r'Fatal error|Warning:|SQLSTATE|Undefined', b), re.sub('<[^>]+>', ' ', b)[:200])

print('== Tambahan: stok, pembatalan resep, kapasitas kamar, akun')
ib = val("select kode_obat from obat where nama_obat='Ibuprofen'")
st0 = int(val("select stok from obat where kode_obat='%s'" % ib))
s, loc, b = post(admin, 'admin/obat/edit.php?id=' + ib, {'id': ib, 'nama_obat': 'Ibuprofen', 'jenis': 'Analgesik', 'bentuk': 'Tablet', 'satuan': 'Strip', 'harga_satuan': '7500', 'stok_minimum': '5', 'tanggal_kedaluwarsa': '2028-01-31', 'keterangan': '', 'penyesuaian': '10', 'alasan_penyesuaian': 'Stok opname'})
check('koreksi stok +10 tercatat di mutasi_obat', int(val("select stok from obat where kode_obat='%s'" % ib)) == st0 + 10 and val("select count(*) from mutasi_obat where kode_obat='%s' and jenis_mutasi='Koreksi' and jumlah=10" % ib) == '1', (s, loc))
s, b, h = req(ani, 'stok_log.php'); check('Riwayat Stok menampilkan stok sebelum/sesudah dihitung', s == 200 and 'Ibuprofen' in b and 'Koreksi' in b)
s, loc, b = post(admin, 'admin/obat/tambah.php', {'nama_obat': 'Obat Sementara', 'jenis': 'Uji', 'bentuk': 'Sirup', 'satuan': 'Botol', 'stok': '3', 'stok_minimum': '1', 'tanggal_kedaluwarsa': '2028-01-31', 'keterangan': ''})
tmp = val("select kode_obat from obat where nama_obat='Obat Sementara'")
s, loc, b = post(admin, 'admin/obat/hapus.php', {'id': tmp}, getpage='admin/obat/index.php'); check('hapus obat yang belum dipakai', val("select count(*) from obat where kode_obat='%s'" % tmp) == '0')
s, loc, b = post(admin, 'admin/obat/hapus.php', {'id': ob1}, getpage='admin/obat/index.php'); check('obat yang sudah dipakai tidak bisa dihapus', val("select count(*) from obat where kode_obat='%s'" % ob1) == '1')

def kunjungan(nik, nama, rekom=False, resep=False, penjamin='Umum', tindakan=False):
    post(admin, 'admin/pasien/tambah.php', {'nama_pasien': nama, 'nik': nik, 'tanggal_lahir': '1980-01-01', 'jenis_kelamin': 'L', 'alamat': 'Jl. Uji No. 1 Jakarta', 'no_hp': '081200001111'})
    pid = val("select no_rm from pasien where nik='%s'" % nik)
    post(admin, 'admin/pendaftaran/tambah.php?pasien_id=' + pid, {'pasien_id': pid, 'pelayanan_id': pl_ktgd, 'tanggal': today, 'jenis_penjamin': penjamin, 'kode_dokter': kd_andi})
    pd = val("select id_pendaftaran from pendaftaran where no_rm='%s'" % pid)
    post(rina, 'perawat/pengkajian/panggil.php', {'id': pd}, getpage='perawat/pengkajian/index.php')
    post(rina, 'perawat/pengkajian/form.php?pendaftaran_id=' + pd, {'aksi': 'selesai', 'pendaftaran_id': pd, 'tekanan_darah': '110/70', 'suhu': '37', 'nadi': '75', 'frekuensi_napas': '18', 'jenis_anamnesis': 'Autoanamnesis', 'keluhan_utama': 'Uji', 'catatan': ''})
    post(andi, 'dokter/pemeriksaan/mulai.php', {'id': pd}, getpage='dokter/antrean/index.php')
    d = {'aksi': 'selesai', 'pendaftaran_id': pd, 'keluhan_utama': 'Uji', 'diagnosis': 'Uji diagnosis', 'rencana_terapi': 'Uji', 'catatan': ''}
    if rekom: d.update({'rekomendasi_rawat_inap': '1', 'alasan_rawat_inap': 'Observasi uji'})
    if tindakan: d.update({'sublayanan_tindakan[]': [lt1]})
    if resep: d.update({'obat_id[]': [ib], 'jumlah[]': ['4'], 'aturan_pakai[]': ['2 x 1'], 'dosis[]': [''], 'durasi[]': ['']})
    post(andi, 'dokter/pemeriksaan/form.php?pendaftaran_id=' + pd, d)
    return pd

pd3 = kunjungan('3171012345670003', 'Pasien Resep Batal', resep=True)
r3 = val("select r.id_resep from resep r join rekam_medis m on m.id_rme=r.id_rme where m.id_pendaftaran=%s" % pd3)
sA = int(val("select stok from obat where kode_obat='%s'" % ib))
post(ani, 'apoteker/resep/aksi.php', {'resep_id': r3, 'aksi': 'proses'}, getpage='apoteker/resep/detail.php?id=' + r3)
check('proses resep mengurangi stok 4', int(val("select stok from obat where kode_obat='%s'" % ib)) == sA - 4)
post(ani, 'apoteker/resep/aksi.php', {'resep_id': r3, 'aksi': 'batal', 'alasan': 'Pasien menolak obat'}, getpage='apoteker/resep/detail.php?id=' + r3)
check('batal resep Diproses: stok kembali + status Dibatalkan + alasan di catatan', int(val("select stok from obat where kode_obat='%s'" % ib)) == sA and val("select status_resep from resep where id_resep=%s" % r3) == 'Dibatalkan' and 'Pasien menolak obat' in val("select catatan from resep where id_resep=%s" % r3))
check('setelah resep batal pasien lanjut ke pembayaran', val("select status_pendaftaran from pendaftaran where id_pendaftaran=%s" % pd3) == 'Menunggu Pembayaran')

pdA = kunjungan('3171012345670004', 'Inap A', rekom=True); pdB = kunjungan('3171012345670005', 'Inap B', rekom=True); pdC = kunjungan('3171012345670006', 'Inap C', rekom=True)
for pd_ in (pdA, pdB):
    post(admin, 'admin/rawat_inap/tambah.php?pendaftaran_id=' + pd_, {'pendaftaran_id': pd_, 'kamar_id': kamar, 'tanggal_masuk': today, 'kondisi': ''})
check('2 pasien masuk kamar berkapasitas 2', val("select count(*) from rawat_inap where nomor_kamar='%s' and status_rawat_inap='Dirawat'" % kamar) == '2')
s, loc, b = post(admin, 'admin/rawat_inap/tambah.php?pendaftaran_id=' + pdC, {'pendaftaran_id': pdC, 'kamar_id': kamar, 'tanggal_masuk': today, 'kondisi': ''})
check('pasien ke-3 ditolak (kamar penuh)', val("select count(*) from rawat_inap where id_pendaftaran=%s" % pdC) == '0' and s == 200)

kid = val("select kode_karyawan from karyawan where username='perawat.deni'")
s, loc, b = post(admin, 'admin/pengguna/edit.php?id=' + kid, {'password': 'passbaru1'}); check('reset password pengguna', s == 302)
op = login('perawat.deni', 'passbaru1'); s, b, h = req(op, 'perawat/dashboard/index.php'); check('login dengan password baru berhasil', s == 200 and 'Dashboard' in b)
s, loc, b = post(admin, 'admin/pengguna/toggle_status.php', {'id': kid}, getpage='admin/pengguna/index.php'); check('nonaktifkan pengguna', val("select status_aktif from karyawan where kode_karyawan='%s'" % kid) == 'Nonaktif')
s, b, h = req(op, 'perawat/dashboard/index.php'); check('akun nonaktif langsung ditolak saat sedang login', s in (301, 302) and 'login' in (h.get('Location') or ''))
post(admin, 'admin/pengguna/toggle_status.php', {'id': kid}, getpage='admin/pengguna/index.php')
op = new_client(); s, b, h = req(op, 'auth/login.php'); s, b, h = req(op, 'auth/proses_login.php', {'username': 'admin', 'password': 'salah', 'csrf_token': hidden(b).get('csrf_token', '')})
check('login gagal dicatat di login_logs', int(val("select count(*) from login_logs where status='gagal' and username_input='admin'")) >= 1)
s, loc, b = post(admin, 'admin/pasien/edit.php?id=' + p1, {'id': p1, 'nama_pasien': 'Siti Aminah Putri', 'nik': '3171012345670001', 'tanggal_lahir': '1990-05-17', 'jenis_kelamin': 'P', 'alamat': 'Jl. Melati No. 7 Jakarta', 'no_hp': '081234567890'})
check('edit pasien', val("select nama_pasien from pasien where no_rm='%s'" % p1) == 'Siti Aminah Putri', (s, loc))
print('== Pembayaran: BPJS Rp0, biaya kamar otomatis (harga/hari x lama), total otomatis')
def inap_sql(pd, hari):
    sql("insert into rawat_inap (id_pendaftaran, nomor_kamar, kode_karyawan, tanggal_masuk, tanggal_keluar, alasan_rawat_inap, status_rawat_inap, kondisi_keluar) values (%s,'K-09',(select kode_karyawan from karyawan where username='admin'),curdate()-interval %d day,curdate(),'uji','Selesai','baik')" % (pd, hari))
def serahkan(pd):
    rid_ = val("select r.id_resep from resep r join rekam_medis m on m.id_rme=r.id_rme where m.id_pendaftaran=%s" % pd)
    post(ani, 'apoteker/resep/aksi.php', {'resep_id': rid_, 'aksi': 'proses'}, getpage='apoteker/resep/detail.php?id=' + rid_)
    post(ani, 'apoteker/resep/aksi.php', {'resep_id': rid_, 'aksi': 'serahkan'}, getpage='apoteker/resep/detail.php?id=' + rid_)
    return val("select id_tagihan from tagihan where id_pendaftaran=%s" % pd)

pdU = kunjungan('3171012345670008', 'Umum Kamar Tiga Hari', resep=True)
inap_sql(pdU, 3); tgU = serahkan(pdU)
rows = {r[0]: r[1:] for r in sql("select case when id_pelayanan is not null then 'pelayanan' when kode_obat is not null then 'obat' when keterangan='Rawat inap' then 'kamar' else 'lain' end, jumlah, harga_satuan, subtotal from detil_tagihan where id_tagihan=%s" % tgU)}
check('umum: biaya kamar = 3 hari x 200000 (harga dari master kamar, lama dari tanggal masuk-keluar)', rows.get('kamar') == ['3', '200000.00', '600000.00'], rows)
check('umum: biaya obat = 4 x 7500 dari master obat', rows.get('obat') == ['4', '7500.00', '30000.00'], rows)
tarif = float(val("select tarif from pelayanan where id_pelayanan=%s" % pl_ktgd))
check('umum: total otomatis = pelayanan + obat + kamar', float(val("select total_tagihan from tagihan where id_tagihan=%s" % tgU)) == tarif + 30000 + 600000)
post(admin, 'admin/pembayaran/edit.php?id=' + tgU, {'aksi': 'rincian', 'biaya_lainnya': '12500'})
totU = float(val("select total_tagihan from tagihan where id_tagihan=%s" % tgU))
check('umum: biaya lainnya manual ikut dihitung otomatis ke total', totU == tarif + 30000 + 600000 + 12500 and val("select sum(subtotal) from detil_tagihan where id_tagihan=%s" % tgU).startswith(str(int(totU))), totU)
s, loc, b = post(admin, 'admin/pembayaran/edit.php?id=' + tgU, {'aksi': 'terima', 'metode_pembayaran': 'Transfer', 'jumlah_dibayar': str(int(totU)), 'catatan': ''})
check('umum: pembayaran Transfer sesuai total diterima', val("select status_tagihan from tagihan where id_tagihan=%s" % tgU) == 'Lunas')

pdB = kunjungan('3171012345670009', 'Pasien BPJS', resep=True, penjamin='BPJS', tindakan=True)
inap_sql(pdB, 3); tgB = serahkan(pdB)
rowsB = sql("select jumlah, harga_satuan, subtotal, deskripsi from detil_tagihan where id_tagihan=%s" % tgB)
check('BPJS: seluruh baris (pelayanan, tindakan, obat, kamar) berharga Rp0', rowsB and all(r[1] == '0.00' and r[2] == '0.00' for r in rowsB) and len(rowsB) >= 4, rowsB)
check('BPJS: jumlah obat & hari kamar tetap tercatat (4 obat, 3 hari)', any(r[0] == '4' for r in rowsB) and any(r[0] == '3' and r[3].startswith('Kamar') for r in rowsB), rowsB)
check('BPJS: total tagihan otomatis Rp0', val("select total_tagihan from tagihan where id_tagihan=%s" % tgB) == '0.00')
s, b, h = req(admin, 'admin/pembayaran/edit.php?id=' + tgB); check('BPJS: halaman kelola menyatakan biaya ditanggung & tanpa form biaya lainnya', 'ditanggung' in b and 'name="biaya_lainnya"' not in b)
post(admin, 'admin/pembayaran/edit.php?id=' + tgB, {'aksi': 'rincian', 'biaya_lainnya': '5000'})
check('BPJS: biaya lainnya ditolak, total tetap Rp0', val("select total_tagihan from tagihan where id_tagihan=%s" % tgB) == '0.00' and val("select count(*) from detil_tagihan where id_tagihan=%s and keterangan='Biaya lainnya'" % tgB) == '0')
s, loc, b = post(admin, 'admin/pembayaran/edit.php?id=' + tgB, {'aksi': 'terima', 'metode_pembayaran': 'Tunai', 'jumlah_dibayar': '100000', 'catatan': ''})
check('BPJS: konfirmasi mencatat Lunas, jumlah Rp0, metode BPJS (input kasir diabaikan)', val("select concat(t.status_tagihan,'|',pb.jumlah_bayar,'|',pb.metode_pembayaran) from tagihan t join pembayaran pb using(id_tagihan) where t.id_tagihan=%s" % tgB) == 'Lunas|0.00|BPJS', (s, loc))
s, b, h = req(admin, 'admin/pembayaran/struk.php?id=' + tgB); check('BPJS: struk menyatakan ditanggung BPJS', s == 200 and 'ditanggung BPJS' in b)
s, b, h = req(admin, 'admin/pembayaran/detail.php?id=' + tgB); check('BPJS: invoice menampilkan penjamin BPJS dan rincian', s == 200 and 'BPJS' in b and 'Suntik Uji' in b)

s, loc, b = post(admin, 'auth/logout.php', {}, getpage='admin/dashboard/index.php'); s2, b2, h2 = req(admin, 'admin/dashboard/index.php'); check('logout mengakhiri sesi', s2 in (301, 302))

print(f'\nHASIL: {ok} lulus, {fail} gagal'); sys.exit(1 if fail else 0)
