<?php
// api/search.php
header('Content-Type: application/json');
require '../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit();
}

$q = trim($_GET['q'] ?? '');
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$max_price = floatval($_GET['max_price'] ?? 0);

$sql = "
    SELECT 
        h.id AS hotel_id,
        h.name AS hotel_name,
        h.description,
        h.map_location,
        r.id AS room_id,
        r.room_type,
        r.price,
        r.amenities
    FROM hotels h
    JOIN rooms r ON h.id = r.hotel_id
    WHERE h.status = 'approved'
";
$params = [];

if ($q) {
    $sql .= " AND (h.name LIKE ? OR h.description LIKE ? OR r.room_type LIKE ?)";
    $like = "%$q%";
    $params = [$like, $like, $like];
}
if ($max_price > 0) {
    $sql .= " AND r.price <= ?";
    $params[] = $max_price;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group + add availability if dates provided
$hotels_out = [];
foreach ($results as $row) {
    $hid = $row['hotel_id'];
    if (!isset($hotels_out[$hid])) {
        $hotels_out[$hid] = [
            'hotel_id' => $hid,
            'hotel_name' => $row['hotel_name'],
            'description' => $row['description'],
            'map_location' => $row['map_location'],
            'rooms' => []
        ];
    }
    $room = [
        'room_id' => $row['room_id'],
        'room_type' => $row['room_type'],
        'price' => (float)$row['price'],
        'amenities' => $row['amenities']
    ];

    // If dates given, check availability
    if ($check_in && $check_out) {
        $overlap = $pdo->prepare("
            SELECT 1 FROM bookings 
            WHERE room_id = ? AND status = 'approved'
              AND check_in < ? AND check_out > ?
        ");
        $overlap->execute([$row['room_id'], $check_out, $check_in]);
        $room['available'] = !$overlap->fetch();
    }

    $hotels_out[$hid]['rooms'][] = $room;
}

echo json_encode([
    "success" => true,
    "query" => $q,
    "results" => array_values($hotels_out)
]);
?>