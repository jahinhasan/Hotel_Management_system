<?php
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---------- CREATE ----------
if ($method === 'POST') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $name = trim($in['name'] ?? '');
  $contact = trim($in['contact'] ?? '');
  $email = trim($in['email'] ?? '');
  $address = trim($in['address'] ?? '');
  if ($name === '') { http_response_code(422); echo json_encode(['success'=>false,'message'=>'Name required']); exit; }

  $pass = md5('guest123');
  $role = 'customer';
  $stmt = $mysqli->prepare("INSERT INTO users (name,email,password,role,contact,address) VALUES (?,?,?,?,?,?)");
  $stmt->bind_param('ssssss',$name,$email,$pass,$role,$contact,$address);
  $stmt->execute();

  echo json_encode(['success'=>true,'id'=>$stmt->insert_id]);
  exit;
}

// ---------- UPDATE ----------
if ($method === 'PUT') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $id = (int)($in['id'] ?? 0);
  $name = trim($in['name'] ?? '');
  $contact = trim($in['contact'] ?? '');
  $email = trim($in['email'] ?? '');
  $address = trim($in['address'] ?? '');

  if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid ID']); exit; }

  $stmt = $mysqli->prepare("UPDATE users SET name=?,contact=?,email=?,address=? WHERE id=? AND role='customer'");
  $stmt->bind_param('ssssi',$name,$contact,$email,$address,$id);
  $stmt->execute();
  echo json_encode(['success'=>true]);
  exit;
}

// ---------- DELETE ----------
if ($method === 'DELETE') {
  parse_str($_SERVER['QUERY_STRING'] ?? '', $q);
  $id = (int)($q['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid ID']); exit; }

  $mysqli->query("DELETE FROM users WHERE id=$id AND role='customer'");
  echo json_encode(['success'=>true]);
  exit;
}

// ---------- GET ----------
$q = $mysqli->query("SELECT id,name,contact,email,address FROM users WHERE role='customer' ORDER BY id DESC");
echo json_encode($q->fetch_all(MYSQLI_ASSOC));
