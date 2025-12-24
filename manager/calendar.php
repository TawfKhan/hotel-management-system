<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Get manager's hotel (assuming one hotel per manager)
$manager_id = $_SESSION['user_id'];
$hotel_stmt = $pdo->prepare("SELECT id, name FROM hotels WHERE manager_id = ? AND status = 'approved' LIMIT 1");
$hotel_stmt->execute([$manager_id]);
$hotel = $hotel_stmt->fetch();

if (!$hotel) {
    die("No approved hotel found for this manager.");
}

$hotel_id = $hotel['id'];
$hotel_name = $hotel['name'];

$month = $_GET['month'] ?? date('Y-m');  // e.g., "2025-12"

// Validate month format
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$start_date = $month . '-01';
$end_date = date('Y-m-t', strtotime($start_date));  // Last day of month

// Fetch all rooms for this hotel
$stmt = $pdo->prepare("SELECT id, room_type FROM rooms WHERE hotel_id = ? ORDER BY room_type");
$stmt->execute([$hotel_id]);
$rooms = $stmt->fetchAll();

if (empty($rooms)) {
    die("No rooms found for your hotel.");
}

// Fetch all bookings that overlap with this month and are approved
$stmt = $pdo->prepare("
    SELECT room_id, check_in, check_out 
    FROM bookings 
    WHERE room_id IN (SELECT id FROM rooms WHERE hotel_id = ?) 
      AND status = 'approved'
      AND check_out >= ? 
      AND check_in <= ?
");
$stmt->execute([$hotel_id, $start_date, $end_date]);
$bookings = $stmt->fetchAll();

// Build a lookup array: room_id => [date => true] for booked dates
$booked_dates = [];
foreach ($bookings as $b) {
    $check_in = new DateTime($b['check_in']);
    $check_out = new DateTime($b['check_out']);
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($check_in, $interval, $check_out);

    foreach ($period as $date) {
        $date_str = $date->format('Y-m-d');
        if ($date_str >= $start_date && $date_str <= $end_date) {
            $booked_dates[$b['room_id']][$date_str] = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Availability Calendar - <?php echo htmlspecialchars($hotel_name); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .hotel-name {
            text-align: center;
            color: #3498db;
            font-size: 1.6em;
            margin-bottom: 30px;
        }
        .calendar-controls {
            text-align: center;
            margin-bottom: 30px;
        }
        .calendar-controls input[type="month"] {
            padding: 10px;
            font-size: 16px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        .calendar-controls button {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
        }
        .calendar-controls button:hover {
            background: #2980b9;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 12px;
            text-align: center;
            font-size: 14px;
        }
        th {
            background: #3498db;
            color: white;
            font-weight: bold;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        th:first-child {
            background: #2c3e50;
            position: sticky;
            left: 0;
            z-index: 11;
        }
        td:first-child {
            background: #f8f9fa;
            font-weight: bold;
            position: sticky;
            left: 0;
            z-index: 9;
        }
        .available {
            background-color: #d4edda;
            color: #155724;
        }
        .booked {
            background-color: #f8d7da;
            color: #721c24;
            font-weight: bold;
        }
        .legend {
            text-align: center;
            margin: 30px 0;
        }
        .legend span {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 8px;
            margin: 0 10px;
            font-weight: bold;
        }
        .back-link {
            text-align: center;
            margin-top: 40px;
        }
        .back-link a {
            background: #3498db;
            color: white;
            padding: 14px 30px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.2em;
        }
        .back-link a:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Room Availability Calendar</h1>
        <div class="hotel-name"><?php echo htmlspecialchars($hotel_name); ?></div>

        <div class="calendar-controls">
            <form method="GET">
                <input type="month" name="month" value="<?php echo $month; ?>" required>
                <button type="submit">View Month</button>
            </form>
        </div>

        <div class="legend">
            <span class="available">Available</span>
            <span class="booked">Booked / Reserved</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <?php foreach ($rooms as $room): ?>
                        <th><?php echo htmlspecialchars($room['room_type']); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $current = new DateTime($start_date);
                $end = new DateTime($end_date);
                $end->modify('+1 day'); // Include last day

                while ($current < $end) {
                    $date_str = $current->format('Y-m-d');
                    $day_name = $current->format('D');
                    $day_num = $current->format('j');

                    echo "<tr>";
                    echo "<td><strong>$day_name<br>$day_num</strong><br><small>$date_str</small></td>";

                    foreach ($rooms as $room) {
                        $is_booked = isset($booked_dates[$room['id']][$date_str]);
                        $class = $is_booked ? 'booked' : 'available';
                        $text = $is_booked ? 'Reserved' : 'Available';
                        echo "<td class='$class'>$text</td>";
                    }

                    echo "</tr>";
                    $current->modify('+1 day');
                }
                ?>
            </tbody>
        </table>

        <div class="back-link">
            <a href="dashboard.php">← Back to Manager Dashboard</a>
        </div>
    </div>
</body>
</html>