<?php
session_start();

require __DIR__ . '/_bootstrap.php';

header("Content-Type: application/json");
if (isset($_SESSION['user_id'])) {
  echo json_encode(["loggedIn"=>true,"email"=>$_SESSION['email'],"role"=>$_SESSION['role']]);
} else {
  echo json_encode(["loggedIn"=>false]);
}
