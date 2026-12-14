#!/usr/bin/env python3
"""Cek kesesuaian struktur database dengan ERD (atribut, PK, UQ, FK). Butuh klien `mysql` dan database terimpor."""
import subprocess, sys
DB = 'klinik_pratama_sehati'
def q(s): return [l.split('\t') for l in subprocess.run(['mysql','-uroot','-N','-B',DB,'-e',s],capture_output=True,text=True).stdout.strip().splitlines()]
ERD = {
 'kamar': ('nomor_kamar nama_ruangan kapasitas harga_per_hari', '', ''),
 'pasien': ('no_rm nik nama_pasien tanggal_lahir jenis_kelamin alamat no_hp', 'nik', ''),
 'pendaftaran': ('id_pendaftaran no_rm kode_admin id_pelayanan kode_dokter id_rme tanggal_daftar no_antrean jenis_penjamin jenis_pelayanan status_pendaftaran', '',
                 'no_rm>pasien kode_admin>karyawan id_pelayanan>pelayanan kode_dokter>dokter id_rme>rekam_medis'),
 'pelayanan': ('id_pelayanan nama_terapi kategori tarif keterangan', '', ''),
 'dokter_pelayanan': ('id_dokter_pelayanan kode_dokter id_terapi', '', 'kode_dokter>dokter id_terapi>pelayanan'),
 'dokter': ('kode_karyawan kategori_dokter keterangan', '', 'kode_karyawan>karyawan'),
 'rekam_medis': ('id_rme id_pendaftaran kode_dokter tanggal_rme keluhan_utama diagnosis diagnosis_banding riwayat_alergi rencana_terapi tindakan catatan', 'id_pendaftaran', 'id_pendaftaran>pendaftaran kode_dokter>dokter'),
 'resep': ('id_resep id_rme kode_dokter tanggal_resep catatan status_resep', '', 'id_rme>rekam_medis kode_dokter>dokter'),
 'detail_resep': ('id_detail_resep id_resep kode_obat dosis aturan_pakai jumlah durasi', '', 'id_resep>resep kode_obat>obat'),
 'obat': ('kode_obat nama_obat jenis bentuk satuan harga_satuan stok tanggal_kedaluwarsa stok_minimum keterangan', '', ''),
 'mutasi_obat': ('id_mutasi kode_obat kode_apoteker tanggal_mutasi jenis_mutasi jumlah keterangan', '', 'kode_obat>obat kode_apoteker>karyawan'),
 'karyawan': ('kode_karyawan kategori nama jabatan no_hp username password_hash status_aktif', 'username', ''),
 'tagihan': ('id_tagihan id_pendaftaran kode_karyawan tanggal_tagihan total_tagihan status_tagihan', '', 'id_pendaftaran>pendaftaran kode_karyawan>karyawan'),
 'detil_tagihan': ('id_detail_tagihan id_tagihan kode_obat id_pelayanan id_layanan_tambahan deskripsi jumlah harga_satuan subtotal keterangan', '', 'id_tagihan>tagihan kode_obat>obat id_pelayanan>pelayanan id_layanan_tambahan>layanan_tambahan'),
 'layanan_tambahan': ('id_layanan_tambahan nama_layanan tarif keterangan', '', ''),
 'pembayaran': ('id_pembayaran id_tagihan kode_admin tanggal_bayar jumlah_bayar metode_pembayaran keterangan', '', 'id_tagihan>tagihan kode_admin>karyawan'),
 'pengkajian': ('id_pengkajian id_pendaftaran kode_karyawan id_rme tanggal_pengkajian anamnesis jenis_anamnesis keluhan_utama telaah obat_yang_sedang_dikonsumsi tekanan_darah nadi frekuensi_napas suhu gcs_e gcs_v gcs_m spo2 skala_nyeri pemeriksaan_fisik pemeriksaan_penunjang catatan', '', 'id_pendaftaran>pendaftaran kode_karyawan>karyawan id_rme>rekam_medis'),
 'rawat_inap': ('id_rawat_inap id_pendaftaran nomor_kamar kode_karyawan tanggal_masuk tanggal_keluar alasan_rawat_inap status_rawat_inap kondisi_keluar', 'id_pendaftaran', 'id_pendaftaran>pendaftaran nomor_kamar>kamar kode_karyawan>karyawan'),
 'observasi_rawat_inap': ('id_observasi id_rawat_inap kode_karyawan tanggal_waktu_observasi tekanan_darah suhu nadi frekuensi_napas berat_badan tinggi_badan pemberian_obat catatan', '', 'id_rawat_inap>rawat_inap kode_karyawan>karyawan kode_obat>obat kode_karyawan_tindak>karyawan'),
}
EXTRA_OK = {'observasi_rawat_inap': 'kolom tambahan hasil penggabungan 7 tabel rawat inap'}
FORBIDDEN = ['sequence_counter','users','tindakan_rme','tindakan_rm','rawat_inap_asupan','rawat_inap_perkembangan','rawat_inap_evaluasi','rawat_inap_instruksi','rawat_inap_jadwal_obat','rawat_inap_laporan',
             'ri_tanda_vital','ri_asupan','ri_perkembangan','ri_evaluasi','ri_instruksi','ri_jadwal_obat','ri_laporan','stok_log','sublayanan','resep_detail']
tables = {r[0] for r in q('show tables')}
bad = 0
for t in FORBIDDEN:
    if t in tables: print('TABEL TERLARANG ADA:', t); bad += 1
for t in ('login_logs','audit_log','notifikasi'):
    if t not in tables: print('TABEL WAJIB HILANG:', t); bad += 1
for t,(cols,uq,fk) in ERD.items():
    if t not in tables: print('TABEL HILANG', t); bad += 1; continue
    have = [r[0] for r in q(f"select column_name from information_schema.columns where table_schema='{DB}' and table_name='{t}' order by ordinal_position")]
    want = cols.split()
    miss = [c for c in want if c not in have]; extra = [c for c in have if c not in want]
    pk = [r[0] for r in q(f"select column_name from information_schema.key_column_usage where table_schema='{DB}' and table_name='{t}' and constraint_name='PRIMARY'")]
    if miss: print(f'{t}: ATRIBUT HILANG {miss}'); bad += 1
    if extra and t not in EXTRA_OK: print(f'{t}: atribut di luar ERD {extra}'); bad += 1
    if pk != [want[0]]: print(f'{t}: PK {pk} != {want[0]}'); bad += 1
    for u in uq.split():
        r = q(f"select count(*) from information_schema.statistics where table_schema='{DB}' and table_name='{t}' and column_name='{u}' and non_unique=0 and seq_in_index=1")
        if r[0][0] == '0': print(f'{t}: UQ {u} tidak ada'); bad += 1
    for f in fk.split():
        c, ref = f.split('>')
        r = q(f"select referenced_table_name from information_schema.key_column_usage where table_schema='{DB}' and table_name='{t}' and column_name='{c}' and referenced_table_name is not null")
        if not r or r[0][0] != ref: print(f'{t}: FK {c}->{ref} tidak ada'); bad += 1
    print(f'  {t:22s} {len(have)} kolom', '(+%d kolom hasil penggabungan)' % len(extra) if t in EXTRA_OK else '')
# Natural PK: ID lama tidak boleh ada, PK harus kolom kode, tidak boleh ada UNIQUE ganda pada kolom PK
LAMA = ['id_pasien','id_karyawan','id_dokter','id_obat','id_kamar','id_admin','id_apoteker','id_karyawan_tindak']
for c in LAMA:
    r = q(f"select table_name from information_schema.columns where table_schema='{DB}' and column_name='{c}'")
    if r: print(f'KOLOM ID LAMA MASIH ADA: {c} di {[x[0] for x in r]}'); bad += 1
NPK = {'pasien':'no_rm','karyawan':'kode_karyawan','dokter':'kode_karyawan','obat':'kode_obat','kamar':'nomor_kamar'}
for t,c in NPK.items():
    pk = [r[0] for r in q(f"select column_name from information_schema.key_column_usage where table_schema='{DB}' and table_name='{t}' and constraint_name='PRIMARY'")]
    if pk != [c]: print(f'{t}: PK natural {pk} != [{c}]'); bad += 1
    dup = q(f"select index_name from information_schema.statistics where table_schema='{DB}' and table_name='{t}' and non_unique=0 and index_name<>'PRIMARY' group by index_name having count(*)=1 and max(column_name)='{c}'")
    if dup: print(f'{t}: UNIQUE ganda pada PK {c}: {dup}'); bad += 1
print('\nTabel di database:', len(tables), '| ketidaksesuaian:', bad)
sys.exit(1 if bad else 0)
