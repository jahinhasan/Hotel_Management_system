<?php
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../config/db.php';
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);
$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$pass = trim($data['password'] ?? '');

if (!$name || !$email || !$pass) {
    echo json_encode(['ok'=>false,'error'=>'Missing fields']); exit;
}

$hash = md5($pass);
$stmt = $mysqli->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
$stmt->bind_param("sss",$name,$email,$hash);
$stmt->execute();

echo json_encode(['ok'=>true,'id'=>$stmt->insert_id]);

