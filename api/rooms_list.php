<?php
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
$res = $mysqli->query("SELECT * FROM rooms ORDER BY id");
echo json_encode(['ok'=>true,'rooms'=>$res->fetch_all(MYSQLI_ASSOC)]);

