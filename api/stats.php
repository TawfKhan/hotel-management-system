<?php
// api/stats.php - Public statistics endpoint for Tourists Trip Management System
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Restrict to main domain in production
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use GET.']);
    exit();
}

require '../db_connect.php';

try {
    // 1. Total hotels (approved only)
    $total_hotels = $pdo->query("SELECT COUNT(*) FROM hotels WHERE status = 'approved'")->fetchColumn();

    // 2. Total rooms
    $total_rooms = $pdo->query("
        SELECT COUNT(*) 
        FROM rooms r 
        JOIN hotels h ON r.hotel_id = h.id 
        WHERE h.status = 'approved'
    ")->fetchColumn();

    // 3. Currently occupied rooms (any active booking overlapping today)
    $today = date('Y-m-d');
    $occupied_rooms = $pdo->query("
        SELECT COUNT(DISTINCT b.room_id) 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN hotels h ON r.hotel_id = h.id
        WHERE h.status = 'approved'
          AND b.status = 'approved'
          AND b.check_in <= '$today'
          AND b.check_out > '$today'
    ")->fetchColumn();

    // 4. Occupancy rate today
    $occupancy_rate = $total_rooms > 0 
        ? round(($occupied_rooms / $total_rooms) * 100, 2) 
        : 0;

    // 5. Booking stats
    $booking_stats = $pdo->query("
        SELECT 
            COUNT(*) AS total_bookings,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) AS confirmed_bookings,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN total_cost ELSE 0 END), 0) AS confirmed_revenue
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN hotels h ON r.hotel_id = h.id
        WHERE h.status = 'approved'
    ")->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "generated_at" => date('Y-m-d H:i:s'),
        "statistics" => [
            "total_hotels" => (int)$total_hotels,
            "total_rooms" => (int)$total_rooms,
            "occupied_rooms_today" => (int)$occupied_rooms,
            "available_rooms_today" => (int)($total_rooms - $occupied_rooms),
            "occupancy_rate_today_percent" => $occupancy_rate,
            "total_bookings" => (int)$booking_stats['total_bookings'],
            "confirmed_bookings" => (int)$booking_stats['confirmed_bookings'],
            "confirmed_revenue_usd" => (float)$booking_stats['confirmed_revenue']
        ]
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Internal server error",
        "generated_at" => date('Y-m-d H:i:s')
    ]);
}
?>