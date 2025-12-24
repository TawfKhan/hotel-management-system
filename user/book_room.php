<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get selected room from URL
$selected_room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;

// Fetch selected room (if any) - no availability filter
$selected_hotel_id = 0;
$selected_room = null;
if ($selected_room_id > 0) {
    $room_stmt = $pdo->prepare("
        SELECT r.*, h.id AS hotel_id, h.name AS hotel_name
        FROM rooms r
        JOIN hotels h ON r.hotel_id = h.id
        WHERE r.id = ? AND h.status = 'approved'
    ");
    $room_stmt->execute([$selected_room_id]);
    $selected_room = $room_stmt->fetch();
    if ($selected_room) {
        $selected_hotel_id = $selected_room['hotel_id'];
    }
}

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_ids = $_POST['room_ids'] ?? [];
    $check_in = trim($_POST['check_in']);
    $check_out = trim($_POST['check_out']);
    $payment_method_key = trim($_POST['payment_method'] ?? '');
    $hotel_id = intval($_POST['hotel_id'] ?? 0);

    if (empty($room_ids)) {
        $error = "Please select at least one room.";
    } elseif (empty($check_in) || empty($check_out)) {
        $error = "Please select check-in and check-out dates.";
    } elseif (strtotime($check_out) <= strtotime($check_in)) {
        $error = "Check-out must be after check-in.";
    } elseif (empty($payment_method_key)) {
        $error = "Please select a payment account.";
    } elseif ($hotel_id <= 0) {
        $error = "Invalid hotel.";
    } else {
        $hotel_stmt = $pdo->prepare("SELECT cbe_account, boa_account, awash_account, coop_account FROM hotels WHERE id = ? AND status = 'approved'");
        $hotel_stmt->execute([$hotel_id]);
        $hotel_data = $hotel_stmt->fetch();

        if (!$hotel_data) {
            $error = "Hotel not approved.";
        } else {
            $account_number = $hotel_data[$payment_method_key] ?? '';
            if (empty($account_number)) {
                $error = "Selected bank account not registered.";
            } else {
                $bank_names = [
                    'cbe_account' => 'Commercial Bank of Ethiopia (CBE)',
                    'boa_account' => 'Bank of Abyssinia (BOA)',
                    'awash_account' => 'Awash Bank',
                    'coop_account' => 'Cooperative Bank of Oromia (COOP)'
                ];
                $selected_bank = $bank_names[$payment_method_key] ?? 'Bank';

                // Backend double-booking check (safety)
                $conflict = false;
                foreach ($room_ids as $room_id) {
                    $check_stmt = $pdo->prepare("
                        SELECT 1 FROM bookings 
                        WHERE room_id = ? AND status = 'approved'
                          AND (
                              (check_in <= ? AND check_out > ?) OR
                              (check_in < ? AND check_out >= ?) OR
                              (check_in >= ? AND check_out <= ?)
                          )
                    ");
                    $check_stmt->execute([
                        $room_id,
                        $check_in, $check_in,
                        $check_out, $check_out,
                        $check_in, $check_out
                    ]);
                    if ($check_stmt->fetch()) {
                        $conflict = true;
                        break;
                    }
                }

                if ($conflict) {
                    $error = "Selected dates are unavailable. Please choose different dates.";
                } else {
                    // Upload proof
                    $proof_path = null;
                    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {
                        $upload_dir = '../uploads/proofs/';
                        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                        $ext = strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
                        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
                        if (in_array($ext, $allowed) && $_FILES['payment_proof']['size'] < 5000000) {
                            $filename = time() . '_proof_' . $user_id . '.' . $ext;
                            $target = $upload_dir . $filename;
                            if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $target)) {
                                $proof_path = 'uploads/proofs/' . $filename;
                            }
                        } else {
                            $error = "Invalid file (JPG/PNG/PDF, <5MB).";
                        }
                    } else {
                        $error = "Payment proof required.";
                    }

                    if (empty($error)) {
                        $days = (strtotime($check_out) - strtotime($check_in)) / 86400;
                        $total_cost = 0;

                        foreach ($room_ids as $room_id) {
                            $price_stmt = $pdo->prepare("SELECT price FROM rooms WHERE id = ?");
                            $price_stmt->execute([$room_id]);
                            $price = $price_stmt->fetchColumn();
                            $total_cost += $price * $days;

                            $insert = $pdo->prepare("
                                INSERT INTO bookings 
                                (user_id, room_id, check_in, check_out, payment_method, payment_proof, total_cost, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                            ");
                            $payment_info = $selected_bank . " - A/C: " . $account_number;
                            $insert->execute([$user_id, $room_id, $check_in, $check_out, $payment_info, $proof_path, $total_cost]);
                        }

                        $message = "<div class='success-message'>
                            <strong>Booking Submitted Successfully!</strong><br><br>
                            Total: <strong>$" . number_format($total_cost, 2) . "</strong><br>
                            Pay to: <strong>$selected_bank</strong><br>
                            Account: <strong>$account_number</strong><br><br>
                            Status: <strong>Pending Approval</strong>
                        </div>";
                    }
                }
            }
        }
    }
}

// Fetch all rooms from approved hotels
$display_hotels = [];

if ($selected_room && $selected_hotel_id > 0) {
    $stmt = $pdo->prepare("
        SELECT h.id AS hotel_id, h.name AS hotel_name,
               r.id AS room_id, r.room_type, r.price AS room_price, r.amenities
        FROM hotels h
        JOIN rooms r ON h.id = r.hotel_id
        WHERE h.id = ? AND h.status = 'approved'
        ORDER BY r.room_type
    ");
    $stmt->execute([$selected_hotel_id]);
    $rows = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT h.id AS hotel_id, h.name AS hotel_name,
               r.id AS room_id, r.room_type, r.price AS room_price, r.amenities
        FROM hotels h
        JOIN rooms r ON h.id = r.hotel_id
        WHERE h.status = 'approved'
        ORDER BY h.name, r.room_type
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll();
}

// Group rooms by hotel
foreach ($rows as $row) {
    $hid = $row['hotel_id'];
    if (!isset($display_hotels[$hid])) {
        $display_hotels[$hid] = ['name' => $row['hotel_name'], 'rooms' => []];
    }
    $display_hotels[$hid]['rooms'][] = [
        'room_id' => $row['room_id'],
        'room_type' => $row['room_type'],
        'price' => $row['room_price'],
        'amenities' => $row['amenities']
    ];
}

// Fetch all booked date ranges for calendar disabling
$booked_ranges = [];
$booked_stmt = $pdo->prepare("
    SELECT room_id, check_in, check_out 
    FROM bookings 
    WHERE status = 'approved'
");
$booked_stmt->execute();
$bookings = $booked_stmt->fetchAll();

$booked_dates = []; // room_id => [dates]
foreach ($bookings as $b) {
    $start = new DateTime($b['check_in']);
    $end = new DateTime($b['check_out']);
    $end = $end->modify('-1 day'); // checkout day is free

    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start, $interval, $end);

    foreach ($period as $dt) {
        $date = $dt->format('Y-m-d');
        $booked_dates[$b['room_id']][] = $date;
    }
}

$booked_json = json_encode($booked_dates);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Stay</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            color: #333;
        }
        .container { max-width: 1100px; margin: 40px auto; padding: 20px; }
        header { text-align: center; margin-bottom: 40px; color: white; }
        h1 { font-size: 3.5em; font-weight: 700; text-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .subtitle { font-size: 1.4em; opacity: 0.9; }
        .booking-card {
            background: white;
            border-radius: 24px;
            padding: 50px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .form-group label { font-weight: 600; color: #444; margin-bottom: 12px; font-size: 1.1em; }
        .form-group input, .form-group select {
            padding: 18px; border: 2px solid #e0e0e0; border-radius: 16px; font-size: 1.1em; background: #f8f9fa;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none; border-color: #667eea; box-shadow: 0 0 0 4px rgba(102,126,234,0.1); background: white;
        }
        .hotel-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 20px; padding: 35px; margin-bottom: 40px; box-shadow: 0 8px 25px rgba(0,0,0,0.05);
        }
        .hotel-section h2 {
            color: #2c3e50; font-size: 2.2em; text-align: center; padding-bottom: 15px; border-bottom: 3px solid #667eea;
        }
        .account-selector {
            background: white; border-radius: 16px; padding: 25px; margin-bottom: 30px; border: 2px solid #667eea; text-align: center;
        }
        .rooms-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px;
        }
        .room-card {
            background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.4s; border: 2px solid transparent;
        }
        .room-card:hover { transform: translateY(-12px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); border-color: #667eea; }
        .room-card input[type="checkbox"] { position: absolute; opacity: 0; }
        .room-card label { display: block; cursor: pointer; height: 100%; }
        .room-card input[type="checkbox"]:checked + .room-content {
            background: linear-gradient(135deg, #667eea, #764ba2); color: white;
        }
        .room-content { padding: 30px; transition: all 0.3s; }
        .room-type { font-size: 1.8em; font-weight: 600; }
        .room-price { font-size: 2em; font-weight: 700; color: #27ae60; margin: 15px 0; }
        .room-card input[type="checkbox"]:checked + .room-content .room-price { color: #fff; }
        .amenities { font-size: 1.1em; line-height: 1.6; opacity: 0.9; }
        .proof-upload {
            background: #f8f9fa; border-radius: 20px; padding: 30px; text-align: center; margin: 40px 0; border: 2px dashed #667eea;
        }
        .total-cost {
            background: linear-gradient(135deg, #667eea, #764ba2); color: white; text-align: center; padding: 35px;
            border-radius: 20px; margin: 40px 0; font-size: 2.2em; font-weight: 700; box-shadow: 0 10px 30px rgba(102,126,234,0.3);
        }
        .submit-btn {
            background: linear-gradient(135deg, #27ae60, #2ecc71); color: white; padding: 25px; border: none;
            border-radius: 20px; font-size: 1.8em; font-weight: 700; cursor: pointer; width: 100%; transition: all 0.4s;
            box-shadow: 0 10px 30px rgba(39,174,96,0.4);
        }
        .submit-btn:hover { transform: translateY(-5px); box-shadow: 0 20px 40px rgba(39,174,96,0.5); }
        .success-message {
            background: linear-gradient(135deg, #d4edda, #c3e6cb); color: #155724; padding: 40px; border-radius: 20px;
            text-align: center; font-size: 1.6em; margin: 40px 0; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb); color: #721c24; padding: 30px; border-radius: 20px;
            text-align: center; font-size: 1.4em; margin: 40px 0; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .back-link { text-align: center; margin-top: 50px; }
        .back-link a {
            color: white; font-size: 1.3em; padding: 15px 40px; background: #34495e; border-radius: 15px;
            text-decoration: none; transition: all 0.3s;
        }
        .back-link a:hover { background: #2c3e50; transform: translateY(-3px); }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Book Your Stay</h1>
            <?php if ($selected_room): ?>
                <p class="subtitle">Booking at <strong><?php echo htmlspecialchars($selected_room['hotel_name']); ?></strong><br>
                Selected: <strong><?php echo htmlspecialchars($selected_room['room_type']); ?></strong></p>
            <?php else: ?>
                <p class="subtitle">Choose your perfect room from all available options</p>
            <?php endif; ?>
        </header>

        <div class="booking-card">
            <?php if ($message): echo $message; endif; ?>
            <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="booking-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Check-in Date *</label>
                        <input type="text" name="check_in" id="check_in" placeholder="Select date" required readonly>
                    </div>
                    <div class="form-group">
                        <label>Check-out Date *</label>
                        <input type="text" name="check_out" id="check_out" placeholder="Select date" required readonly>
                    </div>
                </div>

                <h2>Select Room(s)</h2>
                <?php if (empty($display_hotels)): ?>
                    <p style="text-align:center; color:#95a5a6; font-size:1.6em; padding:60px 0;">No rooms available at this time.</p>
                <?php else: ?>
                    <?php foreach ($display_hotels as $hotel_id => $hotel): ?>
                        <div class="hotel-section">
                            <h2><?php echo htmlspecialchars($hotel['name']); ?></h2>
                            
                            <?php 
                            $bank_stmt = $pdo->prepare("SELECT cbe_account, boa_account, awash_account, coop_account FROM hotels WHERE id = ?");
                            $bank_stmt->execute([$hotel_id]);
                            $banks = $bank_stmt->fetch();
                            ?>
                            <?php if ($banks && ($banks['cbe_account'] || $banks['boa_account'] || $banks['awash_account'] || $banks['coop_account'])): ?>
                                <div class="account-selector">
                                    <label>Payment Account *</label>
                                    <select name="payment_method" required>
                                        <option value="">-- Choose Bank --</option>
                                        <?php if ($banks['cbe_account']): ?>
                                            <option value="cbe_account">CBE - <?php echo htmlspecialchars($banks['cbe_account']); ?></option>
                                        <?php endif; ?>
                                        <?php if ($banks['boa_account']): ?>
                                            <option value="boa_account">BOA - <?php echo htmlspecialchars($banks['boa_account']); ?></option>
                                        <?php endif; ?>
                                        <?php if ($banks['awash_account']): ?>
                                            <option value="awash_account">Awash - <?php echo htmlspecialchars($banks['awash_account']); ?></option>
                                        <?php endif; ?>
                                        <?php if ($banks['coop_account']): ?>
                                            <option value="coop_account">COOP - <?php echo htmlspecialchars($banks['coop_account']); ?></option>
                                        <?php endif; ?>
                                    </select>
                                    <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>">
                                </div>
                            <?php else: ?>
                                <p style="color:#e74c3c; text-align:center;">No payment accounts registered.</p>
                                <?php continue; ?>
                            <?php endif; ?>

                            <div class="rooms-grid">
                                <?php foreach ($hotel['rooms'] as $room): ?>
                                    <div class="room-card">
                                        <input type="checkbox" name="room_ids[]" value="<?php echo $room['room_id']; ?>"
                                            id="room_<?php echo $room['room_id']; ?>" data-room-id="<?php echo $room['room_id']; ?>"
                                            <?php echo ($selected_room && $room['room_id'] == $selected_room_id) ? 'checked' : ''; ?>>
                                        <label for="room_<?php echo $room['room_id']; ?>">
                                            <div class="room-content">
                                                <div class="room-type"><?php echo htmlspecialchars($room['room_type']); ?></div>
                                                <div class="room-price">$<?php echo number_format($room['price'], 2); ?> /night</div>
                                                <div class="amenities"><?php echo nl2br(htmlspecialchars($room['amenities'] ?: 'Standard')); ?></div>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="proof-upload">
                    <label>Upload Payment Proof *</label>
                    <input type="file" name="payment_proof" accept="image/*,.pdf" required>
                    <p style="margin-top:15px; color:#666;">JPG, PNG, PDF • Max 5MB</p>
                </div>

                <div class="total-cost" id="total-price">Total Cost: $0.00</div>

                <button type="submit" class="submit-btn">Submit Booking Request</button>
            </form>

            <div class="back-link">
                <a href="dashboard.php">← Back to Dashboard</a>
            </div>
        </div>
    </div>

    <script>
        const bookedDates = <?php echo $booked_json; ?>;

        let checkInPicker, checkOutPicker;

        function updateCalendar() {
            const selected = Array.from(document.querySelectorAll('input[name="room_ids[]"]:checked'))
                .map(cb => parseInt(cb.dataset.roomId));

            let disabled = [];
            selected.forEach(id => {
                if (bookedDates[id]) disabled = disabled.concat(bookedDates[id]);
            });

            if (checkInPicker) checkInPicker.destroy();
            if (checkOutPicker) checkOutPicker.destroy();

            const today = new Date();
            today.setHours(0,0,0,0);

            checkInPicker = flatpickr("#check_in", {
                dateFormat: "Y-m-d",
                minDate: today,
                disable: disabled,
                onChange: (dates, str) => {
                    if (str) checkOutPicker.set('minDate', str);
                    calculateTotal();
                }
            });

            checkOutPicker = flatpickr("#check_out", {
                dateFormat: "Y-m-d",
                minDate: today,
                disable: disabled,
                onChange: calculateTotal
            });
        }

        function calculateTotal() {
            const cin = document.getElementById('check_in').value;
            const cout = document.getElementById('check_out').value;

            if (!cin || !cout) {
                document.getElementById('total-price').innerHTML = 'Total Cost: $0.00';
                return;
            }

            const days = Math.ceil((new Date(cout) - new Date(cin)) / 86400000);
            if (days <= 0) {
                document.getElementById('total-price').innerHTML = '<span style="color:#e74c3c;">Invalid dates</span>';
                return;
            }

            let total = 0;
            document.querySelectorAll('input[name="room_ids[]"]:checked').forEach(cb => {
                const priceText = cb.closest('.room-card').querySelector('.room-price').textContent;
                const price = parseFloat(priceText.replace('$', '').replace('/night', ''));
                total += price * days;
            });

            document.getElementById('total-price').innerHTML = `
                <div>Total Cost</div>
                <div style="font-size:2.5em; margin:15px 0;">$${total.toFixed(2)}</div>
                <div style="font-size:1.2em; opacity:0.9;">${days} night${days > 1 ? 's' : ''}</div>
            `;
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateCalendar();
            document.querySelectorAll('input[name="room_ids[]"]').forEach(cb => {
                cb.addEventListener('change', updateCalendar);
            });
        });
    </script>
</body>
</html>