<?php
// api/rooms.php - RESTful endpoint for room data
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Restrict in production
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require '../db_connect.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Optional: filter by hotel_id
        $hotel_id = $_GET['hotel_id'] ?? null;

        if ($hotel_id) {
            $hotel_id = intval($hotel_id);
            $stmt = $pdo->prepare("
                SELECT 
                    r.id AS room_id,
                    r.room_type,
                    r.price,
                    r.amenities,
                    r.description,
                    h.id AS hotel_id,
                    h.name AS hotel_name
                FROM rooms r
                JOIN hotels h ON r.hotel_id = h.id
                WHERE h.id = ? AND h.status = 'approved'
                ORDER BY r.room_type
            ");
            $stmt->execute([$hotel_id]);
        } else {
            // All rooms from approved hotels
            $stmt = $pdo->prepare("
                SELECT 
                    r.id AS room_id,
                    r.room_type,
                    r.price,
                    r.amenities,
                    r.description,
                    h.id AS hotel_id,
                    h.name AS hotel_name
                FROM rooms r
                JOIN hotels h ON r.hotel_id = h.id
                WHERE h.status = 'approved'
                ORDER BY h.name, r.room_type
            ");
            $stmt->execute();
        }

        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Optional: Group by hotel (better for main system)
        $grouped = [];
        foreach ($rooms as $room) {
            $hid = $room['hotel_id'];
            if (!isset($grouped[$hid])) {
                $grouped[$hid] = [
                    'hotel_id' => $hid,
                    'hotel_name' => $room['hotel_name'],
                    'rooms' => []
                ];
            }
            unset($room['hotel_id'], $room['hotel_name']);
            $grouped[$hid]['rooms'][] = $room;
        }

        echo json_encode([
            "success" => true,
            "count" => count($rooms),
            "data" => array_values($grouped) // Clean indexed array
        ]);
        break;

    // === WRITE OPERATIONS BELOW (Secure with auth in production) ===
    // Uncomment session check when integrating with manager login

    /*
    session_start();
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
        http_response_code(401);
        echo json_encode(["error" => "Unauthorized: Login as manager/admin required"]);
        exit();
    }
    */

    case 'POST':
        // Create new room (manager only)
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || empty($input['hotel_id']) || empty($input['room_type']) || !isset($input['price']) || $input['price'] <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "hotel_id, room_type, and positive price required"]);
            exit();
        }

        $hotel_id = intval($input['hotel_id']);

        // Verify manager owns this hotel
        $check_stmt = $pdo->prepare("SELECT id FROM hotels WHERE id = ? AND manager_id = ? AND status = 'approved'");
        $check_stmt->execute([$hotel_id, $_SESSION['user_id'] ?? 0]);
        if (!$check_stmt->fetch()) {
            http_response_code(403);
            echo json_encode(["error" => "Unauthorized: You don't manage this hotel"]);
            exit();
        }

        $stmt = $pdo->prepare("
            INSERT INTO rooms (hotel_id, room_type, price, amenities, description) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $hotel_id,
            $input['room_type'],
            $input['price'],
            $input['amenities'] ?? '',
            $input['description'] ?? ''
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Room created successfully",
            "room_id" => $pdo->lastInsertId()
        ]);
        break;

    case 'PUT':
        // Update room
        parse_str($_SERVER['QUERY_STRING'], $query);
        $room_id = $query['id'] ?? null;

        if (!$room_id || !is_numeric($room_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Room ID required (?id=XX)"]);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            http_response_code(400);
            echo json_encode(["error" => "No data provided"]);
            exit();
        }

        // Verify ownership
        $owner_stmt = $pdo->prepare("
            SELECT r.id FROM rooms r
            JOIN hotels h ON r.hotel_id = h.id
            WHERE r.id = ? AND h.manager_id = ?
        ");
        $owner_stmt->execute([$room_id, $_SESSION['user_id'] ?? 0]);
        if (!$owner_stmt->fetch()) {
            http_response_code(403);
            echo json_encode(["error" => "Unauthorized: Not your room"]);
            exit();
        }

        $allowed = ['room_type', 'price', 'amenities', 'description'];
        $sets = [];
        $params = [];
        foreach ($allowed as $field) {
            if (isset($input[$field])) {
                $sets[] = "$field = ?";
                $params[] = $input[$field];
            }
        }

        if (empty($sets)) {
            http_response_code(400);
            echo json_encode(["error" => "No valid fields to update"]);
            exit();
        }

        $params[] = $room_id;
        $sql = "UPDATE rooms SET " . implode(', ', $sets) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode(["success" => true, "message" => "Room updated"]);
        break;

    case 'DELETE':
        // Delete room
        parse_str($_SERVER['QUERY_STRING'], $query);
        $room_id = $query['id'] ?? null;

        if (!$room_id || !is_numeric($room_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Room ID required (?id=XX)"]);
            exit();
        }

        // Verify ownership
        $owner_stmt = $pdo->prepare("
            SELECT r.id FROM rooms r
            JOIN hotels h ON r.hotel_id = h.id
            WHERE r.id = ? AND h.manager_id = ?
        ");
        $owner_stmt->execute([$room_id, $_SESSION['user_id'] ?? 0]);
        if (!$owner_stmt->fetch()) {
            http_response_code(403);
            echo json_encode(["error" => "Unauthorized: Not your room"]);
            exit();
        }

        $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
        $stmt->execute([$room_id]);

        echo json_encode(["success" => true, "message" => "Room deleted"]);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
        break;
}
?>