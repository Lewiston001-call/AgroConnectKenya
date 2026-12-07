<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AgroConnect Kenya | Fresh Produce, Direct from Farmers</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- Navigation Bar -->
    <header class="navbar">

        <a href="index.php" class="logo">
            🌿 AgroConnect <span>Kenya</span>
        </a>

        <nav>
            <a href="index.php">Home</a>
            <a href="#about">About Us</a>
            <a href="catalogue.php">Produce Catalogue</a>

            <?php if (isset($_SESSION["user_id"])): ?>

                <?php if (($_SESSION["role"] ?? "") === "Farmer"): ?>
                    <a href="farmer_dashboard.php">Dashboard</a>

                <?php elseif (($_SESSION["role"] ?? "") === "Buyer"): ?>
                    <a href="buyer_dashboard.php">Dashboard</a>

                <?php elseif (($_SESSION["role"] ?? "") === "Administrator"): ?>
                    <a href="admin_dashboard.php">Dashboard</a>
                <?php endif; ?>

                <a href="logout.php">Logout</a>

            <?php else: ?>

                <a href="register.php">Register</a>
                <a href="login.php">Login</a>

            <?php endif; ?>

            <a href="#contact">Contact Us</a>
        </nav>

    </header>

    <!-- Continue with the rest of your existing page here -->


    <!-- Welcome Section -->
    <section class="hero">
        <div class="hero-content">
            <p class="eyebrow">CONNECTING FARMERS TO BUYERS</p>

            <h1>AgroConnect <span>Kenya</span></h1>

            <h2>Fresh, Quality Produce. Direct from Farmers.</h2>

            <p>
                We connect small-scale farmers directly with households,
                hotels, schools and other buyers. Get fresh produce at
                fair prices while supporting local farmers.
            </p>

            <a href="#services" class="btn">
                Explore Our Services →
            </a>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services section">
        <div class="section-heading">
            <p class="eyebrow">WHAT WE OFFER</p>
            <h2>Our Services</h2>
            <p>Simple solutions that bring farmers and buyers together.</p>
        </div>

        <div class="service-grid">

            <article class="service-card">
                <div class="service-icon">🚚</div>
                <h3>We Deliver</h3>
                <p>
                    Get fresh farm produce delivered to your home,
                    business or institution. We aim to make produce
                    delivery convenient, reliable and timely.
                </p>
            </article>

            <article class="service-card">
                <div class="service-icon">🌱</div>
                <h3>For Farmers</h3>
                <p>
                    List your produce, set your prices and reach more
                    potential buyers. Our platform helps farmers
                    showcase their harvest and grow their businesses.
                </p>
            </article>

            <article class="service-card">
                <div class="service-icon">🛒</div>
                <h3>For Buyers</h3>
                <p>
                    Browse produce, compare prices and order what you
                    need. Find farm products for your household,
                    hotel, school or business in one place.
                </p>
            </article>

        </div>
    </section>

    <!-- About Us Section -->
    <section id="about" class="about section">
        <div class="about-image">
            <div class="farm-illustration">🌾</div>
            <p>Growing together, connecting markets.</p>
        </div>

        <div class="about-content">
            <p class="eyebrow">GET TO KNOW US</p>
            <h2>About AgroConnect Kenya</h2>

            <p>
                AgroConnect Kenya is an agribusiness web application
                designed to connect farmers with buyers through a
                simple online platform.
            </p>

            <p>
                Farmers can display their produce, set prices and
                indicate available quantities. Buyers can browse
                products, compare prices and place orders.
            </p>

            <div class="mission-vision">
                <div>
                    <h3>🎯 Our Mission</h3>
                    <p>
                        To make agricultural markets more accessible
                        by connecting farmers directly with buyers.
                    </p>
                </div>

                <div>
                    <h3>👁️ Our Vision</h3>
                    <p>
                        To become a trusted platform for fresh
                        produce trading in Kenya.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="benefits section">
        <div class="section-heading">
            <p class="eyebrow">THE AGROCONNECT ADVANTAGE</p>
            <h2>Why Choose AgroConnect?</h2>
        </div>

        <div class="benefit-grid">
            <div class="benefit">
                <span>🍃</span>
                <h3>Fresh Produce</h3>
                <p>Connect directly with local farmers.</p>
            </div>

            <div class="benefit">
                <span>🤝</span>
                <h3>Direct Connections</h3>
                <p>Bring farmers and buyers closer together.</p>
            </div>

            <div class="benefit">
                <span>💚</span>
                <h3>Support Farmers</h3>
                <p>Help local agricultural businesses reach buyers.</p>
            </div>

            <div class="benefit">
                <span>📱</span>
                <h3>Easy to Use</h3>
                <p>Access the platform on phones and computers.</p>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact section">
        <div class="section-heading">
            <p class="eyebrow">WE ARE HERE TO HELP</p>
            <h2>Contact Us</h2>
            <p>Have a question? Get in touch with AgroConnect Kenya.</p>
        </div>

        <div class="contact-details">
            <p>✉️ Email: info@agroconnect.co.ke</p>
            <p>📞 Phone: 0706 127 915</p>
            <p>📍 Location: Nairobi, Kenya</p>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-main">
            <a href="index.php" class="footer-logo">
                🌿 AgroConnect Kenya
            </a>

            <p>Connecting farmers. Growing opportunities.</p>

            <div class="footer-links">
                <a href="index.php">Home</a>
                <a href="#about">About Us</a>
                <a href="catalogue.php">Catalogue</a>
                <a href="#contact">Contact</a>
            </div>
        </div>

        <div class="copyright">
            <p>© 2026 AgroConnect Kenya. All rights reserved.</p>
            <p>Supporting Farmers | Connecting Communities</p>
        </div>
    </footer>

</body>
</html>
