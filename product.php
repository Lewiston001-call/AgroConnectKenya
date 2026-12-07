
<?php
session_start();
require_once "db.php";

$produce_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$produce_id || $produce_id < 1) {
    http_response_code(400);
    exit("Invalid produce selection. Please return to the catalogue.");
}

$stmt = $conn->prepare(
    "SELECT p.produce_id, p.produce_name, p.description,
            p.price, p.quantity, p.photo, p.location,
            c.category_name, u.full_name AS farmer_name
     FROM Produce p
     JOIN Categories c ON p.category_id = c.category_id
     JOIN Users u ON p.farmer_id = u.user_id
     WHERE p.produce_id = ?
       AND p.status = 'Approved'
       AND p.quantity > 0"
);

$stmt->bind_param("i", $produce_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    http_response_code(404);
    exit("This produce is unavailable or has not been approved.");
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($product["produce_name"]); ?> | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>AgroConnect Kenya</h1>
    <nav>
        <a href="index.php">Home</a>
        <a href="catalogue.php">Catalogue</a>
        <a href="cart.php">Shopping Cart</a>
        <a href="login.php">Login</a>
    </nav>
</header>

<main class="container">
    <p><a href="catalogue.php">← Back to Catalogue</a></p>

    <section class="product-detail">
        <div class="product-detail-image">
            <?php if (!empty($product["photo"])): ?>
                <img src="<?php echo h($product["photo"]); ?>"
                     alt="<?php echo h($product["produce_name"]); ?>">
            <?php else: ?>
                <div class="produce-image-placeholder">
                    Fresh Farm Produce
                </div>
            <?php endif; ?>
        </div>

        <div class="product-detail-info">
            <h2><?php echo h($product["produce_name"]); ?></h2>

            <p><strong>Category:</strong>
                <?php echo h($product["category_name"]); ?></p>

            <p><strong>Farmer:</strong>
                <?php echo h($product["farmer_name"]); ?></p>

            <p><strong>Farm location:</strong>
                <?php echo h($product["location"]); ?></p>

            <p><strong>Available quantity:</strong>
                <?php echo h($product["quantity"]); ?></p>

            <p><?php echo h($product["description"]); ?></p>

            <p class="produce-price">
                KSh <?php echo number_format((float)$product["price"], 2); ?>
                per unit
            </p>

            <label for="quantity">Quantity to purchase</label>
            <input type="number" id="quantity" min="1"
                   max="<?php echo (float)$product["quantity"]; ?>"
                   value="1" step="1">

            <p>
                Total: <strong id="totalPrice">KSh
                <?php echo number_format((float)$product["price"], 2); ?>
                </strong>
            </p>

            <button type="button" id="addToCart">Add to Cart</button>
            <p id="cartMessage" class="message" hidden></p>
        </div>
    </section>
</main>

<script>
const product = {
    id: <?php echo (int)$product["produce_id"]; ?>,
    name: <?php echo json_encode(
        $product["produce_name"],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ); ?>,
    price: <?php echo json_encode((float)$product["price"]); ?>,
    available: <?php echo json_encode((float)$product["quantity"]); ?>
};

const quantityInput = document.getElementById("quantity");
const totalPrice = document.getElementById("totalPrice");
const cartMessage = document.getElementById("cartMessage");

function updateTotal() {
    let quantity = Number(quantityInput.value);

    if (!Number.isFinite(quantity) || quantity < 1) {
        quantity = 1;
    }

    totalPrice.textContent = "KSh " +
        (quantity * product.price).toLocaleString("en-KE", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
}

quantityInput.addEventListener("input", updateTotal);

document.getElementById("addToCart").addEventListener("click", function () {
    const quantity = Number(quantityInput.value);

    if (!Number.isInteger(quantity) ||
        quantity < 1 ||
        quantity > product.available) {
        cartMessage.hidden = false;
        cartMessage.textContent =
            "Enter a whole-number quantity within the available stock.";
        return;
    }

    let cart = [];

    try {
        cart = JSON.parse(localStorage.getItem("agroCart") || "[]");
        if (!Array.isArray(cart)) cart = [];
    } catch (error) {
        cart = [];
    }

    const existing = cart.find(item => Number(item.id) === product.id);
    const newQuantity = quantity + (existing ? Number(existing.quantity) : 0);

    if (newQuantity > product.available) {
        cartMessage.hidden = false;
        cartMessage.textContent =
            "Your cart quantity would exceed the available stock.";
        return;
    }

    if (existing) {
        existing.quantity = newQuantity;
        existing.price = product.price;
        existing.name = product.name;
    } else {
        cart.push({
            id: product.id,
            name: product.name,
            price: product.price,
            quantity: quantity
        });
    }

    localStorage.setItem("agroCart", JSON.stringify(cart));

    cartMessage.hidden = false;
    cartMessage.textContent = "Added to cart successfully!";
});
</script>

<?php
$stmt->close();
$conn->close();
?>

</body>
</html>
