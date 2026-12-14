<?php
$db = getDB();
$list = $db->query("SELECT *, kode_obat AS id FROM obat ORDER BY nama_obat ASC")->fetchAll();

$pageTitle = 'Monitoring Obat';
$activeMenu = 'mon_obat';
