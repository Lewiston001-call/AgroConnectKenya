
<?php
session_start();

require_once "db.php";
require_once "image_upload.php";

if (
    !isset($_SESSION["user_id"], $_SESSION["role"]) ||
    $_SESSION["role"] !== "Farmer"
) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

/* Confirm that the farmer's account is approved. */
$account = $conn->prepare(
    "SELECT account_status FROM Users WHERE user_id = ? AND role = 'Farmer'"
);
$account->bind_param("i", $user_id);
$account->execute();
$account_result = $account->get_result()->fetch_assoc();
$account->close();

if (!$account_result || $account_result["account_status"] !== "Approved") {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$message = "";
$message_type = "success";

/* HTML escaping helper. */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

/* Get the farmer's own produce ID. */
function ownsProduce(mysqli $conn, int $produce_id, int $farmer_id): bool
{
    $stmt = $conn->prepare(
        "SELECT produce_id FROM Produce
         WHERE produce_id = ? AND farmer_id = ?"
    );
    $stmt->bind_param("ii", $produce_id, $farmer_id);
    $stmt->execute();
    $found = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    return $found;
}

/* DELETE A LISTING */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_produce"])) {
    $produce_id = filter_input(INPUT_POST, "produce_id", FILTER_VALIDATE_INT);

    if (!$produce_id || $produce_id < 1) {
        $message = "Invalid produce listing.";
        $message_type = "error";
    } elseif (!ownsProduce($conn, $produce_id, $user_id)) {
        $message = "Listing not found or you do not own it.";
        $message_type = "error";
    } else {
        $delete = $conn->prepare(
            "DELETE FROM Produce WHERE produce_id = ? AND farmer_id = ?"
        );
        $delete->bind_param("ii", $produce_id, $user_id);

        if ($delete->execute() && $delete->affected_rows > 0) {
            $message = "Produce listing deleted successfully.";
        } else {
            $message = "Unable to delete the listing.";
            $message_type = "error";
        }

        $delete->close();
    }
}

/* ADD OR EDIT A LISTING */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    (isset($_POST["add_produce"]) || isset($_POST["edit_produce"]))
) {
    $is_edit = isset($_POST["edit_produce"]);
    $produce_id = filter_input(INPUT_POST, "produce_id", FILTER_VALIDATE_INT);

    $name = trim($_POST["produce_name"] ?? "");
    $category_id = filter_input(INPUT_POST, "category_id", FILTER_VALIDATE_INT);
    $description = trim($_POST["description"] ?? "");
    $price = filter_input(INPUT_POST, "price", FILTER_VALIDATE_FLOAT);
    $quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_FLOAT);
    $location = trim($_POST["location"] ?? "");

    if (
        $name === "" ||
        !$category_id || $category_id < 1 ||
        $price === false || $price === null || $price < 0 ||
        $quantity === false || $quantity === null || $quantity < 0 ||
        $location === "" ||
        ($is_edit && (!$produce_id || $produce_id < 1))
    ) {
        $message = "Please fill in all required fields with valid values.";
        $message_type = "error";
    } elseif ($is_edit && !ownsProduce($conn, $produce_id, $user_id)) {
        $message = "Listing not found or you do not own it.";
        $message_type = "error";
    } else {
        /* Check that the selected category exists. */
        $category_check = $conn->prepare(
            "SELECT category_id FROM Categories WHERE category_id = ?"
        );
        $category_check->bind_param("i", $category_id);
        $category_check->execute();
        $valid_category = $category_check->get_result()->num_rows > 0;
        $category_check->close();

        if (!$valid_category) {
            $message = "Please select a valid category.";
            $message_type = "error";
        } else {
            try {
                $photo_path = null;

                if (
                    isset($_FILES["photo"]) &&
                    $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE
                ) {
                    $photo_path = uploadImage($_FILES["photo"], "produce");
                }

                if ($is_edit) {
                    if ($photo_path !== null) {
                        $edit = $conn->prepare(
                            "UPDATE Produce
                             SET produce_name = ?, category_id = ?,
                                 description = ?, price = ?, quantity = ?,
                                 location = ?, photo = ?, status = 'Pending'
                             WHERE produce_id = ? AND farmer_id = ?"
                        );

                        $edit->bind_param(
                            "sisddssii",
                            $name,
                            $category_id,
                            $description,
                            $price,
                            $quantity,
                            $location,
                            $photo_path,
                            $produce_id,
                            $user_id
                        );
                    } else {
                        $edit = $conn->prepare(
                            "UPDATE Produce
                             SET produce_name = ?, category_id = ?,
                                 description = ?, price = ?, quantity = ?,
                                 location = ?, status = 'Pending'
                             WHERE produce_id = ? AND farmer_id = ?"
                        );

                        $edit->bind_param(
                            "sisddsii",
                            $name,
                            $category_id,
                            $description,
                            $price,
                            $quantity,
                            $location,
                            $produce_id,
                            $user_id
                        );
                    }

                    if ($edit->execute()) {
                        if ($edit->affected_rows > 0) {
                            $message = "Produce updated successfully. It is awaiting administrator approval.";
                        } else {
                            $message = "No changes were made.";
                        }
                    } else {
                        $message = "Unable to update produce. Please try again.";
                        $message_type = "error";
                    }

                    $edit->close();
                } else {
                    $status = "Pending";

                    $insert = $conn->prepare(
                        "INSERT INTO Produce
                         (farmer_id, category_id, produce_name, description,
                          price, quantity, location, status, photo)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    $insert->bind_param(
                        "iissddsss",
                        $user_id,
                        $category_id,
                        $name,
                        $description,
                        $price,
                        $quantity,
                        $location,
                        $status,
                        $photo_path
                    );

                    if ($insert->execute()) {
                        $message = "Produce added successfully. It is awaiting administrator approval.";
                    } else {
                        $message = "Unable to add produce. Please try again.";
                        $message_type = "error";
                    }

                    $insert->close();
                }
            } catch (RuntimeException $e) {
                $message = $e->getMessage();
                $message_type = "error";
            } catch (mysqli_sql_exception $e) {
                $message = "A database error occurred. Check that the Produce table has a photo column that allows NULL.";
                $message_type = "error";
            }
        }
    }
}

/* Load categories for the forms. */
$categories_result = $conn->query(
    "SELECT category_id, category_name FROM Categories ORDER BY category_name ASC"
);
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

/* Load a listing for editing, if requested. */
$edit_item = null;
$edit_id = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

if ($edit_id && $edit_id > 0) {
    $edit_stmt = $conn->prepare(
        "SELECT * FROM Produce WHERE produce_id = ? AND farmer_id = ?"
    );
    $edit_stmt->bind_param("ii", $edit_id, $user_id);
    $edit_stmt->execute();
    $edit_item = $edit_stmt->get_result()->fetch_assoc();
    $edit_stmt->close();

    if (!$edit_item) {
        $message = "Listing not found or you do not own it.";
        $message_type = "error";
    }
}

/* Load this farmer's listings. */
$list_stmt = $conn->prepare(
    "SELECT p.produce_id, p.produce_name, p.category_id,
            p.description, p.price, p.quantity, p.location,
            p.photo, p.status, c.category_name
     FROM Produce p
     LEFT JOIN Categories c ON p.category_id = c.category_id
     WHERE p.farmer_id = ?
     ORDER BY p.produce_id DESC"
);
$list_stmt->bind_param("i", $user_id);
$list_stmt->execute();
$listings = $list_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$list_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Produce | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">🌿 AgroConnect <span>Kenya</span></a>
    <nav>
        <a href="index.php">Home</a>
        <a href="catalogue.php">Produce Catalogue</a>
        <a href="farmer_dashboard.php">Dashboard</a>
        <a href="farmer_orders.php">My Orders</a>
        <a href="profile.php">My Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="manage-produce-page">
    <section class="page-heading">
        <p class="eyebrow">FARMER WORKSPACE</p>
        <h1>Manage Your Produce</h1>
        <p>Add your farm produce, upload clear photos, and update your listings.</p>
    </section>

    <?php if ($message !== ""): ?>
        <div class="notice <?php echo $message_type === "error" ? "notice-error" : "notice-success"; ?>">
            <?php echo h($message); ?>
        </div>
    <?php endif; ?>

    <section class="produce-form-section">
        <h2><?php echo $edit_item ? "Edit Produce Listing" : "Add New Produce"; ?></h2>
        <p class="section-intro">
            Fields marked with * are required. Your listing will need administrator approval.
        </p>

        <form
            method="POST"
            action="<?php echo $edit_item ? "manage_produce.php?edit=" . (int)$edit_item["produce_id"] : "manage_produce.php"; ?>"
            enctype="multipart/form-data"
            class="produce-form"
        >
            <?php if ($edit_item): ?>
                <input type="hidden" name="produce_id" value="<?php echo (int)$edit_item["produce_id"]; ?>">
            <?php endif; ?>

            <label for="produce_name">Produce Name *</label>
            <input
                type="text"
                id="produce_name"
                name="produce_name"
                maxlength="150"
                required
                value="<?php echo h($edit_item["produce_name"] ?? ""); ?>"
                placeholder="e.g. Fresh Tomatoes"
            >

            <label for="category_id">Category *</label>
            <select id="category_id" name="category_id" required>
                <option value="">Select a category</option>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?php echo (int)$category["category_id"]; ?>"
                        <?php echo isset($edit_item["category_id"]) && (int)$edit_item["category_id"] === (int)$category["category_id"] ? "selected" : ""; ?>
                    >
                        <?php echo h($category["category_name"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                rows="4"
                placeholder="Describe the quality, freshness, or other details."
            ><?php echo h($edit_item["description"] ?? ""); ?></textarea>

            <div class="form-grid">
                <div>
                    <label for="price">Price per unit (KSh) *</label>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        min="0"
                        step="0.01"
                        required
                        value="<?php echo h($edit_item["price"] ?? ""); ?>"
                        placeholder="e.g. 80"
                    >
                </div>

                <div>
                    <label for="quantity">Available Quantity (kg or units) *</label>
                    <input
                        type="number"
                        id="quantity"
                        name="quantity"
                        min="0"
                        step="0.01"
                        required
                        value="<?php echo h($edit_item["quantity"] ?? ""); ?>"
                        placeholder="e.g. 100"
                    >
                </div>
            </div>

            <label for="location">Farm / Produce Location *</label>
            <input
                type="text"
                id="location"
                name="location"
                maxlength="150"
                required
                value="<?php echo h($edit_item["location"] ?? ""); ?>"
                placeholder="e.g. Kakamega, Kenya"
            >

            <label for="photo">
                <?php echo $edit_item ? "Change Produce Photo (optional)" : "Produce Photo (optional)"; ?>
            </label>

            <?php if ($edit_item && !empty($edit_item["photo"])): ?>
                <div class="photo-preview">
                    <img
                        src="<?php echo h($edit_item["photo"]); ?>"
                        alt="Current photo of <?php echo h($edit_item["produce_name"]); ?>"
                        class="produce-photo-preview"
                    >
                    <p>Current photo. Leave the upload empty to keep it.</p>
                </div>
            <?php endif; ?>

            <input
                type="file"
                id="photo"
                name="photo"
                accept="image/jpeg,image/png,image/webp"
            >
            <p class="upload-help">Use a JPG, PNG or WEBP image, maximum 5 MB.</p>

            <div class="form-actions">
                <button
                    type="submit"
                    name="<?php echo $edit_item ? "edit_produce" : "add_produce"; ?>"
                    value="1"
                    class="primary-btn"
                >
                    <?php echo $edit_item ? "Save Changes" : "Add Produce"; ?>
                </button>

                <?php if ($edit_item): ?>
                    <a href="manage_produce.php" class="cancel-btn">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="produce-list-section">
        <div class="list-heading">
            <div>
                <h2>Your Produce Listings</h2>
                <p class="section-intro">Review, edit, or remove your submitted listings.</p>
            </div>
            <span class="listing-count"><?php echo count($listings); ?> listing(s)</span>
        </div>

        <?php if (count($listings) > 0): ?>
            <div class="produce-table-wrapper">
                <table class="produce-table">
                    <thead>
                        <tr>
                            <th>Produce</th>
                            <th>Photo</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($listings as $item): ?>
                        <tr>
                            <td class="produce-name-cell">
                                <strong><?php echo h($item["produce_name"]); ?></strong>
                            </td>
                            <td>
                                <?php if (!empty($item["photo"])): ?>
                                    <img
                                        src="<?php echo h($item["photo"]); ?>"
                                        alt="<?php echo h($item["produce_name"]); ?>"
                                        class="produce-table-photo"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <span class="no-photo">No photo</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo h($item["category_name"] ?? "Uncategorised"); ?></td>
                            <td>KSh <?php echo number_format((float)$item["price"], 2); ?></td>
                            <td><?php echo h($item["quantity"]); ?></td>
                            <td><?php echo h($item["location"]); ?></td>
                            <td>
                                <span class="status-pill status-<?php echo strtolower(h($item["status"])); ?>">
                                    <?php echo h($item["status"]); ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a
                                        class="edit-btn"
                                        href="manage_produce.php?edit=<?php echo (int)$item["produce_id"]; ?>"
                                    >Edit</a>

                                    <form
                                        method="POST"
                                        action="manage_produce.php"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this listing?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="produce_id"
                                            value="<?php echo (int)$item["produce_id"]; ?>"
                                        >
                                        <button
                                            type="submit"
                                            name="delete_produce"
                                            value="1"
                                            class="delete-btn"
                                        >Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-listings">
                <span class="empty-icon">🌱</span>
                <h3>No produce listings yet</h3>
                <p>Use the form above to add your first produce listing.</p>
            </div>
        <?php endif; ?>
    </section>
</main>

<footer class="site-footer">
    <p>&copy; <?php echo date("Y"); ?> AgroConnect Kenya. Connecting farmers to markets.</p>
</footer>

</body>
</html>
