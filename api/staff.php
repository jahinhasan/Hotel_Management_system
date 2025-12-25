<?php
header('Content-Type: application/json');
require __DIR__ . '/_bootstrap.php';
require __DIR__.'/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $name = trim($in['name'] ?? '');
  $role = in_array(($in['role'] ?? 'manager'), ['manager','admin']) ? $in['role'] : 'manager';
  $contact = trim($in['contact'] ?? '');
  if ($name === '') { http_response_code(422); echo json_encode(['success'=>false,'message'=>'name required']); exit; }
  $email = strtolower(preg_replace('/\s+/', '.', $name)).'@hotel.local';
  $pass = md5('staff123');
  $ins = $mysqli->prepare("INSERT INTO users (name,email,password,role,contact) VALUES (?,?,?,?,?)");
  $ins->bind_param('sssss',$name,$email,$pass,$role,$contact);
  $ins->execute();
  echo json_encode(['success'=>true,'id'=>$ins->insert_id]); exit;
}

$q = $mysqli->query("SELECT id,name,role,contact FROM users WHERE role IN ('admin','manager') ORDER BY id DESC");
echo json_encode($q->fetch_all(MYSQLI_ASSOC));
