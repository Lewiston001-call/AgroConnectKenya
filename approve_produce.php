
<?php
session_start();
require_once "db.php";

// Only administrators can access this page
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "Administrator"
) {
    header("Location: login.php");
    exit;
}

$message = "";

// Approve or reject a produce listing
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $produce_id = (int)($_POST["produce_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($produce_id > 0 && in_array($action, ["Approved", "Rejected"], true)) {
        $stmt = $conn->prepare(
            "UPDATE Produce SET status = ?
             WHERE produce_id = ? AND status = 'Pending'"
        );
        $stmt->bind_param("si", $action, $produce_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "Produce listing successfully " . strtolower($action) . ".";
        } else {
            $message = "Listing not updated. It may already have been reviewed.";
        }

        $stmt->close();
    } else {
        $message = "Invalid request.";
    }
}

// Display pending listings
$sql = "SELECT p.produce_id, p.produce_name, p.description,
               p.price, p.quantity, p.location, p.created_at,
               u.full_name, c.category_name
        FROM Produce p
        JOIN Users u ON p.farmer_id = u.user_id
        JOIN Categories c ON p.category_id = c.category_id
        WHERE p.status = 'Pending'
        ORDER BY p.created_at ASC";

$listings = $conn->query($sql);

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Produce | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>AgroConnect Kenya</h1>
    <nav>
        <a href="index.php">Home</a>
        <a href="admin_dashboard.php">Admin Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
    <h2>Pending Produce Listings</h2>

    <?php if ($message !== ""): ?>
        <p class="message"><?php echo h($message); ?></p>
    <?php endif; ?>

    <?php if ($listings && $listings->num_rows > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Produce</th>
                        <th>Farmer</th>
                        <th>Category</th>
                        <th>Price (KSh)</th>
                        <th>Quantity</th>
                        <th>Location</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($item = $listings->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo h($item["produce_name"]); ?></strong>
                            <br>
                            <?php echo h($item["description"]); ?>
                        </td>
                        <td><?php echo h($item["full_name"]); ?></td>
                        <td><?php echo h($item["category_name"]); ?></td>
                        <td><?php echo number_format((float)$item["price"], 2); ?></td>
                        <td><?php echo h($item["quantity"]); ?></td>
                        <td><?php echo h($item["location"]); ?></td>
                        <td>
                            <form method="POST" action="approve_produce.php">
                                <input type="hidden" name="produce_id"
                                       value="<?php echo (int)$item["produce_id"]; ?>">

                                <button type="submit" name="action"
                                        value="Approved">
                                    Approve
                                </button>

                                <button type="submit" name="action"
                                        value="Rejected">
                                    Reject
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>There are currently no pending produce listings.</p>
    <?php endif; ?>
</main>

</body>
</html>

<?php
$conn->close();
?>
