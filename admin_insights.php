<?php
require_once __DIR__ . "/includes/security.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/includes/admin_analytics_data.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "Administrator") {
    http_response_code(403);
    exit("Administrator access only.");
}

function ai_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }

$today = date("Y-m-d");
$defaultStart = date("Y-m-01");
$start = (string)($_GET["start"] ?? $defaultStart);
$end = (string)($_GET["end"] ?? $today);

$validDate = function($value) {
    $d = DateTimeImmutable::createFromFormat("!Y-m-d", $value);
    return $d && $d->format("Y-m-d") === $value;
};

if (!$validDate($start) || !$validDate($end) || $start > $end || $end > $today) {
    http_response_code(400);
    exit("Invalid date range. Select valid dates not later than today.");
}

try {
    $data = agro_analytics_fetch($conn, $start, $end);
} catch (Throwable $e) {
    error_log("AgroConnect analytics error: " . $e->getMessage());
    http_response_code(500);
    exit("Analytics could not be loaded. Check the application error log.");
}

function ai_table(string $heading, array $rows): void {
    echo "<section class='ai-card'><h2>" . ai_h($heading) . "</h2>";
    if (!$rows) { echo "<p>No records for this date range.</p></section>"; return; }
    echo "<div class='ai-scroll'><table><thead><tr>";
    foreach (array_keys($rows[0]) as $key) echo "<th>" . ai_h(ucwords(str_replace("_", " ", $key))) . "</th>";
    echo "</tr></thead><tbody>";
    foreach ($rows as $row) {
        echo "<tr>";
        foreach ($row as $value) echo "<td>" . ai_h($value ?? "") . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table></div></section>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AgroConnect Analytics</title>
<link rel="stylesheet" href="style.css">
<style>
.ai-wrap{max-width:1200px;margin:28px auto;padding:18px}
.ai-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:18px;margin:18px 0;overflow:hidden}
.ai-filters{display:flex;flex-wrap:wrap;gap:12px;align-items:end}
.ai-filters label{display:block;font-weight:600}
.ai-filters input{padding:10px;border:1px solid #bbb;border-radius:7px}
.ai-button{display:inline-block;background:#236b3b;color:#fff;padding:10px 15px;border:0;border-radius:7px;text-decoration:none;cursor:pointer}
.ai-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
.ai-stat{background:#f1f7f2;border-radius:10px;padding:16px}
.ai-stat strong{display:block;font-size:24px;margin-top:7px}
.ai-scroll{overflow-x:auto}
.ai-card table{width:100%;border-collapse:collapse;min-width:520px}
.ai-card th,.ai-card td{padding:10px;border-bottom:1px solid #e5e7eb;text-align:left}
@media(max-width:600px){.ai-wrap{padding:10px}.ai-card{padding:12px}}
</style>
</head>
<body>
<main class="ai-wrap">
<h1>AgroConnect Analytics</h1>
<p>Order and marketplace performance for the selected period.</p>
<section class="ai-card">
<form method="GET" class="ai-filters">
<div><label for="start">From</label><input type="date" id="start" name="start" value="<?= ai_h($start) ?>" max="<?= ai_h($today) ?>" required></div>
<div><label for="end">To</label><input type="date" id="end" name="end" value="<?= ai_h($end) ?>" max="<?= ai_h($today) ?>" required></div>
<button class="ai-button" type="submit">Apply dates</button>
<a class="ai-button" href="admin_insights_export.php?start=<?= urlencode($start) ?>&end=<?= urlencode($end) ?>">Export Excel</a>
</form>
</section>
<section class="ai-stats">
<div class="ai-stat">Orders<strong><?= number_format((int)($data["summary"]["total_orders"] ?? 0)) ?></strong></div>
<div class="ai-stat">Sales excluding cancelled<strong>KSh <?= number_format((float)($data["summary"]["sales"] ?? 0), 2) ?></strong></div>
<div class="ai-stat">Delivered orders<strong><?= number_format((int)($data["summary"]["delivered_orders"] ?? 0)) ?></strong></div>
<div class="ai-stat">Cancelled orders<strong><?= number_format((int)($data["summary"]["cancelled_orders"] ?? 0)) ?></strong></div>
</section>
<?php
ai_table("Sales and orders over time", $data["trend"]);
ai_table("Order status distribution", $data["statuses"]);
ai_table("Popular produce", $data["products"]);
ai_table("Category performance", $data["categories"]);
ai_table("Top farmers by sales", $data["farmers"]);
ai_table("Frequent buyers", $data["buyers"]);
ai_table("Visible farmer ratings", $data["ratings"]);
?>
<p><a href="admin_dashboard.php">Return to administrator dashboard</a></p>
</main>
</body>
</html>