
<?php
session_start();

// Allow logged-in buyers only
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Buyer"
) {
    header("Location: login.php");
    exit;
}

$name = htmlspecialchars(
    $_SESSION["full_name"] ?? "Buyer",
    ENT_QUOTES,
    "UTF-8"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buyer Dashboard | AgroConnect Kenya</title>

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
        <a href="farmers.php">Meet Our Farmers</a>
        <a href="buyer_dashboard.php">Dashboard</a>
        <a href="cart.php">Shopping Cart</a>
        <a href="orders.php">My Orders</a>
        <a href="profile.php">My Profile</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<main class="container" style="max-width:1000px; margin:40px auto;">

    <h1>Welcome, <?php echo $name; ?>!</h1>

    <p>Welcome to your AgroConnect Kenya buyer dashboard.</p>

    <!-- Browse produce -->
    <section class="service-card" style="padding:25px; margin:20px 0;">
        <h2>Explore Fresh Produce</h2>

        <p>
            Browse fresh vegetables, cereals, fruits and other farm products
            directly from farmers.
        </p>

        <a href="catalogue.php" class="btn">Browse Catalogue</a>
    </section>

    <!-- Shopping cart -->
    <section class="service-card" style="padding:25px; margin:20px 0;">
        <h2>Your Shopping Cart</h2>

        <p>
            Review your selected produce and proceed to checkout.
        </p>

        <a href="cart.php" class="btn">View Shopping Cart</a>
    </section>

    <!-- Orders page -->
    <section class="service-card" style="padding:25px; margin:20px 0;">
        <h2>My Orders</h2>

        <p>
            View your previous purchases, check order statuses
            and access your receipts.
        </p>

        <a href="orders.php" class="btn">View My Orders</a>
    </section>

</main>

</body>
</html>
