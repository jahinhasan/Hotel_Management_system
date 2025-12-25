<?php
session_start();
header('Content-Type: application/json');

require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* ---------- helpers ---------- */
function is_ymd($s) {
  return is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s);
}
function fail($code, $msg){
  http_response_code($code);
  echo json_encode(['success'=>false,'message'=>$msg], JSON_UNESCAPED_SLASHES);
  exit;
}

/* A broad set of statuses that should BLOCK availability */
function active_statuses() {
  return [
    'pending','Pending',
    'booked','Booked',
    'checked-in','Checked-in',
    'confirmed','Confirmed'
  ];
}

/* Create a simple customer if only a name is given */
function create_customer($mysqli, $name) {
  $name = trim($name);
  if ($name === '') return 0;
  // Use a placeholder password; not for login unless you later invite them.
  $pass = md5('guest123');
  $role = 'customer';
  $email = ''; $contact = ''; $address = '';
  $stmt = $mysqli->prepare("INSERT INTO users (name,email,password,role,contact,address) VALUES (?,?,?,?,?,?)");
  $stmt->bind_param('ssssss', $name,$email,$pass,$role,$contact,$address);
  $stmt->execute();
  return (int)$stmt->insert_id;
}

/* ===========================================================
   POST  -> create booking
   - blocks overlap for same room
   - if no customer_id but customer_name present -> creates customer and uses that id
   - NEVER silently uses admin as the customer
   - marks room as 'booked'
   =========================================================== */
if ($method === 'POST') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];

  $room_id     = (int)($in['room_id'] ?? 0);
  $checkin     = trim($in['checkin'] ?? '');
  $checkout    = trim($in['checkout'] ?? '');
  $amount      = (float)($in['amount'] ?? 0);
  // Keep casing consistent with your DB; earlier you used 'Booked'
  $status      = $in['status'] ?? 'Booked';

  // Prefer explicit customer_id if provided
  $customer_id = (int)($in['customer_id'] ?? 0);

  // If not provided, accept customer_name and create the customer here (fixes the "admin shows" bug)
  if (!$customer_id) {
    $customer_name = trim($in['customer_name'] ?? $in['guest'] ?? $in['name'] ?? '');
    if ($customer_name !== '') {
      $customer_id = create_customer($mysqli, $customer_name);
    } else {
      // If the session user is a real customer, you may use it; otherwise leave NULL
      $session_uid  = (int)($_SESSION['user_id'] ?? 0);
      $session_role = strtolower($_SESSION['role'] ?? '');
      if ($session_uid > 0 && $session_role === 'customer') {
        $customer_id = $session_uid;
      } else {
        $customer_id = 0; // will insert NULL
      }
    }
  }

  if (!$room_id || !$checkin || !$checkout) fail(422, 'Room, check-in and check-out are required');
  if (!is_ymd($checkin) || !is_ymd($checkout)) fail(422, 'Dates must be YYYY-MM-DD');
  if (strcmp($checkout, $checkin) <= 0) fail(422, 'Check-out must be after check-in');

  // Overlap check for same room
  $active = active_statuses();
  $ph = implode(',', array_fill(0, count($active), '?'));
  $sql = "SELECT COUNT(*) AS c
          FROM bookings
          WHERE room_id = ?
            AND status IN ($ph)
            AND NOT (check_out <= ? OR check_in >= ?)";
  $stmt = $mysqli->prepare($sql);
  $types = 'i' . str_repeat('s', count($active)) . 'ss';
  $params = array_merge([$room_id], $active, [$checkin, $checkout]);
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $c = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
  if ($c > 0) fail(409, 'Room already occupied for the selected dates');

  // Insert booking (handle NULL user_id cleanly)
  if ($customer_id > 0) {
    $ins = $mysqli->prepare("INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, status) VALUES (?,?,?,?,1,?)");
    $ins->bind_param('iisss', $customer_id, $room_id, $checkin, $checkout, $status);
  } else {
    $ins = $mysqli->prepare("INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, status) VALUES (NULL, ?, ?, ?, 1, ?)");
    $ins->bind_param('isss', $room_id, $checkin, $checkout, $status);
  }
  $ins->execute();
  $bookingId = $ins->insert_id;

  // Optional: add payment
  if ($amount > 0) {
    $p = $mysqli->prepare("INSERT INTO payments (booking_id, amount, method, status, paid_at) VALUES (?,?, 'cash', 'paid', NOW())");
    $p->bind_param('id', $bookingId, $amount);
    $p->execute();
  }

  // Mark room as booked
  $mysqli->query("UPDATE rooms SET status='booked' WHERE id=".(int)$room_id);

  echo json_encode(['success'=>true,'id'=>$bookingId]);
  exit;
}

/* ===========================================================
   PUT   -> update booking (dates and/or status)
   - blocks overlap for same room (excluding itself)
   =========================================================== */
if ($method === 'PUT') {
  $in = json_decode(file_get_contents('php://input'), true) ?: [];
  $id = (int)($in['id'] ?? 0);
  if (!$id) fail(400, 'Invalid booking id');

  // Load current booking
  $res = $mysqli->prepare("SELECT id, room_id, check_in, check_out, status FROM bookings WHERE id=?");
  $res->bind_param('i', $id);
  $res->execute();
  $cur = $res->get_result()->fetch_assoc();
  if (!$cur) fail(404, 'Booking not found');

  $room_id  = (int)$cur['room_id'];
  $checkin  = isset($in['checkin'])  ? trim($in['checkin'])  : $cur['check_in'];
  $checkout = isset($in['checkout']) ? trim($in['checkout']) : $cur['check_out'];
  $status   = isset($in['status'])   ? trim($in['status'])   : $cur['status'];

  if (!is_ymd($checkin) || !is_ymd($checkout)) fail(422, 'Dates must be YYYY-MM-DD');
  if (strcmp($checkout, $checkin) <= 0) fail(422, 'Check-out must be after check-in');

  // Overlap check excluding itself
  $active = active_statuses();
  $ph = implode(',', array_fill(0, count($active), '?'));
  $sql = "SELECT COUNT(*) AS c
          FROM bookings
          WHERE room_id = ?
            AND id <> ?
            AND status IN ($ph)
            AND NOT (check_out <= ? OR check_in >= ?)";
  $stmt = $mysqli->prepare($sql);
  $types = 'ii' . str_repeat('s', count($active)) . 'ss';
  $params = array_merge([$room_id, $id], $active, [$checkin, $checkout]);
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $c = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
  if ($c > 0) fail(409, 'Room already occupied for the selected dates');

  // Update
  $upd = $mysqli->prepare("UPDATE bookings SET check_in=?, check_out=?, status=? WHERE id=?");
  $upd->bind_param('sssi', $checkin, $checkout, $status, $id);
  $upd->execute();

  // Free room if nothing else active AND status is terminal
  if (in_array($status, ['Checked-out','checked-out','cancelled','Cancelled'], true)) {
    $act = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE room_id=? AND id<>? AND status IN ('pending','Pending','Booked','booked','Checked-in','checked-in','confirmed','Confirmed')");
    $act->bind_param('ii', $room_id, $id);
    $act->execute();
    $busy = (int)($act->get_result()->fetch_assoc()['c'] ?? 0);
    if ($busy === 0) {
      $mysqli->query("UPDATE rooms SET status='available' WHERE id=".$room_id);
    }
  }

  echo json_encode(['success'=>true]);
  exit;
}

/* ===========================================================
   DELETE -> remove booking
   - frees room if no other active bookings
   =========================================================== */
if ($method === 'DELETE') {
  parse_str($_SERVER['QUERY_STRING'] ?? '', $q);
  $id = (int)($q['id'] ?? 0);
  if (!$id) fail(400, 'Invalid booking id');

  $res = $mysqli->prepare("SELECT room_id FROM bookings WHERE id=?");
  $res->bind_param('i', $id);
  $res->execute();
  $row = $res->get_result()->fetch_assoc();
  if (!$row) fail(404, 'Booking not found');
  $room_id = (int)$row['room_id'];

  $del = $mysqli->prepare("DELETE FROM bookings WHERE id=?");
  $del->bind_param('i', $id);
  $del->execute();

  $act = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE room_id=? AND status IN ('pending','Pending','Booked','booked','Checked-in','checked-in','confirmed','Confirmed')");
  $act->bind_param('i', $room_id);
  $act->execute();
  $busy = (int)($act->get_result()->fetch_assoc()['c'] ?? 0);
  if ($busy === 0) {
    $mysqli->query("UPDATE rooms SET status='available' WHERE id=".$room_id);
  }

  echo json_encode(['success'=>true]);
  exit;
}

/* ===========================================================
   GET   -> list bookings (same shape your frontend expects)
   =========================================================== */
$q = $mysqli->query("
  SELECT b.id,
         COALESCE(u.name,'') AS customer_name, b.user_id AS customer_id,
         r.room_number, r.id AS room_id, r.type,
         b.check_in AS checkin, b.check_out AS checkout,
         0.0 AS amount, b.status
  FROM bookings b
  JOIN rooms r ON r.id=b.room_id
  LEFT JOIN users u ON u.id=b.user_id
  ORDER BY b.id DESC
");
echo json_encode($q->fetch_all(MYSQLI_ASSOC));

