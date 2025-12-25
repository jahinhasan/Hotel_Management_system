<?php
session_start();

require __DIR__ . '/_bootstrap.php';

require __DIR__ . '/../config/db.php';
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');
$pass  = md5(trim($data['password'] ?? ''));

$q = $mysqli->prepare("SELECT * FROM users WHERE email=? AND password=?");
$q->bind_param("ss",$email,$pass);
$q->execute();
$user = $q->get_result()->fetch_assoc();

if ($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name'] = $user['name'];
    // ensure email and role are available in session
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    // do not expose password hash to client
    if (isset($user['password'])) unset($user['password']);
    echo json_encode(['ok' => true, 'user' => $user]);
} else {
    echo json_encode(['ok'=>false,'error'=>'Invalid credentials']);
}

