<?php
session_start();

require __DIR__ . '/_bootstrap.php';

require __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? 0;
$q = $mysqli->prepare("SELECT b.*, r.room_number, r.type, r.price
                       FROM bookings b JOIN rooms r ON b.room_id=r.id
                       WHERE (?=0 OR b.user_id=?)
                       ORDER BY b.id DESC");
$q->bind_param("ii",$user_id,$user_id);
$q->execute();
$rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
echo json_encode(['ok'=>true,'bookings'=>$rows]);

