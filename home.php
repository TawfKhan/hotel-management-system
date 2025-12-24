<?php
require 'db_connect.php';  // For fetching approved hotels

// Fetch 6 random approved hotels for featured section
$stmt = $pdo->prepare("
    SELECT h.id, h.name, h.description, h.map_location 
    FROM hotels h
    WHERE h.status = 'approved'
    ORDER BY RAND()
    LIMIT 6
");
$stmt->execute();
$featured_hotels = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Hotel Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <!-- Font Awesome for Real Social Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
            background: #f8f9fa;
            color: #2c3e50;
        }
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 150px 20px;
            position: relative;
            overflow: hidden;
        }
        header:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.3);
            z-index: 1;
        }
        header > * {
            position: relative;
            z-index: 2;
        }
        h1 {
            font-size: 3.5em;
            margin: 0 0 20px;
        }
        .hero-subtitle {
            font-size: 1.8em;
            margin: 0 0 40px;
        }
        .hero-btn {
            background: white;
            color: #667eea;
            padding: 16px 40px;
            border-radius: 50px;
            font-weight: bold;
            text-decoration: none;
            transition: background 0.3s;
        }
        .hero-btn:hover {
            background: #f5f7fa;
        }
        .auth-buttons {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 2;
            display: flex;
            gap: 15px;
        }
        .auth-btn {
            padding: 10px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        .login-btn {
            background: transparent;
            color: white;
            border: 2px solid white;
        }
        .login-btn:hover {
            background: white;
            color: #667eea;
        }
        .register-btn {
            background: white;
            color: #667eea;
        }
        .register-btn:hover {
            background: #f5f7fa;
        }
        .section {
            padding: 80px 20px;
            text-align: center;
        }
        .section h2 {
            font-size: 2.5em;
            color: #2c3e50;
            margin-bottom: 20px;
        }
        .section p {
            font-size: 1.2em;
            color: #7f8c8d;
            max-width: 800px;
            margin: 0 auto 50px;
        }
        .hotel-gallery {
            display: flex;
            overflow-x: auto;
            gap: 30px;
            padding: 20px 0;
            justify-content: center;
            scrollbar-width: thin;
        }
        .hotel-gallery::-webkit-scrollbar {
            height: 8px;
        }
        .hotel-gallery::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 10px;
        }
        .hotel-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            min-width: 300px;
            transition: transform 0.3s;
            position: relative;
        }
        .hotel-card:hover {
            transform: translateY(-10px);
        }
        .hotel-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .hotel-card .no-image {
            height: 200px;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 1.2em;
        }
        .hotel-card .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.4);
            opacity: 0;
            transition: opacity 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hotel-card:hover .overlay {
            opacity: 1;
        }
        .overlay-btn {
            background: white;
            color: #667eea;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: bold;
            text-decoration: none;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }
        .feature-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-10px);
        }
        .feature-icon {
            font-size: 3em;
            color: #3498db;
            margin-bottom: 20px;
        }
        .feature-card h3 {
            color: #2c3e50;
            font-size: 1.6em;
            margin-bottom: 15px;
        }
        .feature-card p {
            color: #7f8c8d;
        }
        footer {
            background: #2c3e50;
            color: white;
            padding: 60px 20px;
            text-align: center;
        }
        .footer-content {
            display: flex;
            justify-content: space-around;
            max-width: 1200px;
            margin: 0 auto 40px;
            flex-wrap: wrap;
            gap: 30px;
        }
        .footer-section {
            flex: 1;
            min-width: 250px;
        }
        .footer-section h4 {
            font-size: 1.4em;
            margin-bottom: 20px;
        }
        .footer-section p, .footer-section a {
            margin: 10px 0;
            color: #bdc3c7;
            text-decoration: none;
        }
        .footer-section a:hover {
            color: #3498db;
        }
        .social-links {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin: 20px 0;
        }
        .social-icon {
            font-size: 2.2em;
            color: #bdc3c7;
            transition: all 0.4s;
        }
        .social-icon:hover {
            color: #fff;
            transform: translateY(-5px);
        }
        /* Brand Colors on Hover */
        .social-icon.fa-x-twitter:hover { color: #000000; }
        .social-icon.fa-youtube:hover { color: #FF0000; }
        .social-icon.fa-tiktok:hover { color: #000000; }
        .social-icon.fa-instagram:hover { color: #E4405F; }
        .newsletter-form {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        .newsletter-form input {
            padding: 14px 20px;
            width: 280px;
            border: none;
            border-radius: 50px 0 0 50px;
            font-size: 1em;
        }
        .newsletter-form button {
            background: #3498db;
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 0 50px 50px 0;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        .newsletter-form button:hover {
            background: #2980b9;
        }
        .footer-bottom {
            border-top: 1px solid #bdc3c7;
            padding-top: 20px;
            font-size: 0.9em;
        }
        #back-to-top {
            position: fixed;
            bottom: 40px;
            right: 40px;
            background: #3498db;
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            text-decoration: none;
            opacity: 0;
            transition: opacity 0.3s, background 0.3s;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        #back-to-top:hover {
            background: #2980b9;
        }
        #back-to-top.show {
            opacity: 1;
        }
    </style>
</head>
<body>
    <header>
        <div class="auth-buttons">
            <a href="login.php" class="auth-btn login-btn">Login</a>
            <a href="register.php" class="auth-btn register-btn">Register</a>
        </div>
        <h1>Discover Amazing Hotels Worldwide</h1>
        <p class="hero-subtitle">Book your perfect stay with ease – luxury, comfort, and adventure await!</p>
        <a href="register.php" class="hero-btn">Get Started – Register Now</a>
    </header>

    <section class="section">
        <h2>Featured Hotels</h2>
        <p>Explore some of our top approved hotels. Register to book your stay!</p>
        <div class="hotel-gallery">
            <?php foreach ($featured_hotels as $hotel): ?>
                <div class="hotel-card">
                    <div class="overlay">
                        <a href="register.php" class="overlay-btn">Register to Book</a>
                    </div>
                    <?php 
                    $hotel_dir = "uploads/hotels/{$hotel['id']}/";
                    $images = glob($hotel_dir . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
                    ?>
                    <?php if (!empty($images)): ?>
                        <img src="<?php echo htmlspecialchars($images[0]); ?>" alt="<?php echo htmlspecialchars($hotel['name']); ?>">
                    <?php else: ?>
                        <div class="no-image">No Image Available</div>
                    <?php endif; ?>
                    <div style="padding: 20px;">
                        <h3><?php echo htmlspecialchars($hotel['name']); ?></h3>
                        <p><?php echo nl2br(htmlspecialchars(substr($hotel['description'], 0, 100) . '...')); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section" style="background: #f8f9fa;">
        <h2>Why Choose Our Platform?</h2>
        <p>Experience the best in hotel booking with these amazing features</p>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🏨</div>
                <h3>Wide Selection</h3>
                <p>Thousands of hotels across the globe with detailed rooms and amenities.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3>Best Prices</h3>
                <p>Competitive pricing with secure payment options and transparent fees.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3>Secure & Easy</h3>
                <p>OTP verification, easy registration, and safe bookings for all users.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🌟</div>
                <h3>User-Friendly</h3>
                <p>Intuitive interface for browsing, searching, and managing bookings.</p>
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h4>About Us</h4>
                <p>We provide the best hotel booking experience in our home country ETHIOPIA.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <a href="home.php">Home</a><br>
                <a href="privacy.php">Privacy Policy</a><br>
                <a href="terms.php">Terms of Service</a><br>
                <a href="contact.php">Contact Us</a>
            </div>
            <div class="footer-section">
                <h4>Follow Us</h4>
                <div class="social-links">
                    <a href="https://x.com/tofiqKhanEthio" target="_blank" class="social-icon" title="Follow on X">
                        <i class="fab fa-x-twitter"></i>
                    </a>
                    <a href="https://www.youtube.com/channel/UCCIuyDqS27hiCvYq4nv8l8Q" target="_blank" class="social-icon" title="Subscribe on YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                    <a href="https://www.tiktok.com/@power_f_attitude" target="_blank" class="social-icon" title="Follow on TikTok">
                        <i class="fab fa-tiktok"></i>
                    </a>
                    <a href="https://www.instagram.com/tofiegman/" target="_blank" class="social-icon" title="Follow on Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                </div>
            </div>
            <div class="footer-section">
                <h4>Subscribe to Newsletter</h4>
                <form class="newsletter-form">
                    <input type="email" placeholder="Enter your email">
                    <button type="submit">Subscribe</button>
                </form>
            </div>
        </div>
        <p class="footer-bottom">&copy; 2025 Hotel Management System. All rights reserved.</p>
    </footer>

    <!-- Back to Top Button -->
    <a href="#top" id="back-to-top" title="Back to Top">↑</a>

    <script>
        // Show/hide back-to-top button
        window.addEventListener('scroll', function() {
            const button = document.getElementById('back-to-top');
            if (window.pageYOffset > 300) {
                button.classList.add('show');
            } else {
                button.classList.remove('show');
            }
        });

        // Smooth scroll to top
        document.getElementById('back-to-top').addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    </script>
</body>
</html>