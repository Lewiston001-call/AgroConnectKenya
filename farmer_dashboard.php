
<?php
session_start();
require_once "db.php";

// Only logged-in farmers can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Farmer"
) {
    header("Location: login.php");
    exit;
}

// Check whether the farmer's account is approved
$stmt = $conn->prepare(
    "SELECT account_status FROM Users
     WHERE user_id = ? AND role = 'Farmer'
     LIMIT 1"
);

$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();

$result = $stmt->get_result();
$farmer = $result->fetch_assoc();
$stmt->close();

if (!$farmer || $farmer["account_status"] !== "Approved") {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard | AgroConnect Kenya</title>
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
        <a href="farmer_dashboard.php">Dashboard</a>
        <a href="manage_produce.php">Manage My Produce</a>
        <a href="farmer_orders.php">My Orders</a>
        <a href="profile.php">Edit My Profile</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<main style="max-width: 1000px; margin: 40px auto; padding: 20px;">

    <h1>
        Welcome,
        <?php
        echo htmlspecialchars(
            $_SESSION["full_name"] ?? "Farmer",
            ENT_QUOTES,
            "UTF-8"
        );
        ?>!
    </h1>

    <p>This is your farmer dashboard.</p>

    <section class="service-card" style="padding: 25px; margin: 20px 0;">
        <h2>Manage Your Produce</h2>
        <p>Add new produce, update your listings and manage available stock.</p>
        <a href="manage_produce.php" class="btn">Manage Produce</a>
    </section>

    <section class="service-card" style="padding: 25px; margin: 20px 0;">
        <h2>View the Catalogue</h2>
        <p>See the produce displayed on AgroConnect Kenya.</p>
        <a href="catalogue.php" class="btn">View Catalogue</a>
    </section>

    <section class="service-card" style="padding: 25px; margin: 20px 0;">
        <h2>My Orders</h2>
        <p>View orders placed by buyers for your farm produce.</p>
        <a href="farmer_orders.php" class="btn">View My Orders</a>
    </section>

    <section class="service-card" style="padding: 25px; margin: 20px 0;">
        <h2>My Profile</h2>
        <p>Update your phone number, location and other profile details.</p>
        <a href="profile.php" class="btn">Edit My Profile</a>
    </section>

</main>

</body>
</html>
