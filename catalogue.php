
<?php
// Start the session before displaying any HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether a user is logged in
$isLoggedIn = isset($_SESSION["user_id"]);
$role = $_SESSION["role"] ?? "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produce Catalogue | AgroConnect Kenya</title>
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

        <?php if ($isLoggedIn): ?>

            <?php if ($role === "Farmer"): ?>
                <a href="farmer_dashboard.php">Dashboard</a>

            <?php elseif ($role === "Buyer"): ?>
                <a href="buyer_dashboard.php">Dashboard</a>

            <?php elseif ($role === "Administrator"): ?>
                <a href="admin_dashboard.php">Dashboard</a>
            <?php endif; ?>

            <a href="cart.php">Shopping Cart</a>
            <a href="logout.php">Logout</a>

        <?php else: ?>

            <a href="cart.php">Shopping Cart</a>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>

        <?php endif; ?>
    </nav>

</header>


<main class="container">
    <h2>🌿Fresh Produce from Farmers</h2>
    <p>Browse fresh farm produce at fair prices from local farmers.</p>

    <div class="catalogue-filters">
        <input
            type="search"
            id="searchInput"
            placeholder="Search produce or farm location..."
        >

        <select id="categoryFilter">
            <option value="">All Categories</option>
        </select>
    </div>

    <p id="loadingMessage">Loading fresh produce...</p>

    <div class="produce-grid" id="produceGrid"></div>

    <p id="noResults" style="display:none;">
        No produce matches your search.
    </p>

    <p id="errorMessage" style="display:none;">
        Unable to load produce. Please refresh the page and try again.
    </p>
</main>

<script>
const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const produceGrid = document.getElementById("produceGrid");
const noResults = document.getElementById("noResults");
const loadingMessage = document.getElementById("loadingMessage");
const errorMessage = document.getElementById("errorMessage");

let allProduce = [];

function createElement(tag, className, text) {
    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    if (text !== undefined) {
        element.textContent = text;
    }

    return element;
}

function addDetail(card, label, value) {
    const paragraph = document.createElement("p");
    const strong = createElement("strong", "", label);

    paragraph.appendChild(strong);
    paragraph.appendChild(
        document.createTextNode(" " + (value ?? ""))
    );

    card.appendChild(paragraph);
}

function displayProduce(items) {
    produceGrid.replaceChildren();

    items.forEach(item => {
        const card = createElement("article", "produce-card");

        card.dataset.name =
            (item.produce_name || "").toLowerCase();

        card.dataset.location =
            (item.location || "").toLowerCase();

        card.dataset.category = item.category_name || "";

        if (item.photo) {
            const image = createElement("img", "produce-image");

            image.src = item.photo;
            image.alt = item.produce_name || "Farm produce";
            image.loading = "lazy";

            image.addEventListener("error", () => {
                const placeholder = createElement(
                    "div",
                    "produce-image-placeholder",
                    "Fresh Farm Produce"
                );

                image.replaceWith(placeholder);
            }, { once: true });

            card.appendChild(image);
        } else {
            card.appendChild(
                createElement(
                    "div",
                    "produce-image-placeholder",
                    "Fresh Farm Produce"
                )
            );
        }

        const content = createElement(
            "div",
            "produce-card-content"
        );

        content.appendChild(
            createElement(
                "h3",
                "",
                item.produce_name || "Unnamed Produce"
            )
        );

        addDetail(
            content,
            "Category:",
            item.category_name || "Uncategorized"
        );

        addDetail(
            content,
            "Farmer:",
            item.farmer_name || "Local Farmer"
        );

        addDetail(
            content,
            "Location:",
            item.location || "Not specified"
        );

        addDetail(
            content,
            "Available:",
            item.quantity ?? "0"
        );

        const price = Number(item.price);

        content.appendChild(
            createElement(
                "p",
                "produce-price",
                "KSh " +
                (Number.isFinite(price) ? price.toFixed(2) : "0.00")
            )
        );

        content.appendChild(
            createElement("p", "", item.description || "")
        );

        const link = createElement("a", "btn", "View Produce");

        link.href =
            "product.php?id=" +
            encodeURIComponent(item.produce_id);

        content.appendChild(link);
        card.appendChild(content);
        produceGrid.appendChild(card);
    });

    filterProduce();
}

function filterProduce() {
    const search = searchInput.value.toLowerCase().trim();
    const category = categoryFilter.value.toLowerCase();

    const cards = produceGrid.querySelectorAll(".produce-card");
    let visible = 0;

    cards.forEach(card => {
        const name = card.dataset.name || "";
        const location = card.dataset.location || "";

        const cardCategory =
            (card.dataset.category || "").toLowerCase();

        const matchesSearch =
            name.includes(search) || location.includes(search);

        const matchesCategory =
            category === "" || cardCategory === category;

        const show = matchesSearch && matchesCategory;

        card.style.display = show ? "" : "none";

        if (show) {
            visible++;
        }
    });

    noResults.textContent = allProduce.length > 0
        ? "No produce matches your search."
        : "No approved produce is available yet. Please check again soon.";

    noResults.style.display =
        visible === 0 ? "block" : "none";
}

async function loadProduce() {
    loadingMessage.style.display = "block";
    errorMessage.style.display = "none";
    noResults.style.display = "none";

    try {
        const response = await fetch("api/produce.php", {
            credentials: "same-origin"
        });

        if (!response.ok) {
            throw new Error("The API returned an error.");
        }

        const result = await response.json();

        if (
            result.success !== true ||
            !Array.isArray(result.data)
        ) {
            throw new Error("The API response format is invalid.");
        }

        allProduce = result.data;

        categoryFilter.replaceChildren();

        const allOption = document.createElement("option");
        allOption.value = "";
        allOption.textContent = "All Categories";
        categoryFilter.appendChild(allOption);

        const categories = [
            ...new Set(
                allProduce
                    .map(item => item.category_name)
                    .filter(Boolean)
            )
        ].sort();

        categories.forEach(category => {
            const option = document.createElement("option");

            option.value = category;
            option.textContent = category;

            categoryFilter.appendChild(option);
        });

        displayProduce(allProduce);

    } catch (error) {
        console.error("AgroConnect API error:", error);
        errorMessage.style.display = "block";
    } finally {
        loadingMessage.style.display = "none";
    }
}

searchInput.addEventListener("input", filterProduce);
categoryFilter.addEventListener("change", filterProduce);

loadProduce();
</script>

</body>
</html>
