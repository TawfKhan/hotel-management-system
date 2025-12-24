<?php
// api/availability.php?room_id=45&check_in=2025-01-10&check_out=2025-01-15
header('Content-Type: application/json');
require '../db_connect.php';

$room_id = intval($_GET['room_id'] ?? 0);
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';

if (!$room_id || !$check_in || !$check_out) {
    http_response_code(400);
    echo json_encode(["error" => "room_id, check_in, check_out required"]);
    exit();
}

$overlap = $pdo->prepare("
    SELECT 1 FROM bookings 
    WHERE room_id = ? AND status = 'approved'
      AND check_in < ? AND check_out > ?
");
$overlap->execute([$room_id, $check_out, $check_in]);

$is_available = !$overlap->fetch();

echo json_encode([
    "room_id" => $room_id,
    "check_in" => $check_in,
    "check_out" => $check_out,
    "available" => $is_available
]);
?>