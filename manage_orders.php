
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

// Update order status
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $order_id = filter_input(INPUT_POST, "order_id", FILTER_VALIDATE_INT);
    $new_status = $_POST["status"] ?? "";

    $allowed_statuses = [
        "Placed",
        "Confirmed",
        "Dispatched",
        "Delivered",
        "Cancelled"
    ];

    if ($order_id && in_array($new_status, $allowed_statuses, true)) {
        $stmt = $conn->prepare(
            "UPDATE Orders SET status = ? WHERE order_id = ?"
        );
        $stmt->bind_param("si", $new_status, $order_id);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Order status updated successfully.";
        } else {
            $message = "Unable to update the order status.";
        }

        $stmt->close();
    } else {
        $message = "Please select a valid order and status.";
    }
}

// Fetch orders and buyer details
$sql = "SELECT o.order_id, o.order_date, o.total_amount, o.status,
               u.full_name, u.email
        FROM Orders o
        JOIN Users u ON o.buyer_id = u.user_id
        ORDER BY o.order_date DESC";

$orders = $conn->query($sql);

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>AgroConnect Kenya</h1>
    <nav>
        <a href="index.php">Home</a>
        <a href="admin_dashboard.php">Admin Dashboard</a>
        <a href="approve_produce.php">Approve Produce</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
    <h2>Manage Customer Orders</h2>
    <p>View customer orders and update their delivery status.</p>

    <?php if ($message !== ""): ?>
        <p class="message"><?php echo h($message); ?></p>
    <?php endif; ?>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Order No.</th>
                    <th>Order Date</th>
                    <th>Buyer</th>
                    <th>Email</th>
                    <th>Total (KSh)</th>
                    <th>Current Status</th>
                    <th>Update Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders && $orders->num_rows > 0): ?>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>

<td>
    <a href="receipt.php?id=<?php echo (int)$order["order_id"]; ?>" class="receipt-btn">
        View Receipt
    </a>
</td>



                            <td><?php echo h($order["order_date"]); ?></td>
                            <td><?php echo h($order["full_name"]); ?></td>
                            <td><?php echo h($order["email"]); ?></td>
                            <td><?php echo number_format((float)$order["total_amount"], 2); ?></td>
                            <td>
                                <strong><?php echo h($order["status"]); ?></strong>
                            </td>
                            <td>
                                <form method="POST" action="manage_orders.php">
                                    <input type="hidden" name="order_id"
                                           value="<?php echo (int)$order["order_id"]; ?>">

                                    <select name="status" required>
                                        <?php
                                        foreach ([
                                            "Placed",
                                            "Confirmed",
                                            "Dispatched",
                                            "Delivered",
                                            "Cancelled"
                                        ] as $status):
                                        ?>
                                            <option value="<?php echo h($status); ?>"
                                                <?php echo $order["status"] === $status ? "selected" : ""; ?>>
                                                <?php echo h($status); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No customer orders have been placed yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>

<?php $conn->close(); ?>
