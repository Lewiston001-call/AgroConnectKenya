
<?php
session_start();
require_once "db.php";

// Administrators only
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "Administrator"
) {
    header("Location: login.php");
    exit;
}

$sql = "SELECT user_id, full_name, email, phone, location, created_at
        FROM Users
        WHERE role = 'Buyer'
        ORDER BY full_name ASC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Buyers | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <h2>🌿 AgroConnect Kenya</h2>
    <nav>
        <a href="index.php">Home</a>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="buyers-container">
    <h1>Registered Buyers</h1>
    <p>View buyer contact information and account details.</p>

    <div class="buyers-table-wrapper">
        <table class="buyers-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Location</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($buyer = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(
                            $buyer["full_name"] ?? "", ENT_QUOTES, "UTF-8"
                        ); ?></td>
                        <td><?php echo htmlspecialchars(
                            $buyer["email"] ?? "", ENT_QUOTES, "UTF-8"
                        ); ?></td>
                        <td><?php echo htmlspecialchars(
                            $buyer["phone"] ?: "Not provided",
                            ENT_QUOTES, "UTF-8"
                        ); ?></td>
                        <td><?php echo htmlspecialchars(
                            $buyer["location"] ?: "Not provided",
                            ENT_QUOTES, "UTF-8"
                        ); ?></td>
                        <td><?php echo htmlspecialchars(
                            $buyer["created_at"] ?? "Not available",
                            ENT_QUOTES, "UTF-8"
                        ); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No registered buyers found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>
