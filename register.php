
<?php
require_once "db.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["fullname"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";
    $phone = trim($_POST["phone"] ?? "");
    $location = trim($_POST["location"] ?? "");

    // Validate required fields
    if (
        $full_name === "" ||
        $email === "" ||
        $password === "" ||
        $role === "" ||
        $phone === "" ||
        $location === ""
    ) {
        $message = "Please fill in all required fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } elseif (!in_array($role, ["Farmer", "Buyer"], true)) {
        $message = "Please select Farmer or Buyer.";
        $messageType = "error";

    } else {
        // Check whether the email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM Users WHERE email = ?"
        );

        if (!$check) {
            error_log("Registration email-check preparation failed: " . $conn->error);
            $message = "Something went wrong. Please try again.";
            $messageType = "error";
        } else {
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = "This email is already registered.";
                $messageType = "error";
            } else {
                // Hash the password before saving it
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO Users
                    (full_name, email, password, role, phone, location)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                if (!$stmt) {
                    error_log("Registration insert preparation failed: " . $conn->error);
                    $message = "Registration failed. Please try again.";
                    $messageType = "error";
                } else {
                    // Six values require six type characters
                    $stmt->bind_param(
                        "ssssss",
                        $full_name,
                        $email,
                        $hashed_password,
                        $role,
                        $phone,
                        $location
                    );

                    if ($stmt->execute()) {
                        $message = "Account created successfully! You can now log in.";
                        $messageType = "success";
                    } else {
                        error_log("Registration insert failed: " . $stmt->error);
                        $message = "Registration failed. Please try again.";
                        $messageType = "error";
                    }

                    $stmt->close();
                }
            }

            $check->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <h2>🌿AgroConnect Kenya</h2>
    <nav>
        <a href="index.php">Home</a>
        <a href="catalogue.php">Produce Catalogue</a>
        <a href="register.php">Register</a>
        <a href="login.php">Login</a>
    </nav>
</header>

<main class="auth-container">
    <section class="auth-intro">
        <h1>🌿Join AgroConnect Kenya</h1>
        <p>Create an account to connect with farmers and buyers.</p>
        <p>Farmers can list produce, while buyers can explore fresh farm products.</p>
    </section>

    <section class="auth-card">
        <h2>Create Account</h2>
        <p class="auth-subtitle">Enter your details below.</p>

        <?php if ($message !== ""): ?>
            <p class="<?php echo $messageType === 'success'
                ? 'success-message'
                : 'error-message'; ?>">
                <?php echo htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </p>
        <?php endif; ?>

        <form action="register.php" method="post">
            <label for="fullname">Full Name</label>
            <input
                type="text"
                id="fullname"
                name="fullname"
                maxlength="100"
                autocomplete="name"
                required
            >

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="100"
                autocomplete="email"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label for="phone">Phone Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                maxlength="20"
                autocomplete="tel"
                placeholder="e.g. 0712345678"
                required
            >

            <label for="location">Location</label>
            <input
                type="text"
                id="location"
                name="location"
                maxlength="150"
                autocomplete="address-level2"
                placeholder="e.g. Riruta, Nairobi"
                required
            >

            <label for="role">Register As</label>
            <select id="role" name="role" required>
                <option value="">-- Select your role --</option>
                <option value="Farmer">Farmer</option>
                <option value="Buyer">Buyer</option>
            </select>

            <button type="submit" class="auth-button">
                Create Account
            </button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>
    </section>
</main>

<style>
    .success-message {
        color: #15552a;
        background: #eaf5e9;
        padding: 10px;
        border-radius: 6px;
    }

    .error-message {
        color: #b42318;
        background: #fff0ef;
        padding: 10px;
        border-radius: 6px;
    }
</style>

</body>
</html>
