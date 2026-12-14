<?php
header('Content-Type: application/json');
$ep = ambilEpisode((int)($_GET['id'] ?? 0));
// Hanya dokter penanggung jawab yang boleh memeriksa pembaruan episode ini
echo json_encode(['token' => ($ep && dokterBerwenang($ep)) ? tokenPembaruan($ep['id']) : null]);
