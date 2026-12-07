
<?php
session_start();
require_once "db.php";

// Allow approved farmers only
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Farmer"
) {
    header("Location: login.php");
    exit;
}

$farmer_id = (int) $_SESSION["user_id"];
$message = "";
$orders = [];

// Get orders containing this farmer's produce
$sql = "SELECT
            o.order_id,
            o.order_date,
            o.status AS order_status,
            u.full_name AS buyer_name,
            p.produce_name,
            oi.quantity,
            oi.unit_price,
            (oi.quantity * oi.unit_price) AS subtotal
        FROM Order_Items oi
        INNER JOIN Orders o ON oi.order_id = o.order_id
        INNER JOIN Produce p ON oi.produce_id = p.produce_id
        INNER JOIN Users u ON o.buyer_id = u.user_id
        WHERE p.farmer_id = ?
        ORDER BY o.order_id DESC";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $farmer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    $stmt->close();
} else {
    $message = "Unable to load orders. Please check the database query.";
}

$conn->close();

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Orders | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .orders-wrapper {
            max-width: 1200px;
            margin: 35px auto;
            padding: 20px;
        }

        .orders-table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 10px;
            margin-top: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table th,
        .orders-table td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .orders-table th {
            background: #176b3a;
            color: white;
        }

        .orders-table tr:hover {
            background: #f3faf5;
        }

        .empty-message {
            background: white;
            padding: 25px;
            margin-top: 20px;
            border-radius: 8px;
        }

        .status-label {
            font-weight: bold;
        }
    </style>
</head>
<body>

<header class="navbar">
    <h2>🌿 AgroConnect Kenya</h2>
    <nav>
        <a href="index.php">Home</a>
        <a href="farmer_dashboard.php">Dashboard</a>
        <a href="manage_produce.php">Manage Produce</a>
        <a href="farmer_orders.php" class="btn">My Orders</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="orders-wrapper">
    <h1>Orders for My Produce</h1>
    <p>View buyer orders containing produce listed under your farmer account.</p>

    <?php if ($message !== ""): ?>
        <p><?php echo e($message); ?></p>
    <?php elseif (empty($orders)): ?>
        <div class="empty-message">
            <h3>No orders yet</h3>
            <p>Orders containing your produce will appear here when buyers make purchases.</p>
        </div>
    <?php else: ?>
        <div class="orders-table-wrapper">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order No.</th>
                        <th>Date</th>
                        <th>Buyer</th>
                        <th>Produce</th>
                        <th>Quantity</th>
                        <th>Unit Price (KSh)</th>
                        <th>Subtotal (KSh)</th>
                        <th>Order Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo e($order["order_id"]); ?></td>
                            <td><?php echo e($order["order_date"]); ?></td>
                            <td><?php echo e($order["buyer_name"]); ?></td>
                            <td><?php echo e($order["produce_name"]); ?></td>
                            <td><?php echo e($order["quantity"]); ?></td>
                            <td><?php echo number_format((float)$order["unit_price"], 2); ?></td>
                            <td><?php echo number_format((float)$order["subtotal"], 2); ?></td>
                            <td class="status-label"><?php echo e($order["order_status"]); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p><a href="farmer_dashboard.php" class="btn">Back to Dashboard</a></p>
</main>

</body>
</html>
