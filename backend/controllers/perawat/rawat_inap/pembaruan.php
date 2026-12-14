<?php
header('Content-Type: application/json');
$ep = ambilEpisode((int)($_GET['id'] ?? 0));
echo json_encode(['token' => $ep ? tokenPembaruan($ep['id']) : null]);
