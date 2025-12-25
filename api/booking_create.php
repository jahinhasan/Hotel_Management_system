<?php
session_start();

require __DIR__ . '/_bootstrap.php';

require __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $_SESSION['user_id'] ?? (int)($data['user_id'] ?? 0);
$room_id = (int)($data['room_id'] ?? 0);
$check_in = $data['check_in'] ?? '';
$check_out = $data['check_out'] ?? '';
$guests = (int)($data['guests'] ?? 1);

if (!$user_id || !$room_id || !$check_in || !$check_out) {
    echo json_encode(['ok'=>false,'error'=>'Missing fields']); exit;
}

$stmt = $mysqli->prepare("INSERT INTO bookings (user_id,room_id,check_in,check_out,guests,status)
                          VALUES (?,?,?,?,?,'pending')");
$stmt->bind_param("iissi",$user_id,$room_id,$check_in,$check_out,$guests);
$stmt->execute();

$mysqli->query("UPDATE rooms SET status='booked' WHERE id=$room_id");

echo json_encode(['ok'=>true,'booking_id'=>$stmt->insert_id]);

