<?php
// api/hotels.php - List approved hotels with image and room count
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Restrict in production
header('Access-Control-Allow-Methods: GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed. Use GET."]);
    exit();
}

require '../db_connect.php';

try {
    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            description,
            map_location,
            (SELECT COUNT(*) FROM rooms r WHERE r.hotel_id = h.id) AS total_rooms
        FROM hotels h
        WHERE status = 'approved'
        ORDER BY name
    ");
    $stmt->execute();
    $hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Dynamic base URL - works on localhost AND live server
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script_path = dirname($_SERVER['SCRIPT_NAME']); // e.g., /hotel_management/api
    $base_url = $protocol . '://' . $host . substr($script_path, 0, strpos($script_path, '/api')); // Root path

    // Add first image URL
    foreach ($hotels as &$hotel) {
        $dir = "uploads/hotels/{$hotel['id']}/";
        $full_dir = "../" . $dir;
        $images = glob($full_dir . "*.{jpg,jpeg,png,gif}", GLOB_BRACE);

        $hotel['image'] = !empty($images)
            ? $base_url . '/' . $dir . basename($images[0])
            : null;

        // Optional: Add more stats later
        $hotel['url'] = $base_url . '/user/dashboard.php?hotel_id=' . $hotel['id']; // Direct link (optional)
    }
    unset($hotel); // Break reference

    echo json_encode([
        "success" => true,
        "count" => count($hotels),
        "generated_at" => date('Y-m-d H:i:s'),
        "data" => $hotels
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Server error"
    ]);
}
?>