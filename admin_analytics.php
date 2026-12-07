<?php
session_start();
require_once __DIR__ . '/db.php';

$role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';
if (!in_array(strtolower((string)$role), ['administrator','admin'], true)) {
    http_response_code(403);
    exit('Administrator access required. Please log in using an administrator account.');
}

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

foreach (['from' => $from, 'to' => $to] as $key => $value) {
    $d = DateTime::createFromFormat('Y-m-d', $value);
    if (!$d || $d->format('Y-m-d') !== $value) {
        http_response_code(400);
        exit('Invalid date filter.');
    }
}
if ($from > $to) {
    exit('Start date must not be after end date.');
}

function metric(mysqli $conn, string $sql, string $from, string $to): array {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $from, $to);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$summary = metric($conn,
    "SELECT COUNT(*) AS total_orders,
    COALESCE(SUM(total_amount),0) AS sales
    FROM orders WHERE DATE(order_date) BETWEEN ? AND ?",
    $from, $to
)[0];

$statuses = metric($conn,
    "SELECT status, COUNT(*) AS total
    FROM orders WHERE DATE(order_date) BETWEEN ? AND ?
    GROUP BY status ORDER BY total DESC",
    $from, $to
);

$popular = metric($conn,
    "SELECT p.produce_name, SUM(oi.quantity) AS quantity_sold,
    SUM(oi.quantity * oi.unit_price) AS sales
    FROM order_items oi
    JOIN orders o ON o.order_id=oi.order_id
    JOIN produce p ON p.produce_id=oi.produce_id
    WHERE DATE(o.order_date) BETWEEN ? AND ?
    GROUP BY p.produce_id,p.produce_name
    ORDER BY quantity_sold DESC LIMIT 10",
    $from, $to
);

$categories = metric($conn,
    "SELECT c.category_name, SUM(oi.quantity) AS quantity_sold
    FROM order_items oi
    JOIN orders o ON o.order_id=oi.order_id
    JOIN produce p ON p.produce_id=oi.produce_id
    JOIN categories c ON c.category_id=p.category_id
    WHERE DATE(o.order_date) BETWEEN ? AND ?
    GROUP BY c.category_id,c.category_name
    ORDER BY quantity_sold DESC",
    $from, $to
);

$ratings = $conn->query(
    "SELECT COUNT(*) AS review_count, COALESCE(AVG(rating),0) AS average_rating
    FROM farmer_reviews WHERE status='Visible'"
)->fetch_assoc();

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AgroConnect | Analytics</title>
<link rel="stylesheet" href="style.css">
<style>
.analytics-wrap{max-width:1150px;margin:30px auto;padding:20px}
.analytics-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin:24px 0}
.analytics-card,.analytics-panel{background:#fff;padding:20px;border-radius:12px;box-shadow:0 3px 12px #00000012;margin-bottom:20px}
.analytics-card h3{margin:0 0 12px;color:#456}
.analytics-card strong{font-size:27px;color:#287443}
.analytics-panel{overflow-x:auto}
.analytics-panel table{width:100%;border-collapse:collapse}
.analytics-panel th,.analytics-panel td{padding:11px;border-bottom:1px solid #ddd;text-align:left}
.analytics-filter{display:flex;gap:12px;align-items:end;flex-wrap:wrap}
.analytics-filter label{display:grid;gap:5px}
.analytics-filter input,.analytics-filter button{padding:10px}
.analytics-actions{display:flex;gap:12px;flex-wrap:wrap;margin:18px 0}
.analytics-actions a{padding:10px 16px;background:#287443;color:white;border-radius:7px;text-decoration:none}
@media(max-width:600px){.analytics-wrap{padding:10px}.analytics-filter>*{width:100%}}
</style>
</head>
<body>
<main class="analytics-wrap">
<h1>AgroConnect Analytics</h1>
<p>Sales, orders, categories and customer activity for the selected period.</p>

<form class="analytics-filter" method="get">
<label>From date<input type="date" name="from" value="<?=e($from)?>" required></label>
<label>To date<input type="date" name="to" value="<?=e($to)?>" required></label>
<button type="submit">Apply filters</button>
</form>

<div class="analytics-actions">
<a href="admin_export.php">Export Excel workbook</a>
<a href="admin_dashboard.php">Back to dashboard</a>
</div>

<section class="analytics-cards">
<div class="analytics-card"><h3>Orders</h3><strong><?=number_format((int)$summary['total_orders'])?></strong></div>
<div class="analytics-card"><h3>Sales value</h3><strong>KSh <?=number_format((float)$summary['sales'],2)?></strong></div>
<div class="analytics-card"><h3>Visible reviews</h3><strong><?=number_format((int)$ratings['review_count'])?></strong></div>
<div class="analytics-card"><h3>Average rating</h3><strong><?=number_format((float)$ratings['average_rating'],1)?> / 5</strong></div>
</section>

<section class="analytics-panel">
<h2>Order status distribution</h2>
<table><tr><th>Status</th><th>Orders</th></tr>
<?php foreach($statuses as $row): ?>
<tr><td><?=e($row['status'])?></td><td><?=number_format((int)$row['total'])?></td></tr>
<?php endforeach; ?>
</table>
</section>

<section class="analytics-panel">
<h2>Popular produce</h2>
<table><tr><th>Produce</th><th>Quantity sold</th><th>Sales</th></tr>
<?php foreach($popular as $row): ?>
<tr><td><?=e($row['produce_name'])?></td><td><?=number_format((int)$row['quantity_sold'])?></td><td>KSh <?=number_format((float)$row['sales'],2)?></td></tr>
<?php endforeach; ?>
</table>
</section>

<section class="analytics-panel">
<h2>Popular categories</h2>
<table><tr><th>Category</th><th>Quantity sold</th></tr>
<?php foreach($categories as $row): ?>
<tr><td><?=e($row['category_name'])?></td><td><?=number_format((int)$row['quantity_sold'])?></td></tr>
<?php endforeach; ?>
</table>
</section>
</main>
</body>
</html>
