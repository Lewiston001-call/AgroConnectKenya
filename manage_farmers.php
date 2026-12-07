
<?php
session_start();
require_once "db.php";

// Allow administrators only
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Administrator"
) {
    header("Location: login.php");
    exit;
}

$message = "";

// Process approval or rejection
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $farmer_id = filter_input(INPUT_POST, "farmer_id", FILTER_VALIDATE_INT);
    $action = $_POST["action"] ?? "";

    if ($farmer_id && in_array($action, ["approve", "reject"], true)) {
        $status = ($action === "approve") ? "Approved" : "Rejected";

        $stmt = $conn->prepare(
            "UPDATE Users
             SET account_status = ?
             WHERE user_id = ? AND role = 'Farmer'"
        );

        $stmt->bind_param("si", $status, $farmer_id);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Farmer account status updated to " . $status . ".";
        } else {
            $message = "Unable to update the farmer account.";
        }

        $stmt->close();
    } else {
        $message = "Invalid request. Please try again.";
    }
}

// Retrieve farmers
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, location,
            created_at, account_status
     FROM Users
     WHERE role = 'Farmer'
     ORDER BY created_at DESC"
);

$stmt->execute();
$farmers = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Farmers | AgroConnect Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <h1>AgroConnect Kenya</h1>
    <p>Administrator Dashboard</p>
</header>

<main class="farmers-page">
    <h2>Manage Registered Farmers</h2>
    <p>Review farmer registrations and approve or reject their accounts.</p>

    <?php if ($message !== ""): ?>
        <p>
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <div class="farmers-table-wrapper">
        <table class="farmers-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Location</th>
                    <th>Date Registered</th>
                    <th>Account Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($farmers->num_rows > 0): ?>
                    <?php while ($farmer = $farmers->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo (int)$farmer["user_id"]; ?></td>
                            <td><?php echo htmlspecialchars($farmer["full_name"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($farmer["email"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($farmer["phone"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($farmer["location"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($farmer["created_at"] ?? ""); ?></td>
                            <td>
                                <?php echo htmlspecialchars($farmer["account_status"]); ?>
                            </td>
                            <td>
                                <?php if ($farmer["account_status"] !== "Approved"): ?>
                                    <form method="POST" class="farmer-action-form">
                                        <input type="hidden" name="farmer_id"
                                               value="<?php echo (int)$farmer["user_id"]; ?>">
                                        <button type="submit" name="action"
                                                value="approve" class="farmer-approve-btn">
                                            Approve
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($farmer["account_status"] !== "Rejected"): ?>
                                    <form method="POST" class="farmer-action-form">
                                        <input type="hidden" name="farmer_id"
                                               value="<?php echo (int)$farmer["user_id"]; ?>">
                                        <button type="submit" name="action"
                                                value="reject" class="farmer-reject-btn">
                                            Reject
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">No registered farmers found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a href="admin_dashboard.php" class="farmers-back-btn">
        Back to Dashboard
    </a>
</main>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
