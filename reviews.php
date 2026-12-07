<?php
require_once __DIR__ . "/includes/security.php";
require_once __DIR__ . "/db.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION["user_id"]) || empty($_SESSION["role"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$role = (string) $_SESSION["role"];

if (!in_array($role, ["Buyer", "Farmer", "Administrator"], true)) {
    http_response_code(403);
    exit("Access denied.");
}

if (empty($_SESSION["agro_reviews_csrf"])) {
    $_SESSION["agro_reviews_csrf"] = bin2hex(random_bytes(32));
}

function review_escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function review_csrf_check(): void {
    $sent = (string)($_POST["csrf_token"] ?? "");
    $saved = (string)($_SESSION["agro_reviews_csrf"] ?? "");
    if ($saved === "" || !hash_equals($saved, $sent)) {
        http_response_code(419);
        exit("Your form session expired. Please go back, refresh and try again.");
    }
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    review_csrf_check();

    if ($role === "Buyer" && ($_POST["action"] ?? "") === "submit_review") {
        $orderId = filter_var($_POST["order_id"] ?? null, FILTER_VALIDATE_INT);
        $farmerId = filter_var($_POST["farmer_id"] ?? null, FILTER_VALIDATE_INT);
        $rating = filter_var($_POST["rating"] ?? null, FILTER_VALIDATE_INT);
        $comment = trim((string)($_POST["comment"] ?? ""));

        if (!$orderId || !$farmerId || !$rating || $rating < 1 || $rating > 5) {
            $error = "Please select a valid delivered order and rating.";
        } elseif (mb_strlen($comment) > 2000) {
            $error = "Your comment must not exceed 2,000 characters.";
        } else {
            $check = $conn->prepare(
                "SELECT o.order_id
                 FROM orders o
                 INNER JOIN order_items oi ON oi.order_id = o.order_id
                 INNER JOIN produce p ON p.produce_id = oi.produce_id
                 WHERE o.order_id = ? AND o.buyer_id = ?
                   AND o.status = 'Delivered' AND p.farmer_id = ?
                 LIMIT 1"
            );
            $check->bind_param("iii", $orderId, $userId, $farmerId);
            $check->execute();
            $eligible = $check->get_result()->num_rows > 0;
            $check->close();

            if (!$eligible) {
                $error = "You can only review a farmer from your own delivered order.";
            } else {
                $insert = $conn->prepare(
                    "INSERT INTO farmer_reviews
                     (buyer_id, farmer_id, order_id, rating, comment, status)
                     VALUES (?, ?, ?, ?, ?, 'Visible')"
                );
                $insert->bind_param("iiiis", $userId, $farmerId, $orderId, $rating, $comment);

                if ($insert->execute()) {
                    $message = "Thank you. Your review has been submitted.";
                } elseif ($insert->errno === 1062) {
                    $error = "You have already reviewed this farmer for that order.";
                } else {
                    $error = "The review could not be saved. Please try again.";
                    error_log("AgroConnect review insert failed: " . $insert->error);
                }
                $insert->close();
            }
        }
    } elseif ($role === "Administrator" && ($_POST["action"] ?? "") === "moderate_review") {
        $reviewId = filter_var($_POST["review_id"] ?? null, FILTER_VALIDATE_INT);
        $status = (string)($_POST["status"] ?? "");

        if (!$reviewId || !in_array($status, ["Visible", "Hidden", "Removed"], true)) {
            $error = "Invalid moderation request.";
        } else {
            $update = $conn->prepare(
                "UPDATE farmer_reviews SET status = ? WHERE review_id = ?"
            );
            $update->bind_param("si", $status, $reviewId);
            if ($update->execute() && $update->affected_rows >= 0) {
                $message = "Review moderation status updated.";
            } else {
                $error = "Could not update the review.";
            }
            $update->close();
        }
    }
}

$pageTitle = "Farmer Reviews";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= review_escape($pageTitle) ?> | AgroConnect</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .review-page{max-width:1100px;margin:30px auto;padding:20px}
        .review-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:18px;margin:16px 0}
        .review-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px}
        .review-page input,.review-page select,.review-page textarea{width:100%;padding:11px;border:1px solid #ccc;border-radius:7px;margin:7px 0 14px}
        .review-page button,.review-page .review-button{padding:10px 16px;border:0;border-radius:7px;background:#236b3b;color:white;cursor:pointer;text-decoration:none}
        .review-alert{padding:12px;border-radius:8px;margin:14px 0;background:#e8f5e9;color:#185b2c}
        .review-error{background:#fdecec;color:#8b1e1e}
        .review-muted{color:#666}
        .review-stars{color:#b77900;font-size:19px;letter-spacing:2px}
        @media(max-width:600px){.review-page{padding:12px;margin:12px auto}.review-card{padding:13px}}
    </style>
</head>
<body>
<main class="review-page">
    <h1>Farmer Reviews</h1>
    <p class="review-muted">Verified feedback from completed AgroConnect orders.</p>

    <?php if ($message !== ""): ?>
        <div class="review-alert"><?= review_escape($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ""): ?>
        <div class="review-alert review-error"><?= review_escape($error) ?></div>
    <?php endif; ?>

    <?php if ($role === "Buyer"): ?>
        <h2>Review a farmer</h2>
        <?php
        $sql = "SELECT DISTINCT o.order_id, o.order_date, p.farmer_id, u.full_name AS farmer_name
                FROM orders o
                INNER JOIN order_items oi ON oi.order_id = o.order_id
                INNER JOIN produce p ON p.produce_id = oi.produce_id
                INNER JOIN users u ON u.user_id = p.farmer_id
                LEFT JOIN farmer_reviews r
                  ON r.buyer_id = o.buyer_id AND r.farmer_id = p.farmer_id
                 AND r.order_id = o.order_id
                WHERE o.buyer_id = ? AND o.status = 'Delivered'
                  AND r.review_id IS NULL
                ORDER BY o.order_date DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $eligibleOrders = $stmt->get_result();
        ?>
        <?php if ($eligibleOrders->num_rows === 0): ?>
            <div class="review-card">You have no unreviewed delivered farmer orders at the moment.</div>
        <?php else: ?>
            <?php while ($order = $eligibleOrders->fetch_assoc()): ?>
                <form method="POST" class="review-card">
                    <input type="hidden" name="csrf_token" value="<?= review_escape($_SESSION["agro_reviews_csrf"]) ?>">
                    <input type="hidden" name="action" value="submit_review">
                    <input type="hidden" name="order_id" value="<?= (int)$order["order_id"] ?>">
                    <input type="hidden" name="farmer_id" value="<?= (int)$order["farmer_id"] ?>">
                    <h3><?= review_escape($order["farmer_name"]) ?></h3>
                    <p>Order #<?= (int)$order["order_id"] ?> · <?= review_escape($order["order_date"]) ?></p>
                    <label>Rating</label>
                    <select name="rating" required>
                        <option value="">Choose a rating</option>
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>
                    <label>Comment (optional)</label>
                    <textarea name="comment" rows="3" maxlength="2000" placeholder="Share your experience"></textarea>
                    <button type="submit">Submit review</button>
                </form>
            <?php endwhile; ?>
        <?php endif; ?>
        <?php $stmt->close(); ?>

    <?php elseif ($role === "Farmer"): ?>
        <h2>Reviews about your service</h2>
        <?php
        $stmt = $conn->prepare(
            "SELECT r.rating, r.comment, r.created_at, u.full_name AS buyer_name
             FROM farmer_reviews r
             INNER JOIN users u ON u.user_id = r.buyer_id
             WHERE r.farmer_id = ? AND r.status = 'Visible'
             ORDER BY r.created_at DESC"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $reviews = $stmt->get_result();
        ?>
        <?php if ($reviews->num_rows === 0): ?>
            <div class="review-card">You do not have any published reviews yet.</div>
        <?php else: ?>
            <?php while ($review = $reviews->fetch_assoc()): ?>
                <article class="review-card">
                    <div class="review-stars"><?= str_repeat("★", (int)$review["rating"]) ?><?= str_repeat("☆", 5-(int)$review["rating"]) ?></div>
                    <strong><?= review_escape($review["buyer_name"]) ?></strong>
                    <p><?= nl2br(review_escape($review["comment"] ?? "")) ?></p>
                    <small class="review-muted"><?= review_escape($review["created_at"]) ?></small>
                </article>
            <?php endwhile; ?>
        <?php endif; ?>
        <?php $stmt->close(); ?>

    <?php else: ?>
        <h2>Moderate reviews</h2>
        <?php
        $reviews = $conn->query(
            "SELECT r.review_id, r.rating, r.comment, r.status, r.created_at,
                    b.full_name AS buyer_name, f.full_name AS farmer_name, r.order_id
             FROM farmer_reviews r
             INNER JOIN users b ON b.user_id = r.buyer_id
             INNER JOIN users f ON f.user_id = r.farmer_id
             ORDER BY r.created_at DESC"
        );
        ?>
        <?php if (!$reviews || $reviews->num_rows === 0): ?>
            <div class="review-card">There are currently no reviews to moderate.</div>
        <?php else: ?>
            <?php while ($review = $reviews->fetch_assoc()): ?>
                <article class="review-card">
                    <div class="review-grid">
                        <div>
                            <strong><?= review_escape($review["farmer_name"]) ?></strong>
                            <p>Buyer: <?= review_escape($review["buyer_name"]) ?></p>
                            <p>Order #<?= (int)$review["order_id"] ?></p>
                            <div class="review-stars"><?= str_repeat("★", (int)$review["rating"]) ?></div>
                            <p><?= nl2br(review_escape($review["comment"] ?? "")) ?></p>
                            <small>Status: <?= review_escape($review["status"]) ?> · <?= review_escape($review["created_at"]) ?></small>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= review_escape($_SESSION["agro_reviews_csrf"]) ?>">
                            <input type="hidden" name="action" value="moderate_review">
                            <input type="hidden" name="review_id" value="<?= (int)$review["review_id"] ?>">
                            <label>Moderation status</label>
                            <select name="status">
                                <?php foreach (["Visible", "Hidden", "Removed"] as $status): ?>
                                    <option value="<?= $status ?>" <?= $review["status"] === $status ? "selected" : "" ?>><?= $status ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Save status</button>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php endif; ?>
    <?php endif; ?>

    <p><a href="<?= $role === "Administrator" ? "admin_dashboard.php" : ($role === "Farmer" ? "farmer_dashboard.php" : "buyer_dashboard.php") ?>">Return to dashboard</a></p>
</main>
</body>
</html>