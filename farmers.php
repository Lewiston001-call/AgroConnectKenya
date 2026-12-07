
<?php
session_start();
require_once "db.php";

// Only Buyers and Administrators can view Farmer Profiles
if (
    !isset($_SESSION["user_id"]) ||
    !in_array($_SESSION["role"] ?? "", ["Buyer", "Administrator"], true)
) {
    header("Location: login.php");
    exit;
}

// Fetch approved farmers only
$sql = "SELECT full_name, phone, location
        FROM Users
        WHERE role = 'Farmer'
        AND account_status = 'Approved'
        ORDER BY full_name ASC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Profiles | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">

    <a href="index.php" class="logo">
        🌿 AgroConnect <span>Kenya</span>
    </a>

    <nav>
        <a href="index.php">Home</a>
        <a href="catalogue.php">Produce Catalogue</a>

        <?php if (($_SESSION["role"] ?? "") === "Buyer"): ?>

            <a href="buyer_dashboard.php">Dashboard</a>
            <a href="profile.php">My Profile</a>
            <a href="cart.php">Shopping Cart</a>
            <a href="orders.php">My Orders</a>

        <?php elseif (($_SESSION["role"] ?? "") === "Administrator"): ?>

            <a href="admin_dashboard.php">Dashboard</a>
            <a href="manage_buyers.php">Buyer Details</a>

        <?php endif; ?>

        <a href="logout.php">Logout</a>
    </nav>

</header>

<main class="farmers-container">
    <section class="farmers-heading">
        <h1>Meet Our Farmers 🌱</h1>
        <p>
            Discover approved farmers, explore their locations
            and contact them about their fresh produce.
        </p>
    </section>

    <section class="farmers-grid">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($farmer = $result->fetch_assoc()): ?>
                <article class="farmer-card">
                    <div class="farmer-icon">🌱</div>

                    <h2>
                        <?php echo htmlspecialchars(
                            $farmer["full_name"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </h2>

                    <p>
                        <strong>📍 Location:</strong>
                        <?php echo htmlspecialchars(
                            $farmer["location"] ?: "Not provided",
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </p>

                    <p>
                        <strong>📞 Phone:</strong>
                        <?php echo htmlspecialchars(
                            $farmer["phone"] ?: "Not provided",
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </p>

                    <?php if (!empty($farmer["phone"])): ?>
                        <a
                            class="farmer-contact"
                            href="tel:<?php echo htmlspecialchars(
                                $farmer["phone"],
                                ENT_QUOTES,
                                "UTF-8"
                            ); ?>"
                        >
                            Contact Farmer
                        </a>
                    <?php endif; ?>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="no-farmers">
                No approved farmer profiles are available yet.
                Please check back later.
            </p>
        <?php endif; ?>
    </section>
</main>

<footer class="site-footer">
    <p>
        &copy; <?php echo date("Y"); ?>
        AgroConnect Kenya. Connecting farmers and buyers.
    </p>
</footer>

</body>
</html>
