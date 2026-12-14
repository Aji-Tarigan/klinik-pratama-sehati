<?php
$db = getDB();
$stmt = $db->query("SELECT id_pelayanan AS id, nama_terapi, kategori, tarif, keterangan FROM pelayanan ORDER BY id_pelayanan ASC");
$list = $stmt->fetchAll();

$pageTitle = 'Data Pelayanan';
$activeMenu = 'pelayanan';
