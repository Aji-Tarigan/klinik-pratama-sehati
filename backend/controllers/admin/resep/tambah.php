<?php
// Resep dibuat dokter pada form pemeriksaan dan diproses apoteker. Administrator hanya melihat.
flash('info', 'Resep dibuat oleh dokter pada saat pemeriksaan dan diproses oleh apoteker. Administrator hanya dapat melihat resep.');
redirect('admin/resep/index.php');
