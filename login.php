
<?php
session_start();
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $message = "Please enter your email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare(
            "SELECT user_id, full_name, email, password, role, account_status
             FROM Users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user["password"])) {

                // Farmers must be approved before logging in
                if (
                    $user["role"] === "Farmer" &&
                    $user["account_status"] !== "Approved"
                ) {
                    $message = "Your farmer account is " .
                        strtolower($user["account_status"]) .
                        ". Please contact the administrator.";
                } else {
                    session_regenerate_id(true);

                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["role"] = $user["role"];

                    $stmt->close();

                    if ($user["role"] === "Farmer") {
                        header("Location: farmer_dashboard.php");
                        exit;
                    } elseif ($user["role"] === "Administrator") {
                        header("Location: admin_dashboard.php");
                        exit;
                    } else {
                        header("Location: buyer_dashboard.php");
                        exit;
                    }
                }
            } else {
                $message = "Incorrect email or password.";
            }
        } else {
            $message = "Incorrect email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | AgroConnect Kenya</title>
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
        <h1>🌿Welcome Back!</h1>
        <p>Log in to your AgroConnect Kenya account.</p>
        <p>Access your account to manage produce or explore farm products.</p>
    </section>

    <section class="auth-card">
        <h2>Login</h2>
        <p class="auth-subtitle">Enter your account details.</p>

        <?php if ($message !== ""): ?>
            <p class="error-message">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <form action="login.php" method="post">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email"
                   autocomplete="username" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required>

            <button type="submit" class="auth-button">Login</button>
        </form>

        <p class="auth-switch">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </section>
</main>

<style>
    .error-message {
        color: #b42318;
        background: #fff0ef;
        padding: 10px;
        border-radius: 6px;
    }
</style>

</body>
</html>
