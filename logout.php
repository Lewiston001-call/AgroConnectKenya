<?php
require_once __DIR__ . "/includes/security.php";
require_once __DIR__ . "/db.php";

if (isset($_SESSION["user_id"])) {
    agro_audit_log(
        $conn,
        "logout",
        "user",
        (string)$_SESSION["user_id"]
    );
}

// Clear all session variables.
$_SESSION = [];

// Expire the session cookie using its configured parameters.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        [
            "expires" => time() - 42000,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"] ?? "Lax"
        ]
    );
}

session_destroy();

header("Location: login.php");
exit;
?>