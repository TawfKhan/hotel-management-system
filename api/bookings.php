<?php
// api/bookings.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Restrict to main system domain in production
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require '../db_connect.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Optional: Return all bookings (for admin/main system sync)
        // You can add filters later (user_id, status, etc.)
        $stmt = $pdo->prepare("
            SELECT 
                b.id AS booking_id,
                b.check_in,
                b.check_out,
                b.total_cost,
                b.status,
                b.sent_at,
                u.name AS customer_name,
                u.email AS customer_email,
                r.room_type,
                h.name AS hotel_name
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            JOIN rooms r ON b.room_id = r.id
            JOIN hotels h ON r.hotel_id = h.id
            ORDER BY b.sent_at DESC
        ");
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "count" => count($bookings),
            "data" => $bookings
        ]);
        break;

    case 'POST':
        // Create new booking(s) from main system
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON input"]);
            exit();
        }

        $room_ids   = $input['room_ids'] ?? [];
        $user_id    = intval($input['user_id'] ?? 0);
        $check_in   = $input['check_in'] ?? '';
        $check_out  = $input['check_out'] ?? '';
        $notes      = $input['notes'] ?? ''; // Optional from main system

        // Validation
        if ($user_id <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "Valid user_id is required"]);
            exit();
        }

        if (empty($room_ids) || !is_array($room_ids)) {
            http_response_code(400);
            echo json_encode(["error" => "room_ids must be a non-empty array"]);
            exit();
        }

        if (empty($check_in) || empty($check_out)) {
            http_response_code(400);
            echo json_encode(["error" => "check_in and check_out dates are required"]);
            exit();
        }

        if (strtotime($check_out) <= strtotime($check_in)) {
            http_response_code(400);
            echo json_encode(["error" => "check_out must be after check_in"]);
            exit();
        }

        // Begin transaction for safety
        $pdo->beginTransaction();
        $created_bookings = [];
        $total_cost = 0;

        try {
            foreach ($room_ids as $room_id) {
                $room_id = intval($room_id);

                // Validate room exists and hotel approved
                $room_stmt = $pdo->prepare("
                    SELECT r.price, h.status AS hotel_status 
                    FROM rooms r 
                    JOIN hotels h ON r.hotel_id = h.id 
                    WHERE r.id = ?
                ");
                $room_stmt->execute([$room_id]);
                $room = $room_stmt->fetch();

                if (!$room) {
                    throw new Exception("Room ID $room_id not found");
                }
                if ($room['hotel_status'] !== 'approved') {
                    throw new Exception("Room ID $room_id belongs to unapproved hotel");
                }

                // Critical: Overlap check (pending + approved bookings)
                $overlap_stmt = $pdo->prepare("
                    SELECT id FROM bookings 
                    WHERE room_id = ? 
                      AND status IN ('pending', 'approved')
                      AND (
                          (check_in <= ? AND check_out > ?) OR
                          (check_in < ? AND check_out >= ?) OR
                          (check_in >= ? AND check_out <= ?)
                      )
                ");
                $overlap_stmt->execute([
                    $room_id,
                    $check_out, $check_in,   // Case 1
                    $check_out, $check_out,  // Case 2
                    $check_in,  $check_out   // Case 3
                ]);

                if ($overlap_stmt->fetch()) {
                    throw new Exception("Room ID $room_id is already booked for selected dates");
                }

                // Calculate cost
                $days = (strtotime($check_out) - strtotime($check_in)) / 86400;
                $room_cost = $room['price'] * $days;
                $total_cost += $room_cost;

                // Insert booking
                $insert_stmt = $pdo->prepare("
                    INSERT INTO bookings 
                    (user_id, room_id, check_in, check_out, total_cost, status, sent_at) 
                    VALUES (?, ?, ?, ?, ?, 'pending', NOW())
                ");
                $insert_stmt->execute([$user_id, $room_id, $check_in, $check_out, $room_cost]);

                $booking_id = $pdo->lastInsertId();
                $created_bookings[] = $booking_id;
            }

            $pdo->commit();

            echo json_encode([
                "success" => true,
                "message" => "Booking request(s) submitted successfully. Awaiting manager approval.",
                "booking_ids" => $created_bookings,
                "total_cost" => number_format($total_cost, 2),
                "rooms_booked" => count($created_bookings),
                "check_in" => $check_in,
                "check_out" => $check_out
            ]);

        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "error" => $e->getMessage()
            ]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed. Use GET or POST."]);
        break;
}
?>