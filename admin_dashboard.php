
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "Administrator"
) {
    header("Location: login.php");
    exit;
}

$name = htmlspecialchars(
    $_SESSION["full_name"],
    ENT_QUOTES,
    "UTF-8"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">

    <a href="index.php" class="logo">
        🌿 AgroConnect <span>Kenya</span>
    </a>

    <nav>
        <a href="index.php">Home</a>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="farmers.php">Farmer Profiles</a>
        <a href="manage_buyers.php">Buyer Details</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<main style="max-width:1100px;margin:40px auto;padding:20px;">
    <h1>Administrator Dashboard</h1>
    <p>Welcome, <?php echo $name; ?>!</p>
    <p>Manage platform activities from this dashboard.</p>

    <div class="produce-grid">

        <section class="service-card" style="padding:25px;">
            <h2>Farmer Accounts</h2>
            <p>Review registered farmer accounts.</p>
            <a href="manage_farmers.php">Manage Farmers</a>
        </section>

        <section class="service-card" style="padding:25px;">
            <h2>Produce Listings</h2>
            <p>Review produce awaiting approval.</p>
            <a href="approve_produce.php">Review Produce</a>
        </section>

        <section class="service-card" style="padding:25px;">
            <h2>Customer Orders</h2>
            <p>View orders and their current statuses.</p>
            <a href="manage_orders.php">View Orders</a>
        </section>

    </div>
</main>

</body>
</html>
