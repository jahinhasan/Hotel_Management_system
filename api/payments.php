<?php
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $booking_id = (int)($in['booking_id'] ?? 0);
  $amount     = (float)($in['amount'] ?? 0);
  $methodPay  = $in['method'] ?? 'cash';

  if (!$booking_id || $amount <= 0) {
    http_response_code(422);
    echo json_encode(['success'=>false, 'message'=>'booking_id and amount required']);
    exit;
  }

  $stmt = $mysqli->prepare("INSERT INTO payments (booking_id,amount,method,status,paid_at) VALUES (?,?,?, 'paid', NOW())");
  $stmt->bind_param('ids', $booking_id, $amount, $methodPay);
  $stmt->execute();

  echo json_encode(['success'=>true, 'id'=>$stmt->insert_id]);
  exit;
}

$q = $mysqli->query("
  SELECT p.id, p.booking_id, COALESCE(u.name,'') AS guest_name,
         p.amount, p.method, DATE_FORMAT(p.paid_at,'%Y-%m-%d') AS date
  FROM payments p
  LEFT JOIN bookings b ON b.id=p.booking_id
  LEFT JOIN users u ON u.id=b.user_id
  ORDER BY p.id DESC
");
echo json_encode($q->fetch_all(MYSQLI_ASSOC));
