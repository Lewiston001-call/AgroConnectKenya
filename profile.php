
<?php
session_start();
require_once "db.php";
require_once "image_upload.php";

if (
    !isset($_SESSION["user_id"]) ||
    !in_array($_SESSION["role"] ?? "", ["Farmer", "Buyer"], true)
) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];
$message = "";
$messageType = "";

function h($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Load the user's current profile.
$stmt = $conn->prepare(
    "SELECT full_name, email, phone, location, password, profile_photo
     FROM Users
     WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Update profile when the form is submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($full_name === "" || $phone === "" || $location === "") {
        $message = "Please fill in your name, phone number and location.";
        $messageType = "error";
    } elseif (
        strlen($full_name) > 100 ||
        strlen($phone) > 20 ||
        strlen($location) > 150
    ) {
        $message = "One or more fields exceed the allowed length.";
        $messageType = "error";
    } elseif ($new_password !== "" && strlen($new_password) < 8) {
        $message = "Your new password must contain at least 8 characters.";
        $messageType = "error";
    } elseif ($new_password !== $confirm_password) {
        $message = "The new passwords do not match.";
        $messageType = "error";
    } else {
        try {
            // A new photo is optional. Keep the existing one if none is selected.
            $new_photo = null;

            if (
                isset($_FILES["profile_photo"]) &&
                $_FILES["profile_photo"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                $new_photo = uploadImage($_FILES["profile_photo"], "profile");
            }

            if ($new_password !== "") {
                $hashed_password = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                if ($new_photo !== null) {
                    $update = $conn->prepare(
                        "UPDATE Users
                         SET full_name = ?, phone = ?, location = ?,
                             password = ?, profile_photo = ?
                         WHERE user_id = ?"
                    );
                    $update->bind_param(
                        "sssssi",
                        $full_name,
                        $phone,
                        $location,
                        $hashed_password,
                        $new_photo,
                        $user_id
                    );
                } else {
                    $update = $conn->prepare(
                        "UPDATE Users
                         SET full_name = ?, phone = ?, location = ?,
                             password = ?
                         WHERE user_id = ?"
                    );
                    $update->bind_param(
                        "ssssi",
                        $full_name,
                        $phone,
                        $location,
                        $hashed_password,
                        $user_id
                    );
                }
            } else {
                if ($new_photo !== null) {
                    $update = $conn->prepare(
                        "UPDATE Users
                         SET full_name = ?, phone = ?, location = ?,
                             profile_photo = ?
                         WHERE user_id = ?"
                    );
                    $update->bind_param(
                        "ssssi",
                        $full_name,
                        $phone,
                        $location,
                        $new_photo,
                        $user_id
                    );
                } else {
                    $update = $conn->prepare(
                        "UPDATE Users
                         SET full_name = ?, phone = ?, location = ?
                         WHERE user_id = ?"
                    );
                    $update->bind_param(
                        "sssi",
                        $full_name,
                        $phone,
                        $location,
                        $user_id
                    );
                }
            }

            if ($update->execute()) {
                $_SESSION["full_name"] = $full_name;

                $user["full_name"] = $full_name;
                $user["phone"] = $phone;
                $user["location"] = $location;

                if ($new_photo !== null) {
                    $user["profile_photo"] = $new_photo;
                }

                $message = "Your profile has been updated successfully.";
                $messageType = "success";
            } else {
                $message = "Could not update your profile. Please try again.";
                $messageType = "error";
            }

            $update->close();
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
            $messageType = "error";
        } catch (Throwable $e) {
            $message = "An unexpected error occurred. Please try again.";
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">
        ðŸŒ¿ AgroConnect <span>Kenya</span>
    </a>

    <nav>
        <a href="index.php">Home</a>
        <a href="catalogue.php">Produce Catalogue</a>

        <?php if ($role === "Buyer"): ?>
            <a href="buyer_dashboard.php">Dashboard</a>
            <a href="farmers.php">Farmer Profiles</a>
            <a href="cart.php">Shopping Cart</a>
            <a href="orders.php">My Orders</a>
        <?php elseif ($role === "Farmer"): ?>
            <a href="farmer_dashboard.php">Dashboard</a>
            <a href="manage_produce.php">Manage Produce</a>
            <a href="farmer_orders.php">Customer Orders</a>
        <?php endif; ?>

        <a href="profile.php" class="active">My Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="profile-container">
    <section class="profile-card">

        <div class="profile-heading">
            <div class="profile-symbol">ðŸ‘¤</div>
            <h1>My Profile</h1>
            <p class="profile-subtitle">
                Manage your account and keep your contact details up to date.
            </p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="<?php echo $messageType === "success"
                ? "profile-alert success-message"
                : "profile-alert error-message"; ?>">
                <?php echo h($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="profile.php"
              enctype="multipart/form-data">

            <div class="profile-photo-section">
                <?php if (!empty($user["profile_photo"])): ?>
                    <img
                        src="<?php echo h($user["profile_photo"]); ?>"
                        alt="Your profile photo"
                        class="profile-photo"
                    >
                <?php else: ?>
                    <div class="profile-photo-placeholder">ðŸ‘¤</div>
                <?php endif; ?>

                <div class="profile-photo-text">
                    <h3>Profile Photo</h3>
                    <p>Choose a clear photo of yourself.</p>
                </div>
            </div>

            <label for="profile_photo">Upload or Change Photo</label>
            <input
                type="file"
                id="profile_photo"
                name="profile_photo"
                accept="image/jpeg,image/png,image/webp"
            >
            <p class="upload-help">
                Accepted formats: JPG, PNG or WEBP. Maximum size: 5 MB.
                Leave this field empty to keep your current photo.
            </p>

            <div class="profile-divider"></div>

            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="100"
                autocomplete="name"
                value="<?php echo h($user["full_name"]); ?>"
                required
            >

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                value="<?php echo h($user["email"]); ?>"
                disabled
            >
            <small class="profile-help">
                Email changes are not available on this page.
            </small>

            <label for="phone">Phone Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                maxlength="20"
                autocomplete="tel"
                value="<?php echo h($user["phone"]); ?>"
                required
            >

            <label for="location">Location</label>
            <input
                type="text"
                id="location"
                name="location"
                maxlength="150"
                autocomplete="address-level2"
                value="<?php echo h($user["location"]); ?>"
                required
            >

            <div class="profile-divider"></div>

            <h2 class="password-heading">Change Password</h2>
            <p class="profile-help">
                Optional. Leave both password fields empty to keep your
                current password.
            </p>

            <label for="new_password">New Password</label>
            <input
                type="password"
                id="new_password"
                name="new_password"
                minlength="8"
                autocomplete="new-password"
            >

            <label for="confirm_password">Confirm New Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                autocomplete="new-password"
            >

            <button type="submit" class="profile-save-button">
                Save Changes
            </button>

            <?php if ($role === "Buyer"): ?>
                <a href="buyer_dashboard.php" class="profile-cancel-button">
                    Back to Dashboard
                </a>
            <?php else: ?>
                <a href="farmer_dashboard.php" class="profile-cancel-button">
                    Back to Dashboard
                </a>
            <?php endif; ?>
        </form>
    </section>
</main>

<footer class="profile-footer">
    <p>&copy; <?php echo date("Y"); ?> AgroConnect Kenya. Connecting farmers to markets.</p>
</footer>

</body>
</html>
