
<?php
session_start();
require_once "db.php";

$message = "";
$order_success = false;

// Process checkout
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["checkout"])) {

    if (!isset($_SESSION["user_id"]) ||
        $_SESSION["role"] !== "Buyer") {
        header("Location: login.php");
        exit;
    }

    $cart_json = $_POST["cart_data"] ?? "";
    $cart = json_decode($cart_json, true);

    if (!is_array($cart) || count($cart) === 0 || count($cart) > 100) {
        $message = "Your cart is empty or invalid.";
    } else {
        $items = [];

        foreach ($cart as $item) {
            $id = filter_var($item["id"] ?? null, FILTER_VALIDATE_INT);
            $qty = filter_var($item["quantity"] ?? null, FILTER_VALIDATE_INT);

            if (!$id || !$qty || $qty < 1) {
                $message = "The cart contains invalid items or quantities.";
                break;
            }

            if (isset($items[$id])) {
                $items[$id] += $qty;
            } else {
                $items[$id] = $qty;
            }
        }

        if ($message === "") {
            try {
                $conn->begin_transaction();

                $order_items = [];
                $total = 0;

                $product_stmt = $conn->prepare(
                    "SELECT produce_name, price, quantity
                     FROM Produce
                     WHERE produce_id = ?
                       AND status = 'Approved'
                     FOR UPDATE"
                );

                foreach ($items as $id => $qty) {
                    $product_stmt->bind_param("i", $id);
                    $product_stmt->execute();
                    $product = $product_stmt->get_result()->fetch_assoc();

                    if (!$product || $qty > (float)$product["quantity"]) {
                        throw new Exception(
                            "A product is unavailable or has insufficient stock."
                        );
                    }

                    $price = (float)$product["price"];
                    $total += $price * $qty;

                    $order_items[] = [
                        "id" => $id,
                        "quantity" => $qty,
                        "price" => $price
                    ];
                }

                $product_stmt->close();

                $buyer_id = (int)$_SESSION["user_id"];
                $order_status = "Placed";

                $order_stmt = $conn->prepare(
                    "INSERT INTO Orders (buyer_id, total_amount, status)
                     VALUES (?, ?, ?)"
                );
                $order_stmt->bind_param(
                    "ids", $buyer_id, $total, $order_status
                );
                $order_stmt->execute();

                $order_id = $conn->insert_id;
                $order_stmt->close();

                $item_stmt = $conn->prepare(
                    "INSERT INTO Order_Items
                     (order_id, produce_id, quantity, unit_price)
                     VALUES (?, ?, ?, ?)"
                );

                $stock_stmt = $conn->prepare(
                    "UPDATE Produce
                     SET quantity = quantity - ?
                     WHERE produce_id = ? AND quantity >= ?"
                );

                foreach ($order_items as $item) {
                    $id = $item["id"];
                    $qty = $item["quantity"];
                    $price = $item["price"];

                    $item_stmt->bind_param(
                        "iiid", $order_id, $id, $qty, $price
                    );
                    $item_stmt->execute();

                    $stock_stmt->bind_param("iii", $qty, $id, $qty);
                    $stock_stmt->execute();

                    if ($stock_stmt->affected_rows !== 1) {
                        throw new Exception(
                            "Stock changed during checkout. Please try again."
                        );
                    }
                }

                $item_stmt->close();
                $stock_stmt->close();

                $conn->commit();
                $order_success = true;
                $message = "Order placed successfully! Your order number is #" .
                    $order_id . ".";
            } catch (Throwable $e) {
                $conn->rollback();
                $message = $e instanceof Exception
                    ? $e->getMessage()
                    : "Checkout failed. Please try again.";
            }
        }
    }
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>AgroConnect Kenya</h1>
    <nav>
        <a href="index.php">Home</a>
        <a href="catalogue.php">Catalogue</a>
        <a href="cart.php">Shopping Cart</a>
        <a href="buyer_dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
    <h2>Your Shopping Cart</h2>

    <?php if ($message !== ""): ?>
        <p class="message"><?php echo h($message); ?></p>
    <?php endif; ?>

    <?php if ($order_success): ?>
        <script>
            localStorage.removeItem("agroCart");
        </script>
        <p>Your order has been recorded in the database.</p>
        <a class="btn" href="catalogue.php">Continue Shopping</a>
    <?php else: ?>
        <div id="cartItems"></div>
        <h3 id="cartTotal">Total: KSh 0.00</h3>

        <form method="POST" id="checkoutForm">
            <input type="hidden" name="cart_data" id="cartData">
            <button type="submit" name="checkout" id="checkoutButton">
                Place Order
            </button>
        </form>

        <button type="button" id="clearCart">Clear Cart</button>
    <?php endif; ?>
</main>

<script>
const cartContainer = document.getElementById("cartItems");
const cartTotal = document.getElementById("cartTotal");
const checkoutForm = document.getElementById("checkoutForm");
const cartData = document.getElementById("cartData");
const checkoutButton = document.getElementById("checkoutButton");

function readCart() {
    try {
        const cart = JSON.parse(localStorage.getItem("agroCart") || "[]");
        return Array.isArray(cart) ? cart : [];
    } catch (error) {
        return [];
    }
}

function renderCart() {
    const cart = readCart();
    cartContainer.innerHTML = "";

    let total = 0;

    if (cart.length === 0) {
        cartContainer.textContent = "Your cart is empty.";
        cartTotal.textContent = "Total: KSh 0.00";
        checkoutButton.disabled = true;
        return;
    }

    checkoutButton.disabled = false;

    cart.forEach(item => {
        const quantity = Number(item.quantity);
        const price = Number(item.price);

        if (!Number.isFinite(quantity) || !Number.isFinite(price)) return;

        total += quantity * price;

        const row = document.createElement("div");
        row.className = "cart-item";

        const name = document.createElement("strong");
        name.textContent = item.name + " — ";

        const details = document.createElement("span");
        details.textContent = quantity + " × KSh " +
            price.toFixed(2) + " = KSh " +
            (quantity * price).toFixed(2);

        const remove = document.createElement("button");
        remove.type = "button";
        remove.textContent = "Remove";
        remove.addEventListener("click", () => {
            const updated = readCart().filter(
                product => Number(product.id) !== Number(item.id)
            );
            localStorage.setItem("agroCart", JSON.stringify(updated));
            renderCart();
        });

        row.append(name, details, document.createTextNode(" "), remove);
        cartContainer.appendChild(row);
    });

    cartTotal.textContent = "Total: KSh " + total.toFixed(2);
    cartData.value = JSON.stringify(cart);
}

checkoutForm?.addEventListener("submit", function(event) {
    const cart = readCart();

    if (cart.length === 0) {
        event.preventDefault();
        alert("Please add produce to your cart first.");
        return;
    }

    cartData.value = JSON.stringify(cart);
});

document.getElementById("clearCart")?.addEventListener("click", function() {
    localStorage.removeItem("agroCart");
    renderCart();
});

renderCart();
</script>

</body>
</html>

<?php $conn->close(); ?>
