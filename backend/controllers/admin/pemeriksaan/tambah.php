<?php
// Rekam medis diisi oleh dokter (menu Antrean Pasien > Periksa). Administrator hanya melihat.
flash('info', 'Rekam medis diisi oleh dokter pada saat pemeriksaan. Administrator hanya dapat melihat hasilnya.');
redirect('admin/pemeriksaan/index.php');
