<?php
session_start();
require 'db_connect.php';  // Optional: for future server-side features
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tourism Portal - Book Your Perfect Trip</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>Welcome to Integrated Tourism Services</h1>
        <div class="auth-section">
            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                <p>Hello, <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>!
                <a href="logout.php">Logout</a></p>
            <?php else: ?>
                <p><a href="login.php">Login</a> | <a href="register.php">Register</a> to book services</p>
            <?php endif; ?>
        </div>
    </header>

    <section class="search-bar">
        <h2>Search for Places & Services</h2>
        <input type="text" id="searchInput" placeholder="Search hotels, rooms, amenities..." onkeyup="filterServices()">
    </section>

    <section class="services-grid">
        <h2>Available Hotel Rooms (Group 6 - Hotel Management)</h2>
        <div class="cards-container" id="cardsContainer">
            <p>Loading available rooms...</p>
        </div>
    </section>

    <section class="external-services">
        <h2>Book Integrated Services from Other Providers</h2>
        <div class="button-group">
            <button onclick="bookTour()">Book a Tour / Travel Ticket</button>
            <button onclick="bookRestaurant()">Reserve Restaurant Seats</button>
            <button onclick="orderTaxi()">Order a Taxi</button>
        </div>
        <p class="note">These buttons demonstrate consumption of external web services (replace URLs in js/scripts.js with real group endpoints).</p>
    </section>

    <footer>
        <p>&copy; 2025 Group 6 - Hotel Management System | Web Services Course Project</p>
    </footer>

    <script src="js/scripts.js"></script>
</body>
</html>