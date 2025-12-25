<?php
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---------- CREATE ----------
if ($method === 'POST') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $room_number = trim($in['room_number'] ?? '');
  $type = trim($in['type'] ?? '');
  $price = (float)($in['price'] ?? 0);
  $status = $in['status'] ?? 'available';

  if ($room_number === '' || $type === '') {
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'Room number and type required']); exit;
  }

  $stmt = $mysqli->prepare("INSERT INTO rooms (room_number,type,price,status) VALUES (?,?,?,?)");
  $stmt->bind_param('ssds',$room_number,$type,$price,$status);
  $stmt->execute();
  echo json_encode(['success'=>true,'id'=>$stmt->insert_id]); exit;
}

// ---------- UPDATE ----------
if ($method === 'PUT') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $id = (int)($in['id'] ?? 0);
  $room_number = trim($in['room_number'] ?? '');
  $type = trim($in['type'] ?? '');
  $price = (float)($in['price'] ?? 0);
  $status = $in['status'] ?? 'available';

  if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid ID']); exit; }

  $stmt = $mysqli->prepare("UPDATE rooms SET room_number=?,type=?,price=?,status=? WHERE id=?");
  $stmt->bind_param('ssdsi',$room_number,$type,$price,$status,$id);
  $stmt->execute();
  echo json_encode(['success'=>true]);
  exit;
}

// ---------- DELETE ----------
if ($method === 'DELETE') {
  parse_str($_SERVER['QUERY_STRING'] ?? '', $q);
  $id = (int)($q['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid ID']); exit; }

  $mysqli->query("DELETE FROM rooms WHERE id=$id");
  echo json_encode(['success'=>true]);
  exit;
}

// ---------- GET ----------
$q = $mysqli->query("SELECT id,room_number,type,price,status FROM rooms ORDER BY id DESC");
echo json_encode($q->fetch_all(MYSQLI_ASSOC));
