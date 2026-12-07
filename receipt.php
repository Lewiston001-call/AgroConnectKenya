<?php
session_start();
require_once "db.php";

// Allow logged-in Buyers and Administrators only
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["Buyer", "Administrator"], true)
) {
    header("Location: login.php");
    exit;
}

// Accept both receipt.php?order_id=1 and receipt.php?id=1
$order_id = filter_input(INPUT_GET, "order_id", FILTER_VALIDATE_INT);

if (!$order_id) {
    $order_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
}

if (!$order_id || $order_id < 1) {
    http_response_code(400);
    exit("Invalid order number.");
}

// Escape output safely
function h($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

try {
    /*
     * Check the actual Orders table columns.
     * The date column is optional.
     */
    $orderColumns = [];

    $columnResult = $conn->query("SHOW COLUMNS FROM Orders");

    while ($column = $columnResult->fetch_assoc()) {
        $orderColumns[] = $column["Field"];
    }

    if (
        !in_array("order_id", $orderColumns, true) ||
        !in_array("buyer_id", $orderColumns, true) ||
        !in_array("total_amount", $orderColumns, true) ||
        !in_array("status", $orderColumns, true)
    ) {
        throw new RuntimeException(
            "Required Orders table columns are missing."
        );
    }

    // Use the available date column, if one exists
    if (in_array("order_date", $orderColumns, true)) {
        $dateSQL = "o.order_date";
    } elseif (in_array("created_at", $orderColumns, true)) {
        $dateSQL = "o.created_at";
    } else {
        $dateSQL = "NULL";
    }

    $sql = "SELECT
                o.order_id,
                $dateSQL AS receipt_date,
                o.total_amount,
                o.status,
                u.user_id AS buyer_id,
                u.full_name,
                u.email
            FROM Orders o
            JOIN Users u ON o.buyer_id = u.user_id
            WHERE o.order_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $order = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // Check that the order exists and belongs to this Buyer
    if (
        !$order ||
        (
            $_SESSION["role"] !== "Administrator" &&
            (int) $order["buyer_id"] !== (int) $_SESSION["user_id"]
        )
    ) {
        http_response_code(404);
        exit("Order not found or you do not have permission to view it.");
    }

    /*
     * Detect the price column in Order_Items.
     * This supports either unit_price or price.
     */
    $itemColumns = [];

    $columnResult = $conn->query("SHOW COLUMNS FROM Order_Items");

    while ($column = $columnResult->fetch_assoc()) {
        $itemColumns[] = $column["Field"];
    }

    if (in_array("unit_price", $itemColumns, true)) {
        $priceColumn = "unit_price";
    } elseif (in_array("price", $itemColumns, true)) {
        $priceColumn = "price";
    } else {
        throw new RuntimeException(
            "No unit price column was found in Order_Items."
        );
    }

    foreach (
        ["order_id", "produce_id", "quantity"] as $requiredColumn
    ) {
        if (!in_array($requiredColumn, $itemColumns, true)) {
            throw new RuntimeException(
                "A required Order_Items column is missing."
            );
        }
    }

    $itemSQL = "SELECT
                    p.produce_name,
                    oi.quantity,
                    oi.`$priceColumn` AS unit_price,
                    (oi.quantity * oi.`$priceColumn`) AS subtotal
                FROM Order_Items oi
                JOIN Produce p ON oi.produce_id = p.produce_id
                WHERE oi.order_id = ?";

    $item_stmt = $conn->prepare($itemSQL);
    $item_stmt->bind_param("i", $order_id);
    $item_stmt->execute();

    $items = $item_stmt->get_result();

} catch (Throwable $e) {
    error_log("Receipt error: " . $e->getMessage());

    http_response_code(500);
    exit(
        "The receipt could not be loaded. " .
        "Please check the database columns or contact the administrator."
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Receipt #<?php echo (int) $order["order_id"]; ?>
        | AgroConnect Kenya
    </title>

    <link rel="stylesheet" href="style.css">

    <style>
        .receipt {
            max-width: 900px;
            margin: 40px auto;
            padding: 30px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #176b36;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .receipt-header h1 {
            color: #176b36;
        }

        .receipt-details {
            margin-bottom: 25px;
        }

        .receipt-details p {
            margin: 10px 0;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .receipt table {
            width: 100%;
            border-collapse: collapse;
        }

        .receipt th,
        .receipt td {
            padding: 12px;
            border-bottom: 1px solid #dddddd;
            text-align: left;
        }

        .receipt th {
            background: #176b36;
            color: #ffffff;
        }

        .receipt-total {
            text-align: right;
            color: #176b36;
            margin-top: 25px;
        }

        .receipt-thanks {
            text-align: center;
            margin: 25px 0;
        }

        .receipt-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .receipt-actions button,
        .receipt-actions a {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            background: #176b36;
            color: #ffffff;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        .receipt-actions a {
            background: #444444;
        }

        @media print {
            body {
                background: #ffffff !important;
            }

            .receipt {
                margin: 0;
                padding: 10px;
                box-shadow: none;
                max-width: 100%;
            }

            .receipt-actions {
                display: none;
            }
        }

        @media (max-width: 600px) {
            .receipt {
                margin: 15px;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<main class="receipt">

    <div class="receipt-header">
        <h1>AgroConnect Kenya</h1>

        <p>Fresh Produce. Fair Prices. Stronger Farmers.</p>

        <h2>ORDER RECEIPT</h2>
    </div>

    <div class="receipt-details">

        <p>
            <strong>Receipt No:</strong>
            AC-<?php echo (int) $order["order_id"]; ?>
        </p>

        <p>
            <strong>Order Date:</strong>

            <?php
            echo !empty($order["receipt_date"])
                ? h($order["receipt_date"])
                : "Not recorded";
            ?>
        </p>

        <p>
            <strong>Buyer:</strong>
            <?php echo h($order["full_name"]); ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?php echo h($order["email"]); ?>
        </p>

        <p>
            <strong>Order Status:</strong>
            <?php echo h($order["status"]); ?>
        </p>

    </div>

    <div class="table-responsive">

        <table>
            <thead>
                <tr>
                    <th>Produce</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($items->num_rows === 0): ?>

                    <tr>
                        <td colspan="4">
                            No items were found for this order.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php while ($item = $items->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo h($item["produce_name"]); ?>
                            </td>

                            <td>
                                <?php echo h($item["quantity"]); ?>
                            </td>

                            <td>
                                KSh <?php echo number_format(
                                    (float) $item["unit_price"],
                                    2
                                ); ?>
                            </td>

                            <td>
                                KSh <?php echo number_format(
                                    (float) $item["subtotal"],
                                    2
                                ); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

    <h2 class="receipt-total">
        Total: KSh <?php echo number_format(
            (float) $order["total_amount"],
            2
        ); ?>
    </h2>

    <p class="receipt-thanks">
        Thank you for supporting local farmers!
    </p>

    <div class="receipt-actions">

        <button type="button" onclick="window.print()">
            Print / Save as PDF
        </button>

        <?php if ($_SESSION["role"] === "Administrator"): ?>

            <a href="manage_orders.php">Back to Orders</a>

        <?php else: ?>

            <a href="orders.php">Back to My Orders</a>

        <?php endif; ?>

        <a href="catalogue.php">Continue Shopping</a>

    </div>

</main>

</body>
</html>

<?php
$item_stmt->close();
$conn->close();
?>
