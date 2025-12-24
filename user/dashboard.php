<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Count unread messages for badge (optional enhancement)
$unread_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM messages 
    WHERE receiver_id = ? AND sender_id != ? AND seen = 0
");
$unread_stmt->execute([$user_id, $user_id]);
$unread_count = $unread_stmt->fetchColumn();

// Get search/filter parameters
$search = trim($_GET['search'] ?? '');
$min_price = floatval($_GET['min_price'] ?? 0);
$max_price = $_GET['max_price'] ?? '' ? floatval($_GET['max_price']) : PHP_INT_MAX;
$amenities = $_GET['amenities'] ?? '';

// Build base query - Show ALL rooms in approved hotels
$sql = "
    SELECT 
        h.id AS hotel_id,
        h.name AS hotel_name,
        h.description AS hotel_description,
        h.map_location,
        r.id AS room_id,
        r.room_type,
        r.price AS room_price,
        r.amenities,
        r.description AS room_description
    FROM hotels h
    JOIN rooms r ON h.id = r.hotel_id
    WHERE h.status = 'approved'
";

// Add filters
$params = [];
if ($search !== '') {
    $sql .= " AND (h.name LIKE ? OR h.description LIKE ? OR r.room_type LIKE ? OR r.amenities LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($min_price > 0) {
    $sql .= " AND r.price >= ?";
    $params[] = $min_price;
}
if ($max_price < PHP_INT_MAX) {
    $sql .= " AND r.price <= ?";
    $params[] = $max_price;
}
if ($amenities !== '') {
    $sql .= " AND r.amenities LIKE ?";
    $params[] = "%$amenities%";
}

$sql .= " ORDER BY h.name, r.room_type";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$raw_rooms = $stmt->fetchAll();

// Group by hotel
$hotels = [];
foreach ($raw_rooms as $row) {
    $hotel_id = $row['hotel_id'];
    if (!isset($hotels[$hotel_id])) {
        $hotels[$hotel_id] = [
            'name' => $row['hotel_name'],
            'description' => $row['hotel_description'],
            'map_location' => $row['map_location'],
            'images' => [],
            'rooms' => []
        ];
    }
    $hotels[$hotel_id]['rooms'][] = [
        'room_id' => $row['room_id'],
        'room_type' => $row['room_type'],
        'price' => $row['room_price'],
        'amenities' => $row['amenities'],
        'description' => $row['room_description'],
        'images' => []
    ];
}

// Load hotel and room images from folders - limit to 4
$hotel_base = '../uploads/hotels/';
foreach ($hotels as $hotel_id => &$hotel) {
    $hotel_dir = $hotel_base . $hotel_id . '/';
    if (is_dir($hotel_dir)) {
        $files = scandir($hotel_dir);
        $hotel_images = [];
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                $hotel_images[] = $hotel_dir . $file;
            }
        }
        $hotel['images'] = array_slice($hotel_images, 0, 4);
    }

    foreach ($hotel['rooms'] as &$room) {
        $room_dir = '../uploads/rooms/' . $room['room_id'] . '/';
        if (is_dir($room_dir)) {
            $files = scandir($room_dir);
            $room_images = [];
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..' && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                    $room_images[] = $room_dir . $file;
                }
            }
            $room['images'] = array_slice($room_images, 0, 4);
        }
    }
}
unset($room, $hotel);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Hotels & Rooms - Hotel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            color: #fff;
        }
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 30px;
        }
        header {
            text-align: center;
            margin-bottom: 30px;
        }
        h1 {
            font-size: 3.5em;
            font-weight: 700;
            margin: 0;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .user-greeting {
            font-size: 1.6em;
            margin: 15px 0;
            opacity: 0.95;
        }
        .filter-bar {
            background: rgba(255, 255, 255, 0.95);
            color: #333;
            padding: 35px;
            border-radius: 24px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            margin-bottom: 50px;
        }
        .filter-bar form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }
        .filter-bar label {
            font-weight: 600;
            color: #2c3e50;
        }
        .filter-bar input {
            padding: 16px;
            border: 2px solid #e0e0e0;
            border-radius: 14px;
            font-size: 16px;
            transition: all 0.3s;
        }
        .filter-bar input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2);
        }
        .filter-bar button {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 16px;
            border: none;
            border-radius: 14px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        .filter-bar button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        .results-count {
            text-align: center;
            font-size: 1.6em;
            margin-bottom: 40px;
            color: white;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .results-count a {
            color: #fff;
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 30px;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 600;
        }
        .results-count a:hover {
            background: rgba(255,255,255,0.3);
        }
        .hotel-card {
            background: white;
            color: #333;
            border-radius: 24px;
            padding: 40px;
            margin-bottom: 60px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            transition: transform 0.4s;
        }
        .hotel-card:hover {
            transform: translateY(-15px);
        }
        .hotel-header {
            margin-bottom: 40px;
        }
        .hotel-gallery {
            display: flex;
            gap: 20px;
            overflow-x: hidden;
            padding-bottom: 10px;
        }
        .hotel-gallery img {
            width: calc(25% - 15px);
            height: 300px;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            transition: all 0.4s;
            flex-shrink: 0;
        }
        .hotel-gallery img:hover {
            transform: scale(1.05);
            box-shadow: 0 20px 40px rgba(0,0,0,0.25);
            z-index: 10;
        }
        .no-hotel-img {
            width: calc(25% - 15px);
            height: 300px;
            background: #f0f0f0;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 1.3em;
            font-weight: 500;
            flex-shrink: 0;
        }
        .hotel-info {
            text-align: center;
            margin-top: 30px;
        }
        .hotel-info h2 {
            color: #2c3e50;
            font-size: 3em;
            margin: 0 0 20px 0;
        }
        .hotel-info p {
            color: #555;
            line-height: 1.8;
            font-size: 1.2em;
            max-width: 800px;
            margin: 0 auto 25px;
        }
        .map-link {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 14px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.2em;
            transition: all 0.3s;
        }
        .map-link:hover {
            background: #764ba2;
            transform: translateY(-5px);
        }
        .rooms-section h3 {
            color: #667eea;
            font-size: 2.5em;
            text-align: center;
            margin: 50px 0 40px;
            padding-bottom: 15px;
            border-bottom: 4px solid #667eea;
            display: inline-block;
        }
        .rooms-container {
            position: relative;
            padding: 20px 0;
        }
        .rooms-scroll {
            display: flex;
            overflow-x: auto;
            gap: 30px;
            padding: 20px 0;
            scroll-behavior: smooth;
        }
        .rooms-scroll::-webkit-scrollbar {
            height: 12px;
        }
        .rooms-scroll::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        .rooms-scroll::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 10px;
        }
        .room-card {
            background: #f8f9fa;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
            transition: all 0.4s;
            width: 380px;
            flex-shrink: 0;
        }
        .room-card:hover {
            transform: translateY(-15px);
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
        }
        .room-gallery {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            padding: 25px 25px 0 25px;
        }
        .room-gallery img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            border-radius: 16px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        }
        .no-room-img {
            width: 100%;
            height: 160px;
            background: #eee;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 1em;
            grid-column: span 2;
        }
        .room-details {
            padding: 30px;
        }
        .room-details h3 {
            color: #2c3e50;
            margin: 0 0 15px 0;
            font-size: 2em;
        }
        .price {
            font-size: 2.2em;
            font-weight: 700;
            color: #27ae60;
            margin: 15px 0;
        }
        .amenities {
            color: #555;
            margin: 15px 0;
            line-height: 1.7;
            font-size: 1.1em;
        }
        .book-btn {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            border: none;
            padding: 20px;
            border-radius: 18px;
            cursor: pointer;
            width: 100%;
            font-weight: bold;
            font-size: 1.5em;
            transition: all 0.4s;
            box-shadow: 0 10px 25px rgba(39, 174, 96, 0.4);
        }
        .book-btn:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(39, 174, 96, 0.5);
        }
        .footer-actions {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin: 80px 0 40px;
            flex-wrap: wrap;
        }
        .footer-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 18px 40px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 1.4em;
            font-weight: 600;
            transition: all 0.4s;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
            position: relative;
        }
        .footer-btn:hover {
            background: rgba(255,255,255,0.35);
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .footer-btn.logout-btn {
            background: rgba(231, 76, 60, 0.3);
        }
        .footer-btn.logout-btn:hover {
            background: rgba(231, 76, 60, 0.5);
        }
        .footer-btn.message-btn {
            background: rgba(153, 102, 255, 0.3); /* Purple for messages */
        }
        .footer-btn.message-btn:hover {
            background: rgba(153, 102, 255, 0.5);
        }
        .badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #e74c3c;
            color: white;
            font-size: 0.9em;
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 50px;
            min-width: 24px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        .badge.message {
            background: #9b59b6;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Explore All Hotels & Rooms</h1>
            <p class="user-greeting">Welcome back, <strong><?php echo htmlspecialchars($_SESSION['name'] ?? 'Guest'); ?></strong>! 🌟</p>
        </header>

        <!-- Search & Filter Bar -->
        <div class="filter-bar">
            <form method="GET">
                <div>
                    <label>🔍 Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Hotel name, room type, amenities...">
                </div>
                <div>
                    <label>💰 Min Price/Night ($)</label>
                    <input type="number" name="min_price" value="<?php echo $min_price > 0 ? $min_price : ''; ?>" min="0" step="0.01" placeholder="0">
                </div>
                <div>
                    <label>💵 Max Price/Night ($)</label>
                    <input type="number" name="max_price" value="<?php echo $max_price < PHP_INT_MAX ? $max_price : ''; ?>" min="0" step="0.01" placeholder="No limit">
                </div>
                <div>
                    <label>🏊 Specific Amenity</label>
                    <input type="text" name="amenities" value="<?php echo htmlspecialchars($amenities); ?>" placeholder="e.g., WiFi, Pool, Gym">
                </div>
                <div>
                    <button type="submit">Search & Filter</button>
                </div>
            </form>
        </div>

        <div class="results-count">
            <strong><?php echo count($raw_rooms); ?> room<?php echo count($raw_rooms) !== 1 ? 's' : ''; ?> listed across all hotels</strong>
            <?php if (!empty($_GET)): ?>
                <a href="dashboard.php">✕ Clear all filters</a>
            <?php endif; ?>
        </div>

        <?php if (empty($hotels)): ?>
            <div style="text-align:center; padding:100px; color:white; font-size:1.8em;">
                <p>No hotels found.</p>
                <p>Please check back later for new listings!</p>
            </div>
        <?php else: ?>
            <?php foreach ($hotels as $hotel): ?>
                <div class="hotel-card">
                    <!-- Your existing hotel and room display code (unchanged) -->
                    <div class="hotel-header">
                        <div class="hotel-gallery">
                            <?php if (!empty($hotel['images'])): ?>
                                <?php foreach ($hotel['images'] as $img): ?>
                                    <img src="<?php echo htmlspecialchars($img); ?>" alt="Hotel Image">
                                <?php endforeach; ?>
                                <?php if (count($hotel['images']) < 4): ?>
                                    <?php for ($i = count($hotel['images']); $i < 4; $i++): ?>
                                        <div class="no-hotel-img">No Image</div>
                                    <?php endfor; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php for ($i = 0; $i < 4; $i++): ?>
                                    <div class="no-hotel-img">No Image Available</div>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="hotel-info">
                        <h2><?php echo htmlspecialchars($hotel['name']); ?></h2>
                        <p><?php echo nl2br(htmlspecialchars($hotel['description'] ?: 'No description available.')); ?></p>
                        <?php if ($hotel['map_location']): ?>
                            <a href="<?php echo htmlspecialchars($hotel['map_location']); ?>" target="_blank" class="map-link">
                                📍 View on Map
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="rooms-section">
                        <h3>All Rooms</h3>
                        <div class="rooms-container">
                            <div class="scroll-arrow scroll-left" onclick="scrollRooms(this, -400)">‹</div>
                            <div class="scroll-arrow scroll-right" onclick="scrollRooms(this, 400)">›</div>
                            <div class="rooms-scroll">
                                <?php foreach ($hotel['rooms'] as $room): ?>
                                    <div class="room-card">
                                        <div class="room-gallery">
                                            <?php if (!empty($room['images'])): ?>
                                                <?php foreach ($room['images'] as $img): ?>
                                                    <img src="<?php echo htmlspecialchars($img); ?>" alt="Room Image">
                                                <?php endforeach; ?>
                                                <?php if (count($room['images']) < 4): ?>
                                                    <?php for ($i = count($room['images']); $i < 4; $i++): ?>
                                                        <div class="no-room-img">No Image</div>
                                                    <?php endfor; ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <?php for ($i = 0; $i < 4; $i++): ?>
                                                    <div class="no-room-img">No Image Available</div>
                                                <?php endfor; ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="room-details">
                                            <h3><?php echo htmlspecialchars($room['room_type']); ?></h3>
                                            <div class="price">$<?php echo number_format($room['price'], 2); ?> / night</div>
                                            <div class="amenities">
                                                <strong>Amenities:</strong> <?php echo htmlspecialchars($room['amenities'] ?: 'Standard'); ?>
                                            </div>
                                            <p><?php echo nl2br(htmlspecialchars($room['description'] ?: 'No description.')); ?></p>
                                            <a href="book_room.php?room_id=<?php echo $room['room_id']; ?>">
                                                <button class="book-btn">Book Now</button>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Enhanced Footer with Messages Button -->
        <div class="footer-actions">
            <a href="my_bookings.php" class="footer-btn">
                📜 My Booking History
            </a>
            <a href="messages.php" class="footer-btn message-btn">
                ✉️ Messages
                <?php if ($unread_count > 0): ?>
                    <span class="badge message"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="../logout.php" class="footer-btn logout-btn">
                🚪 Logout
            </a>
        </div>
    </div>

    <script>
        function scrollRooms(arrow, amount) {
            const container = arrow.parentElement.querySelector('.rooms-scroll');
            container.scrollLeft += amount;
        }

        document.querySelectorAll('.rooms-container').forEach(container => {
            const scroll = container.querySelector('.rooms-scroll');
            const leftArrow = container.querySelector('.scroll-left');
            const rightArrow = container.querySelector('.scroll-right');

            function updateArrows() {
                leftArrow.style.display = scroll.scrollLeft > 10 ? 'flex' : 'none';
                rightArrow.style.display = (scroll.scrollLeft + scroll.clientWidth < scroll.scrollWidth - 10) ? 'flex' : 'none';
            }

            scroll.addEventListener('scroll', updateArrows);
            window.addEventListener('resize', updateArrows);
            updateArrows();
        });
    </script>
</body>
</html>