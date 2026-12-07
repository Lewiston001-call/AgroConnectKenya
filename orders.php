
<?php
session_start();
require_once "db.php";

// Only logged-in buyers can view their orders
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Buyer"
) {
    header("Location: login.php");
    exit;
}

$buyerId = (int) $_SESSION["user_id"];

$name = htmlspecialchars(
    $_SESSION["full_name"] ?? "Buyer",
    ENT_QUOTES,
    "UTF-8"
);

$orders = [];
$message = "";

try {
    $sql = "SELECT order_id, total_amount, status
            FROM Orders
            WHERE buyer_id = ?
            ORDER BY order_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $buyerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {
    error_log("Orders page error: " . $e->getMessage());
    $message = "Your orders could not be loaded. Please try again later.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders | AgroConnect Kenya</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .orders-page {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .orders-card {
            background: #fff;
            padding: 25px;
            margin-top: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .orders-table th,
        .orders-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .orders-table th {
            background: #176b36;
            color: white;
        }

        .orders-table tr:hover {
            background: #f4faf5;
        }

        .orders-table .btn {
            display: inline-block;
            text-decoration: none;
            white-space: nowrap;
        }

        .orders-empty {
            padding: 20px;
            background: #f4faf5;
            border-radius: 8px;
        }

        .orders-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        @media (max-width: 600px) {
            .orders-page {
                margin: 20px auto;
                padding: 0 12px;
            }

            .orders-card {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <h2>🌿 AgroConnect Kenya</h2>

    <nav>
        <a href="index.php">Home</a>
        <a href="catalogue.php">Catalogue</a>
        <a href="cart.php">Shopping Cart</a>
        <a href="orders.php">My Orders</a>
        <a href="buyer_dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="orders-page">

    <h1>My Orders</h1>

    <p>
        Welcome, <?php echo $name; ?>.
        View your purchases, check their status and open your receipts here.
    </p>

    <section class="orders-card">

        <h2>Order History</h2>

        <?php if ($message !== ""): ?>

            <p class="error-message">
                <?php echo htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    "UTF-8"
                ); ?>
            </p>

        <?php elseif (empty($orders)): ?>

            <div class="orders-empty">
                <p>You have not placed any orders yet.</p>
                <a href="catalogue.php" class="btn">Browse Produce</a>
            </div>

        <?php else: ?>

            <div style="overflow-x:auto;">

                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order Number</th>
                            <th>Total Amount</th>
                            <th>Order Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($orders as $order): ?>

                        <tr>
                            <td>
                                #<?php echo (int) $order["order_id"]; ?>
                            </td>

                            <td>
                                KSh <?php echo number_format(
                                    (float) $order["total_amount"],
                                    2
                                ); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                    $order["status"] ?? "Pending",
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </td>

                            <td>
                                <a
                                    href="receipt.php?order_id=<?php
                                        echo (int) $order["order_id"];
                                    ?>"
                                    class="btn"
                                >
                                    View Receipt
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>

            </div>

        <?php endif; ?>

        <div class="orders-actions">
            <a href="catalogue.php" class="btn">Continue Shopping</a>
            <a href="buyer_dashboard.php" class="btn">Back to Dashboard</a>
        </div>

    </section>

</main>

</body>
</html>
