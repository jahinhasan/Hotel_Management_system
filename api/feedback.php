<?php
session_start();

require __DIR__ . '/_bootstrap.php';

header('Content-Type: application/json');
require __DIR__.'/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $uid = (int)($_SESSION['user_id'] ?? 0);
  $sub = trim($in['subject'] ?? '');
  $msg = trim($in['message'] ?? '');
  if (!$uid || $msg === '') { http_response_code(422); echo json_encode(['success'=>false,'message'=>'missing']); exit; }
  $stmt = $mysqli->prepare("INSERT INTO feedback (user_id,subject,message) VALUES (?,?,?)");
  $stmt->bind_param('iss',$uid,$sub,$msg); $stmt->execute();
  echo json_encode(['success'=>true,'id'=>$stmt->insert_id]); exit;
}

$q = $mysqli->query("
  SELECT f.id, COALESCE(u.name,'Guest') AS guest_name, f.subject, f.message, f.created_at
  FROM feedback f LEFT JOIN users u ON u.id=f.user_id
  ORDER BY f.id DESC
");
echo json_encode($q->fetch_all(MYSQLI_ASSOC));

