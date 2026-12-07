<?php
declare(strict_types=1);

$configFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . "config.local.php";
$appConfig = is_file($configFile) ? require $configFile : [];
if (!is_array($appConfig)) {
    $appConfig = [];
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    ini_set("session.use_trans_sid", "0");

    $https = isset($_SERVER["HTTPS"]) &&
        $_SERVER["HTTPS"] !== "" &&
        strtolower((string)$_SERVER["HTTPS"]) !== "off";

    session_name("AGROCONNECT_SESSION");
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "domain" => "",
        "secure" => $https,
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

function agro_h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function agro_csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function agro_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        agro_h(agro_csrf_token()) . '">';
}

function agro_verify_csrf(): bool
{
    $submitted = $_POST["csrf_token"] ?? "";
    return is_string($submitted) &&
        isset($_SESSION["csrf_token"]) &&
        hash_equals($_SESSION["csrf_token"], $submitted);
}

function agro_require_csrf(): void
{
    if ($_SERVER["REQUEST_METHOD"] === "POST" && !agro_verify_csrf()) {
        http_response_code(403);
        exit("Your session security token is invalid or has expired. Please go back, refresh the page and try again.");
    }
}

function agro_password_is_strong(string $password): bool
{
    return strlen($password) >= 8 &&
        preg_match('/[A-Z]/', $password) === 1 &&
        preg_match('/[a-z]/', $password) === 1 &&
        preg_match('/[0-9]/', $password) === 1 &&
        preg_match('/[^A-Za-z0-9]/', $password) === 1;
}

function agro_security_hash(string $value): string
{
    global $appConfig;
    $key = (string)($appConfig["app_key"] ?? "");
    if ($key === "") {
        throw new RuntimeException("Application security key is not configured.");
    }
    return hash_hmac("sha256", $value, $key);
}

function agro_login_is_limited(mysqli $conn, string $email): bool
{
    $identifierHash = agro_security_hash(strtolower(trim($email)));
    $ipHash = agro_security_hash((string)($_SERVER["REMOTE_ADDR"] ?? "unknown"));

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS attempts
         FROM security_login_attempts
         WHERE succeeded = 0
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
           AND (identifier_hash = ? OR ip_hash = ?)"
    );

    if (!$stmt) {
        error_log("Login rate-limit query preparation failed: " . $conn->error);
        return true;
    }

    $stmt->bind_param("ss", $identifierHash, $ipHash);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int)($result["attempts"] ?? 0) >= 10;
}

function agro_record_login_attempt(
    mysqli $conn,
    string $email,
    bool $succeeded
): void {
    $identifierHash = agro_security_hash(strtolower(trim($email)));
    $ipHash = agro_security_hash((string)($_SERVER["REMOTE_ADDR"] ?? "unknown"));
    $successValue = $succeeded ? 1 : 0;

    $stmt = $conn->prepare(
        "INSERT INTO security_login_attempts
            (identifier_hash, ip_hash, succeeded, attempted_at)
         VALUES (?, ?, ?, NOW())"
    );

    if (!$stmt) {
        error_log("Login attempt recording preparation failed: " . $conn->error);
        return;
    }

    $stmt->bind_param("ssi", $identifierHash, $ipHash, $successValue);
    if (!$stmt->execute()) {
        error_log("Login attempt recording failed: " . $stmt->error);
    }
    $stmt->close();
}

function agro_audit_log(
    mysqli $conn,
    string $action,
    ?string $entityType = null,
    ?string $entityId = null,
    ?string $details = null
): void {
    $actorId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;
    $ipHash = agro_security_hash((string)($_SERVER["REMOTE_ADDR"] ?? "unknown"));

    $stmt = $conn->prepare(
        "INSERT INTO security_audit_logs
            (actor_user_id, action, entity_type, entity_id, details, ip_hash)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        error_log("Audit log preparation failed: " . $conn->error);
        return;
    }

    $stmt->bind_param(
        "isssss",
        $actorId,
        $action,
        $entityType,
        $entityId,
        $details,
        $ipHash
    );

    if (!$stmt->execute()) {
        error_log("Audit log insert failed: " . $stmt->error);
    }
    $stmt->close();
}