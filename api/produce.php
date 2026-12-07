
<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json; charset=UTF-8");

require_once "../db.php";

// Allow GET requests only
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are allowed."
    ]);
    exit;
}

// Retrieve approved produce from the database
$sql = "SELECT
            p.produce_id,
            p.produce_name,
            p.description,
            p.price,
            p.quantity,
            p.photo,
            p.location,
            c.category_name,
            u.full_name AS farmer_name
        FROM Produce p
        INNER JOIN Categories c
            ON p.category_id = c.category_id
        INNER JOIN Users u
            ON p.farmer_id = u.user_id
        WHERE p.status = 'Approved'
          AND p.quantity > 0
        ORDER BY p.created_at DESC";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve produce."
    ]);
    exit;
}

$produce = [];

while ($row = $result->fetch_assoc()) {
    $produce[] = $row;
}

echo json_encode([
    "success" => true,
    "count" => count($produce),
    "data" => $produce
], JSON_UNESCAPED_UNICODE);

$conn->close();
?>
